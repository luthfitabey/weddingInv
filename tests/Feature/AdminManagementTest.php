<?php

namespace Tests\Feature;

use App\Enums\InvitationStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\AdminActivityLog;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Services\AccessService;
use App\Services\OrderService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private const PERMISSIONS = [
        'dashboard.view', 'users.view', 'users.manage',
        'templates.view', 'templates.manage', 'music.manage', 'packages.manage',
        'vouchers.manage', 'orders.view', 'orders.manage',
        'payments.verify', 'cms.manage', 'settings.manage', 'audit.view',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission);
        }
        Role::findOrCreate('admin')->syncPermissions(self::PERMISSIONS);
        Role::findOrCreate('user');
        Role::findOrCreate('super-admin');
    }

    public function test_dashboard_statistics_and_period_filter_use_database_records(): void
    {
        $admin = $this->admin();
        $activity = AdminActivityLog::query()->create([
            'actor_id' => $admin->id,
            'action' => 'admin.music.created',
        ]);
        $user = User::factory()->create(['created_at' => now()->subDays(2)]);
        $template = Template::factory()->create(['price' => 149000]);
        Package::query()->create([
            'name' => 'Test Package',
            'slug' => 'test-package',
            'price' => 99000,
        ]);
        Invitation::query()->create([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'title' => 'Undangan Satu',
            'slug' => 'undangan-satu',
            'event_type' => 'Wedding',
            'status' => InvitationStatus::Published,
            'published_at' => now(),
        ]);
        $paid = Order::factory()->create([
            'user_id' => $user->id,
            'status' => OrderStatus::Paid,
            'total' => 129000,
            'paid_at' => now()->subDay(),
        ]);
        $paid->items()->create(['template_id' => $template->id, 'name' => $template->name, 'unit_price' => 149000, 'quantity' => 1]);
        $pending = Order::factory()->create(['user_id' => $user->id, 'status' => OrderStatus::Pending]);
        $pending->items()->create(['template_id' => $template->id, 'name' => $template->name, 'unit_price' => 149000, 'quantity' => 2]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['period' => '7d']));
        $response->assertOk()->assertViewHas('stats', function (array $stats): bool {
            return $stats['users'] === 2
                && $stats['active_users'] === 2
                && $stats['invitations'] === 1
                && $stats['published_invitations'] === 1
                && $stats['templates'] === 1
                && $stats['template_sales'] === 1
                && $stats['packages'] === 1
                && $stats['orders'] === 2
                && $stats['pending_orders'] === 1
                && $stats['paid_orders'] === 1
                && $stats['revenue'] === 129000;
        });
        $response->assertViewHas('chart', fn (array $chart) => count($chart['labels']) === 7);
        $response->assertViewHas('recentActivity', fn ($activities) => $activities->contains('id', $activity->id));
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_user_management_filters_suspends_and_sends_a_secure_reset_link(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $target = User::factory()->create();
        $target->assignRole('user');

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => $target->email, 'role' => 'user', 'status' => 'active']))
            ->assertOk()
            ->assertSee($target->email);

        $this->patch(route('admin.users.status', $target), ['action' => 'suspend', 'reason' => 'Perlu peninjauan'])
            ->assertRedirect();
        $this->assertFalse($target->fresh()->is_active);
        $this->assertNotNull($target->fresh()->suspended_at);
        $this->assertDatabaseHas('admin_activity_logs', ['subject_user_id' => $target->id, 'action' => 'admin.users.status']);

        $this->post(route('admin.users.password-reset', $target))->assertRedirect();
        Notification::assertSentTo($target, ResetPassword::class);
        $this->get(route('admin.users.show', $target))->assertOk()->assertSee('Riwayat Transaksi');
    }

    public function test_admin_routes_require_permissions_and_admin_cannot_suspend_self(): void
    {
        $admin = $this->admin();
        Role::findByName('admin')->syncPermissions(['dashboard.view']);
        $limited = User::factory()->create();
        $limited->assignRole('admin');

        $this->actingAs($limited)->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.users.index'))->assertForbidden();

        Role::findByName('admin')->syncPermissions(self::PERMISSIONS);
        $this->actingAs($admin)
            ->patch(route('admin.users.status', $admin), ['action' => 'deactivate'])
            ->assertSessionHasErrors('action');
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_package_and_voucher_crud_keep_price_snapshots_and_reserve_quota_atomically(): void
    {
        $admin = $this->admin();
        $category = TemplateCategory::factory()->create();
        $template = Template::factory()->create(['category_id' => $category->id, 'price' => 149000, 'is_premium' => true]);

        $this->actingAs($admin)->post(route('admin.packages.store'), [
            'name' => 'Paket Basic', 'slug' => 'paket-basic', 'price' => 99000,
            'invitation_quota' => 2, 'guest_quota' => 100, 'gallery_quota' => 10,
            'template_quota' => 2, 'duration_days' => 30, 'promotional_price' => 79000,
            'promotion_starts_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'promotion_ends_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'sort_order' => 1, 'is_active' => 1, 'features_text' => "RSVP\n-QR Code",
        ])->assertRedirect();
        $package = Package::query()->where('slug', 'paket-basic')->with('features')->firstOrFail();
        $this->assertSame(79000, $package->current_price);
        $this->assertFalse($package->features->firstWhere('name', 'QR Code')->is_included);

        $templateOrder = app(OrderService::class)->create($this->user()->id, $template->slug);
        $template->update(['price' => 179000]);
        $this->assertSame(149000, $templateOrder->items->first()->unit_price);
        $this->assertSame(149000, $templateOrder->items->first()->product_snapshot['subtotal']);

        $this->post(route('admin.vouchers.store'), [
            'code' => 'elea50', 'type' => 'percentage', 'value' => 50,
            'minimum_order' => 0, 'maximum_discount' => 10000, 'quota' => 1,
            'per_user_limit' => 1, 'starts_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'expires_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'eligible_templates_present' => 1, 'eligible_template_ids' => [$template->id],
            'eligible_categories_present' => 1, 'eligible_category_ids' => [$category->id],
            'is_active' => 1,
        ])->assertRedirect();
        $voucher = Voucher::query()->where('code', 'ELEA50')->firstOrFail();
        $user = $this->user();
        $order = app(OrderService::class)->create($user->id, $template->slug, 'elea50');
        $this->assertSame(10000, $order->discount);
        $this->assertSame(0, $voucher->fresh()->used_count);
        $this->assertSame('reserved', VoucherRedemption::query()->where('order_id', $order->id)->value('status'));

        try {
            app(OrderService::class)->create($user->id, $template->slug, 'ELEA50');
            $this->fail('The per-user/global voucher quota must block a second reservation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('voucher', $exception->errors());
        }

        $this->actingAs($admin)->delete(route('admin.vouchers.destroy', $voucher))->assertRedirect();
        $this->assertDatabaseHas('vouchers', ['id' => $voucher->id, 'is_active' => false]);
        $this->assertDatabaseHas('voucher_redemptions', ['order_id' => $order->id, 'voucher_id' => $voucher->id]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'voucher_id' => $voucher->id]);
        try {
            $voucher->delete();
            $this->fail('A voucher with redemption history must be protected by its foreign key.');
        } catch (QueryException) {
            $this->assertDatabaseHas('voucher_redemptions', ['order_id' => $order->id, 'voucher_id' => $voucher->id]);
        }

        $unusedVoucher = Voucher::factory()->create();
        $this->delete(route('admin.vouchers.destroy', $unusedVoucher))->assertRedirect();
        $this->assertDatabaseMissing('vouchers', ['id' => $unusedVoucher->id]);
    }

    public function test_paid_package_requires_a_duration_and_template_quota_is_explicit(): void
    {
        $admin = $this->admin();
        $attributes = [
            'name' => 'Paket Baru',
            'slug' => 'paket-baru',
            'price' => 99000,
            'template_quota' => 0,
            'invitation_quota' => 1,
            'guest_quota' => 50,
            'gallery_quota' => 5,
            'sort_order' => 1,
            'features_text' => '',
        ];

        $this->actingAs($admin)
            ->post(route('admin.packages.store'), $attributes)
            ->assertSessionHasErrors('duration_days');
        $this->assertDatabaseMissing('packages', ['slug' => 'paket-baru']);

        $this->post(route('admin.packages.store'), $attributes + ['duration_days' => 30])
            ->assertRedirect();
        $this->assertDatabaseHas('packages', [
            'slug' => 'paket-baru',
            'duration_days' => 30,
            'template_quota' => 0,
        ]);
    }

    public function test_template_usage_quota_is_snapshotted_and_caps_created_invitations(): void
    {
        $user = $this->user();
        $template = Template::factory()->create([
            'price' => 149000,
            'is_premium' => true,
            'usage_quota' => 2,
        ]);
        $order = app(OrderService::class)->create($user->id, $template->slug);
        $this->assertSame(2, $order->items->first()->product_snapshot['usage_quota']);

        $template->update(['usage_quota' => 9]);
        $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
        app(AccessService::class)->activatePaidOrder($order);

        $this->actingAs($user)->post(route('invitation.create'), ['template_id' => $template->id])->assertRedirect();
        $this->post(route('invitation.create'), ['template_id' => $template->id])->assertRedirect();
        $this->post(route('invitation.create'), ['template_id' => $template->id])->assertSessionHasErrors('template');

        $this->assertDatabaseHas('user_template_entitlements', [
            'user_id' => $user->id,
            'template_id' => $template->id,
            'usage_limit' => 2,
            'used_count' => 2,
        ]);
        $this->assertDatabaseCount('invitations', 2);
    }

    public function test_manual_payment_proof_is_private_and_verification_is_single_use(): void
    {
        Storage::fake('local');
        $user = $this->user();
        $template = Template::factory()->create(['price' => 149000, 'is_premium' => true]);
        $order = app(OrderService::class)->create($user->id, $template->slug, null, 'manual');
        $payment = $order->payment()->firstOrFail();
        $this->actingAs($user)->post(route('purchase.manual.upload', $order), [
            'proof' => UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.payments.proof', $payment))->assertOk();
        $this->post(route('admin.payments.verify', $payment))->assertRedirect();
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame($admin->id, $payment->fresh()->verified_by);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'source' => 'manual', 'new_status' => 'paid']);

        $this->post(route('admin.payments.verify', $payment))->assertSessionHasErrors('payment');
        $this->assertSame(1, $payment->logs()->where('event', 'manual_approved')->count());
    }

    public function test_cms_settings_and_activity_logs_are_persistent_without_exposing_gateway_secrets(): void
    {
        $admin = $this->admin();
        config(['services.midtrans.server_key' => 'never-render-this-secret']);
        $this->actingAs($admin)->post(route('admin.cms.store', 'faqs'), [
            'question' => 'Bagaimana cara membuat undangan?',
            'answer' => 'Pilih template dan lengkapi detail acara.',
            'sort_order' => 0,
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('faqs', ['question' => 'Bagaimana cara membuat undangan?']);

        $this->put(route('admin.cms.homepage.update'), [
            'sections_text' => "hero\nfaq\ntemplates",
        ])->assertRedirect();
        $this->assertSame(['hero', 'faq', 'templates'], json_decode(Setting::where('key', 'homepage.sections')->value('value'), true));
        $this->get(route('public.home'))->assertOk();

        $this->put(route('admin.settings.update'), [
            'brand_name' => "Elea's Invitation",
            'contact_email' => 'hello@example.test',
            'whatsapp' => '+628123456789',
            'phone' => '',
            'facebook' => '',
            'instagram' => '',
            'tiktok' => '',
            'mail_from_name' => "Elea's Invitation",
            'mail_from_address' => 'mailer@example.test',
            'seo_title' => 'Elea Test SEO',
            'seo_description' => 'Deskripsi SEO.',
            'payment_methods' => ['manual'],
        ])->assertRedirect();
        $this->get(route('admin.settings.index'))->assertOk()->assertDontSee('never-render-this-secret');
        $this->assertDatabaseHas('settings', ['key' => 'brand.name', 'value' => "Elea's Invitation"]);
        $this->put(route('admin.settings.update'), ['brand_name' => 'Other Brand'])->assertSessionHasErrors('brand_name');
        $this->assertGreaterThanOrEqual(2, AdminActivityLog::query()->where('actor_id', $admin->id)->count());
        $this->get(route('admin.audit.index'))->assertOk()->assertSee('admin.cms.store');
    }

    public function test_homepage_section_order_update_supports_management_section(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->put(route('admin.cms.homepage.update'), [
            'sections_text' => "hero\nmanagement\nfaq",
        ])->assertRedirect();

        $this->assertSame(
            ['hero', 'management', 'faq'],
            json_decode(Setting::where('key', 'homepage.sections')->value('value'), true)
        );

        $this->get(route('public.home'))
            ->assertOk()
            ->assertSee('Semua kebutuhan undangan, dalam satu dashboard.');
    }

    public function test_admin_cannot_publish_the_unreviewed_legal_draft_placeholder(): void
    {
        $admin = $this->admin();
        $page = Page::query()->create([
            'title' => 'Syarat dan Ketentuan',
            'slug' => 'terms',
            'content' => Page::LEGAL_DRAFT_PLACEHOLDER,
            'is_published' => false,
        ]);

        $this->actingAs($admin)->put(route('admin.cms.update', ['resource' => 'pages', 'id' => $page->id]), [
            'title' => $page->title,
            'slug' => $page->slug,
            'content' => Page::LEGAL_DRAFT_PLACEHOLDER,
            'is_published' => 1,
        ])->assertSessionHasErrors('content');

        $this->assertFalse($page->fresh()->is_published);
    }

    private function admin(): User
    {
        $user = $this->user();
        $user->assignRole('admin');

        return $user;
    }

    private function user(): User
    {
        return User::factory()->create(['is_active' => true, 'email_verified_at' => now()]);
    }
}
