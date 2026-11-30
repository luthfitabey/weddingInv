<?php

namespace App\Support;

class MockupData
{
    public static function stats(): array
    {
        return [
            ['value' => '12.500+', 'label' => 'Undangan diterbitkan'],
            ['value' => '48', 'label' => 'Template pilihan'],
            ['value' => '98%', 'label' => 'Pembayaran berhasil'],
            ['value' => '4.9/5', 'label' => 'Nilai pengalaman'],
        ];
    }

    public static function templates(): array
    {
        return [
            ['name' => 'Minimalist Elegant', 'slug' => 'minimalist-elegant', 'category' => 'Elegant', 'price' => 'Rp 149.000', 'label' => 'Premium'],
            ['name' => 'Floral Romantic', 'slug' => 'floral-romantic', 'category' => 'Romantis', 'price' => 'Gratis', 'label' => 'Gratis'],
            ['name' => 'Classic Luxury', 'slug' => 'classic-luxury', 'category' => 'Premium', 'price' => 'Rp 249.000', 'label' => 'Premium'],
            ['name' => 'Traditional Javanese', 'slug' => 'traditional-javanese', 'category' => 'Tradisional', 'price' => 'Rp 199.000', 'label' => 'Premium'],
            ['name' => 'Modern Contemporary', 'slug' => 'modern-contemporary', 'category' => 'Modern', 'price' => 'Rp 149.000', 'label' => 'Premium'],
        ];
    }

    public static function invitation(): array
    {
        return [
            'title' => 'Pernikahan Aditya & Kirana',
            'slug' => 'aditya-kirana',
            'event_type' => 'Wedding',
            'guest_name' => 'Nama Tamu',
            'couple' => [
                ['name' => 'Aditya Prasetyo', 'nickname' => 'Aditya', 'parents' => 'Putra dari Bapak Arman & Ibu Ratna', 'photo' => null, 'instagram' => '@adityap'],
                ['name' => 'Kirana Maharani', 'nickname' => 'Kirana', 'parents' => 'Putri dari Bapak Surya & Ibu Lestari', 'photo' => null, 'instagram' => '@kiramaharani'],
            ],
            'events' => [
                ['type' => 'Akad', 'name' => 'Akad Nikah', 'starts_at' => '12 Desember 2026, 08.00 WIB', 'venue_name' => 'The Glasshouse', 'address' => 'Jl. Puspa Indah No. 12, Jakarta', 'maps_url' => '#'],
                ['type' => 'Resepsi', 'name' => 'Resepsi Pernikahan', 'starts_at' => '12 Desember 2026, 11.00 WIB', 'venue_name' => 'The Glasshouse', 'address' => 'Jl. Puspa Indah No. 12, Jakarta', 'maps_url' => '#'],
            ],
            'stories' => [
                ['title' => 'Pertemuan Pertama', 'date_label' => '2019', 'body' => 'Kami bertemu dalam sebuah acara sederhana dan bertukar cerita hingga larut malam.', 'image' => null],
                ['title' => 'Berjanji Bersama', 'date_label' => '2025', 'body' => 'Dengan penuh keyakinan, kami memutuskan melangkah menuju babak baru.', 'image' => null],
            ],
            'gallery' => [
                ['path' => null, 'caption' => 'Momen Kebersamaan'],
                ['path' => null, 'caption' => 'Senyum Terbaik'],
                ['path' => null, 'caption' => 'Hangatnya Hari'],
                ['path' => null, 'caption' => 'Langkah Kita'],
            ],
            'music' => ['title' => 'Bunga Cinta', 'path' => null, 'autoplay' => false],
            'rsvp_enabled' => true,
            'wishes' => [
                ['name' => 'Nadya', 'message' => 'Selamat menempuh hidup baru. Semoga selalu bahagia!', 'created_at' => '12 November 2026'],
                ['name' => 'Raka', 'message' => 'Doa terbaik untuk kedua mempelai.', 'created_at' => '11 November 2026'],
            ],
            'gift_accounts' => [
                ['type' => 'bank', 'provider_name' => 'BCA', 'account_number' => '1234567890', 'account_name' => 'Aditya Prasetyo', 'qris_path' => null],
                ['type' => 'qris', 'provider_name' => 'QRIS', 'account_number' => '-', 'account_name' => 'Aditya & Kirana', 'qris_path' => null],
            ],
            'theme' => ['primary' => '#b08d57', 'secondary' => '#efe6d6', 'font_heading' => 'Cormorant Garamond', 'font_body' => 'Inter'],
            'seo' => ['title' => 'Pernikahan Aditya & Kirana', 'description' => 'Undangan digital pernikahan Aditya dan Kirana.', 'og_image' => null],
        ];
    }

    public static function mockupPages(): array
    {
        return [
            'Situs Publik' => [
                ['title' => 'Homepage', 'route' => 'mockup.home', 'status' => 'planned'],
                ['title' => 'Katalog Template', 'route' => 'mockup.templates', 'status' => 'planned'],
                ['title' => 'Detail Template', 'route' => 'mockup.template.detail', 'status' => 'planned'],
                ['title' => 'Preview Template', 'route' => 'mockup.template.preview', 'status' => 'planned'],
                ['title' => 'Paket & Harga', 'route' => 'mockup.pricing', 'status' => 'planned'],
                ['title' => 'Portofolio', 'route' => 'mockup.portfolio', 'status' => 'planned'],
                ['title' => 'Cara Membuat', 'route' => 'mockup.how-to', 'status' => 'planned'],
                ['title' => 'FAQ', 'route' => 'mockup.faq', 'status' => 'planned'],
                ['title' => 'Kontak', 'route' => 'mockup.contact', 'status' => 'planned'],
                ['title' => 'Login', 'route' => 'mockup.auth.login', 'status' => 'planned'],
                ['title' => 'Registrasi', 'route' => 'mockup.auth.register', 'status' => 'planned'],
                ['title' => 'Lupa Password', 'route' => 'mockup.auth.forgot', 'status' => 'planned'],
                ['title' => 'Syarat dan Ketentuan', 'route' => 'mockup.terms', 'status' => 'planned'],
                ['title' => 'Kebijakan Privasi', 'route' => 'mockup.privacy', 'status' => 'planned'],
                ['title' => 'Error 404', 'route' => 'mockup.error.404', 'status' => 'planned'],
                ['title' => 'Error 500', 'route' => 'mockup.error.500', 'status' => 'planned'],
            ],
            'Pembelian' => [
                ['title' => 'Checkout', 'route' => 'mockup.checkout', 'status' => 'planned'],
                ['title' => 'Instruksi Pembayaran', 'route' => 'mockup.payment.instruction', 'status' => 'planned'],
                ['title' => 'Pembayaran Manual', 'route' => 'mockup.payment.manual', 'status' => 'planned'],
                ['title' => 'Status Pembayaran', 'route' => 'mockup.payment.status', 'status' => 'planned'],
                ['title' => 'Invoice', 'route' => 'mockup.invoice', 'status' => 'planned'],
            ],
            'Template Undangan' => [
                ['title' => 'Minimalist Elegant', 'route' => 'mockup.invitation', 'params' => ['template' => 'minimalist-elegant'], 'status' => 'planned'],
                ['title' => 'Floral Romantic', 'route' => 'mockup.invitation', 'params' => ['template' => 'floral-romantic'], 'status' => 'planned'],
                ['title' => 'Classic Luxury', 'route' => 'mockup.invitation', 'params' => ['template' => 'classic-luxury'], 'status' => 'planned'],
                ['title' => 'Traditional Javanese', 'route' => 'mockup.invitation', 'params' => ['template' => 'traditional-javanese'], 'status' => 'planned'],
                ['title' => 'Modern Contemporary', 'route' => 'mockup.invitation', 'params' => ['template' => 'modern-contemporary'], 'status' => 'planned'],
            ],
            'Dashboard User' => [
                ['title' => 'Dashboard', 'route' => 'mockup.user.dashboard', 'status' => 'planned'],
                ['title' => 'Template Saya', 'route' => 'mockup.user.templates', 'status' => 'planned'],
                ['title' => 'Undangan Saya', 'route' => 'mockup.user.invitations', 'status' => 'planned'],
                ['title' => 'Editor Undangan', 'route' => 'mockup.user.editor', 'status' => 'planned'],
                ['title' => 'Daftar Tamu', 'route' => 'mockup.user.guests', 'status' => 'planned'],
                ['title' => 'RSVP', 'route' => 'mockup.user.rsvp', 'status' => 'planned'],
                ['title' => 'Ucapan', 'route' => 'mockup.user.wishes', 'status' => 'planned'],
                ['title' => 'Pembayaran', 'route' => 'mockup.user.payments', 'status' => 'planned'],
                ['title' => 'Profil & Keamanan', 'route' => 'mockup.user.profile', 'status' => 'planned'],
            ],
            'Dashboard Admin' => [
                ['title' => 'Dashboard', 'route' => 'mockup.admin.dashboard', 'status' => 'planned'],
                ['title' => 'User', 'route' => 'mockup.admin.users', 'status' => 'planned'],
                ['title' => 'Template', 'route' => 'mockup.admin.templates', 'status' => 'planned'],
                ['title' => 'Kategori', 'route' => 'mockup.admin.categories', 'status' => 'planned'],
                ['title' => 'Paket', 'route' => 'mockup.admin.packages', 'status' => 'planned'],
                ['title' => 'Voucher', 'route' => 'mockup.admin.vouchers', 'status' => 'planned'],
                ['title' => 'Transaksi', 'route' => 'mockup.admin.transactions', 'status' => 'planned'],
                ['title' => 'CMS', 'route' => 'mockup.admin.cms', 'status' => 'planned'],
                ['title' => 'Pengaturan & Log', 'route' => 'mockup.admin.settings', 'status' => 'planned'],
            ],
            'Accounting & Super Admin' => [
                ['title' => 'Dashboard Keuangan', 'route' => 'mockup.accounting.dashboard', 'status' => 'planned'],
                ['title' => 'Pendapatan', 'route' => 'mockup.accounting.revenue', 'status' => 'planned'],
                ['title' => 'Pengeluaran', 'route' => 'mockup.accounting.expenses', 'status' => 'planned'],
                ['title' => 'Rekonsiliasi', 'route' => 'mockup.accounting.reconciliation', 'status' => 'planned'],
                ['title' => 'Penarikan Dana', 'route' => 'mockup.accounting.withdrawals', 'status' => 'planned'],
                ['title' => 'Ledger', 'route' => 'mockup.accounting.ledger', 'status' => 'planned'],
                ['title' => 'Laporan', 'route' => 'mockup.accounting.reports', 'status' => 'planned'],
                ['title' => 'Role & Permission', 'route' => 'mockup.super.roles', 'status' => 'planned'],
                ['title' => 'Kelola Admin', 'route' => 'mockup.super.admins', 'status' => 'planned'],
                ['title' => 'Antrian Penarikan', 'route' => 'mockup.super.withdrawals', 'status' => 'planned'],
                ['title' => 'Audit', 'route' => 'mockup.super.audit', 'status' => 'planned'],
                ['title' => 'Keamanan', 'route' => 'mockup.super.security', 'status' => 'planned'],
            ],
        ];
    }
}
