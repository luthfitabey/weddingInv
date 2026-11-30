<?php

namespace Database\Seeders;

use App\Services\PublicCmsService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        if (UserSeeder::hasAnyCredentials()) {
            $this->call(UserSeeder::class);
        }

        $this->call([
            TemplateCategorySeeder::class,
            InvitationTemplateSeeder::class,
            PackageSeeder::class,
            PublicCmsSeeder::class,
            WebsiteSettingsSeeder::class,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoDataSeeder::class);
        }

        PublicCmsService::forgetCache();

        $this->call(DemoDataSeeder::class);
    }
}
