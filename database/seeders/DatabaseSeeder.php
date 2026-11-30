<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Faq;
use App\Models\Package;
use App\Models\PackageFeature;
use App\Models\Page;
use App\Models\Portfolio;
use App\Models\Setting;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Models\Testimonial;
use App\Services\PublicCmsService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',
            'users.view', 'users.manage',
            'templates.view', 'templates.manage',
            'packages.manage', 'vouchers.manage',
            'orders.view', 'orders.manage', 'payments.verify',
            'cms.manage', 'settings.manage',
            'accounting.view', 'accounting.manage',
            'withdrawals.approve', 'withdrawals.manage',
            'security.manage', 'audit.view',
        ];
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        foreach (['super-admin', 'admin', 'accounting', 'user'] as $role) {
            Role::findOrCreate($role);
        }

        Role::findOrCreate('super-admin')->givePermissionTo(Permission::all());
        Role::findOrCreate('admin')->givePermissionTo([
            'dashboard.view', 'users.view', 'users.manage',
            'templates.view', 'templates.manage', 'packages.manage',
            'vouchers.manage', 'orders.view', 'orders.manage',
            'payments.verify', 'cms.manage', 'settings.manage', 'audit.view',
        ]);
        Role::findOrCreate('accounting')->givePermissionTo([
            'accounting.view', 'accounting.manage',
            'withdrawals.manage',
        ]);

        $categories = [
            ['Elegant', 'elegant'],
            ['Romantis', 'romantis'],
            ['Premium', 'premium'],
            ['Tradisional', 'tradisional'],
            ['Modern', 'modern'],
        ];

        $categoryModels = [];
        foreach ($categories as $index => [$name, $slug]) {
            $categoryModels[$slug] = TemplateCategory::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'is_active' => true, 'sort_order' => $index]
            );
        }

        $templates = [
            ['Minimalist Elegant', 'minimalist-elegant', 'minimalist-elegant', 'Elegant', 'Wedding', 149000, true, true],
            ['Floral Romantic', 'floral-romantic', 'floral-romantic', 'Romantis', 'Wedding', 0, false, true],
            ['Classic Luxury', 'classic-luxury', 'classic-luxury', 'Premium', 'Wedding', 249000, true, true],
            ['Traditional Javanese', 'traditional-javanese', 'traditional-javanese', 'Tradisional', 'Wedding', 199000, true, false],
            ['Modern Contemporary', 'modern-contemporary', 'modern-contemporary', 'Modern', 'Wedding', 149000, true, false],
        ];

        foreach ($templates as $index => [$name, $slug, $registryKey, $categoryName, $eventType, $price, $premium, $featured]) {
            $category = collect($categoryModels)->first(fn ($item) => strtolower($item->name) === strtolower($categoryName));
            Template::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $category?->id,
                    'name' => $name,
                    'registry_key' => $registryKey,
                    'event_type' => $eventType,
                    'description' => 'Desain elegan dengan tipografi berkarakter, galeri foto, cerita perjalanan, RSVP, dan amplop digital.',
                    'short_description' => 'Undangan digital siap dipublikasi dengan tampilan responsif.',
                    'price' => $price,
                    'is_premium' => $premium,
                    'is_featured' => $featured,
                    'is_active' => true,
                    'sort_order' => $index,
                ]
            );
        }

        $packageData = [
            ['Gratis', 'gratis', 0, 1, 50, 5, false],
            ['Essential', 'essential', 149000, 3, 150, 15, false],
            ['Signature', 'signature', 249000, 10, 500, 50, true],
        ];

        foreach ($packageData as $index => [$name, $slug, $price, $invitations, $guests, $gallery, $featured]) {
            $package = Package::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'price' => $price,
                    'invitation_quota' => $invitations,
                    'guest_quota' => $guests,
                    'gallery_quota' => $gallery,
                    'is_featured' => $featured,
                    'is_active' => true,
                    'sort_order' => $index,
                ]
            );

            $features = [
                'Template undangan',
                'Galeri foto',
                'Daftar tamu & QR',
                'RSVP & ucapan',
                'Amplop digital',
                'Musik latar',
                'Hapus merek',
                'Dukungan prioritas',
            ];

            foreach ($features as $featureIndex => $feature) {
                PackageFeature::query()->updateOrCreate(
                    ['package_id' => $package->id, 'name' => $feature],
                    ['is_included' => $slug === 'signature' || ($slug === 'essential' && $featureIndex < 6) || ($slug === 'gratis' && $featureIndex < 4), 'sort_order' => $featureIndex]
                );
            }
        }

        Banner::query()->updateOrCreate(['sort_order' => 0], [
            'title' => 'Undangan untuk hari istimewa',
            'subtitle' => 'Cerita cinta Anda, dibungkus indah.',
            'cta_label' => 'Buat Undangan',
            'cta_url' => '/templates',
            'is_active' => true,
        ]);

        foreach ([
            ['Berapa lama undangan dapat dibuat?', 'Undangan dapat disiapkan dalam hitungan menit setelah detail acara dilengkapi.'],
            ['Bisakah mengubah template?', 'Anda dapat memilih ulang template dari halaman Template Saya.'],
            ['Apakah dapat dibagikan via WhatsApp?', 'Ya, tautan undangan dapat langsung dibagikan ke WhatsApp.'],
        ] as $index => [$question, $answer]) {
            Faq::query()->updateOrCreate(['question' => $question], ['answer' => $answer, 'is_active' => true, 'sort_order' => $index]);
        }

        foreach ([
            ['Rania & Bima', 'Wedding'],
            ['Nabila & Reza', 'Wedding'],
            ['Ayu & Dimas', 'Lamaran'],
        ] as $index => [$title, $eventType]) {
            Portfolio::query()->updateOrCreate(['title' => $title], ['event_type' => $eventType, 'is_active' => true, 'sort_order' => $index]);
        }

        foreach ([
            ['Pasangan Elora', 'Prosesnya sangat mudah. Undangannya terasa personal dan elegan.'],
            ['Pengguna Elora', 'Kami bisa membagikannya ke seluruh keluarga hanya dengan satu tautan.'],
        ] as $index => [$name, $quote]) {
            Testimonial::query()->updateOrCreate(['name' => $name], ['quote' => $quote, 'is_active' => true, 'sort_order' => $index]);
        }

        foreach ([
            'terms' => [
                'title' => 'Syarat dan Ketentuan',
                'content' => "Penggunaan Platform\nPengguna bertanggung jawab atas konten undangan yang diterbitkan.\n\nPembayaran\nHarga dan masa aktif paket ditampilkan sebelum transaksi.",
            ],
            'privacy' => [
                'title' => 'Kebijakan Privasi',
                'content' => "Informasi yang Dikumpulkan\nPlatform memproses data akun dan detail undangan.\n\nPenggunaan Data\nData digunakan untuk operasional, dukungan, pembayaran, dan keamanan.",
            ],
        ] as $slug => $page) {
            Page::query()->updateOrCreate(['slug' => $slug], [
                'title' => $page['title'],
                'content' => $page['content'],
                'meta_title' => $page['title'].' - Elora Invitation',
                'meta_description' => $page['title'].' Elora Invitation.',
                'is_published' => true,
            ]);
        }

        Setting::query()->updateOrCreate(
            ['key' => 'homepage.sections'],
            ['value' => json_encode(['hero', 'stats', 'features', 'templates', 'how-to', 'pricing', 'portfolio', 'testimonials', 'faq'])]
        );

        PublicCmsService::forgetCache();

        $this->call(DemoDataSeeder::class);
        $this->call(InvitationGuestDemoSeeder::class);
    }
}
