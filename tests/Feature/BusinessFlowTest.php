<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class BusinessFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_pay_create_invitation_and_collect_rsvp_and_wish(): void
    {
        Notification::fake();
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-business-flow-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-business-flow-token',
            ], 201),
        ]);
        config([
            'services.midtrans.server_key' => 'business-flow-server-key',
            'services.midtrans.is_production' => false,
        ]);
        Setting::query()->create([
            'key' => 'payment.enabled_methods',
            'value' => json_encode(['va'], JSON_THROW_ON_ERROR),
        ]);

        $template = Template::factory()->create([
            'registry_key' => 'minimalist-elegant',
            'is_active' => true,
            'price' => 149000,
            'is_premium' => true,
        ]);

        $this->get(route('public.home'))->assertOk();
        $this->get(route('public.templates'))->assertOk()->assertSee($template->name);

        $this->post(route('register.store'), [
            'name' => 'Nadya Putri',
            'email' => 'nadya.flow@example.test',
            'whatsapp' => '+628123456789',
            'password' => 'ExamplePass123',
            'password_confirmation' => 'ExamplePass123',
            'terms' => '1',
        ])->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'nadya.flow@example.test')->firstOrFail();
        $verificationUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);
        $this->get($verificationUrl)->assertRedirect(route('dashboard'));
        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->post(route('logout'))->assertRedirect(route('public.home'));
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'ExamplePass123',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('purchase.checkout', $template->slug))->assertOk();
        $this->post(route('purchase.store'), [
            'template_slug' => $template->slug,
            'method' => 'va',
        ])->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-business-flow-token');

        $order = Order::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('snap-business-flow-token', $order->payment()->firstOrFail()->snap_token);
        $statusCode = '200';
        $grossAmount = (string) $order->total;
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $order->gateway_order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => hash('sha512', $order->gateway_order_id.$statusCode.$grossAmount.'business-flow-server-key'),
            'transaction_status' => 'settlement',
            'transaction_id' => 'FLOW-TXN-001',
            'payment_type' => 'bank_transfer',
        ])->assertOk();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'paid']);
        $this->post(route('purchase.store'), [
            'template_slug' => $template->slug,
            'method' => 'va',
        ])->assertSessionHasErrors('template_slug');
        $this->assertDatabaseCount('orders', 1);

        $this->post(route('invitation.create'))->assertRedirect();
        $invitation = Invitation::query()->where('user_id', $user->id)->firstOrFail();
        $this->putJson(route('invitation.tab.save', [$invitation, 'data-utama']), [
            'title' => 'Nadya & Bima',
            'slug' => 'nadya-bima-flow',
            'event_type' => 'Wedding',
            'guest_name' => 'Tamu Undangan',
        ])->assertOk()->assertJson(['saved' => true]);
        $this->get(route('invitation.editor', $invitation))
            ->assertOk()
            ->assertSee('Nadya & Bima')
            ->assertSee('Judul pembuka')
            ->assertSee('RSVP');
        $this->get(route('dashboard.user'))->assertOk()->assertSee('Nadya & Bima');
        $this->get(route('purchase.invoice', $order))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee($template->name);
        $this->putJson(route('invitation.tab.save', [$invitation, 'susunan-acara']), [
            'events' => [[
                'type' => 'Akad',
                'name' => 'Akad Nadya dan Bima',
                'starts_at' => now()->addWeek()->format('Y-m-d H:i:s'),
                'venue_name' => 'Gedung Mutiara',
                'address' => 'Jalan Melati No. 10',
                'maps_url' => 'https://maps.example.test/gedung-mutiara',
            ]],
        ])->assertOk()->assertJson(['saved' => true]);
        $this->putJson(route('invitation.tab.save', [$invitation, 'lokasi']), [
            'location_name' => 'Gedung Mutiara',
            'address' => 'Jalan Melati No. 10',
            'maps_url' => 'https://maps.example.test/gedung-mutiara',
        ])->assertOk()->assertJson(['saved' => true]);
        $this->putJson(route('invitation.tab.save', [$invitation, 'profil-pasangan-pengundang']), [
            'couple' => [
                ['name' => 'Nadya Putri', 'nickname' => 'Nadya'],
                ['name' => 'Bima Pratama', 'nickname' => 'Bima'],
            ],
        ])->assertOk()->assertJson(['saved' => true]);
        $this->post(route('invitation.publish', $invitation))->assertRedirect();
        $invitation->refresh();

        $this->post(route('invitation.guests.store', $invitation), [
            'name' => 'Ayu Putri',
            'whatsapp' => '+628123456780',
            'category' => 'Keluarga',
        ])->assertRedirect();
        $guest = $invitation->guests()->firstOrFail();
        $publicLink = route('invitation.public', ['slug' => $invitation->slug, 'guest' => $guest->token]);
        $this->get($publicLink)
            ->assertOk()
            ->assertSee('Ayu Putri')
            ->assertSee('Akad Nadya dan Bima')
            ->assertSee('Gedung Mutiara')
            ->assertSee('Jalan Melati No. 10');

        $this->from($publicLink)->post(route('invitation.rsvp', $invitation->slug), [
            'guest_token' => $guest->token,
            'rsvp_name' => 'Ayu Putri',
            'rsvp_status' => 'attending',
            'attendee_count' => 2,
            'rsvp_message' => 'Kami hadir.',
        ])->assertRedirect($publicLink);
        $this->from($publicLink)->post(route('invitation.wishes', $invitation->slug), [
            'guest_token' => $guest->token,
            'sender_name' => 'Ayu Putri',
            'message' => 'Selamat menempuh hidup baru.',
        ])->assertRedirect($publicLink);

        $this->get(route('invitation.rsvps.index', $invitation))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['total'] === 1 && $stats['attending'] === 2);
        $this->get(route('invitation.wishes.index', $invitation))
            ->assertOk()
            ->assertSee('Selamat menempuh hidup baru.');
    }
}
