<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\InvitationContent;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DynamicTemplateManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['templates.view', 'templates.manage'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
        Role::findOrCreate('admin', 'web')->syncPermissions(['templates.view', 'templates.manage']);
        Role::findOrCreate('super-admin', 'web')->givePermissionTo(['templates.view', 'templates.manage']);
        Role::findOrCreate('accounting', 'web');
        Role::findOrCreate('user', 'web');
    }

    public function test_static_template_creation_persists_and_validation_errors_are_visible(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $category = TemplateCategory::factory()->create();

        $invalidResponse = $this->actingAs($admin)
            ->from(route('admin.templates.index', ['create' => 1]))
            ->followingRedirects()
            ->post(route('admin.templates.store'), [
                'source_type' => 'registry',
                'publication_status' => 'published',
                'category_id' => $category->id,
                'name' => 'Template Uji',
                'slug' => 'Template Tidak Valid',
                'registry_key' => 'minimalist-elegant',
                'event_type' => 'Wedding',
                'price' => 0,
                'usage_quota' => 3,
            ])
            ->assertOk()
            ->assertSee('Template belum tersimpan.');
        $this->assertDatabaseMissing('templates', ['name' => 'Template Uji']);

        $response = $this->actingAs($admin)
            ->post(route('admin.templates.store'), [
                'source_type' => 'registry',
                'publication_status' => 'published',
                'category_id' => $category->id,
                'name' => 'Template Uji',
                'slug' => 'template-uji',
                'registry_key' => 'minimalist-elegant',
                'event_type' => 'Wedding',
                'price' => 0,
                'usage_quota' => 3,
                'thumbnail' => UploadedFile::fake()->image('cover.png'),
                'preview' => UploadedFile::fake()->image('preview.png'),
            ]);
        $this->assertStringStartsWith(route('admin.templates.index'), $response->getTargetUrl());
        $response->assertRedirect();

        $template = Template::query()->where('slug', 'template-uji')->firstOrFail();
        $this->assertSame($category->id, $template->category_id);
        $this->assertSame(3, $template->usage_quota);
        $this->assertTrue($template->is_active);
        $this->assertSame('#9d8663', $template->visual_config['settings']['primary']['default']);
        Storage::disk('public')->assertExists($template->thumbnail_path);
        Storage::disk('public')->assertExists($template->preview_path);

        $this->actingAs($admin)
            ->post(route('admin.templates.duplicate', $template))
            ->assertRedirect();
        $duplicate = Template::query()->where('slug', 'template-uji-salinan')->firstOrFail();
        $this->delete(route('admin.templates.destroy', $duplicate))->assertRedirect();
        Storage::disk('public')->assertExists($template->thumbnail_path);
        Storage::disk('public')->assertExists($template->preview_path);

        $this->get(route('admin.templates.index'))
            ->assertOk()
            ->assertSee('Template Uji');
    }

    public function test_admin_uploads_private_dynamic_template_and_detected_components_render_without_blade_execution(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $admin = $this->admin();
        $source = <<<'BLADE'
<main class="cover"><h1><x-invitation-field name="bride_name" type="text" label="Mempelai Wanita" required="true" /></h1><a href="//example.invalid">Tautan eksternal</a><p><x-invitation-field name="fixed_note" type="textarea" label="Catatan" default="Selamat datang" editable="false" /></p></main>
BLADE;

        $response = $this->actingAs($admin)
            ->post(route('admin.templates.store'), [
                'source_type' => 'dynamic',
                'publication_status' => 'draft',
                'name' => 'Dinamis Aman',
                'slug' => 'dinamis-aman',
                'registry_key' => '',
                'category_id' => '',
                'event_type' => 'Wedding',
                'description' => 'Template dinamis',
                'short_description' => 'Template uji',
                'price' => 0,
                'usage_quota' => 2,
                'source_blade' => UploadedFile::fake()->createWithContent('dynamic.blade.php', $source),
            ]);
        $this->assertStringStartsWith(route('admin.templates.index'), $response->getTargetUrl());
        $response->assertRedirect();

        $this->assertDatabaseHas('templates', ['slug' => 'dinamis-aman']);
        $template = Template::query()->where('slug', 'dinamis-aman')->with('currentVersion')->firstOrFail();
        $version = $template->currentVersion;
        $this->assertNotNull($version);
        $this->assertSame('dynamic', $template->source_type);
        $this->assertNull($template->registry_key);
        $this->assertSame([], $template->visual_config['sections']);
        $this->assertSame(
            ['primary', 'secondary', 'accent', 'font_heading', 'font_body'],
            array_keys($template->visual_config['settings'])
        );
        $this->assertFalse($template->is_active);
        $this->assertSame(['bride_name', 'fixed_note'], array_column($version->components, 'key'));
        $this->assertSame('text', $version->components[0]['type']);
        Storage::disk('local')->assertExists($version->source_path);
        Storage::disk('public')->assertMissing($version->source_path);

        $this->get(route('admin.templates.index'))
            ->assertOk()
            ->assertSee('Dinamis Aman')
            ->assertSee('Draft');
        $this->get(route('admin.templates.preview', $template))
            ->assertOk()
            ->assertSee('Selamat datang')
            ->assertDontSee('href="//example.invalid', false)
            ->assertDontSee('x-invitation-field');
        $this->get(route('public.template.dynamic-preview', $template->slug))->assertNotFound();

        $this->post(route('admin.templates.publish', $template))->assertRedirect();
        $this->get(route('public.template.dynamic-preview', $template->slug))
            ->assertOk()
            ->assertSee('Selamat datang');
    }

    public function test_unsafe_or_invalid_dynamic_source_is_rejected(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        foreach ([
            ['wrong-extension.php', '<x-invitation-field name="name" type="text" label="Nama" />'],
            ['unsafe.blade.php', '<?php echo "not executed"; ?><x-invitation-field name="name" type="text" label="Nama" />'],
            ['missing-field.blade.php', '<main>Template tanpa declaration</main>'],
            ['too-large.blade.php', str_repeat('a', 524289).'<x-invitation-field name="name" type="text" label="Nama" />'],
        ] as [$filename, $content]) {
            $this->actingAs($admin)
                ->post(route('admin.templates.store'), [
                    'source_type' => 'dynamic',
                    'publication_status' => 'draft',
                    'name' => 'Source Ditolak',
                    'slug' => 'source-ditolak',
                    'event_type' => 'Wedding',
                    'price' => 0,
                    'usage_quota' => 1,
                    'source_blade' => UploadedFile::fake()->createWithContent($filename, $content),
                ])
                ->assertSessionHasErrors('source_blade');
        }

        $this->assertDatabaseCount('templates', 0);
        $this->assertDatabaseCount('template_versions', 0);
    }

    public function test_user_can_edit_only_their_dynamic_components_and_existing_invitation_keeps_its_version(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $admin = $this->admin();
        $template = $this->createDynamicTemplate($admin, 'template-version-one', 'Versi desain satu');
        $this->post(route('admin.templates.publish', $template))->assertRedirect();

        $user = $this->user();
        $this->actingAs($user)
            ->post(route('invitation.create'), ['template_id' => $template->id])
            ->assertRedirect();
        $invitation = Invitation::query()->where('user_id', $user->id)->firstOrFail();
        $originalVersionId = $invitation->template_version_id;
        $this->assertNotNull($originalVersionId);
        $this->get(route('invitation.public', $invitation->slug))->assertNotFound();

        $this->actingAs($user)
            ->get(route('invitation.editor', $invitation))
            ->assertOk()
            ->assertSee('name="custom_fields[bride_name]"', false)
            ->assertDontSee('name="custom_fields[fixed_note]"', false)
            ->assertSee('Terkunci oleh admin');

        $this->actingAs($user)
            ->from(route('invitation.editor', $invitation))
            ->post(route('invitation.publish', $invitation))
            ->assertRedirect(route('invitation.editor', $invitation))
            ->assertSessionHasErrors('publish');

        $this->put(route('invitation.tab.save', [$invitation, 'custom-fields']), [
            'custom_fields' => ['bride_name' => 'Nadia'],
        ])->assertOk()->assertJson(['saved' => true]);
        $this->assertDatabaseHas('invitation_contents', [
            'invitation_id' => $invitation->id,
            'tab' => 'custom-fields',
        ]);
        $saved = InvitationContent::query()
            ->where('invitation_id', $invitation->id)
            ->where('tab', 'custom-fields')
            ->firstOrFail();
        $this->assertSame('Nadia', $saved->data['custom_fields']['bride_name']);
        $this->assertSame('Tetap aman', $saved->data['custom_fields']['fixed_note']);

        $this->putJson(route('invitation.tab.save', [$invitation, 'custom-fields']), [
            'custom_fields' => ['bride_name' => 'Nadia', 'fixed_note' => 'Manipulasi'],
        ])->assertUnprocessable()->assertJsonValidationErrors('custom_fields');

        $this->post(route('invitation.publish', $invitation))->assertRedirect();
        $otherUser = $this->user();
        $this->actingAs($otherUser)
            ->put(route('invitation.tab.save', [$invitation, 'custom-fields']), [
                'custom_fields' => ['bride_name' => 'Tidak berhak'],
            ])
            ->assertForbidden();

        $newSource = <<<'BLADE'
<main><h1>Versi desain dua</h1><x-invitation-field name="bride_name" type="text" label="Nama mempelai baru" required="true" /></main>
BLADE;
        $this->actingAs($admin)
            ->put(route('admin.templates.update', $template), [
                'source_type' => 'dynamic',
                'publication_status' => 'published',
                'name' => $template->name,
                'slug' => $template->slug,
                'event_type' => $template->event_type,
                'description' => $template->description,
                'short_description' => $template->short_description,
                'price' => $template->price,
                'usage_quota' => $template->usage_quota,
                'source_blade' => UploadedFile::fake()->createWithContent('version-two.blade.php', $newSource),
                'components' => ['bride_name' => ['label' => 'Nama mempelai baru', 'order' => 0, 'required' => 1, 'editable' => 1, 'active' => 1]],
            ])->assertRedirect();

        $this->assertDatabaseCount('template_versions', 2);
        $this->assertSame($originalVersionId, $invitation->fresh()->template_version_id);
        $this->actingAs($user)
            ->get(route('invitation.preview', $invitation))
            ->assertOk()
            ->assertSee('Versi desain satu')
            ->assertSee('Nadia')
            ->assertDontSee('Versi desain dua');
        $this->get(route('invitation.public', $invitation->slug))
            ->assertOk()
            ->assertSee('Versi desain satu')
            ->assertSee('Nadia')
            ->assertDontSee('Versi desain dua');
    }

    public function test_only_admin_and_super_admin_can_manage_template_upload_routes(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)
            ->get(route('admin.templates.index'))
            ->assertOk();

        $superAdmin = User::factory()->create(['email_verified_at' => now()]);
        $superAdmin->assignRole('super-admin');
        $this->actingAs($superAdmin)
            ->get(route('admin.templates.index'))
            ->assertOk();
        $this->post(route('admin.templates.store'), [
            'source_type' => 'registry',
            'publication_status' => 'published',
            'name' => 'Template Super Admin',
            'slug' => 'template-super-admin',
            'registry_key' => 'minimalist-elegant',
            'event_type' => 'Wedding',
            'price' => 0,
            'usage_quota' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('templates', ['slug' => 'template-super-admin']);

        foreach (['user', 'accounting'] as $roleName) {
            $user = User::factory()->create(['email_verified_at' => now()]);
            $user->assignRole($roleName);
            $this->actingAs($user)
                ->get(route('admin.templates.index'))
                ->assertForbidden();
            $this->post(route('admin.templates.store'), [])->assertForbidden();
        }
    }

    private function createDynamicTemplate(User $admin, string $slug, string $designText): Template
    {
        $source = '<main><h1>'.$designText.'</h1><x-invitation-field name="bride_name" type="text" label="Mempelai wanita" required="true" /><x-invitation-field name="fixed_note" type="textarea" label="Catatan" default="Tetap aman" editable="false" /></main>';

        $this->actingAs($admin)
            ->post(route('admin.templates.store'), [
                'source_type' => 'dynamic',
                'publication_status' => 'draft',
                'name' => 'Template '.$slug,
                'slug' => $slug,
                'event_type' => 'Wedding',
                'price' => 0,
                'usage_quota' => 2,
                'source_blade' => UploadedFile::fake()->createWithContent($slug.'.blade.php', $source),
            ])
            ->assertRedirect();

        return Template::query()->where('slug', $slug)->firstOrFail();
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('admin');

        return $admin;
    }

    private function user(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('user');

        return $user;
    }
}
