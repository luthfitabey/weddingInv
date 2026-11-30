<?php

namespace Tests\Feature;

use App\Models\Template;
use App\Models\TemplateCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_displays_seeded_templates_and_filters_by_category(): void
    {
        $category = TemplateCategory::factory()->create(['name' => 'Elegant', 'slug' => 'elegant']);
        Template::factory()->create([
            'category_id' => $category->id,
            'name' => 'Minimalist Elegance',
            'slug' => 'minimalist-elegance',
            'price' => 149000,
        ]);

        $this->get('/templates')->assertOk()->assertSee('Minimalist Elegance');
        $this->get('/templates?category=elegant')->assertOk()->assertSee('Minimalist Elegance');
        $this->get('/templates?search=tidak-ada')->assertOk()->assertSee('Template tidak ditemukan');
    }

    public function test_template_detail_and_missing_template_return_expected_status(): void
    {
        $category = TemplateCategory::factory()->create();
        $template = Template::factory()->create([
            'category_id' => $category->id,
            'name' => 'Classic Detail',
            'slug' => 'classic-detail',
        ]);

        $this->get('/templates/'.$template->slug)
            ->assertOk()
            ->assertSee('Classic Detail');

        $this->get('/templates/template-tidak-ada')->assertNotFound();
    }

    public function test_contact_message_is_saved(): void
    {
        $this->post('/contact', [
            'name' => 'Nadya',
            'email' => 'nadya@example.com',
            'subject' => 'Pertanyaan paket',
            'message' => 'Saya ingin mengetahui paket Signature.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Nadya',
            'email' => 'nadya@example.com',
            'status' => 'new',
        ]);
    }

    public function test_contact_validation_rejects_invalid_data(): void
    {
        $this->post('/contact', [
            'name' => '',
            'email' => 'bukan-email',
            'message' => 'pendek',
        ])->assertSessionHasErrors(['name', 'email', 'message']);
    }

    public function test_public_metadata_endpoints_are_available(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:', false);
    }
}
