<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Faq;
use App\Models\Page;
use Illuminate\Database\Seeder;

class PublicCmsSeeder extends Seeder
{
    public function run(): void
    {
        Banner::query()->firstOrCreate(
            ['sort_order' => 0],
            [
                'title' => 'Undangan untuk hari istimewa',
                'subtitle' => 'Cerita Anda, dibungkus indah.',
                'cta_label' => 'Lihat Template',
                'cta_url' => '/templates',
                'is_active' => true,
            ]
        );

        foreach ([
            ['Berapa lama undangan dapat dibuat?', 'Undangan dapat disiapkan setelah detail acara dilengkapi.'],
            ['Bisakah mengubah template?', 'Pilihan template tersedia dari halaman Template Saya.'],
            ['Apakah dapat dibagikan via WhatsApp?', 'Tautan undangan dapat dibagikan melalui WhatsApp.'],
        ] as $sortOrder => [$question, $answer]) {
            Faq::query()->firstOrCreate(
                ['question' => $question],
                ['answer' => $answer, 'is_active' => true, 'sort_order' => $sortOrder]
            );
        }

        foreach ([
            'terms' => [
                'title' => 'Syarat dan Ketentuan',
                'content' => 'Lengkapi dan tinjau dokumen ini sebelum dipublikasikan.',
            ],
            'privacy' => [
                'title' => 'Kebijakan Privasi',
                'content' => 'Lengkapi dan tinjau dokumen ini sebelum dipublikasikan.',
            ],
        ] as $slug => $page) {
            Page::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'title' => $page['title'],
                    'content' => $page['content'],
                    'meta_title' => $page['title'],
                    'meta_description' => '',
                    'is_published' => false,
                ]
            );
        }
    }
}
