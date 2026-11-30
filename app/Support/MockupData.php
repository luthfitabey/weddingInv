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

}
