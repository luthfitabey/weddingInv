<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\PackageFeature;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    private const FEATURES = [
        'Template undangan',
        'Galeri foto',
        'Daftar tamu & QR',
        'RSVP & ucapan',
        'Amplop digital',
        'Musik latar',
        'Hapus merek',
        'Dukungan prioritas',
    ];

    public function run(): void
    {
        $packages = [
            ['Gratis', 'gratis', 1, 50, 5, 1, null, false, 4],
            ['Essential', 'essential', 3, 150, 15, 3, 30, false, 6],
            ['Signature', 'signature', 10, 500, 50, 10, 365, true, count(self::FEATURES)],
        ];

        foreach ($packages as $sortOrder => [$name, $slug, $invitationQuota, $guestQuota, $galleryQuota, $templateQuota, $durationDays, $featured, $includedFeatures]) {
            $package = Package::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'price' => config("seeding.package_prices.{$slug}", 0),
                    'invitation_quota' => $invitationQuota,
                    'guest_quota' => $guestQuota,
                    'gallery_quota' => $galleryQuota,
                    'template_quota' => $templateQuota,
                    'duration_days' => $durationDays,
                    'is_featured' => $featured,
                    'is_active' => true,
                    'sort_order' => $sortOrder,
                ]
            );

            foreach (self::FEATURES as $featureSortOrder => $featureName) {
                PackageFeature::query()->firstOrCreate(
                    ['package_id' => $package->id, 'name' => $featureName],
                    [
                        'is_included' => $featureSortOrder < $includedFeatures,
                        'sort_order' => $featureSortOrder,
                    ]
                );
            }
        }
    }
}
