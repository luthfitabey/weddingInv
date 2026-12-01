<?php

namespace Tests\Feature;

use App\Models\Setting;
use Database\Seeders\WebsiteSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailFromSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_verification_with_configured_from_when_settings_are_missing(): void
    {
        config([
            'mail.default' => 'array',
            'mail.from.name' => 'Configured Sender',
            'mail.from.address' => 'mailer@example.test',
        ]);

        $this->post(route('register.store'), [
            'name' => 'Maya Putri',
            'email' => 'maya@example.test',
            'whatsapp' => '+62 812 3456 7890',
            'password' => 'ExamplePass123',
            'password_confirmation' => 'ExamplePass123',
            'terms' => '1',
        ])->assertRedirect(route('verification.notice'));

        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->last();

        $this->assertStringContainsString('From: Configured Sender <mailer@example.test>', $message->toString());
    }

    public function test_empty_or_invalid_settings_fall_back_to_a_valid_configured_sender(): void
    {
        config([
            'mail.from.name' => 'Configured Sender',
            'mail.from.address' => 'mailer@example.test',
        ]);
        Setting::query()->create(['key' => 'mail.from_name', 'value' => '']);
        Setting::query()->create(['key' => 'mail.from_address', 'value' => 'invalid-address']);

        $this->get(route('register'))->assertOk();

        $this->assertSame('Configured Sender', config('mail.from.name'));
        $this->assertSame('mailer@example.test', config('mail.from.address'));
    }

    public function test_valid_website_mail_settings_override_the_configured_sender(): void
    {
        config([
            'mail.from.name' => 'Configured Sender',
            'mail.from.address' => 'mailer@example.test',
        ]);
        Setting::query()->create(['key' => 'mail.from_name', 'value' => 'Website Sender']);
        Setting::query()->create(['key' => 'mail.from_address', 'value' => 'website@example.test']);

        $this->get(route('register'))->assertOk();

        $this->assertSame('Website Sender', config('mail.from.name'));
        $this->assertSame('website@example.test', config('mail.from.address'));
    }

    public function test_website_settings_seeder_populates_and_repairs_default_mail_sender_without_overwriting_custom_values(): void
    {
        config([
            'mail.from.name' => 'Configured Sender',
            'mail.from.address' => 'mailer@example.test',
        ]);

        $this->seed(WebsiteSettingsSeeder::class);
        $this->assertDatabaseHas('settings', ['key' => 'mail.from_name', 'value' => 'Configured Sender']);
        $this->assertDatabaseHas('settings', ['key' => 'mail.from_address', 'value' => 'mailer@example.test']);

        Setting::query()->where('key', 'mail.from_name')->update(['value' => '']);
        Setting::query()->where('key', 'mail.from_address')->update(['value' => '']);

        $this->seed(WebsiteSettingsSeeder::class);

        $this->assertDatabaseHas('settings', ['key' => 'mail.from_name', 'value' => 'Configured Sender']);
        $this->assertDatabaseHas('settings', ['key' => 'mail.from_address', 'value' => 'mailer@example.test']);

        Setting::query()->where('key', 'mail.from_name')->update(['value' => 'Custom Sender']);
        Setting::query()->where('key', 'mail.from_address')->update(['value' => 'custom@example.test']);
        $this->seed(WebsiteSettingsSeeder::class);

        $this->assertSame('Custom Sender', Setting::query()->where('key', 'mail.from_name')->value('value'));
        $this->assertSame('custom@example.test', Setting::query()->where('key', 'mail.from_address')->value('value'));
    }
}
