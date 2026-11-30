<?php

namespace Tests\Feature;

use App\Models\Template;
use App\Models\TemplateCategory;
use App\Services\InvitationRenderer;
use App\Support\TemplateRegistry;
use Database\Factories\InvitationPreviewFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use InvalidArgumentException;
use Tests\TestCase;

class TemplateRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_registry_contains_only_registered_templates(): void
    {
        $registry = app(TemplateRegistry::class);

        $this->assertTrue($registry->isRegistered('minimalist-elegant'));
        $this->assertFalse($registry->isRegistered('tidak-terdaftar'));
    }

    public function test_renderer_rejects_unregistered_key(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(InvitationRenderer::class)->render(
            'tidak-terdaftar',
            InvitationPreviewFactory::make('minimalist-elegant')
        );
    }

    public function test_all_registered_preview_routes_render(): void
    {
        foreach (array_keys(config('invitation_templates')) as $slug) {
            $this->get('/preview/template/'.$slug.'?to=Nama+Tamu')
                ->assertOk()
                ->assertSee('Nama Tamu');
        }
    }

    public function test_php_upload_is_rejected_by_template_request(): void
    {
        Storage::fake('public');
        $category = TemplateCategory::factory()->create();

        Permission::findOrCreate('templates.manage');
        $user = \App\Models\User::factory()->create();
        $role = Role::findOrCreate('admin');
        $role->givePermissionTo('templates.manage');
        $user->assignRole($role);
        $this->actingAs($user);

        $response = $this->post('/admin/templates', [
            'category_id' => $category->id,
            'name' => 'Template Aman',
            'slug' => 'template-aman',
            'registry_key' => 'minimalist-elegant',
            'event_type' => 'Wedding',
            'price' => 149000,
            'is_active' => true,
            'thumbnail' => UploadedFile::fake()->create('berbahaya.php', 100, 'application/x-httpd-php'),
        ]);

        $response->assertSessionHasErrors('thumbnail');
        $this->assertDatabaseMissing('templates', ['slug' => 'template-aman']);
    }

    public function test_duplicate_and_archive_are_available_to_authenticated_admin_route(): void
    {
        Permission::findOrCreate('templates.manage');
        $user = \App\Models\User::factory()->create();
        $role = Role::findOrCreate('admin');
        $role->givePermissionTo('templates.manage');
        $user->assignRole($role);
        $this->actingAs($user);
        $template = Template::factory()->create([
            'name' => 'Template Asli',
            'slug' => 'template-asli',
            'registry_key' => 'minimalist-elegant',
            'is_active' => true,
        ]);

        $this->post('/admin/templates/'.$template->id.'/duplicate')
            ->assertRedirect();

        $this->assertDatabaseHas('templates', [
            'slug' => 'template-asli-salinan',
            'is_active' => false,
        ]);

        $this->post('/admin/templates/'.$template->id.'/archive')
            ->assertRedirect();

        $this->assertDatabaseHas('templates', [
            'id' => $template->id,
            'is_active' => false,
        ]);
    }
}
