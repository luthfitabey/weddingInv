<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use App\Models\UserTemplateAccess;
use App\Services\TemplateVisualConfigurationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvitationEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_edit_publish_and_delete_owned_invitation(): void
    {
        $user = User::factory()->create();
        $template = Template::factory()->create([
            'registry_key' => 'minimalist-elegant',
            'is_active' => true,
        ]);
        UserTemplateAccess::create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'activated_at' => now(),
        ]);

        $this->actingAs($user)->post('/dashboard/invitations')->assertRedirect();
        $invitation = Invitation::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($user)
            ->get(route('invitation.editor', $invitation))
            ->assertOk()
            ->assertSee('Data utama')
            ->assertSee('data-move-row="up"', false)
            ->assertSee('Pindahkan foto ke bawah');

        $this->actingAs($user)
            ->putJson('/dashboard/invitations/'.$invitation->id.'/tabs/data-utama', [
                'title' => 'Pernikahan Baru',
                'slug' => 'pernikahan-baru',
                'event_type' => 'Wedding',
                'guest_name' => 'Nama Tamu',
            ])
            ->assertOk()
            ->assertJson(['saved' => true]);
        $invitation->contents()->create([
            'tab' => 'profil-pasangan-pengundang',
            'data' => ['couple' => [
                ['name' => 'Rani', 'nickname' => 'Ran'],
                ['name' => 'Dimas', 'nickname' => 'Dim'],
            ]],
        ]);
        $invitation->events()->create([
            'type' => 'Akad',
            'name' => 'Akad nikah',
            'starts_at' => now()->addMonth(),
            'venue_name' => 'Gedung Melati',
        ]);

        $this->actingAs($user)
            ->post('/dashboard/invitations/'.$invitation->id.'/publish')
            ->assertRedirect();

        $this->assertDatabaseHas('invitations', [
            'id' => $invitation->id,
            'slug' => 'pernikahan-baru',
            'status' => 'published',
        ]);
        $this->actingAs($user)
            ->get(route('invitation.editor', $invitation))
            ->assertOk()
            ->assertSee('Salin link')
            ->assertSee('wa.me/?text=', false)
            ->assertSee(route('invitation.public', 'pernikahan-baru'));

        $this->get('/invitation/pernikahan-baru?to=Nama+Tamu')
            ->assertOk()
            ->assertSee('Nama Tamu');

        $this->actingAs($user)
            ->delete('/dashboard/invitations/'.$invitation->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('invitations', ['id' => $invitation->id]);
    }

    public function test_invitation_with_legacy_template_without_registry_key_can_be_created(): void
    {
        $user = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => null]);
        UserTemplateAccess::create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'activated_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('invitation.create'), ['template_id' => $template->id])
            ->assertRedirect();

        $invitation = Invitation::query()->where('user_id', $user->id)->firstOrFail();
        $visualSettings = $invitation->contents()
            ->where('tab', 'pengaturan-tampilan')
            ->firstOrFail()
            ->data['visual_schema'];

        $this->assertSame([
            'settings' => [],
            'sections' => [],
            'section_order' => [],
        ], $visualSettings);

        $this->actingAs($user)
            ->get(route('invitation.editor', $invitation))
            ->assertOk()
            ->assertDontSee('Warna utama');

        $legacyInvitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
        ]);
        $this->actingAs($user)
            ->get(route('invitation.editor', $legacyInvitation))
            ->assertOk()
            ->assertDontSee('Warna utama');
    }

    public function test_user_cannot_access_other_users_invitation_editor(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);
        $invitation = Invitation::factory()->create([
            'user_id' => $owner->id,
            'template_id' => $template->id,
        ]);

        $this->actingAs($other)
            ->get('/dashboard/invitations/'.$invitation->id.'/editor')
            ->assertForbidden();

        $this->actingAs($other)
            ->putJson('/dashboard/invitations/'.$invitation->id.'/tabs/data-utama', [
                'title' => 'Diambil Orang Lain',
            ])
            ->assertForbidden();
    }

    public function test_unpublished_invitation_returns_not_found_publicly(): void
    {
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);
        $invitation = Invitation::factory()->create([
            'template_id' => $template->id,
            'slug' => 'masih-draf',
            'status' => 'draft',
        ]);

        $this->get('/invitation/'.$invitation->slug)->assertNotFound();
    }

    public function test_publish_requires_owned_template_access(): void
    {
        $user = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);
        $invitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
        ]);

        $this->actingAs($user)
            ->post('/dashboard/invitations/'.$invitation->id.'/publish')
            ->assertForbidden();
    }

    public function test_incomplete_static_invitation_cannot_be_published(): void
    {
        $user = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);
        UserTemplateAccess::create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'activated_at' => now(),
        ]);
        $invitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'status' => 'draft',
        ]);

        $this->actingAs($user)
            ->from(route('invitation.editor', $invitation))
            ->post(route('invitation.publish', $invitation))
            ->assertRedirect(route('invitation.editor', $invitation))
            ->assertSessionHasErrors('publish');

        $this->assertDatabaseHas('invitations', [
            'id' => $invitation->id,
            'status' => 'draft',
        ]);
        $this->get(route('invitation.public', $invitation->slug))->assertNotFound();
    }

    public function test_owner_can_preview_draft_with_saved_editor_content(): void
    {
        $user = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);
        $invitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'status' => 'draft',
        ]);
        $invitation->contents()->createMany([
            ['tab' => 'profil-pasangan-pengundang', 'data' => ['couple' => [
                ['name' => 'Rani', 'nickname' => 'Ran', 'parents' => 'Keluarga Rani', 'photo' => null],
                ['name' => 'Dimas', 'nickname' => 'Dim', 'parents' => 'Keluarga Dimas', 'photo' => null],
            ]]],
            ['tab' => 'detail-acara', 'data' => ['intro_title' => 'Hari bahagia kami', 'message_opening' => 'Pembuka pilihan pasangan']],
            ['tab' => 'quote', 'data' => ['quote' => 'Kutipan pilihan pasangan', 'quote_author' => 'Penulis pilihan']],
            ['tab' => 'streaming', 'data' => ['streaming_url' => 'https://example.com/live', 'streaming_label' => 'Tonton siaran']],
            ['tab' => 'pengaturan-tampilan', 'data' => ['theme' => [
                'primary' => '#123456',
                'secondary' => '#abcdef',
                'font_heading' => 'Playfair Display',
                'font_body' => 'Poppins',
            ]]],
        ]);
        $invitation->events()->create([
            'type' => 'Akad',
            'name' => 'Akad nikah',
            'starts_at' => now()->addMonth(),
            'venue_name' => 'Gedung acara',
            'address' => 'Alamat acara',
            'maps_url' => 'https://maps.google.com/example',
        ]);
        $invitation->stories()->create(['title' => 'Momen awal', 'body' => 'Cerita yang tersimpan', 'date_label' => '2024']);
        $invitation->galleries()->create(['path' => 'invitations/1/media/gallery.jpg', 'caption' => 'Foto bersama']);
        $invitation->music()->create(['title' => 'Lagu kami', 'path' => 'invitations/1/media/song.mp3', 'autoplay' => false]);
        $invitation->giftAccounts()->create([
            'type' => 'qris',
            'provider_name' => 'QRIS',
            'account_number' => '-',
            'account_name' => 'Pasangan',
            'qris_path' => 'invitations/1/media/qris.png',
        ]);

        $this->actingAs($user)
            ->get(route('invitation.preview', $invitation))
            ->assertOk()
            ->assertSee('Hari bahagia kami')
            ->assertSee('Pembuka pilihan pasangan')
            ->assertSee('Kutipan pilihan pasangan')
            ->assertSee('Penulis pilihan')
            ->assertSee('Tonton siaran')
            ->assertSee('Cerita yang tersimpan')
            ->assertSee('Foto bersama')
            ->assertSee('loading="lazy" decoding="async"', false)
            ->assertSee('--theme-primary: #123456', false)
            ->assertSee('Tonton siaran');

        $other = User::factory()->create();
        $this->actingAs($other)
            ->get(route('invitation.preview', $invitation))
            ->assertForbidden();
    }

    public function test_saved_location_is_rendered_when_no_schedule_events_exist(): void
    {
        $user = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);
        $invitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'status' => 'draft',
        ]);
        $invitation->contents()->create([
            'tab' => 'lokasi',
            'data' => [
                'location_name' => 'Gedung Cendana',
                'address' => 'Jalan Melati No. 10',
                'maps_url' => 'https://maps.google.com/example',
            ],
        ]);

        $this->actingAs($user)
            ->get(route('invitation.preview', $invitation))
            ->assertOk()
            ->assertSee('Lokasi Acara')
            ->assertSee('Gedung Cendana')
            ->assertSee('Jalan Melati No. 10')
            ->assertSee('https://maps.google.com/example');
    }

    public function test_editor_can_clear_repeatable_sections_and_upload_media_only_for_owned_invitation(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $other = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);
        $invitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
        ]);
        $invitation->stories()->create(['title' => 'Momen', 'body' => 'Cerita', 'date_label' => '2024']);
        $invitation->events()->create(['type' => 'Akad', 'name' => 'Akad nikah']);
        $invitation->galleries()->create(['path' => 'invitations/'.$invitation->id.'/media/photo.jpg']);
        $invitation->giftAccounts()->create([
            'type' => 'bank',
            'provider_name' => 'Bank',
            'account_number' => '123',
            'account_name' => 'Pasangan',
        ]);

        $this->actingAs($user)
            ->putJson(route('invitation.tab.save', [$invitation, 'cerita-perjalanan']), [])
            ->assertOk();
        $this->actingAs($user)
            ->putJson(route('invitation.tab.save', [$invitation, 'susunan-acara']), [])
            ->assertOk();
        $this->actingAs($user)
            ->putJson(route('invitation.tab.save', [$invitation, 'galeri-foto']), [])
            ->assertOk();
        $this->actingAs($user)
            ->putJson(route('invitation.tab.save', [$invitation, 'amplop-digital']), ['gift_enabled' => true])
            ->assertOk();

        $this->assertDatabaseCount('invitation_stories', 0);
        $this->assertDatabaseCount('invitation_events', 0);
        $this->assertDatabaseCount('invitation_galleries', 0);
        $this->assertDatabaseCount('gift_accounts', 0);

        $upload = $this->actingAs($user)
            ->post(route('invitation.media.upload', $invitation), [
                'kind' => 'image',
                'file' => UploadedFile::fake()->image('cover.jpg'),
            ])->assertCreated();
        $path = $upload->json('path');
        $this->assertStringStartsWith('invitations/'.$invitation->id.'/media/', $path);
        Storage::disk('public')->assertExists($path);

        $audioUpload = $this->actingAs($user)
            ->post(route('invitation.media.upload', $invitation), [
                'kind' => 'audio',
                'file' => UploadedFile::fake()->create('background.mp3', 150, 'audio/mpeg'),
            ])
            ->assertCreated();
        $audioPath = $audioUpload->json('path');
        $this->assertStringStartsWith('invitations/'.$invitation->id.'/media/', $audioPath);
        $this->assertSame('mp3', pathinfo($audioPath, PATHINFO_EXTENSION));
        Storage::disk('public')->assertExists($audioPath);

        $this->actingAs($other)
            ->post(route('invitation.media.upload', $invitation), [
                'kind' => 'image',
                'file' => UploadedFile::fake()->image('other.jpg'),
            ])
            ->assertForbidden();
    }

    public function test_image_upload_is_resized_and_rejects_mime_extension_or_size_violations_without_files(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);
        $invitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
        ]);

        $upload = $this->actingAs($user)
            ->post(route('invitation.media.upload', $invitation), [
                'kind' => 'image',
                'file' => UploadedFile::fake()->image('large.jpg', 3000, 1600),
            ])
            ->assertCreated();
        $path = $upload->json('path');
        $optimized = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertIsArray($optimized);
        $this->assertLessThanOrEqual(2400, max($optimized[0], $optimized[1]));

        $this->actingAs($user)
            ->postJson(route('invitation.media.upload', $invitation), [
                'kind' => 'image',
                'file' => UploadedFile::fake()->image('spoof.txt'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');
        $this->actingAs($user)
            ->postJson(route('invitation.media.upload', $invitation), [
                'kind' => 'image',
                'file' => UploadedFile::fake()->image('too-large.jpg')->size(5121),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertCount(1, Storage::disk('public')->allFiles('invitations/'.$invitation->id.'/media'));
    }

    public function test_replaced_media_is_deleted_only_when_no_invitation_references_it(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);
        $invitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
        ]);
        $otherInvitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
        ]);
        $oldPath = 'invitations/'.$invitation->id.'/media/old-cover.jpg';
        $sharedPath = 'invitations/'.$invitation->id.'/media/shared-cover.jpg';
        $newPath = 'invitations/'.$invitation->id.'/media/new-cover.jpg';
        Storage::disk('public')->put($oldPath, 'old');
        Storage::disk('public')->put($sharedPath, 'shared');
        Storage::disk('public')->put($newPath, 'new');
        $invitation->contents()->create([
            'tab' => 'foto-utama',
            'data' => ['cover_image' => $oldPath],
        ]);
        $otherInvitation->contents()->create([
            'tab' => 'custom-fields',
            'data' => ['custom_fields' => ['photo' => $sharedPath]],
        ]);

        $this->actingAs($user)
            ->putJson(route('invitation.tab.save', [$invitation, 'foto-utama']), [
                'cover_image' => $newPath,
            ])
            ->assertOk();

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($sharedPath);
        Storage::disk('public')->assertExists($newPath);
    }

    public function test_editor_saves_all_public_invitation_sections_with_validated_payloads(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);
        $invitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
        ]);
        $imagePath = 'invitations/'.$invitation->id.'/media/editor-photo.jpg';
        Storage::disk('public')->put($imagePath, 'test image payload');
        $sections = [
            'data-utama' => [
                'title' => 'Undangan Rani & Dimas',
                'slug' => 'undangan-rani-dimas',
                'event_type' => 'Wedding',
                'guest_name' => 'Tamu Contoh',
            ],
            'profil-pasangan-pengundang' => [
                'couple' => [
                    ['name' => 'Rani', 'nickname' => 'Ran', 'parents' => 'Orang tua Rani', 'instagram' => '@rani', 'photo' => $imagePath],
                    ['name' => 'Dimas', 'nickname' => 'Dim', 'parents' => 'Orang tua Dimas', 'instagram' => '@dimas', 'photo' => null],
                ],
            ],
            'foto-utama' => ['cover_image' => null],
            'detail-acara' => [
                'intro_title' => 'Kami mengundang',
                'message_opening' => 'Mari hadir bersama kami.',
                'schedule_title' => 'Jadwal',
                'additional_information' => 'Mohon hadir tepat waktu.',
                'message_closing' => 'Terima kasih.',
            ],
            'lokasi' => [
                'location_name' => 'Gedung Melati',
                'address' => 'Jakarta',
                'maps_url' => 'https://maps.google.com/example',
            ],
            'cerita-perjalanan' => [
                'stories' => [['title' => 'Pertemuan', 'date_label' => '2024', 'body' => 'Awal cerita', 'image_path' => $imagePath]],
            ],
            'galeri-foto' => [
                'gallery' => [['path' => $imagePath, 'caption' => 'Foto kami']],
            ],
            'musik' => [
                'music' => [
                    'source_type' => 'youtube',
                    'title' => 'Lagu kami',
                    'path' => null,
                    'youtube_url' => 'https://youtu.be/a1b2c3d4e5F',
                    'autoplay' => true,
                ],
            ],
            'susunan-acara' => [
                'events' => [[
                    'type' => 'Akad',
                    'name' => 'Akad nikah',
                    'starts_at' => '2027-01-01T10:00',
                    'venue_name' => 'Gedung Melati',
                    'address' => 'Jakarta',
                    'maps_url' => 'https://maps.google.com/example',
                ]],
            ],
            'rsvp' => [
                'rsvp_enabled' => true,
                'rsvp_maybe_enabled' => false,
                'attending_message' => 'Terima kasih, sampai jumpa.',
                'not_attending_message' => 'Terima kasih atas doanya.',
            ],
            'ucapan' => ['wishes_enabled' => true, 'wishes_intro' => 'Tuliskan doa terbaik.'],
            'amplop-digital' => [
                'gift_enabled' => true,
                'gift_accounts' => [[
                    'type' => 'bank',
                    'provider_name' => 'Bank Contoh',
                    'account_number' => '123456',
                    'account_name' => 'Rani dan Dimas',
                    'qris_path' => null,
                ]],
            ],
            'pengaturan-tampilan' => [
                'theme' => [
                    'primary' => '#6f6658',
                    'secondary' => '#fffaf2',
                    'font_heading' => 'Playfair Display',
                    'font_body' => 'Poppins',
                ],
            ],
            'quote' => ['quote' => 'Kutipan pasangan', 'quote_author' => 'Penulis'],
            'streaming' => ['streaming_url' => 'https://example.com/live', 'streaming_label' => 'Tonton langsung'],
            'seo-url' => [
                'slug' => 'undangan-rani-dimas',
                'seo_title' => 'Rani dan Dimas',
                'seo_description' => 'Undangan pernikahan Rani dan Dimas.',
            ],
        ];

        foreach ($sections as $tab => $payload) {
            $this->actingAs($user)
                ->putJson(route('invitation.tab.save', [$invitation, $tab]), $payload)
                ->assertOk()
                ->assertJson(['saved' => true]);
        }
        $this->actingAs($user)
            ->putJson(route('invitation.tab.save', [$invitation, 'streaming']), [
                'streaming_url' => 'http://example.com/live',
                'streaming_label' => 'Tonton langsung',
            ])
            ->assertJsonValidationErrors('streaming_url');

        $this->assertDatabaseHas('invitations', ['id' => $invitation->id, 'slug' => 'undangan-rani-dimas']);
        $this->assertDatabaseHas('invitation_contents', ['invitation_id' => $invitation->id, 'tab' => 'streaming']);
        $this->assertDatabaseHas('invitation_events', ['invitation_id' => $invitation->id, 'name' => 'Akad nikah']);
        $this->assertDatabaseHas('invitation_stories', ['invitation_id' => $invitation->id, 'title' => 'Pertemuan']);
        $this->assertDatabaseHas('invitation_galleries', ['invitation_id' => $invitation->id, 'caption' => 'Foto kami']);
        $this->assertDatabaseHas('gift_accounts', ['invitation_id' => $invitation->id, 'account_number' => '123456']);

        $this->actingAs($user)
            ->get(route('invitation.preview', $invitation))
            ->assertOk()
            ->assertSee('Kutipan pasangan')
            ->assertSee('Tonton langsung')
            ->assertSee('Mari hadir bersama kami.')
            ->assertSee('Foto kami')
            ->assertSee(Storage::disk('public')->url($imagePath), false)
            ->assertSee('https://www.youtube-nocookie.com/embed/a1b2c3d4e5F', false)
            ->assertSee('invitation-preview', false)
            ->assertSee('invitation-cover-page', false)
            ->assertSee('Lihat Isi Undangan')
            ->assertSee('data-autoplay="true"', false)
            ->assertSeeInOrder([
                '<section class="invitation-section invitation-cover-page"',
                '<section class="invitation-section quote-section"',
                'id="invitationIntro"',
                '<section class="invitation-section couple-section"',
                '<section class="invitation-section event-section"',
                '<section class="invitation-section streaming-section"',
                '<section class="invitation-section story-section"',
                '<section class="invitation-section gallery-section"',
                '<section class="invitation-section rsvp-section"',
                '<section class="invitation-section wishes-section"',
                '<section class="invitation-section gift-section"',
            ], false);
    }

    public function test_user_can_reuse_owned_music_uploads_and_youtube_is_embedded_not_converted(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);
        $source = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => 'music-source',
        ]);
        $target = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'slug' => 'music-target',
        ]);
        $foreignInvitation = Invitation::factory()->create([
            'user_id' => $otherUser->id,
            'template_id' => $template->id,
            'slug' => 'foreign-music',
        ]);
        $musicPath = 'invitations/'.$source->id.'/media/ambient-track.mp3';
        Storage::disk('public')->put($musicPath, 'test audio payload');
        $source->music()->create([
            'title' => 'Musik yang pernah diunggah',
            'path' => $musicPath,
            'autoplay' => false,
        ]);
        $foreignPath = 'invitations/'.$foreignInvitation->id.'/media/private-track.mp3';
        Storage::disk('public')->put($foreignPath, 'private audio payload');

        $this->actingAs($user)
            ->get(route('invitation.editor', $target))
            ->assertOk()
            ->assertViewHas('musicLibrary', fn (array $library): bool => collect($library)->contains('path', $musicPath));

        $this->actingAs($user)
            ->putJson(route('invitation.tab.save', [$target, 'musik']), [
                'music' => [
                    'source_type' => 'library',
                    'title' => 'Musik pilihan saya',
                    'path' => $musicPath,
                    'youtube_url' => '',
                    'autoplay' => true,
                ],
            ])
            ->assertOk();
        $this->assertDatabaseHas('invitation_musics', [
            'invitation_id' => $target->id,
            'title' => 'Musik pilihan saya',
            'path' => $musicPath,
        ]);
        $this->actingAs($user)
            ->get(route('invitation.preview', $target))
            ->assertOk()
            ->assertSee('<audio id="backgroundAudio" preload="none" data-autoplay="true" aria-hidden="true" tabindex="-1">', false)
            ->assertDontSee('<audio controls', false)
            ->assertSee('music-toggle', false)
            ->assertDontSee('Musik Latar');

        $this->actingAs($user)
            ->putJson(route('invitation.tab.save', [$target, 'musik']), [
                'music' => [
                    'source_type' => 'youtube',
                    'title' => 'Pemutar YouTube',
                    'path' => '',
                    'youtube_url' => 'https://www.youtube.com/watch?v=a1b2c3d4e5F',
                    'autoplay' => true,
                ],
            ])
            ->assertOk();
        $this->assertDatabaseMissing('invitation_musics', ['invitation_id' => $target->id]);
        $this->actingAs($user)
            ->get(route('invitation.preview', $target))
            ->assertOk()
            ->assertSee('Pemutar YouTube')
            ->assertSee('youtube-nocookie.com/embed/a1b2c3d4e5F', false)
            ->assertSee('allow="autoplay; encrypted-media; picture-in-picture"', false)
            ->assertSee('data-autoplay="true"', false);

        $this->actingAs($user)
            ->putJson(route('invitation.tab.save', [$target, 'musik']), [
                'music' => [
                    'source_type' => 'library',
                    'title' => 'Musik milik orang lain',
                    'path' => $foreignPath,
                    'youtube_url' => '',
                    'autoplay' => false,
                ],
            ])
            ->assertJsonValidationErrors('music.path');

        $this->actingAs($user)
            ->putJson(route('invitation.tab.save', [$target, 'musik']), [
                'music' => [
                    'source_type' => 'youtube',
                    'title' => 'Tautan yang bukan YouTube',
                    'path' => '',
                    'youtube_url' => 'https://example.com/watch?v=a1b2c3d4e5F',
                    'autoplay' => false,
                ],
            ])
            ->assertJsonValidationErrors('music.youtube_url');
    }

    public function test_visual_settings_follow_the_template_schema_and_persist_for_preview(): void
    {
        $user = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);
        UserTemplateAccess::create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'activated_at' => now(),
        ]);
        $invitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'status' => 'draft',
        ]);
        $visualConfigurations = app(TemplateVisualConfigurationService::class);
        $schema = $visualConfigurations->configurationForTemplate($template);
        $invitation->contents()->create([
            'tab' => 'pengaturan-tampilan',
            'data' => [
                'theme' => $visualConfigurations->defaultValues($schema),
                'visual_schema' => $schema,
            ],
        ]);
        $theme = $visualConfigurations->defaultValues($schema);
        $theme['primary'] = '#6f6658';
        $theme['sections']['gallery'] = false;
        $theme['section_order'] = ['music', 'gallery', 'stories', 'streaming', 'events', 'quote'];

        $this->actingAs($user)
            ->putJson(route('invitation.tab.save', [$invitation, 'pengaturan-tampilan']), ['theme' => $theme])
            ->assertOk()
            ->assertJson(['saved' => true]);

        $savedTheme = $invitation->contents()->where('tab', 'pengaturan-tampilan')->firstOrFail()->data['theme'];
        $this->assertSame('#6f6658', $savedTheme['primary']);
        $this->assertFalse($savedTheme['sections']['gallery']);
        $this->assertSame($theme['section_order'], $savedTheme['section_order']);

        $this->actingAs($user)
            ->get(route('invitation.preview', $invitation))
            ->assertOk()
            ->assertSee('--theme-primary: #6f6658', false)
            ->assertSee('data-visual-section="gallery" hidden', false)
            ->assertSee('const visualSectionOrder = ["music","gallery","stories","streaming","events","quote"]', false);

        $theme['primary'] = '#000000';
        $this->actingAs($user)
            ->putJson(route('invitation.tab.save', [$invitation, 'pengaturan-tampilan']), ['theme' => $theme])
            ->assertJsonValidationErrors('theme');
        $this->assertSame('#6f6658', $invitation->fresh()->contents()->where('tab', 'pengaturan-tampilan')->firstOrFail()->data['theme']['primary']);
    }

    public function test_editor_only_shows_visual_sections_supported_by_its_template(): void
    {
        $user = User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'traditional-javanese']);
        UserTemplateAccess::create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'activated_at' => now(),
        ]);
        $invitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
        ]);

        $this->actingAs($user)
            ->get(route('invitation.editor', $invitation))
            ->assertOk()
            ->assertSee('name="theme[sections][stories]"', false)
            ->assertSee('name="theme[sections][countdown]"', false)
            ->assertDontSee('name="theme[sections][streaming]"', false)
            ->assertDontSee('name="theme[sections][sections]"', false);
    }
}
