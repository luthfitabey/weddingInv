<?php

namespace Database\Seeders;

use App\Enums\InvitationStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\ContactMessage;
use App\Models\Invitation;
use App\Models\InvitationContent;
use App\Models\Order;
use App\Models\Package;
use App\Models\PaymentLog;
use App\Models\Portfolio;
use App\Models\Template;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\UserTemplateAccess;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Services\FinancialLedgerService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Role;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') && ! app()->environment('testing')) {
            $this->command?->warn('Demo data seeding is limited to local and testing environments.');

            return;
        }

        DB::transaction(function (): void {
            $users = $this->seedUsers();
            $templates = Template::query()->whereIn('slug', [
                'minimalist-elegant',
                'floral-romantic',
                'classic-luxury',
            ])->get()->keyBy('slug');
            $packages = Package::query()->whereIn('slug', ['signature'])->get()->keyBy('slug');
            $basicTemplate = $templates->get('minimalist-elegant');
            $romanticTemplate = $templates->get('floral-romantic');
            $premiumTemplate = $templates->get('classic-luxury');
            $signature = $packages->get('signature');

            if (! $basicTemplate || ! $romanticTemplate || ! $premiumTemplate || ! $signature) {
                throw new RuntimeException('Run DatabaseSeeder before DemoDataSeeder so demo catalog records exist.');
            }

            $voucher = Voucher::query()->firstOrCreate(['code' => 'DEMO20'], [
                'type' => 'fixed',
                'value' => 20000,
                'minimum_order' => 100000,
                'quota' => 100,
                'used_count' => 0,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addYear(),
                'is_active' => true,
            ]);

            $orders = $this->seedOrders(
                $users['user'],
                $basicTemplate,
                $premiumTemplate,
                $voucher
            );
            VoucherRedemption::query()->firstOrCreate(
                ['order_id' => $orders['pending']->id],
                [
                    'voucher_id' => $voucher->id,
                    'user_id' => $users['user']->id,
                    'status' => 'reserved',
                ]
            );
            if ($orders['paid']->status === OrderStatus::Paid
                && $orders['paid']->payment()->firstOrFail()->status === PaymentStatus::Paid) {
                app(FinancialLedgerService::class)->recordRevenue(
                    $orders['paid'],
                    $orders['paid']->payment()->firstOrFail()
                );
            }

            UserTemplateAccess::query()->firstOrCreate(
                ['user_id' => $users['user']->id, 'template_id' => $basicTemplate->id],
                ['order_id' => $orders['paid']->id, 'activated_at' => now()->subDays(3)]
            );
            UserTemplateAccess::query()->firstOrCreate(
                ['user_id' => $users['user']->id, 'template_id' => $romanticTemplate->id],
                ['order_id' => null, 'activated_at' => now()->subDays(2)]
            );

            $subscription = DB::table('user_package_subscriptions')->where([
                'user_id' => $users['user']->id,
                'package_id' => $signature->id,
                'order_id' => $orders['paid']->id,
            ])->exists();
            if (! $subscription) {
                DB::table('user_package_subscriptions')->insert([
                    'user_id' => $users['user']->id,
                    'package_id' => $signature->id,
                    'order_id' => $orders['paid']->id,
                    'started_at' => now()->subDays(3),
                    'expires_at' => now()->addDays(27),
                    'created_at' => now()->subDays(3),
                    'updated_at' => now(),
                ]);
            }

            $this->seedInvitations(
                $users['user'],
                $basicTemplate,
                $romanticTemplate
            );
            $this->seedPortfolioAndTestimonials();
            $this->seedContactMessages();
        });
    }

    /**
     * @return array<string, User>
     */
    private function seedUsers(): array
    {
        $users = [];

        foreach ([
            'super-admin' => ['Demo Super Admin', 'demo.superadmin@example.test'],
            'admin' => ['Demo Admin', 'demo.admin@example.test'],
            'accounting' => ['Demo Accounting', 'demo.accounting@example.test'],
            'user' => ['Demo User', 'demo.user@example.test'],
        ] as $roleName => [$name, $email]) {
            $role = Role::findOrCreate($roleName, 'web');
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'whatsapp' => '+62 812 0000 0000',
                    'password' => 'Demo12345!',
                    'is_active' => true,
                ]
            );
            if ($user->wasRecentlyCreated) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
            if (! $user->hasRole($role)) {
                $user->assignRole($role);
            }
            $users[$roleName] = $user;
        }

        return $users;
    }

    /**
     * @return array<string, Order>
     */
    private function seedOrders(User $user, Template $basicTemplate, Template $premiumTemplate, Voucher $voucher): array
    {
        $rows = [
            'paid' => [
                'invoice_number' => 'DEMO-INV-2026-001',
                'gateway_order_id' => 'DEMO-ORDER-PAID-001',
                'template' => $basicTemplate,
                'status' => OrderStatus::Paid,
                'subtotal' => 149000,
                'discount' => 0,
                'total' => 149000,
                'voucher_id' => null,
                'paid_at' => now()->subDays(3),
                'expires_at' => null,
                'method' => 'qris',
                'payment_status' => PaymentStatus::Paid,
                'transaction_id' => 'DEMO-TXN-PAID-001',
                'event' => 'settlement',
            ],
            'pending' => [
                'invoice_number' => 'DEMO-INV-2026-002',
                'gateway_order_id' => 'DEMO-ORDER-PENDING-002',
                'template' => $premiumTemplate,
                'status' => OrderStatus::Pending,
                'subtotal' => 249000,
                'discount' => 20000,
                'total' => 229000,
                'voucher_id' => $voucher->id,
                'paid_at' => null,
                'expires_at' => now()->addDay(),
                'method' => 'manual',
                'payment_status' => PaymentStatus::PendingVerification,
                'transaction_id' => null,
                'event' => 'pending_verification',
            ],
            'failed' => [
                'invoice_number' => 'DEMO-INV-2026-003',
                'gateway_order_id' => 'DEMO-ORDER-FAILED-003',
                'template' => $basicTemplate,
                'status' => OrderStatus::Failed,
                'subtotal' => 149000,
                'discount' => 0,
                'total' => 149000,
                'voucher_id' => null,
                'paid_at' => null,
                'expires_at' => now()->subDay(),
                'method' => 'qris',
                'payment_status' => PaymentStatus::Failed,
                'transaction_id' => 'DEMO-TXN-FAILED-003',
                'event' => 'deny',
            ],
            'expired' => [
                'invoice_number' => 'DEMO-INV-2026-004',
                'gateway_order_id' => 'DEMO-ORDER-EXPIRED-004',
                'template' => $basicTemplate,
                'status' => OrderStatus::Expired,
                'subtotal' => 149000,
                'discount' => 0,
                'total' => 149000,
                'voucher_id' => null,
                'paid_at' => null,
                'expires_at' => now()->subDays(2),
                'method' => 'bank_transfer',
                'payment_status' => PaymentStatus::Expired,
                'transaction_id' => null,
                'event' => 'expire',
            ],
        ];

        $orders = [];

        foreach ($rows as $key => $row) {
            $order = Order::query()->firstOrCreate(
                ['invoice_number' => $row['invoice_number']],
                [
                    'user_id' => $user->id,
                    'gateway_order_id' => $row['gateway_order_id'],
                    'status' => $row['status'],
                    'subtotal' => $row['subtotal'],
                    'discount' => $row['discount'],
                    'total' => $row['total'],
                    'voucher_id' => $row['voucher_id'],
                    'paid_at' => $row['paid_at'],
                    'expires_at' => $row['expires_at'],
                ]
            );

            $order->items()->firstOrCreate(
                ['template_id' => $row['template']->id],
                [
                    'name' => $row['template']->name,
                    'unit_price' => $row['template']->price,
                    'quantity' => 1,
                ]
            );

            $payment = $order->payments()->firstOrCreate(
                ['order_id' => $order->id],
                [
                    'method' => $row['method'],
                    'status' => $row['payment_status'],
                    'gateway_payment_type' => $row['method'] === 'manual' ? null : $row['method'],
                    'gateway_transaction_id' => $row['transaction_id'],
                    'proof_path' => null,
                    'rejection_reason' => $row['status'] === OrderStatus::Failed ? 'Pembayaran demo gagal.' : null,
                    'verified_at' => $row['payment_status'] === PaymentStatus::Paid ? now()->subDays(3) : null,
                ]
            );

            PaymentLog::query()->firstOrCreate(
                ['idempotency_key' => 'demo-'.$key.'-'.$order->id],
                [
                    'payment_id' => $payment->id,
                    'event' => $row['event'],
                    'payload' => [
                        'order_id' => $order->gateway_order_id,
                        'gross_amount' => (string) $order->total,
                        'transaction_status' => $row['event'],
                        'transaction_id' => $row['transaction_id'],
                        'demo' => true,
                        'status' => $row['payment_status']->value,
                    ],
                ]
            );

            $orders[$key] = $order;
        }

        return $orders;
    }

    private function seedInvitations(User $user, Template $publishedTemplate, Template $draftTemplate): void
    {
        $published = Invitation::query()->firstOrCreate(
            ['slug' => 'demo-aditya-kirana'],
            [
                'user_id' => $user->id,
                'template_id' => $publishedTemplate->id,
                'title' => 'Pernikahan Aditya & Kirana',
                'event_type' => 'Wedding',
                'status' => InvitationStatus::Published,
                'guest_name' => 'Keluarga Besar',
                'published_at' => now()->subDays(3),
            ]
        );
        $draft = Invitation::query()->firstOrCreate(
            ['slug' => 'demo-nabila-reza'],
            [
                'user_id' => $user->id,
                'template_id' => $draftTemplate->id,
                'title' => 'Lamaran Nabila & Reza',
                'event_type' => 'Engagement',
                'status' => InvitationStatus::Draft,
                'guest_name' => 'Sahabat',
                'published_at' => null,
            ]
        );

        $couple = [
            ['name' => 'Aditya Prasetyo', 'nickname' => 'Aditya', 'parents' => 'Putra dari Bapak Arman & Ibu Ratna', 'photo' => null, 'instagram' => '@adityap'],
            ['name' => 'Kirana Maharani', 'nickname' => 'Kirana', 'parents' => 'Putri dari Bapak Surya & Ibu Lestari', 'photo' => null, 'instagram' => '@kiramaharani'],
        ];
        $eventData = [
            [
                'type' => 'Akad',
                'name' => 'Akad Nikah',
                'starts_at' => now()->addDays(12)->setTime(8, 0),
                'venue_name' => 'The Glasshouse',
                'address' => 'Jl. Puspa Indah No. 12, Jakarta',
                'maps_url' => 'https://maps.google.com/?q=Jakarta',
            ],
            [
                'type' => 'Resepsi',
                'name' => 'Resepsi Pernikahan',
                'starts_at' => now()->addDays(12)->setTime(11, 0),
                'venue_name' => 'The Glasshouse',
                'address' => 'Jl. Puspa Indah No. 12, Jakarta',
                'maps_url' => 'https://maps.google.com/?q=Jakarta',
            ],
        ];

        foreach ($eventData as $index => $event) {
            $published->events()->firstOrCreate(
                ['name' => $event['name']],
                $event + ['sort_order' => $index]
            );
        }

        foreach ([
            ['title' => 'Pertemuan Pertama', 'date_label' => '2019', 'body' => 'Kami bertemu dalam sebuah acara sederhana dan bertukar cerita hingga larut malam.'],
            ['title' => 'Berjanji Bersama', 'date_label' => '2025', 'body' => 'Dengan penuh keyakinan, kami memutuskan melangkah menuju babak baru.'],
        ] as $index => $story) {
            $published->stories()->firstOrCreate(
                ['title' => $story['title']],
                $story + ['image_path' => null, 'sort_order' => $index]
            );
        }

        foreach ([
            'Momen Kebersamaan',
            'Senyum Terbaik',
            'Hangatnya Hari',
            'Langkah Kita',
        ] as $index => $caption) {
            $published->galleries()->firstOrCreate(
                ['caption' => $caption],
                ['path' => 'mockup-assets/pattern.svg', 'sort_order' => $index]
            );
        }

        $published->giftAccounts()->firstOrCreate(
            ['type' => 'bank', 'provider_name' => 'BCA'],
            ['account_number' => '1234567890', 'account_name' => 'Aditya Prasetyo', 'qris_path' => null]
        );
        $published->giftAccounts()->firstOrCreate(
            ['type' => 'qris', 'provider_name' => 'QRIS'],
            ['account_number' => '-', 'account_name' => 'Aditya & Kirana', 'qris_path' => null]
        );

        foreach ([
            'data-utama' => [
                'title' => 'Pernikahan Aditya & Kirana',
                'event_type' => 'Wedding',
                'guest_name' => 'Keluarga Besar',
            ],
            'profil-pasangan-pengundang' => ['couple' => $couple],
            'lokasi' => ['events' => $eventData],
            'cerita-perjalanan' => ['stories' => [
                ['title' => 'Pertemuan Pertama', 'date_label' => '2019'],
                ['title' => 'Berjanji Bersama', 'date_label' => '2025'],
            ]],
            'galeri-foto' => ['gallery' => [
                ['path' => 'mockup-assets/pattern.svg', 'caption' => 'Momen Kebersamaan'],
                ['path' => 'mockup-assets/pattern.svg', 'caption' => 'Senyum Terbaik'],
            ]],
            'pengaturan-tampilan' => ['theme' => ['primary' => '#b08d57', 'secondary' => '#efe6d6']],
            'seo-url' => [
                'slug' => $published->slug,
                'seo_title' => 'Pernikahan Aditya & Kirana',
                'seo_description' => 'Undangan pernikahan Aditya dan Kirana.',
            ],
        ] as $tab => $data) {
            InvitationContent::query()->firstOrCreate(
                ['invitation_id' => $published->id, 'tab' => $tab],
                ['data' => $data]
            );
        }

        $draft->contents()->firstOrCreate(
            ['tab' => 'data-utama'],
            ['data' => ['title' => $draft->title, 'event_type' => $draft->event_type, 'guest_name' => $draft->guest_name]]
        );
    }

    private function seedContactMessages(): void
    {
        foreach ([
            ['Nadya Putri', 'nadya@example.test', 'Paket Signature', 'Saya ingin mengetahui fitur paket Signature.', 'new'],
            ['Raka Pratama', 'raka@example.test', 'Bantuan template', 'Bagaimana cara mengganti template undangan?', 'replied'],
        ] as [$name, $email, $subject, $message, $status]) {
            ContactMessage::query()->firstOrCreate(
                ['email' => $email, 'subject' => $subject],
                ['name' => $name, 'message' => $message, 'status' => $status]
            );
        }
    }

    private function seedPortfolioAndTestimonials(): void
    {
        foreach ([
            ['Rania & Bima', 'Wedding'],
            ['Nabila & Reza', 'Wedding'],
            ['Ayu & Dimas', 'Lamaran'],
        ] as $sortOrder => [$title, $eventType]) {
            Portfolio::query()->firstOrCreate(
                ['title' => $title],
                ['event_type' => $eventType, 'is_active' => true, 'sort_order' => $sortOrder]
            );
        }

        foreach ([
            ['Pasangan Elora', 'Prosesnya sangat mudah. Undangannya terasa personal dan elegan.'],
            ['Pengguna Elora', 'Kami bisa membagikannya ke seluruh keluarga hanya dengan satu tautan.'],
        ] as $sortOrder => [$name, $quote]) {
            Testimonial::query()->firstOrCreate(
                ['name' => $name],
                ['quote' => $quote, 'is_active' => true, 'sort_order' => $sortOrder]
            );
        }
    }
}
