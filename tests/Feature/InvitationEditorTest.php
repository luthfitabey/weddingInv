<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Template;
use App\Models\UserTemplateAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_edit_publish_and_delete_owned_invitation(): void
    {
        $user = \App\Models\User::factory()->create();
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
            ->putJson('/dashboard/invitations/'.$invitation->id.'/tabs/data-utama', [
                'title' => 'Pernikahan Baru',
                'slug' => 'pernikahan-baru',
                'event_type' => 'Wedding',
                'guest_name' => 'Nama Tamu',
            ])
            ->assertOk()
            ->assertJson(['saved' => true]);

        $this->actingAs($user)
            ->post('/dashboard/invitations/'.$invitation->id.'/publish')
            ->assertRedirect();

        $this->assertDatabaseHas('invitations', [
            'id' => $invitation->id,
            'slug' => 'pernikahan-baru',
            'status' => 'published',
        ]);

        $this->get('/invitation/pernikahan-baru?to=Nama+Tamu')
            ->assertOk()
            ->assertSee('Nama Tamu');

        $this->actingAs($user)
            ->delete('/dashboard/invitations/'.$invitation->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('invitations', ['id' => $invitation->id]);
    }

    public function test_user_cannot_access_other_users_invitation_editor(): void
    {
        $owner = \App\Models\User::factory()->create();
        $other = \App\Models\User::factory()->create();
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
        $user = \App\Models\User::factory()->create();
        $template = Template::factory()->create(['registry_key' => 'minimalist-elegant']);
        $invitation = Invitation::factory()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
        ]);

        $this->actingAs($user)
            ->post('/dashboard/invitations/'.$invitation->id.'/publish')
            ->assertForbidden();
    }
}
