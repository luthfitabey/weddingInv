<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\TemplateVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 3.5 — responsive refinement of the Guided Invitation Builder.
 *
 * Every assertion here is static: the project ships no browser automation, so
 * horizontal overflow, touch-target rendering and the bottom-sheet geometry are
 * NOT verified by these tests — they pin the CSS/JS contract and the editor
 * markup that a manual/QA browser pass (Phase 3.6) has to confirm.
 */
class GuidedBuilderResponsiveTest extends TestCase
{
    use RefreshDatabase;

    private function cssCode(): string
    {
        $css = (string) file_get_contents(public_path('css/invitation-guide.css'));

        return (string) preg_replace('~/\\*.*?\\*/~s', '', $css);
    }

    private function engineCode(): string
    {
        $js = (string) file_get_contents(public_path('js/invitation-guide.js'));
        $js = (string) preg_replace('~/\\*.*?\\*/~s', '', $js);

        return (string) preg_replace('~^[ \\t]*//.*$~m', '', (string) $js);
    }

    private function staticInvitation(): Invitation
    {
        $user = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);

        return Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
        ]);
    }

    private function dynamicInvitation(): Invitation
    {
        $user = User::factory()->create();
        $template = Template::factory()->create(['source_type' => 'dynamic', 'registry_key' => null]);
        $version = TemplateVersion::create([
            'template_id' => $template->id,
            'version' => 1,
            'source_path' => 'templates/dynamic/generated/responsive.blade.php',
            'components' => [
                [
                    'key' => 'bride_name',
                    'type' => 'text',
                    'label' => 'Nama mempelai',
                    'default' => '',
                    'required' => true,
                    'editable' => true,
                    'active' => true,
                    'order' => 0,
                    'min' => null,
                    'max' => null,
                    'max_length' => 2000,
                ],
            ],
        ]);

        return Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'template_version_id' => $version->id,
        ]);
    }

    // ---- CSS contract ------------------------------------------------------

    public function test_every_selector_stays_under_the_guided_builder_root(): void
    {
        $css = $this->cssCode();

        // Drop the @media preludes; the remaining `selector { … }` pairs are checked
        // one by one (the file has no other at-rules and no nested blocks).
        $rules = (string) preg_replace('/@media[^{]*\\{/', '', $css);
        $selectors = 0;

        foreach (explode('}', $rules) as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }

            $selectorList = trim(substr($chunk, 0, (int) strpos($chunk, '{')));
            foreach (explode(',', $selectorList) as $selector) {
                $selector = trim($selector);
                if ($selector === '') {
                    continue;
                }
                $this->assertStringStartsWith(
                    '.guided-builder',
                    $selector,
                    'selector leaks outside the Guided Builder root: '.$selector
                );
                $selectors++;
            }
        }

        $this->assertGreaterThan(30, $selectors, 'sanity check: the stylesheet was parsed');
    }

    public function test_responsive_css_does_not_suppress_overflow_or_override_the_desktop_grid(): void
    {
        $css = $this->cssCode();

        $this->assertSame(0, preg_match('/overflow-x\\s*:\\s*hidden/i', $css), 'must not hide horizontal overflow');
        $this->assertStringNotContainsString('!important', $css, 'no specificity escalation');
        $this->assertStringNotContainsString('grid-template-columns', $css, 'desktop editor grid stays owned by user-dashboard.css');
        $this->assertStringNotContainsString('min-height: 620px', $css);
    }

    public function test_responsive_css_declares_the_mobile_tablet_and_desktop_breakpoints(): void
    {
        $css = $this->cssCode();

        // ≤767 (tablet + mobile), 576–767 (tablet only), ≤575 (mobile). Desktop ≥768 is untouched.
        $this->assertStringContainsString('@media (max-width: 767px)', $css);
        $this->assertStringContainsString('@media (min-width: 576px) and (max-width: 767px)', $css);
        $this->assertStringContainsString('@media (max-width: 575px)', $css);
        $this->assertStringNotContainsString('@media (min-width: 768px)', $css);
    }

    // ---- CSS contract (continued) ------------------------------------------

    public function test_compact_stage_rail_replaces_the_tall_sidebar_and_legacy_height_cap(): void
    {
        $css = $this->cssCode();

        // Chip rail: wrapping row + the open stage stretched below the chips.
        $this->assertMatchesRegularExpression('/\\.guided-builder \\.guided-stages\\s*\\{[^}]*flex-direction:\\s*row;[^}]*flex-wrap:\\s*wrap;/', $css);
        $this->assertMatchesRegularExpression('/\\.guided-builder \\.guided-stage\\[open\\]\\s*\\{[^}]*order:\\s*1;[^}]*flex:\\s*1 0 100%;/', $css);

        // Legacy `.editor-tabs{max-height:230px}` (user-dashboard.css:18) is lifted
        // only inside the guided root (tablet block + mobile block).
        $this->assertSame(2, preg_match_all('/\\.guided-builder \\.editor-tabs\\s*\\{[^}]*max-height:\\s*none;/', $css));
    }

    public function test_mobile_hides_only_the_inline_preview_and_leaves_form_space_for_the_sheet(): void
    {
        $css = $this->cssCode();
        $mobileStart = (int) strpos($css, '@media (max-width: 575px)');
        $this->assertNotFalse($mobileStart);

        $desktopAndTablet = substr($css, 0, $mobileStart);
        $mobile = substr($css, $mobileStart);

        $this->assertStringNotContainsString('.editor-preview-panel', $desktopAndTablet, 'preview stays inline above 576px');
        $this->assertMatchesRegularExpression(
            '/\\.guided-builder \\.editor-preview-panel\\s*\\{\\s*display:\\s*none;/',
            $mobile,
            'the inline preview iframe is not shown on phones (audit §16 E2)'
        );
        $this->assertMatchesRegularExpression(
            '/\\.guided-builder\\[data-guide-mode="guided"\\] \\.guided-builder-content\\s*\\{[^}]*padding-bottom:\\s*calc\\(46vh \\+ env\\(safe-area-inset-bottom\\)\\);/',
            $mobile
        );
    }

    public function test_touch_targets_and_bottom_sheet_geometry_are_declared(): void
    {
        $css = $this->cssCode();

        $this->assertGreaterThanOrEqual(3, substr_count($css, 'min-height: 44px'));

        $this->assertMatchesRegularExpression(
            '/\\.guided-builder \\.guide-popover\\s*\\{[^}]*right:\\s*0;[^}]*bottom:\\s*0;[^}]*max-height:\\s*40vh;[^}]*overflow-y:\\s*auto;[^}]*env\\(safe-area-inset-bottom\\)/',
            $css,
            'the popover docks as a scrollable bottom sheet with a safe-area inset'
        );
    }

    // ---- JavaScript contract -----------------------------------------------

    public function test_engine_docks_the_popover_on_small_viewports_without_new_listeners(): void
    {
        $code = $this->engineCode();

        $this->assertStringContainsString('var SHEET_MAX_WIDTH = 767;', $code);
        $this->assertStringContainsString('function prefersSheet() {', $code);
        $this->assertStringContainsString("popover.style.left = '';", $code);
        $this->assertStringContainsString("popover.style.top = '';", $code);
        $this->assertStringContainsString('if (prefersSheet()) {', $code);

        // Reuses the existing resize/scroll listeners; no polling, no observer, no request.
        $this->assertSame(1, substr_count($code, "addEventListener('resize'"));
        $this->assertSame(1, substr_count($code, "addEventListener('scroll'"));
        $this->assertStringNotContainsString('setInterval', $code);
        $this->assertStringNotContainsString('MutationObserver', $code);
        $this->assertStringNotContainsString('fetch(', $code);
    }

    public function test_compact_rail_keeps_one_stage_open_and_follows_the_active_task(): void
    {
        $code = $this->engineCode();

        $this->assertStringContainsString('function findStage(stepId) {', $code);
        $this->assertStringContainsString('if (stage && !stage.open) stage.open = true;', $code);
        $this->assertStringContainsString('function syncOpenAccordions(event) {', $code);
        $this->assertSame(1, substr_count($code, "root.addEventListener('toggle'"));
        $this->assertStringContainsString('if (openStages[j] !== event.target) openStages[j].open = false;', $code);

        // The stage id is compared against the DOM, never interpolated into a selector.
        $this->assertStringNotContainsString('.guided-stage[data-guide-stage="', $code);
    }

    public function test_state_machine_and_localstorage_contract_are_untouched(): void
    {
        $code = $this->engineCode();

        // One state machine, one save hook, unchanged UI-only persistence schema.
        $this->assertSame(1, substr_count($code, 'function render() {'));
        $this->assertSame(1, substr_count($code, "addEventListener('editor:saved'"));
        $this->assertStringContainsString('var STORAGE_VERSION = 1;', $code);
        $this->assertStringContainsString('skipped: state.skipped.slice()', $code);
        $this->assertStringNotContainsString('completedFlow', $code);
        $this->assertSame(0, preg_match('/task\\.completed\\s*=(?!=)/', $code));

        // Gating semantics preserved (Phase 3.4).
        $this->assertStringContainsString('nextButton.disabled = blocked;', $code);
        $this->assertStringContainsString('state.mode = MODE_FREE;', $code);
    }

    // ---- Editor markup still serves both variants --------------------------

    public function test_static_and_dynamic_editors_render_the_guided_markup_and_preview_link(): void
    {
        $static = $this->staticInvitation();
        $staticContent = (string) $this->actingAs($static->user)
            ->get(route('invitation.editor', $static))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($staticContent, 'id="guidedBuilder"'));
        $this->assertSame(6, substr_count($staticContent, 'class="guided-stage"'));
        $this->assertSame(16, substr_count($staticContent, 'data-editor-tab="'));
        $this->assertSame(1, substr_count($staticContent, 'data-guide-progress role'));
        $this->assertSame(16, substr_count($staticContent, 'data-save-url="'));
        $this->assertStringContainsString('class="editor-preview-panel"', $staticContent);
        $this->assertStringContainsString(
            'href="'.route('invitation.preview', $static).'" target="_blank" rel="noopener noreferrer">Preview</a>',
            $staticContent
        );

        $dynamic = $this->dynamicInvitation();
        $dynamicContent = (string) $this->actingAs($dynamic->user)
            ->get(route('invitation.editor', $dynamic))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($dynamicContent, 'id="guidedBuilder"'));
        $this->assertSame(3, substr_count($dynamicContent, 'class="guided-stage"'));
        $this->assertSame(1, substr_count($dynamicContent, 'data-editor-tab="'));
        $this->assertStringContainsString('class="editor-form-panel guided-builder-content"', $dynamicContent);
        $this->assertStringContainsString('id="editor-section-dynamic"', $dynamicContent);
        $this->assertStringContainsString(
            'href="'.route('invitation.preview', $dynamic).'" target="_blank" rel="noopener noreferrer">Preview</a>',
            $dynamicContent
        );
    }

    public function test_responsive_layer_adds_no_tables_and_keeps_persistence_in_javascript(): void
    {
        // The responsive phase ships CSS/JS/markup only: no guided-builder migration/table.
        foreach (glob(database_path('migrations/*.php')) ?: [] as $migration) {
            $this->assertStringNotContainsString('guided', strtolower(basename($migration)), 'no guided-builder table');
        }

        // Breakpoint/tutorial state is never stored in CSS.
        $this->assertStringNotContainsString('localStorage', (string) file_get_contents(public_path('css/invitation-guide.css')));
    }
}
