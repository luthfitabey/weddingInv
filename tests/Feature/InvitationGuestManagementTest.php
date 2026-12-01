<?php

namespace Tests\Feature;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\Package;
use App\Models\Template;
use App\Models\User;
use App\Models\UserPackageSubscription;
use App\Services\GuestSpreadsheetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InvitationGuestManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_edit_filter_delete_and_regenerate_guest_link(): void
    {
        [$owner, $invitation] = $this->makeOwnedInvitation();
        $this->actingAs($owner);

        $this->post(route('invitation.guests.store', $invitation), $this->guestData())
            ->assertRedirect(route('invitation.guests.index', $invitation));
        $guest = $invitation->guests()->firstOrFail();
        $this->assertSame(64, strlen($guest->token));

        $this->put(route('invitation.guests.update', [$invitation, $guest]), $this->guestData([
            'name' => 'Nadya Updated',
            'category' => 'Keluarga',
        ]))->assertRedirect(route('invitation.guests.index', $invitation));

        $oldToken = $guest->fresh()->token;
        $this->post(route('invitation.guests.regenerate-token', [$invitation, $guest]))
            ->assertRedirect();
        $this->assertNotSame($oldToken, $guest->fresh()->token);

        $this->get(route('invitation.guests.index', ['invitation' => $invitation, 'search' => 'Nadya', 'category' => 'Keluarga']))
            ->assertOk()
            ->assertSee('Nadya Updated');

        $this->delete(route('invitation.guests.destroy', [$invitation, $guest]))->assertRedirect();
        $this->assertDatabaseMissing('invitation_guests', ['id' => $guest->id]);
    }

    public function test_guest_records_cannot_be_managed_by_another_invitation_owner(): void
    {
        [$owner, $invitation] = $this->makeOwnedInvitation();
        $guest = $invitation->guests()->create($this->guestData());
        $other = User::factory()->create();

        $this->actingAs($other)
            ->put(route('invitation.guests.update', [$invitation, $guest]), $this->guestData(['name' => 'Tamper']))
            ->assertForbidden();

        $this->actingAs($other)
            ->get(route('invitation.guests.qr', [$invitation, $guest]))
            ->assertForbidden();

        $this->assertSame('Ayu Putri', $guest->fresh()->name);
    }

    public function test_manual_duplicate_guest_is_rejected(): void
    {
        [$owner, $invitation] = $this->makeOwnedInvitation();
        $invitation->guests()->create($this->guestData());

        $this->actingAs($owner)
            ->from(route('invitation.guests.create', $invitation))
            ->post(route('invitation.guests.store', $invitation), $this->guestData(['whatsapp' => '0812 3456 7890']))
            ->assertSessionHasErrors('whatsapp');

        $this->assertDatabaseCount('invitation_guests', 1);
    }

    public function test_active_package_guest_and_gallery_quotas_are_enforced_by_backend(): void
    {
        $this->freezeTime();
        [$owner, $invitation] = $this->makeOwnedInvitation();
        $package = Package::query()->create([
            'name' => 'Essential',
            'slug' => 'essential',
            'price' => 39000,
            'invitation_quota' => 2,
            'guest_quota' => 1,
            'gallery_quota' => 1,
            'template_quota' => 1,
            'duration_days' => 30,
            'is_active' => true,
        ]);
        UserPackageSubscription::query()->create([
            'user_id' => $owner->id,
            'package_id' => $package->id,
            'started_at' => now()->subDay(),
            'expires_at' => now()->addDays(29),
            'status' => 'active',
        ]);
        $invitation->guests()->create($this->guestData());

        $this->actingAs($owner)
            ->post(route('invitation.guests.store', $invitation), $this->guestData([
                'name' => 'Tamu Kedua',
                'whatsapp' => '+62 812 0000 0002',
            ]))
            ->assertSessionHasErrors('guest');

        $this->actingAs($owner)
            ->putJson(route('invitation.tab.save', [$invitation, 'galeri-foto']), [
                'gallery' => [
                    ['path' => 'invitations/'.$invitation->id.'/media/one.jpg'],
                    ['path' => 'invitations/'.$invitation->id.'/media/two.jpg'],
                ],
            ])
            ->assertJsonValidationErrors('gallery');

        $this->assertDatabaseCount('invitation_guests', 1);
        $this->assertDatabaseCount('invitation_galleries', 0);
    }

    public function test_import_preview_detects_existing_and_in_file_duplicates_then_imports_valid_rows(): void
    {
        [$owner, $invitation] = $this->makeOwnedInvitation();
        $invitation->guests()->create($this->guestData());
        $file = $this->xlsxUpload([
            ['nama', 'whatsapp', 'email', 'kategori', 'grup', 'alamat', 'catatan'],
            ['Ayu Putri', '0812-3456-7890', '', 'Keluarga', 'Keluarga Putri', '', 'Sudah dihubungi'],
            ['Bima Wijaya', '+62 812 5555 1212', 'bima@example.test', 'Teman', 'Kampus', '', ''],
            ['Bima Wijaya', '0812-5555-1212', '', 'Teman', 'Kampus', '', 'Duplikat'],
        ]);

        $this->actingAs($owner);
        $preview = $this->post(route('invitation.guests.import.preview', $invitation), ['file' => $file])
            ->assertOk()
            ->assertViewHas('valid', fn (array $rows) => count($rows) === 1)
            ->assertViewHas('failed', fn (array $rows) => count($rows) === 2);

        $batch = $preview->viewData('batch');
        $this->assertDatabaseCount('invitation_guests', 1);
        $this->post(route('invitation.guests.import', [$invitation, $batch]))
            ->assertRedirect(route('invitation.guests.index', $invitation))
            ->assertSessionHas('success', '1 tamu berhasil diimpor; 2 baris gagal atau duplikat.');

        $this->assertDatabaseCount('invitation_guests', 2);
        $this->assertDatabaseHas('invitation_guests', ['name' => 'Bima Wijaya', 'email' => 'bima@example.test']);
    }

    public function test_excel_template_guest_export_and_filtered_rsvp_export_are_available(): void
    {
        [$owner, $invitation] = $this->makeOwnedInvitation();
        $invitation->guests()->create($this->guestData());
        $this->actingAs($owner);

        $this->get(route('invitation.guests.template', $invitation))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertHeader('content-disposition');
        $this->get(route('invitation.guests.export', ['invitation' => $invitation, 'category' => 'Keluarga']))
            ->assertOk()
            ->assertHeader('content-disposition');
        $this->get(route('invitation.rsvps.export', ['invitation' => $invitation, 'status' => 'pending']))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_invalid_excel_workbook_returns_a_validation_error(): void
    {
        [, $invitation] = $this->makeOwnedInvitation();
        $file = UploadedFile::fake()->createWithContent('invalid.xlsx', 'Not an Excel workbook.');
        $this->expectException(ValidationException::class);
        app(GuestSpreadsheetService::class)->previewImport($invitation, $file);
    }

    public function test_personal_link_tracks_visit_and_does_not_use_display_name_as_identity(): void
    {
        [, $invitation] = $this->makeOwnedInvitation();
        $guest = $invitation->guests()->create($this->guestData());

        $this->get(route('invitation.public', ['slug' => $invitation->slug, 'guest' => $guest->token, 'to' => 'Forged Name']))
            ->assertOk()
            ->assertSee('Ayu Putri')
            ->assertDontSee('Forged Name');

        $this->assertSame(1, $guest->fresh()->visit_count);
        $this->assertNotNull($guest->fresh()->last_visited_at);

        $this->get(route('invitation.public', ['slug' => $invitation->slug, 'to' => 'Personalized Name']))
            ->assertOk()
            ->assertSee('Personalized Name')
            ->assertSee('tautan undangan personal');
    }

    public function test_public_rsvp_updates_only_the_guest_identified_by_its_invitation_token(): void
    {
        [, $invitation] = $this->makeOwnedInvitation();
        $guest = $invitation->guests()->create($this->guestData());
        $otherGuest = $invitation->guests()->create($this->guestData([
            'name' => 'Bima Wijaya',
            'whatsapp' => '+62 812 9999 4444',
        ]));
        $invitation->contents()->create([
            'tab' => 'rsvp',
            'data' => ['attending_message' => 'Kami menantikan kehadiran Anda.'],
        ]);
        $referer = route('invitation.public', ['slug' => $invitation->slug, 'guest' => $guest->token]);

        $this->from($referer)->post(route('invitation.rsvp', $invitation->slug), [
            'guest_token' => $guest->token,
            'guest_id' => $otherGuest->id,
            'rsvp_name' => 'Ayu Putri',
            'rsvp_status' => 'attending',
            'attendee_count' => 2,
            'rsvp_message' => 'Sampai jumpa.',
        ])->assertRedirect($referer)->assertSessionHas('rsvp_success', 'Kami menantikan kehadiran Anda.');

        $this->assertDatabaseHas('invitation_guests', [
            'id' => $guest->id,
            'rsvp_status' => 'attending',
            'attendee_count' => 2,
            'rsvp_message' => 'Sampai jumpa.',
        ]);
        $this->assertDatabaseHas('invitation_guests', [
            'id' => $otherGuest->id,
            'rsvp_status' => 'pending',
        ]);
    }

    public function test_token_from_another_invitation_cannot_submit_rsvp(): void
    {
        [, $invitation] = $this->makeOwnedInvitation();
        [, $otherInvitation] = $this->makeOwnedInvitation('undangan-lain');
        $otherGuest = $otherInvitation->guests()->create($this->guestData());

        $this->post(route('invitation.rsvp', $invitation->slug), [
            'guest_token' => $otherGuest->token,
            'rsvp_name' => 'Ayu',
            'rsvp_status' => 'attending',
            'attendee_count' => 1,
        ])->assertNotFound();

        $this->assertSame('pending', $otherGuest->fresh()->rsvp_status);
    }

    public function test_public_wishes_require_moderation_and_are_rendered_as_text(): void
    {
        [$owner, $invitation] = $this->makeOwnedInvitation();
        $guest = $invitation->guests()->create($this->guestData());
        $referer = route('invitation.public', ['slug' => $invitation->slug, 'guest' => $guest->token]);
        $this->from($referer)->post(route('invitation.wishes', $invitation->slug), [
            'guest_token' => $guest->token,
            'sender_name' => 'Ayu',
            'message' => '<script>alert(1)</script> Selamat!',
        ])->assertRedirect($referer)->assertSessionHas('wish_success');

        $wish = $invitation->wishes()->firstOrFail();
        $this->assertSame('pending', $wish->status);
        $this->get($referer)->assertDontSee('<script>alert(1)</script>', false);

        $this->actingAs($owner)
            ->patch(route('invitation.wishes.moderate', [$invitation, $wish]), ['status' => 'approved'])
            ->assertRedirect();
        $this->get($referer)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('Selamat!');
    }

    public function test_wish_moderation_is_owner_only_and_public_submissions_are_rate_limited(): void
    {
        [$owner, $invitation] = $this->makeOwnedInvitation();
        $wish = $invitation->wishes()->create(['sender_name' => 'Tamu', 'message' => 'Doa baik']);
        $other = User::factory()->create();
        $this->actingAs($other)
            ->patch(route('invitation.wishes.moderate', [$invitation, $wish]), ['status' => 'approved'])
            ->assertForbidden();
        $this->assertSame('pending', $wish->fresh()->status);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('invitation.wishes', $invitation->slug), [
                'sender_name' => 'Tamu '.$attempt,
                'message' => 'Selamat berbahagia.',
            ])->assertRedirect();
        }
        $this->post(route('invitation.wishes', $invitation->slug), [
            'sender_name' => 'Spam',
            'message' => 'Ucapan spam.',
        ])->assertTooManyRequests();

        $this->assertSame('pending', $wish->fresh()->status);
    }

    public function test_rsvp_and_wish_settings_are_persisted_and_enforced(): void
    {
        [$owner, $invitation] = $this->makeOwnedInvitation();
        $this->actingAs($owner)->patch(route('invitation.engagement-settings', $invitation), [
            'rsvp_enabled' => 0,
            'rsvp_maybe_enabled' => 1,
            'wishes_enabled' => 0,
        ])->assertRedirect();

        $invitation->refresh();
        $this->assertFalse($invitation->rsvp_enabled);
        $this->assertFalse($invitation->rsvp_maybe_enabled);
        $this->assertFalse($invitation->wishes_enabled);
        $this->get(route('invitation.public', $invitation->slug))
            ->assertOk()
            ->assertDontSee('rsvp-section')
            ->assertDontSee('wishes-section');
        $this->post(route('invitation.rsvp', $invitation->slug))->assertNotFound();
        $this->post(route('invitation.wishes', $invitation->slug))->assertNotFound();
    }

    public function test_qr_download_and_check_in_are_available_and_reject_duplicate_check_in(): void
    {
        [$owner, $invitation] = $this->makeOwnedInvitation();
        $guest = $invitation->guests()->create($this->guestData());
        $this->actingAs($owner);

        $this->get(route('invitation.guests.qr.download', [$invitation, $guest]))
            ->assertOk()
            ->assertHeader('content-type', 'image/svg+xml')
            ->assertSee('<svg', false);

        $checkInUrl = route('invitation.guests.check-in', $invitation);
        $this->from(route('invitation.guests.index', $invitation))
            ->post($checkInUrl, ['token' => $guest->token])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNotNull($guest->fresh()->checked_in_at);

        $this->from(route('invitation.guests.index', $invitation))
            ->post($checkInUrl, ['token' => $guest->token])
            ->assertSessionHasErrors('token');

        $adminRole = Role::findOrCreate('admin', 'web');
        $owner->assignRole($adminRole);
        $this->actingAs($owner)->from(route('invitation.guests.index', $invitation))
            ->post($checkInUrl, ['token' => $guest->token, 'allow_repeat' => 1])
            ->assertSessionHas('success');
    }

    public function test_all_five_templates_render_database_events_guests_and_approved_wishes(): void
    {
        $owner = User::factory()->create();

        foreach (array_keys(config('invitation_templates')) as $registryKey) {
            $template = Template::factory()->create([
                'registry_key' => $registryKey,
                'slug' => $registryKey.'-test',
            ]);
            $invitation = Invitation::factory()->create([
                'user_id' => $owner->id,
                'template_id' => $template->id,
                'title' => 'Celebration '.$registryKey,
                'slug' => 'invite-'.$registryKey,
                'status' => InvitationStatus::Published,
            ]);
            $invitation->events()->create([
                'type' => 'Akad',
                'name' => 'Acara Dari Database',
                'starts_at' => now()->addDays(3),
                'venue_name' => 'Gedung Data',
                'address' => 'Jalan Uji',
            ]);
            $invitation->contents()->create([
                'tab' => 'profil-pasangan-pengundang',
                'data' => ['couple' => [
                    ['name' => 'Nama Mempelai Pria', 'nickname' => 'Pria', 'parents' => 'Keluarga A', 'instagram' => '@pria'],
                    ['name' => 'Nama Mempelai Wanita', 'nickname' => 'Wanita', 'parents' => 'Keluarga B', 'instagram' => '@wanita'],
                ]],
            ]);
            $guest = $invitation->guests()->create($this->guestData());
            $invitation->wishes()->create([
                'guest_id' => $guest->id,
                'sender_name' => 'Doa Terverifikasi',
                'message' => 'Semoga bahagia.',
                'status' => 'approved',
            ]);

            $this->get(route('invitation.public', ['slug' => $invitation->slug, 'guest' => $guest->token]))
                ->assertOk()
                ->assertSee('Ayu Putri')
                ->assertSee('Acara Dari Database')
                ->assertSee('Gedung Data')
                ->assertSee('Doa Terverifikasi')
                ->assertSee('Semoga bahagia.')
                ->assertSee('Konfirmasi Kehadiran');
        }
    }

    /**
     * @return array{0: User, 1: Invitation}
     */
    private function makeOwnedInvitation(string $slug = 'undangan-punya-saya'): array
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);
        $invitation = Invitation::factory()->create([
            'user_id' => $owner->id,
            'template_id' => $template->id,
            'slug' => $slug,
            'status' => InvitationStatus::Published,
        ]);

        return [$owner, $invitation];
    }

    /**
     * @return array<string, string>
     */
    private function guestData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ayu Putri',
            'whatsapp' => '+62 812 3456 7890',
            'email' => 'ayu@example.test',
            'category' => 'Keluarga',
            'group_name' => 'Keluarga Putri',
            'address' => 'Jalan Melati',
            'notes' => 'Hubungi lebih dahulu',
        ], $overrides);
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function xlsxUpload(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');
        $path = tempnam(sys_get_temp_dir(), 'guest-import-');
        (new Xlsx($spreadsheet))->save($path);
        $content = file_get_contents($path);
        unlink($path);
        $spreadsheet->disconnectWorksheets();

        return UploadedFile::fake()->createWithContent('guest-import.xlsx', $content);
    }
}
