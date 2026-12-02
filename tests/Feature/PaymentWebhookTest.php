<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Package;
use App\Models\PackageFeature;
use App\Models\Setting;
use App\Models\Template;
use App\Models\User;
use App\Models\UserPackageSubscription;
use App\Models\UserTemplateEntitlement;
use App\Models\Voucher;
use App\Services\AccessService;
use App\Services\OrderService;
use App\Services\PaymentMethodService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function enablePaymentMethods(array $methods): void
    {
        Setting::query()->updateOrCreate(
            ['key' => 'payment.enabled_methods'],
            ['value' => json_encode($methods, JSON_THROW_ON_ERROR)]
        );
    }

    public function test_midtrans_configuration_is_exposed_at_expected_service_key(): void
    {
        $midtrans = config('services.midtrans');

        $this->assertIsArray($midtrans);
        $this->assertArrayHasKey('server_key', $midtrans);
        $this->assertArrayHasKey('client_key', $midtrans);
        $this->assertArrayHasKey('is_production', $midtrans);
    }

    private function signedPayload(Order $order, array $overrides = []): array
    {
        config(['services.midtrans.server_key' => 'test-server-key']);
        $statusCode = (string) ($overrides['status_code'] ?? '200');
        $grossAmount = (string) ($overrides['gross_amount'] ?? $order->total);

        return array_merge([
            'order_id' => $order->gateway_order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => hash('sha512', $order->gateway_order_id.$statusCode.$grossAmount.'test-server-key'),
            'transaction_status' => 'settlement',
            'transaction_id' => 'MID-'.$order->id,
            'payment_type' => 'bank_transfer',
        ], $overrides);
    }

    public function test_valid_webhook_activates_access_once_on_duplicate_notification(): void
    {
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true, 'is_premium' => true]);
        $user = User::factory()->create();
        $order = app(OrderService::class)->create($user->id, $template->slug);

        $payload = $this->signedPayload($order, [
            'gross_amount' => number_format($order->total, 2, '.', ''),
        ]);
        $this->postJson('/webhooks/midtrans', $payload)->assertOk();
        $this->postJson('/webhooks/midtrans', $payload)->assertOk();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'paid']);
        $this->assertDatabaseCount('user_template_access', 1);
        $this->assertDatabaseHas('user_template_access', [
            'user_id' => $user->id,
            'template_id' => $template->id,
        ]);
        $this->assertDatabaseCount('payment_logs', 1);
    }

    public function test_fake_signature_is_rejected(): void
    {
        $order = Order::factory()->create();
        $order->payments()->create(['method' => 'qris', 'status' => 'pending']);
        $payload = $this->signedPayload($order);
        $payload['signature_key'] = 'pal-su';

        $this->postJson('/webhooks/midtrans', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('signature_key');
    }

    public function test_wrong_nominal_is_rejected(): void
    {
        $order = Order::factory()->create(['total' => 149000]);
        $order->payments()->create(['method' => 'qris', 'status' => 'pending']);
        $payload = $this->signedPayload($order, ['gross_amount' => '149001']);

        $this->postJson('/webhooks/midtrans', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('gross_amount');
    }

    public function test_webhook_rejects_amounts_with_more_than_two_decimal_places(): void
    {
        $order = Order::factory()->create(['total' => 149000]);
        $order->payments()->create(['method' => 'qris', 'status' => 'pending']);
        $payload = $this->signedPayload($order, ['gross_amount' => '149000.001']);

        $this->postJson('/webhooks/midtrans', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('gross_amount');
    }

    public function test_capture_requires_accepted_fraud_status_and_later_accept_notification_is_processed(): void
    {
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true, 'is_premium' => true]);
        $user = User::factory()->create();
        $order = app(OrderService::class)->create($user->id, $template->slug);
        $challenge = $this->signedPayload($order, [
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
        ]);

        $this->postJson('/webhooks/midtrans', $challenge)->assertOk();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);
        $this->assertDatabaseMissing('user_template_access', ['user_id' => $user->id, 'template_id' => $template->id]);

        $accepted = $this->signedPayload($order, [
            'transaction_status' => 'capture',
            'fraud_status' => 'accept',
        ]);
        $this->postJson('/webhooks/midtrans', $accepted)->assertOk();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'paid']);
        $this->assertDatabaseHas('user_template_access', ['user_id' => $user->id, 'template_id' => $template->id]);
        $this->assertDatabaseCount('payment_logs', 2);
    }

    public function test_checkout_creates_and_reuses_secure_snap_redirect(): void
    {
        $this->enablePaymentMethods(['va']);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-test-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test-token',
            ], 201),
        ]);
        config([
            'services.midtrans.server_key' => 'test-server-key',
            'services.midtrans.is_production' => false,
        ]);
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true, 'is_premium' => true]);
        $user = User::factory()->create(['email_verified_at' => now(), 'whatsapp' => '+628123456789']);

        $response = $this->actingAs($user)->post(route('purchase.store'), [
            'template_slug' => $template->slug,
            'method' => 'va',
            'price' => 1,
        ]);

        $order = Order::query()->firstOrFail();
        $payment = $order->payment()->firstOrFail();
        $response->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test-token');
        $this->assertSame('snap-test-token', $payment->snap_token);
        $this->assertSame(149000, $order->subtotal);
        $this->assertSame(149000, $order->items()->firstOrFail()->unit_price);
        $this->assertSame('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test-token', $payment->snap_redirect_url);
        $this->assertArrayNotHasKey('snap_token', $payment->toArray());

        Http::assertSent(function ($request) use ($order): bool {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-server-key:'))
                && $request['transaction_details']['order_id'] === $order->gateway_order_id
                && $request['transaction_details']['gross_amount'] === $order->total
                && $request['enabled_payments'] === ['bank_transfer'];
        });

        $this->post(route('purchase.midtrans.retry', $order))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test-token');
        Http::assertSentCount(1);
    }

    public function test_checkout_rejects_snap_redirect_urls_outside_midtrans(): void
    {
        $this->enablePaymentMethods(['qris']);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-test-token',
                'redirect_url' => 'https://attacker.example/pay',
            ], 201),
        ]);
        config([
            'services.midtrans.server_key' => 'test-server-key',
            'services.midtrans.is_production' => false,
        ]);
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true, 'is_premium' => true]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->post(route('purchase.store'), [
            'template_slug' => $template->slug,
            'method' => 'qris',
        ])->assertRedirect(route('purchase.instruction', Order::query()->firstOrFail()));

        $this->assertNull(Order::query()->firstOrFail()->payment()->firstOrFail()->snap_redirect_url);
    }

    public function test_retry_rejects_a_midtrans_method_disabled_after_order_creation(): void
    {
        $this->enablePaymentMethods(['va']);
        config(['services.midtrans.server_key' => 'test-server-key']);
        $order = app(OrderService::class)->create(
            User::factory()->create(['email_verified_at' => now()])->id,
            Template::factory()->create(['price' => 149000, 'is_active' => true, 'is_premium' => true])->slug,
            null,
            'va'
        );
        $this->enablePaymentMethods(['qris']);
        Http::preventStrayRequests();

        $this->actingAs($order->user)->post(route('purchase.midtrans.retry', $order))
            ->assertSessionHasErrors('payment');

        Http::assertNothingSent();
        $this->assertSame('pending', $order->fresh()->status->value);
    }

    public function test_disabled_payment_method_is_rejected_by_checkout(): void
    {
        $this->enablePaymentMethods(['qris']);
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true, 'is_premium' => true]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->post(route('purchase.store'), [
            'template_slug' => $template->slug,
            'method' => 'va',
        ])->assertSessionHasErrors('method');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_free_template_can_create_invitation_without_order_or_payment(): void
    {
        $this->enablePaymentMethods(['qris']);
        $template = Template::factory()->create([
            'price' => 0,
            'is_premium' => false,
            'is_active' => true,
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->post(route('purchase.store'), [
            'template_slug' => $template->slug,
            'method' => 'qris',
        ])->assertSessionHasErrors('template_slug');
        $this->assertDatabaseCount('orders', 0);

        $this->actingAs($user)->post(route('invitation.create'), [
            'template_id' => $template->id,
        ])->assertRedirect();
        $this->actingAs($user)->post(route('invitation.create'), [
            'template_id' => $template->id,
        ])->assertSessionHasErrors('template');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('user_template_entitlements', 1);
        $this->assertDatabaseCount('invitations', 1);
        $this->assertDatabaseCount('financial_journals', 0);
    }

    public function test_package_checkout_only_activates_once_after_verified_payment(): void
    {
        $this->enablePaymentMethods(['va']);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-package-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-package-token',
            ], 201),
        ]);
        config([
            'services.midtrans.server_key' => 'test-server-key',
            'services.midtrans.is_production' => false,
        ]);
        $package = Package::query()->create([
            'name' => 'Signature',
            'slug' => 'signature',
            'price' => 79000,
            'invitation_quota' => 2,
            'guest_quota' => 100,
            'gallery_quota' => 10,
            'template_quota' => 2,
            'duration_days' => 30,
            'is_active' => true,
        ]);
        PackageFeature::query()->create([
            'package_id' => $package->id,
            'name' => 'Galeri foto',
            'is_included' => true,
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole(Role::findOrCreate('user', 'web'));
        $this->actingAs($user)->get(route('purchase.package.checkout', $package->slug))
            ->assertOk()
            ->assertSee($package->name);
        $this->actingAs($user)->post(route('purchase.store'), [
            'package_slug' => $package->slug,
            'method' => 'va',
        ])->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-package-token');

        $order = Order::query()->firstOrFail();
        $this->assertSame('pending', $order->status->value);
        $this->assertSame($package->id, $order->items()->firstOrFail()->package_id);
        $this->assertSame('package', $order->items()->firstOrFail()->product_type);
        $this->assertSame('Galeri foto', $order->items()->firstOrFail()->product_snapshot['features'][0]['name']);
        $this->assertSame(30, $order->items()->firstOrFail()->product_snapshot['duration_days']);
        $this->assertDatabaseHas('user_package_subscriptions', [
            'user_id' => $user->id,
            'package_id' => $package->id,
            'order_id' => $order->id,
            'status' => 'pending',
        ]);
        $this->assertFalse(UserPackageSubscription::query()->active()->where('order_id', $order->id)->exists());

        $payload = $this->signedPayload($order);
        $this->postJson('/webhooks/midtrans', $payload)->assertOk();
        $this->postJson('/webhooks/midtrans', $payload)->assertOk();

        $this->assertDatabaseCount('user_package_subscriptions', 1);
        $this->assertDatabaseHas('user_package_subscriptions', [
            'user_id' => $user->id,
            'package_id' => $package->id,
            'order_id' => $order->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseCount('financial_journals', 1);
        $package->update([
            'invitation_quota' => 0,
            'guest_quota' => 0,
            'gallery_quota' => 0,
            'template_quota' => 0,
        ]);
        $package->features()->update(['name' => 'Updated feature']);
        $this->get(route('public.pricing'))->assertOk()->assertSee('Perpanjang Paket');
        $this->get(route('dashboard.user'))
            ->assertOk()
            ->assertSee('2 undangan, 100 tamu per undangan, 10 foto per undangan.')
            ->assertSee('Galeri foto');
        $templates = Template::factory()->count(3)->create([
            'price' => 149000,
            'is_premium' => true,
            'is_active' => true,
        ]);
        foreach ($templates->take(2) as $template) {
            $this->post(route('invitation.create'), ['template_id' => $template->id])->assertRedirect();
        }
        $this->post(route('invitation.create'), ['template_id' => $templates[2]->id])
            ->assertSessionHasErrors('template');
        $this->assertDatabaseCount('invitations', 2);
        $this->assertDatabaseCount('user_template_entitlements', 2);
        $this->get(route('purchase.invoice', $order))
            ->assertOk()
            ->assertSee('Galeri foto')
            ->assertSee('Signature');
        $otherPackage = Package::query()->create([
            'name' => 'Essential',
            'slug' => 'essential',
            'price' => 39000,
            'invitation_quota' => 1,
            'guest_quota' => 50,
            'gallery_quota' => 5,
            'template_quota' => 1,
            'duration_days' => 30,
            'is_active' => true,
        ]);
        $this->expectException(ValidationException::class);
        app(OrderService::class)->createPackage($user->id, $otherPackage->slug, null, 'va');
    }

    public function test_same_package_renewal_starts_after_current_period_and_is_idempotent(): void
    {
        $this->freezeTime();
        config(['services.midtrans.server_key' => 'test-server-key']);
        $package = Package::query()->create([
            'name' => 'Essential',
            'slug' => 'essential',
            'price' => 39000,
            'invitation_quota' => 1,
            'guest_quota' => 50,
            'gallery_quota' => 5,
            'template_quota' => 1,
            'duration_days' => 30,
            'is_active' => true,
        ]);
        $user = User::factory()->create();
        $service = app(OrderService::class);
        $firstOrder = $service->createPackage($user->id, $package->slug);
        $this->postJson('/webhooks/midtrans', $this->signedPayload($firstOrder))->assertOk();
        $firstSubscription = UserPackageSubscription::query()->where('order_id', $firstOrder->id)->firstOrFail();
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true, 'is_premium' => true]);
        app(AccessService::class)->claimTemplate($user->id, $template);

        $renewalOrder = $service->createPackage($user->id, $package->slug);
        $this->postJson('/webhooks/midtrans', $this->signedPayload($renewalOrder))->assertOk();
        $this->postJson('/webhooks/midtrans', $this->signedPayload($renewalOrder))->assertOk();
        $renewal = UserPackageSubscription::query()->where('order_id', $renewalOrder->id)->firstOrFail();

        $this->assertSame('active', $renewal->status);
        $this->assertSame($firstSubscription->id, $renewal->renewed_from_id);
        $this->assertTrue($renewal->started_at->equalTo($firstSubscription->expires_at));
        $this->assertTrue($renewal->expires_at->equalTo($firstSubscription->expires_at->copy()->addDays(30)));
        $this->assertTrue(app(AccessService::class)->hasTemplateAccess($user->id, $template));
        $this->assertTrue(
            UserTemplateEntitlement::query()
                ->where('user_id', $user->id)
                ->where('template_id', $template->id)
                ->where('source', 'package')
                ->firstOrFail()
                ->expires_at
                ->equalTo($renewal->expires_at)
        );
        $this->assertDatabaseCount('user_package_subscriptions', 2);
        $this->assertDatabaseCount('financial_journals', 2);
    }

    public function test_individual_template_access_remains_after_package_subscription_expires(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $template = Template::factory()->create([
            'price' => 149000,
            'is_active' => true,
            'is_premium' => true,
        ]);
        $order = app(OrderService::class)->create($user->id, $template->slug);
        $this->postJson('/webhooks/midtrans', $this->signedPayload($order))->assertOk();

        $package = Package::query()->create([
            'name' => 'Essential',
            'slug' => 'essential',
            'price' => 39000,
            'duration_days' => 30,
        ]);
        UserPackageSubscription::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'started_at' => now()->subDays(31),
            'expires_at' => now()->subDay(),
            'status' => 'expired',
        ]);

        $this->assertTrue(app(AccessService::class)->hasTemplateAccess($user->id, $template));
        $this->assertFalse(UserPackageSubscription::query()->active()->where('user_id', $user->id)->exists());
    }

    public function test_empty_payment_configuration_disables_checkout_choices_and_backend_submission(): void
    {
        $this->enablePaymentMethods([]);
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true, 'is_premium' => true]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->get(route('purchase.checkout', $template->slug))
            ->assertOk()
            ->assertSee('Belum ada metode pembayaran aktif.')
            ->assertDontSee('type="radio"');
        $this->actingAs($user)->post(route('purchase.store'), [
            'template_slug' => $template->slug,
            'method' => 'manual',
        ])->assertSessionHasErrors('method');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_expiration_command_marks_subscriptions_without_deleting_history(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();
        $package = Package::query()->create([
            'name' => 'Essential',
            'slug' => 'essential',
            'price' => 39000,
            'duration_days' => 30,
        ]);
        $subscription = UserPackageSubscription::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'started_at' => now()->subDays(31),
            'expires_at' => now()->subDay(),
            'status' => 'active',
        ]);
        $pendingOrder = app(OrderService::class)->createPackage($user->id, $package->slug);
        $pendingOrder->update(['expires_at' => now()->subMinute()]);

        $this->artisan('subscriptions:expire')->assertExitCode(0);

        $this->assertSame('expired', $subscription->fresh()->status);
        $this->assertSame(
            'expired',
            UserPackageSubscription::query()->where('order_id', $pendingOrder->id)->value('status')
        );
        $this->assertDatabaseHas('user_package_subscriptions', ['id' => $subscription->id]);
        $this->assertDatabaseHas('user_package_subscriptions', ['order_id' => $pendingOrder->id]);
        $this->assertFalse(UserPackageSubscription::query()->active()->whereKey($subscription->id)->exists());
    }

    public function test_failed_package_payment_cancels_pending_subscription_without_access_or_revenue(): void
    {
        $package = Package::query()->create([
            'name' => 'Essential',
            'slug' => 'essential',
            'price' => 39000,
            'duration_days' => 30,
            'is_active' => true,
        ]);
        $user = User::factory()->create();
        $order = app(OrderService::class)->createPackage($user->id, $package->slug);
        $payload = $this->signedPayload($order, ['transaction_status' => 'deny']);

        $this->postJson('/webhooks/midtrans', $payload)->assertOk();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'failed']);
        $this->assertDatabaseHas('user_package_subscriptions', [
            'order_id' => $order->id,
            'status' => 'cancelled',
        ]);
        $this->assertFalse(UserPackageSubscription::query()->active()->where('order_id', $order->id)->exists());
        $this->assertDatabaseCount('financial_journals', 0);
    }

    public function test_inactive_package_cannot_be_purchased(): void
    {
        $this->enablePaymentMethods(['va']);
        config(['services.midtrans.server_key' => 'test-server-key']);
        $package = Package::query()->create([
            'name' => 'Archived',
            'slug' => 'archived',
            'price' => 39000,
            'duration_days' => 30,
            'is_active' => false,
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->post(route('purchase.store'), [
            'package_slug' => $package->slug,
            'method' => 'va',
        ])->assertNotFound();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('user_package_subscriptions', 0);
    }

    public function test_midtrans_methods_are_hidden_without_server_credentials_but_manual_remains_available(): void
    {
        $this->enablePaymentMethods(['qris', 'va', 'manual']);
        config(['services.midtrans.server_key' => '']);

        $this->assertSame(['manual'], app(PaymentMethodService::class)->enabledMethods());

        $template = Template::factory()->create(['price' => 149000, 'is_active' => true, 'is_premium' => true]);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user)->get(route('purchase.checkout', $template->slug))
            ->assertOk()
            ->assertSee('Transfer Manual')
            ->assertDontSee('QRIS')
            ->assertDontSee('Virtual Account');
        $this->actingAs($user)->post(route('purchase.store'), [
            'template_slug' => $template->slug,
            'method' => 'qris',
        ])->assertSessionHasErrors('method');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_expired_order_is_not_activated_by_late_success_callback(): void
    {
        $order = Order::factory()->create([
            'status' => 'pending',
            'expires_at' => now()->subMinute(),
        ]);
        $order->payments()->create(['method' => 'qris', 'status' => 'pending']);

        $this->postJson('/webhooks/midtrans', $this->signedPayload($order))->assertOk();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'expired']);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'status' => 'expired']);
        $this->assertDatabaseCount('user_template_entitlements', 0);
        $this->assertDatabaseCount('financial_journals', 0);
    }

    public function test_failed_and_expired_webhooks_update_status(): void
    {
        foreach (['deny' => 'failed', 'expire' => 'expired'] as $transactionStatus => $status) {
            $order = Order::factory()->create();
            $order->payments()->create(['method' => 'qris', 'status' => 'pending']);
            $payload = $this->signedPayload($order);
            $payload['transaction_status'] = $transactionStatus;

            $this->postJson('/webhooks/midtrans', $payload)->assertOk();
            $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => $status]);
        }
    }

    public function test_paid_order_cannot_be_changed_by_later_failed_or_expired_webhook(): void
    {
        $order = Order::factory()->create(['status' => 'paid']);
        $order->payments()->create(['method' => 'qris', 'status' => 'paid']);

        foreach (['deny', 'expire'] as $transactionStatus) {
            $payload = $this->signedPayload($order);
            $payload['transaction_status'] = $transactionStatus;

            $this->postJson('/webhooks/midtrans', $payload)->assertOk();
            $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'paid']);
        }
    }

    public function test_missing_midtrans_server_key_is_rejected(): void
    {
        $order = Order::factory()->create();
        $order->payments()->create(['method' => 'qris', 'status' => 'pending']);
        $payload = $this->signedPayload($order);
        config(['services.midtrans.server_key' => '']);

        $this->postJson('/webhooks/midtrans', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('server_key');
    }

    public function test_voucher_is_reserved_at_checkout_and_counted_when_payment_settles(): void
    {
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true, 'is_premium' => true]);
        $voucher = Voucher::factory()->create(['code' => 'PROMO20', 'value' => 20000, 'used_count' => 0]);
        $user = User::factory()->create();

        $order = app(OrderService::class)->create($user->id, $template->slug, 'PROMO20');

        $this->assertSame(129000, $order->total);
        $this->assertSame(20000, $order->discount);
        $this->assertSame(0, $voucher->fresh()->used_count);
        $this->assertDatabaseHas('voucher_redemptions', ['order_id' => $order->id, 'status' => 'reserved']);

        $this->postJson('/webhooks/midtrans', $this->signedPayload($order))->assertOk();
        $this->assertSame(1, $voucher->fresh()->used_count);
        $this->assertDatabaseHas('voucher_redemptions', ['order_id' => $order->id, 'status' => 'redeemed']);
    }

    public function test_manual_payment_proof_is_stored_on_private_disk_and_owner_only(): void
    {
        Storage::fake('local');
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true, 'is_premium' => true]);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $order = app(OrderService::class)->create($owner->id, $template->slug, null, 'manual');

        $this->actingAs($other)
            ->post('/orders/'.$order->id.'/manual', [
                'proof' => UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'),
            ])->assertForbidden();

        $this->actingAs($owner)
            ->post('/orders/'.$order->id.'/manual', [
                'proof' => UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'),
            ])->assertRedirect();

        $payment = $order->payment()->first();
        $this->assertSame('pending_verification', $payment->status->value);
        Storage::disk('local')->assertExists($payment->proof_path);
    }
}
