<?php

namespace Tests\Feature;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\MusicTrack;
use App\Models\Template;
use App\Models\User;
use App\Models\UserTemplateEntitlement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminMusicControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('music.manage', 'web');
        Role::findOrCreate('admin', 'web')->givePermissionTo('music.manage');
        Role::findOrCreate('user', 'web');
    }

    public function test_admin_can_upload_and_preview_a_licensed_music_track(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.music.store'), [
                'title' => 'Soft Piano',
                'artist' => 'Elea Studio',
                'category' => 'Romantis',
                'audio' => UploadedFile::fake()->create('soft-piano.mp3', 32, 'audio/mpeg'),
                'cover' => UploadedFile::fake()->image('cover.png'),
                'duration_seconds' => 180,
                'description' => 'Musik piano untuk undangan.',
                'license_name' => 'Karya sendiri',
                'license_url' => '',
                'rights_confirmed' => '1',
                'is_active' => '1',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.music.index'));

        $track = MusicTrack::query()->firstOrFail();
        $this->assertSame('Soft Piano', $track->title);
        $this->assertSame('Elea Studio', $track->artist);
        Storage::disk('public')->assertExists($track->audio_path);
        Storage::disk('public')->assertExists($track->cover_path);

        $this->get(route('admin.music.index'))
            ->assertOk()
            ->assertSee('Soft Piano')
            ->assertSee('preload="none"', false)
            ->assertDontSee('autoplay', false);
    }

    public function test_music_upload_rejects_invalid_audio_and_unconfirmed_rights(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.music.store'), [
                'title' => 'Unlicensed',
                'artist' => 'Unknown',
                'category' => 'Romantis',
                'audio' => UploadedFile::fake()->image('not-audio.png'),
                'license_name' => 'Tidak diketahui',
                'sort_order' => 0,
            ])
            ->assertSessionHasErrors(['audio', 'rights_confirmed']);

        $this->assertDatabaseCount('music_tracks', 0);
    }

    public function test_selected_music_keeps_playing_after_admin_deactivates_it_and_user_can_disable_it(): void
    {
        Storage::fake('public');
        $audioPath = 'music/library/wedding-song.mp3';
        Storage::disk('public')->put($audioPath, 'licensed audio');
        $track = MusicTrack::factory()->create(['audio_path' => $audioPath]);
        $template = Template::factory()->create([
            'registry_key' => 'minimalist-elegant',
            'is_premium' => false,
            'price' => 0,
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('user');
        UserTemplateEntitlement::query()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'source' => 'free',
            'source_id' => $template->id,
            'activated_at' => now(),
            'usage_limit' => 1,
            'used_count' => 0,
        ]);
        $invitation = Invitation::query()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'title' => 'Undangan Musik',
            'slug' => 'undangan-musik',
            'event_type' => 'Wedding',
            'status' => InvitationStatus::Published,
            'published_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('invitation.editor', $invitation))
            ->assertOk()
            ->assertSee($track->title)
            ->assertSee('Tidak menggunakan musik');

        $this->put(route('invitation.tab.save', [$invitation, 'musik']), [
            'music' => [
                'source_type' => 'library',
                'title' => 'Wedding Song',
                'path' => $audioPath,
                'autoplay' => '0',
            ],
        ])->assertOk()->assertJson(['saved' => true]);
        $this->assertDatabaseHas('invitation_musics', [
            'invitation_id' => $invitation->id,
            'music_track_id' => $track->id,
            'path' => $audioPath,
        ]);

        $admin = $this->admin();
        $this->actingAs($admin)
            ->put(route('admin.music.update', $track), [
                'title' => $track->title,
                'artist' => $track->artist,
                'category' => $track->category,
                'duration_seconds' => $track->duration_seconds,
                'description' => $track->description,
                'license_name' => $track->license_name,
                'license_url' => '',
                'rights_confirmed' => '1',
                'is_active' => '0',
                'sort_order' => $track->sort_order,
            ])
            ->assertRedirect(route('admin.music.index', ['edit' => $track->id]));

        $this->assertFalse($track->fresh()->is_active);
        Storage::disk('public')->assertExists($audioPath);
        $this->delete(route('admin.music.destroy', $track))
            ->assertSessionHasErrors('track');

        $publicUrl = Storage::disk('public')->url($audioPath);
        $this->get(route('invitation.public', $invitation->slug))
            ->assertOk()
            ->assertSee($publicUrl)
            ->assertSee('backgroundAudio');

        $this->actingAs($user)->put(route('invitation.tab.save', [$invitation, 'musik']), [
            'music' => [
                'source_type' => 'none',
                'title' => '',
                'path' => '',
                'autoplay' => '0',
            ],
        ])->assertOk();
        $this->assertDatabaseMissing('invitation_musics', ['invitation_id' => $invitation->id]);
    }

    public function test_music_management_requires_its_permission(): void
    {
        Permission::findOrCreate('dashboard.view', 'web');
        $limitedAdminRole = Role::findByName('admin', 'web');
        $limitedAdminRole->syncPermissions(['dashboard.view']);
        $limitedAdmin = User::factory()->create(['email_verified_at' => now()]);
        $limitedAdmin->assignRole($limitedAdminRole);

        $this->actingAs($limitedAdmin)
            ->get(route('admin.music.index'))
            ->assertForbidden();

        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Perpustakaan Musik');
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('admin');

        return $admin;
    }
}
