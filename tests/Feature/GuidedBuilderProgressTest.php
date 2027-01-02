<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\MusicTrack;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Package;
use App\Models\Template;
use App\Models\TemplateVersion;
use App\Models\User;
use App\Models\UserPackageSubscription;
use App\Support\GuidedBuilderManifest;
use App\Support\GuidedBuilderProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Phase 3.4 ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â server-authoritative Guided Builder progress evaluator.
 *
 * Covers the audit Ãƒâ€šÃ‚Â§14 task matrix, the progress formula, contentReady, the
 * manifest contract additions and the JavaScript contract (static assertions:
 * this project ships no browser automation).
 */
class GuidedBuilderProgressTest extends TestCase
{
    use RefreshDatabase;

    private function invitation(array $attributes = []): Invitation
    {
        $user = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);

        return Invitation::factory()->create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
        ], $attributes));
    }

    private function dynamicInvitation(array $components): Invitation
    {
        $user = User::factory()->create();
        $template = Template::factory()->create(['source_type' => 'dynamic', 'registry_key' => null]);
        $version = TemplateVersion::create([
            'template_id' => $template->id,
            'version' => 1,
            'source_path' => 'templates/dynamic/generated/progress.blade.php',
            'components' => $components,
        ]);

        return Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'template_version_id' => $version->id,
        ]);
    }

    /** Reload the invitation the same way the editor controller eager-loads it. */
    private function fresh(Invitation $invitation): Invitation
    {
        return Invitation::query()
            ->with(['contents', 'events', 'stories', 'galleries', 'music', 'giftAccounts', 'templateVersion', 'template'])
            ->findOrFail($invitation->id);
    }

    private function manifest(Invitation $invitation): array
    {
        return GuidedBuilderManifest::for($this->fresh($invitation));
    }

    private function done(array $manifest, string $taskId): bool
    {
        foreach ($manifest['tasks'] as $task) {
            if ($task['id'] === $taskId) {
                return $task['completed'];
            }
        }

        $this->fail('Unknown task id '.$taskId);
    }

    private function makeComponent(array $overrides = []): array
    {
        return array_merge([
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
        ], $overrides);
    }

    private function completeCouple(Invitation $invitation): void
    {
        $invitation->contents()->create([
            'tab' => 'profil-pasangan-pengundang',
            'data' => ['couple' => [
                ['name' => 'Rani Puspita', 'nickname' => 'Rani'],
                ['name' => 'Dimas Prakoso', 'nickname' => 'Dimas'],
            ]],
        ]);
    }

    private function completeEvent(Invitation $invitation): void
    {
        $invitation->events()->create([
            'type' => 'Akad',
            'name' => 'Akad nikah',
            'starts_at' => now()->addMonth(),
            'venue_name' => 'Gedung Melati',
        ]);
    }

    // ---- required tasks + contentReady -------------------------------------

    public function test_required_tasks_are_evaluated_from_stored_data(): void
    {
        $invitation = $this->invitation();

        $manifest = $this->manifest($invitation);
        $this->assertFalse($this->done($manifest, '2.1'));
        $this->assertFalse($this->done($manifest, '3.1'));
        $this->assertFalse($manifest['contentReady']);
        $this->assertSame(2, $manifest['progress']['required']);

        $this->completeCouple($invitation);
        $this->completeEvent($invitation);

        $manifest = $this->manifest($invitation);
        $this->assertTrue($this->done($manifest, '2.1'));
        $this->assertTrue($this->done($manifest, '3.1'));
        $this->assertTrue($manifest['contentReady']);
        $this->assertSame(2, $manifest['progress']['requiredCompleted']);
    }

    public function test_content_ready_is_false_when_a_required_task_is_incomplete(): void
    {
        $invitation = $this->invitation();
        $this->completeCouple($invitation);

        $manifest = $this->manifest($invitation);

        $this->assertTrue($this->done($manifest, '2.1'));
        $this->assertFalse($this->done($manifest, '3.1'));
        $this->assertFalse($manifest['contentReady']);
    }

    public function test_couple_requires_exactly_two_complete_records(): void
    {
        $invitation = $this->invitation();
        $invitation->contents()->create([
            'tab' => 'profil-pasangan-pengundang',
            'data' => ['couple' => [
                ['name' => 'Rani', 'nickname' => 'Rani'],
                ['name' => 'Dimas', 'nickname' => '   '],
            ]],
        ]);
        $this->assertFalse($this->done($this->manifest($invitation), '2.1'));

        $invitation->contents()->where('tab', 'profil-pasangan-pengundang')->update([
            'data' => ['couple' => [['name' => 'Rani', 'nickname' => 'Rani']]],
        ]);
        $this->assertFalse($this->done($this->manifest($invitation), '2.1'));
    }

    public function test_event_requires_a_date_and_a_venue_or_address(): void
    {
        $invitation = $this->invitation();
        $invitation->events()->create(['type' => 'Akad', 'name' => 'Akad nikah']);
        $this->assertFalse($this->done($this->manifest($invitation), '3.1'));

        $invitation->events()->create([
            'type' => 'Resepsi',
            'name' => 'Resepsi',
            'starts_at' => now()->addMonth(),
            'address' => 'Jl. Melati 12',
        ]);
        $this->assertTrue($this->done($this->manifest($invitation), '3.1'));
    }

    // ---- placeholders -------------------------------------------------------

    public function test_placeholder_guest_name_does_not_complete_basic_information(): void
    {
        $invitation = $this->invitation([
            'title' => 'Pernikahan Rani & Dimas',
            'event_type' => 'Wedding',
            'guest_name' => GuidedBuilderProgress::PLACEHOLDER_GUEST_NAME,
        ]);
        $this->assertFalse($this->done($this->manifest($invitation), '2.5'));

        $invitation->forceFill(['guest_name' => 'Ibu Rani'])->save();
        $this->assertTrue($this->done($this->manifest($invitation), '2.5'));
    }

    // ---- media existence ----------------------------------------------------

    public function test_media_tasks_require_a_file_on_the_public_disk_owned_by_the_invitation(): void
    {
        Storage::fake('public');
        $invitation = $this->invitation();
        $path = 'invitations/'.$invitation->id.'/media/cover.jpg';

        $invitation->contents()->create(['tab' => 'foto-utama', 'data' => ['cover_image' => $path]]);
        $this->assertFalse($this->done($this->manifest($invitation), '2.4'));

        Storage::disk('public')->put($path, 'image-bytes');
        $this->assertTrue($this->done($this->manifest($invitation), '2.4'));

        // A path that belongs to another invitation is never accepted.
        $invitation->contents()->where('tab', 'foto-utama')->update([
            'data' => ['cover_image' => 'invitations/999999/media/cover.jpg'],
        ]);
        $this->assertFalse($this->done($this->manifest($invitation), '2.4'));
    }

    public function test_couple_photo_completes_only_when_the_file_exists(): void
    {
        Storage::fake('public');
        $invitation = $this->invitation();
        $photo = 'invitations/'.$invitation->id.'/media/bride.jpg';
        $invitation->contents()->create([
            'tab' => 'profil-pasangan-pengundang',
            'data' => ['couple' => [
                ['name' => 'Rani', 'nickname' => 'Rani', 'photo' => $photo],
                ['name' => 'Dimas', 'nickname' => 'Dimas'],
            ]],
        ]);

        $this->assertFalse($this->done($this->manifest($invitation), '2.3'));

        Storage::disk('public')->put($photo, 'image-bytes');
        $this->assertTrue($this->done($this->manifest($invitation), '2.3'));
    }

    public function test_story_photo_completes_only_when_the_file_exists(): void
    {
        Storage::fake('public');
        $invitation = $this->invitation();
        $photo = 'invitations/'.$invitation->id.'/media/story.jpg';
        $invitation->stories()->create(['title' => 'Awal bertemu', 'body' => 'Kami bertemu di kampus.', 'image_path' => $photo]);

        $this->assertTrue($this->done($this->manifest($invitation), '4.1'));
        $this->assertFalse($this->done($this->manifest($invitation), '4.2'));

        Storage::disk('public')->put($photo, 'image-bytes');
        $this->assertTrue($this->done($this->manifest($invitation), '4.2'));
    }

    // ---- music --------------------------------------------------------------

    public function test_music_task_requires_a_real_persisted_decision(): void
    {
        Storage::fake('public');
        $invitation = $this->invitation();

        // Never saved ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ not decided.
        $this->assertFalse($this->done($this->manifest($invitation), '5.1'));

        // `none` is a valid decision.
        $invitation->contents()->create(['tab' => 'musik', 'data' => ['music' => ['source_type' => 'none']]]);
        $this->assertTrue($this->done($this->manifest($invitation), '5.1'));

        // YouTube needs a real video URL.
        $invitation->contents()->where('tab', 'musik')->update(['data' => ['music' => [
            'source_type' => 'youtube', 'youtube_url' => 'https://example.test/watch?v=abc',
        ]]]);
        $this->assertFalse($this->done($this->manifest($invitation), '5.1'));

        $invitation->contents()->where('tab', 'musik')->update(['data' => ['music' => [
            'source_type' => 'youtube', 'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]]]);
        $this->assertTrue($this->done($this->manifest($invitation), '5.1'));

        // Upload: needs the persisted row AND the file.
        $path = 'invitations/'.$invitation->id.'/media/song.mp3';
        $invitation->contents()->where('tab', 'musik')->update(['data' => ['music' => [
            'source_type' => 'upload', 'path' => $path,
        ]]]);
        $this->assertFalse($this->done($this->manifest($invitation), '5.1'));

        $invitation->music()->create(['path' => $path, 'title' => 'Lagu', 'autoplay' => true]);
        $this->assertFalse($this->done($this->manifest($invitation), '5.1'));

        Storage::disk('public')->put($path, 'audio-bytes');
        $this->assertTrue($this->done($this->manifest($invitation), '5.1'));
    }

    public function test_library_music_requires_a_persisted_track_reference(): void
    {
        Storage::fake('public');
        $invitation = $this->invitation();
        $path = 'music/library/track.mp3';
        Storage::disk('public')->put($path, 'audio-bytes');

        $invitation->contents()->create(['tab' => 'musik', 'data' => ['music' => [
            'source_type' => 'library', 'path' => $path,
        ]]]);
        $invitation->music()->create(['path' => $path, 'title' => 'Track', 'autoplay' => false]);

        // No music_track_id ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ not a valid library selection.
        $this->assertFalse($this->done($this->manifest($invitation), '5.1'));

        $track = MusicTrack::factory()->create(['audio_path' => $path, 'is_active' => true]);
        $invitation->music()->update(['music_track_id' => $track->id]);
        $this->assertTrue($this->done($this->manifest($invitation), '5.1'));
    }

    // ---- gallery quota ------------------------------------------------------

    public function test_gallery_task_respects_quota_and_null_means_unlimited(): void
    {
        $invitation = $this->invitation();

        $this->assertFalse($this->done($this->manifest($invitation), '4.3'));

        $invitation->galleries()->create(['path' => 'invitations/'.$invitation->id.'/media/a.jpg']);
        $this->assertTrue($this->done($this->manifest($invitation), '4.3'));

        // Active subscription with quota 1 and two photos ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ over quota.
        $package = Package::query()->create([
            'name' => 'Essential',
            'slug' => 'essential',
            'price' => 39000,
            'invitation_quota' => 2,
            'guest_quota' => 10,
            'gallery_quota' => 1,
            'template_quota' => 1,
            'duration_days' => 30,
            'is_active' => true,
        ]);
        $subscription = UserPackageSubscription::query()->create([
            'user_id' => $invitation->user_id,
            'package_id' => $package->id,
            'started_at' => now()->subDay(),
            'expires_at' => now()->addDays(29),
            'status' => 'active',
        ]);

        $invitation->galleries()->create(['path' => 'invitations/'.$invitation->id.'/media/b.jpg']);
        $this->assertFalse($this->done($this->manifest($invitation), '4.3'));

        // Null quota = unlimited. The packages column is NOT NULL, so a null quota is
        // reachable through the order snapshot (or through no active subscription).
        $order = Order::factory()->create(['user_id' => $invitation->user_id]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'package_id' => $package->id,
            'name' => 'Essential',
            'unit_price' => 39000,
            'quantity' => 1,
            'product_type' => 'package',
            'product_snapshot' => ['gallery_quota' => null],
        ]);
        $subscription->forceFill(['order_id' => $order->id])->save();
        $this->assertTrue($this->done($this->manifest($invitation), '4.3'));

        // Inactive subscription no longer constrains the gallery (quota 1 would fail).
        $subscription->forceFill(['status' => 'cancelled'])->save();
        $subscription->forceFill(['order_id' => null])->save();
        $this->assertTrue($this->done($this->manifest($invitation), '4.3'));
    }

    // ---- slug, SEO, optional tasks -----------------------------------------

    public function test_slug_task_uses_the_canonical_pattern(): void
    {
        $invitation = $this->invitation(['slug' => 'valid-slug-1']);
        $this->assertTrue($this->done($this->manifest($invitation), '6.1'));

        $invitation->forceFill(['slug' => 'Invalid Slug'])->save();
        $this->assertFalse($this->done($this->manifest($invitation), '6.1'));

        $invitation->forceFill(['slug' => 'double--dash'])->save();
        $this->assertFalse($this->done($this->manifest($invitation), '6.1'));
    }

    public function test_seo_task_completes_with_a_title_or_description(): void
    {
        $invitation = $this->invitation();
        $this->assertFalse($this->done($this->manifest($invitation), '6.2'));

        $invitation->contents()->create(['tab' => 'seo-url', 'data' => ['seo_description' => 'Undangan pernikahan Rani & Dimas']]);
        $this->assertTrue($this->done($this->manifest($invitation), '6.2'));
    }

    public function test_optional_tasks_never_change_the_progress_percentage(): void
    {
        $invitation = $this->invitation();
        $before = $this->manifest($invitation)['progress'];

        // Optional tasks: quote (2.6), streaming (5.5), ucapan toggle (5.3).
        $invitation->contents()->create(['tab' => 'quote', 'data' => ['quote' => 'Cinta adalah sabar']]);
        $invitation->contents()->create(['tab' => 'streaming', 'data' => ['streaming_url' => 'https://stream.example.test/live']]);
        $invitation->contents()->create(['tab' => 'ucapan', 'data' => ['wishes_enabled' => true]]);

        $after = $this->manifest($invitation);
        $this->assertTrue($this->done($after, '2.6'));
        $this->assertTrue($this->done($after, '5.5'));
        $this->assertTrue($this->done($after, '5.3'));

        $this->assertSame($before['percent'], $after['progress']['percent']);
        $this->assertSame($before['total'], $after['progress']['total']);
        $this->assertSame($before['completed'], $after['progress']['completed']);
    }

    public function test_progress_percentage_follows_the_documented_formula(): void
    {
        $invitation = $this->invitation();
        $this->completeCouple($invitation);
        $this->completeEvent($invitation);

        $progress = $this->manifest($invitation)['progress'];

        // Required 2/2, recommended: only the factory slug (6.1) qualifies.
        $this->assertSame(2, $progress['required']);
        $this->assertSame(2, $progress['requiredCompleted']);
        $this->assertSame(9, $progress['recommended']);
        $this->assertSame(1, $progress['recommendedCompleted']);
        $this->assertSame(11, $progress['total']);
        $this->assertSame(3, $progress['completed']);
        $this->assertSame((int) round(3 / 11 * 100), $progress['percent']);
    }

    public function test_zero_denominator_yields_hundred_percent(): void
    {
        $summary = GuidedBuilderProgress::summarize([]);

        $this->assertSame(0, $summary['total']);
        $this->assertSame(100, $summary['percent']);
        $this->assertSame(0, $summary['completed']);
    }

    public function test_rsvp_and_wishes_need_a_saved_decision_not_a_default(): void
    {
        $invitation = $this->invitation();
        $manifest = $this->manifest($invitation);
        $this->assertFalse($this->done($manifest, '5.2'));
        $this->assertFalse($this->done($manifest, '5.3'));

        $invitation->contents()->create(['tab' => 'rsvp', 'data' => ['rsvp_enabled' => true, 'rsvp_maybe_enabled' => true]]);
        $invitation->contents()->create(['tab' => 'ucapan', 'data' => ['wishes_enabled' => false]]);

        $manifest = $this->manifest($invitation);
        $this->assertTrue($this->done($manifest, '5.2'));
        $this->assertTrue($this->done($manifest, '5.3'));
    }

    public function test_gift_task_accepts_a_disabled_decision_or_complete_accounts(): void
    {
        $invitation = $this->invitation();
        $this->assertFalse($this->done($this->manifest($invitation), '5.4'));

        $invitation->contents()->create(['tab' => 'amplop-digital', 'data' => ['gift_enabled' => false]]);
        $this->assertTrue($this->done($this->manifest($invitation), '5.4'));

        $invitation->contents()->where('tab', 'amplop-digital')->update(['data' => ['gift_enabled' => true]]);
        $this->assertFalse($this->done($this->manifest($invitation), '5.4'));

        $invitation->giftAccounts()->create([
            'type' => 'bank', 'provider_name' => 'BCA', 'account_number' => '1234567890', 'account_name' => 'Rani Puspita',
        ]);
        $this->assertTrue($this->done($this->manifest($invitation), '5.4'));

        $invitation->giftAccounts()->create([
            'type' => 'qris', 'provider_name' => 'QRIS', 'account_number' => '', 'account_name' => 'Rani',
        ]);
        $this->assertFalse($this->done($this->manifest($invitation), '5.4'));
    }

    public function test_streaming_blank_means_not_configured_not_complete(): void
    {
        $invitation = $this->invitation();
        $invitation->contents()->create(['tab' => 'streaming', 'data' => ['streaming_url' => '']]);
        $this->assertFalse($this->done($this->manifest($invitation), '5.5'));

        $invitation->contents()->where('tab', 'streaming')->update(['data' => ['streaming_url' => 'http://stream.example.test/live']]);
        $this->assertFalse($this->done($this->manifest($invitation), '5.5'));

        $invitation->contents()->where('tab', 'streaming')->update(['data' => ['streaming_url' => 'https://stream.example.test/live']]);
        $this->assertTrue($this->done($this->manifest($invitation), '5.5'));
    }

    public function test_theme_task_requires_a_value_that_differs_from_the_template_default(): void
    {
        $invitation = $this->invitation();

        // Fresh invitation: stored theme equals the defaults.
        $invitation->contents()->create(['tab' => 'pengaturan-tampilan', 'data' => [
            'theme' => ['primary' => '#9d8663', 'font_heading' => 'Cormorant Garamond'],
        ]]);
        $manifest = $this->manifest($invitation);
        $this->assertFalse($this->done($manifest, '1.1'));
        $this->assertFalse($this->done($manifest, '1.2'));

        $invitation->contents()->where('tab', 'pengaturan-tampilan')->update(['data' => [
            'theme' => ['primary' => '#6f6658', 'sections' => ['quote' => false], 'section_order' => ['events', 'quote', 'streaming', 'stories', 'gallery', 'music']],
        ]]);
        $manifest = $this->manifest($invitation);
        $this->assertTrue($this->done($manifest, '1.1'));
        $this->assertTrue($this->done($manifest, '1.2'));
    }

    public function test_text_and_location_tasks_follow_the_audit_conditions(): void
    {
        $invitation = $this->invitation();

        // 3.3 needs both opening and closing narrative (label is combined).
        $invitation->contents()->create(['tab' => 'detail-acara', 'data' => ['message_opening' => 'Selamat datang']]);
        $this->assertFalse($this->done($this->manifest($invitation), '3.3'));
        $invitation->contents()->where('tab', 'detail-acara')->update(['data' => [
            'message_opening' => 'Selamat datang', 'message_closing' => 'Terima kasih',
        ]]);
        $this->assertTrue($this->done($this->manifest($invitation), '3.3'));

        // 3.2 map link must be HTTPS.
        $invitation->contents()->create(['tab' => 'lokasi', 'data' => ['maps_url' => 'http://maps.example.test/x']]);
        $this->assertFalse($this->done($this->manifest($invitation), '3.2'));
        $invitation->contents()->where('tab', 'lokasi')->update(['data' => ['maps_url' => 'https://maps.example.test/x']]);
        $this->assertTrue($this->done($this->manifest($invitation), '3.2'));

        // 3.4 compact location fallback.
        $this->assertFalse($this->done($this->manifest($invitation), '3.4'));
        $invitation->contents()->where('tab', 'lokasi')->update(['data' => ['location_name' => 'Gedung Melati']]);
        $this->assertTrue($this->done($this->manifest($invitation), '3.4'));
    }

    // ---- dynamic variant (B.1 / B.2) ---------------------------------------

    public function test_dynamic_required_task_mirrors_publish_validation(): void
    {
        $invitation = $this->dynamicInvitation([
            $this->makeComponent(),
            $this->makeComponent(['key' => 'venue_name', 'label' => 'Nama venue', 'required' => false]),
        ]);

        $manifest = $this->manifest($invitation);
        $this->assertFalse($this->done($manifest, 'B.1'));
        $this->assertFalse($manifest['contentReady']);
        $this->assertSame(1, $manifest['progress']['required']);
        $this->assertSame(2, $manifest['progress']['total']);

        $invitation->contents()->create(['tab' => 'custom-fields', 'data' => ['custom_fields' => ['bride_name' => 'Rani']]]);

        $manifest = $this->manifest($invitation);
        $this->assertTrue($this->done($manifest, 'B.1'));
        $this->assertTrue($manifest['contentReady']);
        $this->assertFalse($this->done($manifest, 'B.2'));
    }

    public function test_component_default_is_used_when_no_value_was_saved(): void
    {
        $invitation = $this->dynamicInvitation([
            $this->makeComponent(['default' => 'Nama mempelai']),
        ]);

        // No custom-fields row at all ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢ saved ?? default = default (mirrors publish).
        $this->assertTrue($this->done($this->manifest($invitation), 'B.1'));

        // An explicitly emptied saved value wins over the default and is blank.
        $invitation->contents()->create(['tab' => 'custom-fields', 'data' => ['custom_fields' => ['bride_name' => '   ']]]);
        $this->assertFalse($this->done($this->manifest($invitation), 'B.1'));
    }

    public function test_inactive_and_optional_components_are_excluded_from_the_required_task(): void
    {
        $invitation = $this->dynamicInvitation([
            $this->makeComponent(['key' => 'bride_name', 'default' => 'Rani']),
            $this->makeComponent(['key' => 'hidden_field', 'active' => false, 'required' => true]),
            $this->makeComponent(['key' => 'optional_note', 'required' => false, 'default' => '']),
        ]);

        $manifest = $this->manifest($invitation);
        $this->assertTrue($this->done($manifest, 'B.1'));
        $this->assertFalse($this->done($manifest, 'B.2'));

        $invitation->contents()->create(['tab' => 'custom-fields', 'data' => ['custom_fields' => ['optional_note' => 'Catatan']]]);
        $this->assertTrue($this->done($this->manifest($invitation), 'B.2'));
    }

    // ---- manifest hygiene / HTTP render ------------------------------------

    public function test_manifest_never_exposes_guest_data_or_credentials(): void
    {
        $invitation = $this->invitation();
        $guest = $invitation->guests()->create([
            'name' => 'Tamu Rahasia Sekali',
            'whatsapp' => '+62 812 9999 8888',
            'email' => 'rahasia@example.test',
        ]);
        $this->completeCouple($invitation);

        $encoded = (string) json_encode($this->manifest($invitation));

        $this->assertStringNotContainsString('Tamu Rahasia Sekali', $encoded);
        $this->assertStringNotContainsString('+62 812 9999 8888', $encoded);
        $this->assertStringNotContainsString('rahasia@example.test', $encoded);
        $this->assertStringNotContainsString((string) $guest->token, $encoded);
        $this->assertStringNotContainsString('Rani Puspita', $encoded);
        $this->assertStringNotContainsString('Dimas Prakoso', $encoded);
    }

    public function test_editor_page_embeds_progress_and_task_completion_state(): void
    {
        $invitation = $this->invitation();
        $this->completeCouple($invitation);
        $this->completeEvent($invitation);
        $expected = GuidedBuilderManifest::for($this->fresh($invitation));

        $content = (string) $this->actingAs($invitation->user)
            ->get(route('invitation.editor', $invitation))
            ->assertOk()
            ->assertSee('data-guide-progress', false)
            ->assertSee('data-guide-readiness', false)
            ->getContent();

        $this->assertSame(1, preg_match('/id="guidedBuilder"[^>]*data-guide-manifest="([^"]+)"/', $content, $matches));
        $embedded = json_decode(html_entity_decode($matches[1], ENT_QUOTES), true);

        $this->assertSame($expected['progress'], $embedded['progress']);
        $this->assertSame($expected['contentReady'], $embedded['contentReady']);
        $this->assertTrue($embedded['contentReady']);
        $this->assertStringContainsString($expected['progress']['percent'].'%', $content);
    }

    public function test_editor_saved_refreshes_status_text_only(): void
    {
        $code = $this->engineCode();
        $start = (int) strpos($code, 'function onSaved(detail)');
        $end = (int) strpos($code, 'function mayDismissFrom', $start);
        $onSaved = substr($code, $start, $end - $start);

        // B1: onSaved now applies server-evaluated progress from the save response.
        $this->assertStringContainsString('popoverStatus =', $onSaved);
        $this->assertStringContainsString('detail.progress', $onSaved);
        $this->assertStringContainsString('guide.progress', $onSaved);
        $this->assertStringContainsString('renderProgress()', $onSaved);
        // Sequence guard prevents stale responses from overwriting newer progress.
        $this->assertStringContainsString('lastAppliedSequence', $onSaved);
        $this->assertStringContainsString('detail.sequence', $onSaved);
        // Status message no longer claims a reload is required.
        $this->assertStringNotContainsString('dimuat ulang', $onSaved);
        // Phase 4.1: onSaved applies server-provided taskCompletion to guide.tasks.
        // The assignment must come from detail.taskCompletion, never from local calculation.
        $this->assertStringContainsString('detail.taskCompletion', $onSaved);
        $this->assertStringContainsString('task.completed = detail.taskCompletion[taskId] === true', $onSaved);
        // No local completion calculation: no bare true/false assignment.
        $this->assertSame(0, preg_match('/task\\.completed\\s*=\s*(true|false)/', $onSaved), 'onSaved must not assign literal completion');
        $this->assertStringNotContainsString('completedFlow', $onSaved);
    }

    // ---- B1: saveTab response carries progress data -------------------------

    public function test_save_tab_response_includes_progress_data(): void
    {
        $invitation = $this->invitation();

        $response = $this->actingAs($invitation->user)
            ->put(route('invitation.tab.save', [$invitation, 'profil-pasangan-pengundang']), [
                'couple' => [
                    ['name' => 'Rani Puspita', 'nickname' => 'Rani'],
                    ['name' => 'Dimas Prakoso', 'nickname' => 'Dimas'],
                ],
            ])
            ->assertOk()
            ->assertJson(['saved' => true, 'status' => 'Tersimpan']);

        $decoded = json_decode($response->getContent(), true);

        $this->assertArrayHasKey('progress', $decoded, 'save response must include progress');
        $this->assertArrayHasKey('contentReady', $decoded, 'save response must include contentReady');
        $this->assertIsArray($decoded['progress']);
        $this->assertIsBool($decoded['contentReady']);
        $this->assertArrayHasKey('percent', $decoded['progress']);
        $this->assertArrayHasKey('required', $decoded['progress']);
        $this->assertArrayHasKey('requiredCompleted', $decoded['progress']);
        $this->assertArrayHasKey('total', $decoded['progress']);
    }

    public function test_save_tab_progress_reflects_saved_data(): void
    {
        $invitation = $this->invitation();

        // Before saving couple names: task 2.1 incomplete, contentReady false.
        $before = $this->actingAs($invitation->user)
            ->put(route('invitation.tab.save', [$invitation, 'profil-pasangan-pengundang']), [
                'couple' => [
                    ['name' => 'Rani Puspita', 'nickname' => 'Rani'],
                    ['name' => 'Dimas Prakoso', 'nickname' => 'Dimas'],
                ],
            ])
            ->assertOk();

        $beforeDecoded = json_decode($before->getContent(), true);
        $this->assertFalse($beforeDecoded['contentReady']);
        $this->assertSame(2, $beforeDecoded['progress']['required']);
        $this->assertSame(1, $beforeDecoded['progress']['requiredCompleted']); // 2.1 complete

        // Save event: task 3.1 complete, contentReady true.
        $after = $this->actingAs($invitation->user)
            ->put(route('invitation.tab.save', [$invitation, 'susunan-acara']), [
                'events' => [
                    [
                        'type' => 'Akad',
                        'name' => 'Akad nikah',
                        'starts_at' => now()->addMonth()->format('Y-m-d\TH:i'),
                        'venue_name' => 'Gedung Melati',
                    ],
                ],
            ])
            ->assertOk();

        $afterDecoded = json_decode($after->getContent(), true);
        $this->assertTrue($afterDecoded['contentReady']);
        $this->assertSame(2, $afterDecoded['progress']['requiredCompleted']);
    }

    public function test_save_tab_failed_validation_returns_no_progress(): void
    {
        $invitation = $this->invitation();

        // Invalid slug should fail validation.
        $response = $this->actingAs($invitation->user)
            ->putJson(route('invitation.tab.save', [$invitation, 'seo-url']), [
                'slug' => 'Invalid Slug',
            ])
            ->assertStatus(422);

        $decoded = json_decode($response->getContent(), true);
        $this->assertArrayNotHasKey('progress', $decoded);
        $this->assertArrayNotHasKey('contentReady', $decoded);
        $this->assertArrayHasKey('errors', $decoded);
    }

    public function test_save_tab_progress_for_dynamic_template(): void
    {
        $user = User::factory()->create();
        $template = Template::factory()->create(['source_type' => 'dynamic', 'registry_key' => null]);
        $version = TemplateVersion::create([
            'template_id' => $template->id,
            'version' => 1,
            'source_path' => 'templates/dynamic/generated/test.blade.php',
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
        $invitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'template_version_id' => $version->id,
        ]);

        $response = $this->actingAs($invitation->user)
            ->put(route('invitation.tab.save', [$invitation, 'custom-fields']), [
                'custom_fields' => ['bride_name' => 'Rani'],
            ])
            ->assertOk();

        $decoded = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('progress', $decoded);
        $this->assertArrayHasKey('contentReady', $decoded);
        // B.1 required task should be complete after saving required component.
        $this->assertTrue($decoded['contentReady']);
        $this->assertSame(1, $decoded['progress']['requiredCompleted']);
    }

    public function test_save_tab_response_includes_task_completion(): void
    {
        $invitation = $this->invitation();

        $response = $this->actingAs($invitation->user)
            ->put(route('invitation.tab.save', [$invitation, 'profil-pasangan-pengundang']), [
                'couple' => [
                    ['name' => 'Rani Puspita', 'nickname' => 'Rani'],
                    ['name' => 'Dimas Prakoso', 'nickname' => 'Dimas'],
                ],
            ])
            ->assertOk()
            ->assertJson(['saved' => true, 'status' => 'Tersimpan']);

        $decoded = json_decode($response->getContent(), true);

        $this->assertArrayHasKey('taskCompletion', $decoded, 'save response must include taskCompletion');
        $this->assertIsArray($decoded['taskCompletion']);

        $manifest = GuidedBuilderManifest::for($this->fresh($invitation));
        $manifestTaskIds = array_column($manifest['tasks'], 'id');
        $responseTaskIds = array_keys($decoded['taskCompletion']);
        $this->assertSame(count($manifestTaskIds), count($responseTaskIds));
        foreach ($manifestTaskIds as $taskId) {
            $this->assertArrayHasKey($taskId, $decoded['taskCompletion'], 'taskCompletion must include ' . $taskId);
            $this->assertIsBool($decoded['taskCompletion'][$taskId], 'taskCompletion[' . $taskId . '] must be boolean');
        }
    }

    public function test_save_tab_task_completion_reflects_saved_data(): void
    {
        $invitation = $this->invitation();

        $before = $this->actingAs($invitation->user)
            ->put(route('invitation.tab.save', [$invitation, 'profil-pasangan-pengundang']), [
                'couple' => [
                    ['name' => 'Rani Puspita', 'nickname' => 'Rani'],
                    ['name' => 'Dimas Prakoso', 'nickname' => 'Dimas'],
                ],
            ])
            ->assertOk();

        $beforeDecoded = json_decode($before->getContent(), true);
        $this->assertTrue($beforeDecoded['taskCompletion']['2.1'], '2.1 should be complete after couple names saved');
        $this->assertFalse($beforeDecoded['taskCompletion']['3.1'], '3.1 should be incomplete before event saved');

        $after = $this->actingAs($invitation->user)
            ->put(route('invitation.tab.save', [$invitation, 'susunan-acara']), [
                'events' => [
                    [
                        'type' => 'Akad',
                        'name' => 'Akad nikah',
                        'starts_at' => now()->addMonth()->format('Y-m-d\TH:i'),
                        'venue_name' => 'Gedung Melati',
                    ],
                ],
            ])
            ->assertOk();

        $afterDecoded = json_decode($after->getContent(), true);
        $this->assertTrue($afterDecoded['taskCompletion']['3.1'], '3.1 should be complete after event saved');
    }

    public function test_save_tab_incomplete_task_remains_incomplete(): void
    {
        $invitation = $this->invitation();

        $response = $this->actingAs($invitation->user)
            ->put(route('invitation.tab.save', [$invitation, 'seo-url']), [
                'slug' => 'undangan-rani-dimas',
            ])
            ->assertOk();

        $decoded = json_decode($response->getContent(), true);
        $this->assertFalse($decoded['taskCompletion']['2.1'], '2.1 should remain incomplete without couple names');
        $this->assertTrue($decoded['taskCompletion']['6.1'], '6.1 should be complete with valid slug');
    }

    public function test_save_tab_failed_validation_returns_no_task_completion(): void
    {
        $invitation = $this->invitation();

        $response = $this->actingAs($invitation->user)
            ->putJson(route('invitation.tab.save', [$invitation, 'seo-url']), [
                'slug' => 'Invalid Slug',
            ])
            ->assertStatus(422);

        $decoded = json_decode($response->getContent(), true);
        $this->assertArrayNotHasKey('taskCompletion', $decoded);
        $this->assertArrayHasKey('errors', $decoded);
    }

    public function test_save_tab_task_completion_for_dynamic_template(): void
    {
        $user = User::factory()->create();
        $template = Template::factory()->create(['source_type' => 'dynamic', 'registry_key' => null]);
        $version = TemplateVersion::create([
            'template_id' => $template->id,
            'version' => 1,
            'source_path' => 'templates/dynamic/generated/test.blade.php',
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
        $invitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'template_version_id' => $version->id,
        ]);

        // Initial state via manifest: B.1 incomplete (no saved data yet).
        $manifest = GuidedBuilderManifest::for($this->fresh($invitation));
        $this->assertFalse($this->done($manifest, 'B.1'), 'B.1 should be incomplete before saving');

        // Save valid required component: B.1 becomes complete.
        $response = $this->actingAs($invitation->user)
            ->put(route('invitation.tab.save', [$invitation, 'custom-fields']), [
                'custom_fields' => ['bride_name' => 'Rani'],
            ])
            ->assertOk();

        $decoded = json_decode($response->getContent(), true);
        $this->assertTrue($decoded['taskCompletion']['B.1'], 'B.1 should be complete after required component saved');
    }

    public function test_save_tab_optional_and_inactive_components_not_forced_complete(): void
    {
        $invitation = $this->invitation();

        $response = $this->actingAs($invitation->user)
            ->put(route('invitation.tab.save', [$invitation, 'quote']), [
                'quote' => 'Cinta adalah sabar.',
                'quote_author' => 'Anonim',
            ])
            ->assertOk();

        $decoded = json_decode($response->getContent(), true);
        $this->assertTrue($decoded['taskCompletion']['2.6'], '2.6 (optional quote) should be complete');
        $this->assertFalse($decoded['taskCompletion']['2.1'], '2.1 required should remain incomplete');
        $this->assertFalse($decoded['taskCompletion']['3.1'], '3.1 required should remain incomplete');
    }

    public function test_save_tab_progress_and_contentReady_unchanged(): void
    {
        $invitation = $this->invitation();

        $response = $this->actingAs($invitation->user)
            ->put(route('invitation.tab.save', [$invitation, 'profil-pasangan-pengundang']), [
                'couple' => [
                    ['name' => 'Rani Puspita', 'nickname' => 'Rani'],
                    ['name' => 'Dimas Prakoso', 'nickname' => 'Dimas'],
                ],
            ])
            ->assertOk();

        $decoded = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('progress', $decoded);
        $this->assertArrayHasKey('contentReady', $decoded);
        $this->assertIsArray($decoded['progress']);
        $this->assertIsBool($decoded['contentReady']);
        $this->assertArrayHasKey('percent', $decoded['progress']);
        $this->assertArrayHasKey('requiredCompleted', $decoded['progress']);
    }

    // ---- JavaScript contract (static assertions; no browser automation) -----

    private function engineCode(): string
    {
        $js = (string) file_get_contents(public_path('js/invitation-guide.js'));
        $js = preg_replace('~/\*.*?\*/~s', '', $js);

        return (string) preg_replace('~^[ \t]*//.*$~m', '', (string) $js);
    }

    public function test_engine_reads_server_completion_and_never_recomputes_it(): void
    {
        $code = $this->engineCode();

        // Completion comes from the manifest payload only.
        $this->assertStringContainsString('completed: task.completed === true', $code);
        $this->assertStringContainsString('function taskCompleted(taskId)', $code);
        // Phase 4.1: completion is assigned from server-provided detail.taskCompletion only.
        // No local calculation or literal completion assignment exists.
        $this->assertStringContainsString('task.completed = detail.taskCompletion[taskId] === true', $code);
        $this->assertSame(0, preg_match('/task\\.completed\\s*=\\s*(true|false)/', $code), 'engine must not assign literal completion');
        $this->assertStringNotContainsString('completedFlow', $code);

        // Progress values are read from guide.progress, never calculated.
        $this->assertStringContainsString('var summary = guide ? guide.progress : null;', $code);
        $this->assertStringContainsString('setText(progressRoot.querySelector(\'[data-guide-progress-percent]\'), summary.percent + \'%\');', $code);
        // The percentage is displayed, never derived (no ratio math in the engine).
        $this->assertStringNotContainsString('* 100', $code);
        $this->assertStringNotContainsString('/ summary.total', $code);
        $this->assertStringNotContainsString('requiredCompleted /', $code);
    }

    public function test_engine_renders_status_labels_and_readiness_from_server_data(): void
    {
        $code = $this->engineCode();

        foreach (['Selesai', 'Belum selesai', 'Wajib', 'Disarankan', 'Opsional', 'data-guide-readiness', 'aria-valuenow'] as $needle) {
            $this->assertStringContainsString($needle, $code, 'missing '.$needle);
        }

        // Required-task readiness text differentiates both states.
        $this->assertStringContainsString('Konten wajib sudah lengkap', $code);
        $this->assertStringContainsString('Konten wajib belum lengkap', $code);
        $this->assertStringContainsString('Publikasi tetap diperiksa server', $code);
    }

    public function test_engine_gates_only_incomplete_required_tasks(): void
    {
        $code = $this->engineCode();

        $this->assertStringContainsString(
            "return !!task && task.status === 'required' && task.completed !== true;",
            $code
        );
        $this->assertStringContainsString('nextButton.disabled = blocked;', $code);
        $this->assertStringContainsString('guidePopoverGate', $code);

        // Gating lives in next(); skip/finish stay available.
        $this->assertStringContainsString('if (nextBlocked(state.activeTaskId)) {', $code);
        $this->assertStringNotContainsString('skipButton.disabled', $code);
        $this->assertStringNotContainsString('finishButton.disabled', $code);
    }

    public function test_skipped_tasks_are_never_treated_as_completed(): void
    {
        $code = $this->engineCode();

        // skip() only records the UI marker; it never touches completion.
        $this->assertStringContainsString('if (state.skipped.indexOf(id) === -1) state.skipped.push(id);', $code);
        $this->assertStringNotContainsString('skipped.push(taskId); completed', $code);
        $this->assertStringNotContainsString('task.completed = true', $code);

        // finish() still only flips the mode (Phase 3.3 semantics preserved).
        $this->assertStringContainsString('function finish() {', $code);
        $this->assertStringContainsString('state.mode = MODE_FREE;', $code);
    }

    public function test_engine_keeps_free_mode_and_localstorage_ui_only(): void
    {
        $code = $this->engineCode();

        // No gating on the canonical tabs or on free mode.
        $this->assertStringNotContainsString('data-editor-tab=', $code);
        $this->assertStringNotContainsString('.disabled = true;', $code);

        // The persisted record still carries UI state only.
        $start = (int) strpos($code, 'function persist()');
        $end = (int) strpos($code, 'var state = {', $start);
        $persist = substr($code, $start, $end - $start);

        $this->assertStringContainsString('skipped: state.skipped.slice()', $persist);
        foreach (['completed', 'percent', 'progress', 'contentReady', 'requiredCompleted'] as $needle) {
            $this->assertStringNotContainsString($needle, $persist, 'persisted state must not store '.$needle);
        }
    }

}

