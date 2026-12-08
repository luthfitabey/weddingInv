<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Models\User;
use App\Services\PublicCmsService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_displays_public_landing_page_instead_of_mockup_index(): void
    {
        $response = $this->get('/')
            ->assertOk()
            ->assertSee('Every Love Story Deserves a')
            ->assertSee('Abadikan momen istimewamu')
            ->assertSee('Buat Undangan')
            ->assertSee('Jelajahi Template')
            ->assertSee('alt="Elea\'s Invitation"', false)
            ->assertSee('images/eleas-invitation-logo.png', false)
            ->assertDontSee('Indeks Semua Halaman Mockup');

        $this->assertSame(1, preg_match_all('/<h1(?:\\s|>)/', $response->getContent()));
        $this->assertSame(url('/'), route('public.home'));
    }

    public function test_homepage_cache_round_trips_without_serializing_eloquent_collections(): void
    {
        config(['cache.default' => 'file']);
        $cache = Cache::store('file');
        $cache->forget(PublicCmsService::CACHE_KEY);

        try {
            $this->get('/')->assertOk();
            $this->assertIsString($cache->get(PublicCmsService::CACHE_KEY));
            $this->get('/')->assertOk();
        } finally {
            $cache->forget(PublicCmsService::CACHE_KEY);
        }
    }

    public function test_default_homepage_follows_the_recommended_user_journey(): void
    {
        $sections = PublicCmsService::normalizeHomepageSections(null);

        $this->assertSame('hero', $sections[0]);
        $this->assertSame('final-cta', $sections[count($sections) - 1]);
        $this->assertLessThan(array_search('management', $sections, true), array_search('stats', $sections, true));
        $this->assertLessThan(array_search('how-to', $sections, true), array_search('templates', $sections, true));
        $this->assertLessThan(array_search('final-cta', $sections, true), array_search('faq', $sections, true));
    }

    public function test_stats_section_is_hidden_when_there_is_no_real_data(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Elea dalam Angka');
    }

    public function test_legacy_default_homepage_sections_are_upgraded_without_overriding_custom_order(): void
    {
        Setting::query()->create([
            'key' => 'homepage.sections',
            'value' => json_encode(['hero', 'stats', 'features', 'templates', 'how-to', 'pricing', 'portfolio', 'testimonials', 'faq']),
        ]);
        PublicCmsService::forgetCache();

        $this->get('/')
            ->assertOk()
            ->assertSee('Bayangkan undangan Anda, sebelum dibagikan.')
            ->assertSee('Make Your Special Day Unforgettable.');

        $customSections = ['faq', 'templates', 'hero'];
        $this->assertSame($customSections, PublicCmsService::normalizeHomepageSections($customSections));
    }

    public function test_demo_database_seeder_is_repeatable_and_creates_a_published_invitation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('orders', 4);
        $this->assertDatabaseCount('invitations', 2);
        $this->assertDatabaseHas('users', ['email' => 'demo.user@example.test']);
        $this->assertDatabaseHas('orders', [
            'invoice_number' => 'DEMO-INV-2026-001',
            'status' => 'paid',
        ]);

        $this->get('/invitation/demo-aditya-kirana?to=Nadya')
            ->assertOk()
            ->assertSee('Nadya')
            ->assertSee('Aditya')
            ->assertSee('Akad Nikah');
    }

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

    public function test_homepage_only_features_published_active_templates_and_links_to_real_detail_pages(): void
    {
        $category = TemplateCategory::factory()->create(['name' => 'Editorial', 'slug' => 'editorial']);
        $published = Template::factory()->create([
            'category_id' => $category->id,
            'name' => 'Published Editorial',
            'slug' => 'published-editorial',
            'publication_status' => 'published',
            'is_active' => true,
        ]);
        Template::factory()->create([
            'name' => 'Draft Template',
            'slug' => 'draft-template',
            'publication_status' => 'draft',
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Published Editorial')
            ->assertSee(route('public.template', $published->slug), false)
            ->assertSee(route('public.templates', ['category' => $category->slug]), false)
            ->assertDontSee('Draft Template');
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

    public function test_unpublished_legal_pages_show_a_clear_status_and_are_excluded_from_sitemap(): void
    {
        Page::query()->create([
            'title' => 'Syarat dan Ketentuan',
            'slug' => 'terms',
            'content' => Page::LEGAL_DRAFT_PLACEHOLDER,
            'is_published' => true,
        ]);

        $this->get('/terms')
            ->assertOk()
            ->assertSee('Syarat dan Ketentuan belum dipublikasikan')
            ->assertSee('bukan kebijakan resmi')
            ->assertDontSee(Page::LEGAL_DRAFT_PLACEHOLDER);
        $this->get('/privacy')
            ->assertOk()
            ->assertSee('Kebijakan Privasi belum dipublikasikan')
            ->assertSee('bukan kebijakan resmi');
        $this->get('/register')
            ->assertOk()
            ->assertSee('dokumen tersebut belum tersedia untuk ditinjau');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee('<loc>'.url('/terms').'</loc>', false)
            ->assertDontSee('<loc>'.url('/privacy').'</loc>', false);
    }

    public function test_published_legal_pages_render_and_are_in_sitemap(): void
    {
        foreach (['terms' => 'Naskah syarat yang disetujui.', 'privacy' => 'Naskah privasi yang disetujui.'] as $slug => $content) {
            Page::query()->create([
                'title' => $slug === 'terms' ? 'Syarat' : 'Privasi',
                'slug' => $slug,
                'content' => $content,
                'is_published' => true,
            ]);
        }

        $this->get('/terms')->assertOk()->assertSee('Naskah syarat yang disetujui.');
        $this->get('/privacy')->assertOk()->assertSee('Naskah privasi yang disetujui.');
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.url('/terms').'</loc>', false)
            ->assertSee('<loc>'.url('/privacy').'</loc>', false);
    }

    public function test_template_detail_links_to_existing_preview_and_purchase_and_preserves_guest_intent(): void
    {
        $template = Template::factory()->create([
            'registry_key' => array_key_first(config('invitation_templates')),
            'slug' => 'launch-template',
            'price' => 149000,
            'is_premium' => true,
        ]);
        $checkoutUrl = route('purchase.checkout', $template->slug);
        $previewUrl = route('public.template.preview', $template->registry_key);

        $this->get(route('public.template', $template->slug))
            ->assertOk()
            ->assertSee('href="'.$checkoutUrl.'"', false)
            ->assertSee('href="'.$previewUrl.'"', false)
            ->assertDontSee('data-mockup-action>Beli Template', false);
        $this->get($previewUrl)->assertOk();

        $this->get($checkoutUrl)->assertRedirect(route('login'));
        $user = User::factory()->create([
            'email' => 'launch@example.test',
            'password' => 'password',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect($checkoutUrl);
    }

    public function test_guest_can_preview_free_template_and_register_to_use_it(): void
    {
        $template = Template::factory()->create([
            'slug' => 'free-guest-template',
            'is_premium' => false,
            'price' => 0,
        ]);

        $this->get(route('public.template', $template->slug))
            ->assertOk()
            ->assertSee(route('register'), false)
            ->assertSee('Daftar untuk Menggunakan Gratis');
    }

    public function test_contact_page_uses_only_valid_website_contact_settings(): void
    {
        Setting::query()->create(['key' => 'brand.contact_email', 'value' => 'help@example.test']);
        Setting::query()->create(['key' => 'brand.whatsapp', 'value' => '081234567890']);
        PublicCmsService::forgetCache();

        $this->get('/contact')
            ->assertOk()
            ->assertSee('mailto:help@example.test', false)
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertDontSee('halo@elora.mockup')
            ->assertDontSee('812 3456 7890');

        Setting::query()->updateOrCreate(['key' => 'brand.contact_email'], ['value' => 'invalid']);
        Setting::query()->updateOrCreate(['key' => 'brand.whatsapp'], ['value' => 'not-a-number']);
        PublicCmsService::forgetCache();
        $this->get('/contact')->assertOk()->assertSee('Informasi kontak belum tersedia.');
    }

    public function test_pricing_page_links_to_real_package_checkout(): void
    {
        $package = Package::query()->create([
            'name' => 'Signature',
            'slug' => 'signature-pricing',
            'price' => 79000,
            'is_active' => true,
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get('/pricing')
            ->assertOk()
            ->assertSee('Pilih Paket')
            ->assertSee(route('purchase.package.checkout', $package->slug), false)
            ->assertDontSee('Paket belum dapat dibeli secara online.');
    }
}
