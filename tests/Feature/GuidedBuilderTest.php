<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\TemplateVersion;
use App\Models\User;
use App\Support\GuidedBuilderManifest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 3.2 — Guided Builder layout foundation.
 *
 * Covers the manifest skeleton and the additive Blade layout only: legacy tab
 * buttons, form contracts, save/upload routes and both editor variants.
 */
class GuidedBuilderTest extends TestCase
{
    use RefreshDatabase;

    /** The 16 legacy editor tabs (audit §7.1), in canonical `data-editor-tab` order. */
    private const LEGACY_TABS = [
        'data-utama' => 'Data utama',
        'profil-pasangan-pengundang' => 'Profil pasangan',
        'foto-utama' => 'Foto utama',
        'detail-acara' => 'Detail acara',
        'lokasi' => 'Lokasi',
        'cerita-perjalanan' => 'Kisah cinta',
        'galeri-foto' => 'Galeri foto',
        'musik' => 'Musik latar',
        'susunan-acara' => 'Susunan acara',
        'rsvp' => 'RSVP',
        'ucapan' => 'Ucapan & doa',
        'amplop-digital' => 'Amplop digital',
        'pengaturan-tampilan' => 'Tampilan & tema',
        'quote' => 'Quote',
        'streaming' => 'Streaming',
        'seo-url' => 'SEO & URL',
    ];

    private const STATIC_TASK_IDS = [
        '1.1', '1.2', '2.1', '2.2', '2.3', '2.4', '2.5', '2.6',
        '3.1', '3.2', '3.3', '3.4', '4.1', '4.2', '4.3', '4.4',
        '5.1', '5.2', '5.3', '5.4', '5.5', '6.1', '6.2',
    ];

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
            'source_path' => 'templates/dynamic/generated/guided-builder.blade.php',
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

    public function test_guided_builder_renders_all_legacy_tabs(): void
    {
        $invitation = $this->staticInvitation();

        $response = $this->actingAs($invitation->user)
            ->get(route('invitation.editor', $invitation))
            ->assertOk()
            ->assertSee('id="guidedBuilder"', false)
            ->assertSee('data-guide-manifest="', false);

        $content = $response->getContent();
        $index = 0;

        foreach (self::LEGACY_TABS as $tabId => $label) {
            // Exactly one canonical tab button and one content section per legacy tab:
            // the guided stage sidebar wraps the buttons, it never duplicates them.
            $this->assertSame(1, substr_count($content, 'data-editor-tab="'.$index.'"'), 'tab button '.$tabId);
            $this->assertSame(1, substr_count($content, 'data-editor-content="'.$index.'"'), 'tab content '.$tabId);
            $this->assertStringContainsString(
                '<button type="button" class="'.($index === 0 ? 'active' : '').'" data-editor-tab="'.$index.'" aria-controls="editor-section-'.$index.'"><span>'.($index + 1).'</span>'.e($label).'</button>',
                $content
            );
            $this->assertStringContainsString('data-tab="'.$tabId.'"', $content);
            $index++;
        }

        $this->assertSame(6, substr_count($content, 'class="guided-stage"'));
        $this->assertSame(16, substr_count($content, 'data-editor-tab="'));
    }

    public function test_editor_uses_existing_save_and_upload_routes(): void
    {
        $invitation = $this->staticInvitation();

        $content = $this->actingAs($invitation->user)
            ->get(route('invitation.editor', $invitation))
            ->assertOk()
            ->getContent();

        foreach (array_keys(self::LEGACY_TABS) as $tabId) {
            $saveUrl = route('invitation.tab.save', [$invitation, $tabId]);
            $this->assertSame(1, substr_count($content, 'data-save-url="'.$saveUrl.'"'), 'save url '.$tabId);
        }

        $this->assertSame(
            count(self::LEGACY_TABS),
            substr_count($content, 'data-upload-url="'.route('invitation.media.upload', $invitation).'"')
        );
    }

    public function test_editor_page_still_contains_all_legacy_upload_inputs(): void
    {
        $invitation = $this->staticInvitation();

        $content = $this->actingAs($invitation->user)
            ->get(route('invitation.editor', $invitation))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($content, 'data-upload-kind="audio"'));
        $this->assertGreaterThan(0, substr_count($content, 'data-upload-kind="image"'));
        $this->assertStringContainsString('data-upload-target="music-path"', $content);
        $this->assertStringContainsString('data-upload-target="couple-0-photo"', $content);
        $this->assertStringContainsString('data-upload-target="couple-1-photo"', $content);
    }

    public function test_other_user_cannot_read_guided_manifest(): void
    {
        $invitation = $this->staticInvitation();
        $other = User::factory()->create();

        $this->actingAs($other)
            ->get(route('invitation.editor', $invitation))
            ->assertForbidden();
    }

    private function task(array $manifest, string $id): array
    {
        foreach ($manifest['tasks'] as $task) {
            if ($task['id'] === $id) {
                return $task;
            }
        }

        $this->fail('Task '.$id.' is missing from the manifest.');

        return [];
    }

    public function test_guided_builder_manifest_exposes_six_steps_for_static_template(): void
    {
        $manifest = GuidedBuilderManifest::for($this->staticInvitation());

        $this->assertSame(GuidedBuilderManifest::VARIANT_STATIC, $manifest['variant']);
        $this->assertSame(
            ['step-1', 'step-2', 'step-3', 'step-4', 'step-5', 'step-6'],
            array_column($manifest['steps'], 'id')
        );
        $this->assertSame([
            'Desain & Tampilan',
            'Informasi Pasangan',
            'Detail Acara',
            'Cerita & Galeri',
            'Fitur Undangan',
            'Periksa & Publikasikan',
        ], array_column($manifest['steps'], 'title'));
        $this->assertSame(self::STATIC_TASK_IDS, array_column($manifest['tasks'], 'id'));

        // Only the two publishing-blocking tasks are required (audit §11.3).
        $this->assertSame(GuidedBuilderManifest::TASK_REQUIRED, $this->task($manifest, '2.1')['status']);
        $this->assertSame(GuidedBuilderManifest::TASK_REQUIRED, $this->task($manifest, '3.1')['status']);
        $this->assertSame('susunan-acara', $this->task($manifest, '3.1')['tab']);
        $this->assertArrayNotHasKey('6.3', array_column($manifest['tasks'], 'status', 'id'));
    }

    public function test_guided_builder_manifest_exposes_three_steps_for_dynamic_template(): void
    {
        $manifest = GuidedBuilderManifest::for($this->dynamicInvitation());

        $this->assertSame(GuidedBuilderManifest::VARIANT_DYNAMIC, $manifest['variant']);
        $this->assertSame(['step-b1', 'step-b2', 'step-b3'], array_column($manifest['steps'], 'id'));
        $this->assertSame(
            ['Desain & Tampilan', 'Konten Undangan', 'Periksa & Publikasikan'],
            array_column($manifest['steps'], 'title')
        );
        $this->assertSame(['B.1', 'B.2', 'B.3'], array_column($manifest['tasks'], 'id'));
        $this->assertSame([], $manifest['steps'][0]['tasks']);
        $this->assertSame(['B.1', 'B.2'], $manifest['steps'][1]['tasks']);
        $this->assertSame(['B.3'], $manifest['steps'][2]['tasks']);
        $this->assertNull($this->task($manifest, 'B.3')['tab']);
    }

    public function test_dynamic_editor_renders_the_guided_stage_sidebar(): void
    {
        $invitation = $this->dynamicInvitation();

        $content = $this->actingAs($invitation->user)
            ->get(route('invitation.editor', $invitation))
            ->assertOk()
            ->assertSee('id="guidedBuilder"', false)
            ->assertSee('Komponen template')
            ->assertSee('name="custom_fields[bride_name]"', false)
            ->getContent();

        $this->assertSame(1, substr_count($content, 'data-editor-tab="0"'));
        $this->assertSame(3, substr_count($content, 'class="guided-stage"'));
        $this->assertStringContainsString('data-guide-stage="step-b1"', $content);
        $this->assertStringContainsString('data-guide-stage="step-b3"', $content);
        $this->assertStringContainsString('Tema mengikuti template yang dipilih.', $content);
    }

    public function test_guided_builder_manifest_maps_every_legacy_tab_exactly_once(): void
    {
        $manifest = GuidedBuilderManifest::for($this->staticInvitation());

        $this->assertCount(18, $manifest['tabs']);
        $this->assertEqualsCanonicalizing(
            [...array_keys(self::LEGACY_TABS), 'custom-fields', 'daftar-rekening'],
            array_keys($manifest['tabs'])
        );
        $this->assertSame(['daftar-rekening'], $manifest['backendOnlyTabs']);
        $this->assertSame('step-b2', $manifest['tabs']['custom-fields']);
        $this->assertSame('step-5', $manifest['tabs']['daftar-rekening']);

        $stepIds = array_column($manifest['steps'], 'id');
        foreach (array_keys(self::LEGACY_TABS) as $tabId) {
            $this->assertContains($manifest['tabs'][$tabId], $stepIds, 'stage of '.$tabId);
        }
    }

    public function test_guided_builder_manifest_tasks_reference_known_steps_and_tabs(): void
    {
        foreach ([$this->staticInvitation(), $this->dynamicInvitation()] as $invitation) {
            $manifest = GuidedBuilderManifest::for($invitation);
            $stepIds = array_column($manifest['steps'], 'id');
            $taskIds = array_column($manifest['tasks'], 'id');

            $this->assertSame(array_values(array_unique($taskIds)), $taskIds);

            foreach ($manifest['steps'] as $step) {
                foreach ($step['tasks'] as $taskId) {
                    $this->assertContains($taskId, $taskIds, 'step task reference '.$taskId);
                }
            }

            foreach ($manifest['tasks'] as $task) {
                // Phase 3.3 adds the static instruction text (`message`); Phase 3.4 adds the
                // server-evaluated `completed` flag. No rule/progress value lives on the task.
                $this->assertSame(['id', 'step', 'tab', 'label', 'status', 'message', 'completed'], array_keys($task));
                $this->assertIsBool($task['completed']);
                $this->assertContains($task['step'], $stepIds, 'step of task '.$task['id']);
                $this->assertContains($task['status'], [
                    GuidedBuilderManifest::TASK_REQUIRED,
                    GuidedBuilderManifest::TASK_RECOMMENDED,
                    GuidedBuilderManifest::TASK_OPTIONAL,
                ], 'status of task '.$task['id']);
                if ($task['tab'] !== null) {
                    $this->assertArrayHasKey($task['tab'], $manifest['tabs'], 'tab of task '.$task['id']);
                    $this->assertNotContains($task['tab'], $manifest['backendOnlyTabs']);
                }
            }
        }
    }

    public function test_guided_builder_manifest_exposes_only_layout_data(): void
    {
        $manifest = GuidedBuilderManifest::for($this->staticInvitation());

        // Phase 3.4 adds the server-evaluated `progress` summary and `contentReady`.
        $this->assertSame(
            ['variant', 'steps', 'tasks', 'tabs', 'backendOnlyTabs', 'progress', 'contentReady'],
            array_keys($manifest)
        );
        $this->assertSame(
            ['required', 'requiredCompleted', 'recommended', 'recommendedCompleted', 'completed', 'total', 'percent'],
            array_keys($manifest['progress'])
        );
        $this->assertIsBool($manifest['contentReady']);

        // Still no guest data, credentials or token in the payload.
        $encoded = (string) json_encode($manifest);
        foreach (['user_id', '_token', 'password', 'guest_name', 'couple', 'parents', 'account_number'] as $needle) {
            $this->assertStringNotContainsString($needle, $encoded, 'manifest must not expose '.$needle);
        }
    }

    // ---------------------------------------------------------------------
    // Phase 3.3 — tutorial engine (static contract assertions)
    //
    // The engine is plain browser JavaScript and this project ships no JS/DOM
    // test runner, so these tests assert the delivered contract (script
    // inclusion, embedded manifest, event dispatch, forbidden APIs). The pure
    // validation helpers are exercised separately by a Node harness; browser
    // interaction still needs manual QA (recorded in docs).
    // ---------------------------------------------------------------------

    private function scriptPath(): string
    {
        return public_path('js/invitation-guide.js');
    }

    private function renderedEditor(Invitation $invitation): string
    {
        return (string) $this->actingAs($invitation->user)
            ->get(route('invitation.editor', $invitation))
            ->assertOk()
            ->getContent();
    }

    public function test_guided_builder_script_is_included_once_and_deferred(): void
    {
        $content = $this->renderedEditor($this->staticInvitation());

        $this->assertSame(1, substr_count($content, 'js/invitation-guide.js'));
        $this->assertMatchesRegularExpression(
            '/<script src="[^"]*js\/invitation-guide\.js" defer><\/script>/',
            $content
        );

        // The engine loads after the inline editor script that wires save/tab handlers.
        $this->assertGreaterThan(
            strpos($content, 'async function saveForm(form)'),
            strpos($content, 'js/invitation-guide.js')
        );
    }

    public function test_guided_builder_root_exposes_invitation_id_and_parseable_manifest(): void
    {
        foreach ([$this->staticInvitation(), $this->dynamicInvitation()] as $invitation) {
            $content = $this->renderedEditor($invitation);
            $manifest = GuidedBuilderManifest::for($invitation);

            $this->assertStringContainsString('data-guide-invitation-id="'.$invitation->id.'"', $content);
            $this->assertSame(1, preg_match(
                '/id="guidedBuilder"[^>]*data-guide-manifest="([^"]+)"/',
                $content,
                $matches
            ));

            // The manifest sits in an HTML attribute; the browser decodes entities on
            // getAttribute(), so the test decodes them before parsing too.
            $decoded = json_decode(html_entity_decode($matches[1], ENT_QUOTES), true);

            $this->assertIsArray($decoded, 'embedded manifest must be valid JSON');
            $this->assertSame($manifest['variant'], $decoded['variant']);
            $this->assertSame(array_column($manifest['tasks'], 'id'), array_column($decoded['tasks'], 'id'));
            $this->assertSame(array_column($manifest['steps'], 'id'), array_column($decoded['steps'], 'id'));
            $this->assertSame($manifest['tabs'], $decoded['tabs']);
        }
    }

    public function test_guided_builder_dynamic_manifest_keeps_null_tab_task(): void
    {
        $content = $this->renderedEditor($this->dynamicInvitation());

        preg_match('/data-guide-manifest="([^"]+)"/', $content, $matches);
        $decoded = json_decode(html_entity_decode($matches[1], ENT_QUOTES), true);
        $tasks = collect($decoded['tasks'])->keyBy('id');

        $this->assertNull($tasks['B.3']['tab']);
        $this->assertSame('custom-fields', $tasks['B.1']['tab']);
    }

    public function test_guided_builder_controls_are_rendered_once_and_never_disable_tabs(): void
    {
        foreach ([$this->staticInvitation(), $this->dynamicInvitation()] as $invitation) {
            $content = $this->renderedEditor($invitation);

            $this->assertSame(1, substr_count($content, 'data-guide-controls'));
            $this->assertSame(1, substr_count($content, 'data-guide-launch '));
            $this->assertSame(1, substr_count($content, 'data-guide-launch-label'));
            $this->assertSame(1, substr_count($content, 'data-guide-mode '));
            $this->assertStringContainsString('data-guide-launch-label', $content);

            // Canonical tab buttons stay present: 16 for Varian A, 1 for Varian B.
            $expectedTabs = $invitation->template_version_id === null ? 16 : 1;
            $this->assertSame($expectedTabs, substr_count($content, 'data-editor-tab="'));
        }
    }

    public function test_guided_builder_saved_event_is_dispatched_once_after_confirmed_save(): void
    {
        $script = file_get_contents(resource_path('views/mockup/user/editor.blade.php'));

        $this->assertSame(1, substr_count($script, "new CustomEvent('editor:saved'"));

        // The dispatch sits inside saveForm(), after the response.ok guard and the
        // existing success handling (reloadPreview), before the successful return.
        $saveStart = strpos($script, 'async function saveForm(form)');
        $okGuard = strpos($script, 'if (!response.ok) throw', $saveStart);
        $dispatch = strpos($script, "new CustomEvent('editor:saved'");
        $previewReload = strpos($script, 'reloadPreview();', $saveStart);
        $returnTrue = strpos($script, 'return true;', $dispatch);

        $this->assertNotFalse($dispatch, 'editor:saved dispatch must exist');
        $this->assertLessThan($dispatch, $okGuard, 'dispatch must follow the response.ok guard');
        $this->assertLessThan($dispatch, $previewReload, 'dispatch must follow existing success handling');
        $this->assertGreaterThan($dispatch, $returnTrue, 'dispatch must precede the success return');

        // Payload: routing metadata only (no form values, no guest data).
        $this->assertStringContainsString(
            'detail: { tab: form.dataset.tab, revision: savedRevision, saved: true }',
            $script
        );

        // Existing request/response contract untouched.
        $this->assertStringContainsString('const result = await response.json();', $script);
        $this->assertStringContainsString("headers: { Accept: 'application/json'", $script);
        $this->assertStringContainsString("method: 'PUT'", $script);
        $this->assertStringContainsString('body: JSON.stringify(formDataToObject(form))', $script);
    }

    /** Strip block and line comments so prose never trips a code assertion. */
    private function scriptCode(string $js): string
    {
        $js = preg_replace('~/\*.*?\*/~s', '', $js);
        $js = preg_replace('~^[ \t]*//.*$~m', '', (string) $js);

        return (string) $js;
    }

    public function test_guided_builder_engine_avoids_forbidden_apis_and_stores_only_ui_state(): void
    {
        $js = file_get_contents($this->scriptPath());

        $this->assertNotFalse($js, 'public/js/invitation-guide.js must exist');
        $this->assertStringContainsString("var STORAGE_PREFIX = 'elea.guide.';", $js);
        $this->assertStringContainsString('var STORAGE_VERSION = 1;', $js);

        $code = $this->scriptCode($js);

        foreach (['innerHTML', 'outerHTML', 'MutationObserver', 'XMLHttpRequest', 'eval(', 'new Function'] as $needle) {
            $this->assertStringNotContainsString($needle, $code, 'engine must not use '.$needle);
        }
        $this->assertStringNotContainsString('fetch(', $code, 'engine must not issue requests');

        // Phase 3.4: completion and progress come from the server manifest only — the
        // engine may render them, but must never derive them locally.
        $this->assertStringNotContainsString('completedFlow', $code, 'engine must not track completion in localStorage');
        // No assignment to a completion flag; the only reference is the read-only mapping.
        $this->assertSame(0, preg_match('/task\.completed\s*=(?!=)/', $code), 'engine must not assign completion');
        $this->assertStringContainsString('completed: task.completed === true', $code);

        // The single write goes to the validated per-invitation UI-state key.
        preg_match_all('/setItem\(([^,]+),/', $code, $writes);
        $this->assertSame(['storageKeyFor(invitationId)'], $writes[1]);
    }

    public function test_guided_builder_engine_implements_the_audit_actions_and_safe_boot(): void
    {
        $js = file_get_contents($this->scriptPath());

        foreach ([
            'function start(', 'function goTo(', 'function next(', 'function prev(',
            'function skip(', 'function finish(', 'function onSaved(', 'function render(',
        ] as $action) {
            $this->assertStringContainsString($action, $js, 'missing action '.$action);
        }

        // Safe exit when the Guided Builder root is absent.
        $this->assertMatchesRegularExpression(
            "/var root = document\.getElementById\('guidedBuilder'\);\s*if \(!root\) return;/",
            $js
        );

        // No second navigation mechanism: the canonical tab button is only clicked.
        $this->assertStringContainsString("if (!button.classList.contains('active')) button.click();", $js);
        $this->assertStringNotContainsString("classList.add('active')", $js);

        // Skipping and exiting are distinct from completion.
        $this->assertStringContainsString("var MODE_FREE = 'free';", $js);
        $this->assertStringContainsString("document.addEventListener('editor:saved'", $js);
    }
}
