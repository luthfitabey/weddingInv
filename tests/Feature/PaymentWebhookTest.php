<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Template;
use App\Models\User;
use App\Models\Voucher;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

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
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true]);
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
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true]);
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
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true]);
        $user = User::factory()->create(['email_verified_at' => now(), 'whatsapp' => '+628123456789']);

        $response = $this->actingAs($user)->post(route('purchase.store'), [
            'template_slug' => $template->slug,
            'method' => 'va',
        ]);

        $order = Order::query()->firstOrFail();
        $payment = $order->payment()->firstOrFail();
        $response->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test-token');
        $this->assertSame('snap-test-token', $payment->snap_token);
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
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->post(route('purchase.store'), [
            'template_slug' => $template->slug,
            'method' => 'qris',
        ])->assertRedirect(route('purchase.instruction', Order::query()->firstOrFail()));

        $this->assertNull(Order::query()->firstOrFail()->payment()->firstOrFail()->snap_redirect_url);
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
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true]);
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
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true]);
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
