<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Template;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_permission_seeder_is_repeatable_and_preserves_existing_custom_assignments(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = Role::findByName('admin');
        $accounting = Role::findByName('accounting');
        $superAdmin = Role::findByName('super-admin');

        $this->assertSame(4, Role::query()->count());
        $this->assertSame(19, Permission::query()->count());
        $this->assertTrue($admin->hasPermissionTo('users.manage'));
        $this->assertFalse($admin->hasPermissionTo('accounting.manage'));
        $this->assertTrue($accounting->hasPermissionTo('accounting.manage'));
        $this->assertFalse($accounting->hasPermissionTo('users.manage'));
        $this->assertCount(0, Role::findByName('user')->permissions);
        $this->assertSame(
            Permission::query()->pluck('name')->sort()->values()->all(),
            $superAdmin->permissions()->pluck('name')->sort()->values()->all()
        );

        $customPermission = Permission::findOrCreate('reports.custom', 'web');
        $admin->givePermissionTo($customPermission);
        $admin->revokePermissionTo('users.view');

        $this->seed(RolePermissionSeeder::class);

        $this->assertSame(4, Role::query()->count());
        $this->assertSame(20, Permission::query()->count());
        $this->assertTrue($admin->fresh()->hasPermissionTo($customPermission));
        $this->assertFalse($admin->fresh()->hasPermissionTo('users.view'));
        $this->assertTrue(Role::findByName('super-admin')->hasPermissionTo('reports.custom'));
    }

    public function test_user_seeder_requires_all_account_credentials(): void
    {
        config(['seeding.initial_users' => [
            'super-admin' => ['name' => 'Super Admin', 'email' => null, 'password' => null],
            'admin' => ['name' => 'Admin', 'email' => null, 'password' => null],
            'accounting' => ['name' => 'Accounting', 'email' => null, 'password' => null],
        ]]);

        try {
            $this->seed(UserSeeder::class);
            $this->fail('Missing operator credentials should stop the seeder.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Set all required initial-account', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_user_seeder_hashes_new_passwords_and_preserves_existing_account_state(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->configureInitialUsers();

        $this->seed(UserSeeder::class);

        $superAdmin = User::query()->where('email', 'seed-super@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('SeedPassword123!', $superAdmin->password));
        $this->assertTrue($superAdmin->is_active);
        $this->assertNotNull($superAdmin->email_verified_at);
        $this->assertTrue($superAdmin->hasRole('super-admin'));

        $superAdmin->forceFill([
            'password' => Hash::make('ChangedPassword123!'),
            'is_active' => false,
        ])->save();

        $this->seed(UserSeeder::class);

        $this->assertTrue(Hash::check('ChangedPassword123!', $superAdmin->fresh()->password));
        $this->assertFalse($superAdmin->fresh()->is_active);
        $this->assertSame(3, User::query()->count());
    }

    public function test_user_seeder_refuses_to_promote_an_existing_user(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->configureInitialUsers();
        $existing = User::factory()->create(['email' => 'seed-super@example.test']);
        $existing->assignRole('user');

        try {
            $this->seed(UserSeeder::class);
            $this->fail('An existing user must not be promoted by seeder configuration.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('refusing to promote an existing user', $exception->getMessage());
        }

        $this->assertTrue($existing->fresh()->hasRole('user'));
        $this->assertFalse($existing->fresh()->hasRole('super-admin'));
        $this->assertSame(1, User::query()->count());
    }

    public function test_demo_seeder_fails_clearly_when_catalog_prerequisites_are_missing(): void
    {
        try {
            $this->seed(DemoDataSeeder::class);
            $this->fail('Demo data must not be created without its catalog prerequisites.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Run DatabaseSeeder before DemoDataSeeder', $exception->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_database_seeder_is_idempotent_without_overwriting_existing_data(): void
    {
        config(['seeding.initial_users' => [
            'super-admin' => ['name' => 'Super Admin', 'email' => null, 'password' => null],
            'admin' => ['name' => 'Admin', 'email' => null, 'password' => null],
            'accounting' => ['name' => 'Accounting', 'email' => null, 'password' => null],
        ]]);
        config(['seeding.package_prices.signature' => 249000]);

        $this->seed(DatabaseSeeder::class);

        $demoUser = User::query()->where('email', 'demo.user@example.test')->firstOrFail();
        $demoUser->forceFill([
            'password' => Hash::make('LocalEdit123!'),
            'is_active' => false,
        ])->save();
        Template::query()->where('slug', 'minimalist-elegant')->update(['price' => 777000]);
        Package::query()->where('slug', 'signature')->update(['price' => 888000]);
        Setting::query()->where('key', 'brand.name')->update(['value' => 'Locally Edited Brand']);

        $tables = [
            'roles', 'permissions', 'template_categories', 'templates', 'packages',
            'package_features', 'banners', 'pages', 'faqs', 'settings', 'users',
            'vouchers', 'orders', 'order_items', 'payments', 'payment_logs',
            'voucher_redemptions', 'user_template_access', 'user_package_subscriptions',
            'invitations', 'invitation_contents', 'invitation_events', 'invitation_stories',
            'invitation_galleries', 'gift_accounts', 'portfolios', 'testimonials',
            'contact_messages', 'financial_journals', 'financial_journal_lines',
        ];
        $countsBefore = collect($tables)->mapWithKeys(
            fn (string $table): array => [$table => DB::table($table)->count()]
        )->all();

        $this->seed(DatabaseSeeder::class);

        $countsAfter = collect($tables)->mapWithKeys(
            fn (string $table): array => [$table => DB::table($table)->count()]
        )->all();

        $this->assertSame($countsBefore, $countsAfter);
        $this->assertTrue(Hash::check('LocalEdit123!', $demoUser->fresh()->password));
        $this->assertFalse($demoUser->fresh()->is_active);
        $this->assertSame(777000, Template::query()->where('slug', 'minimalist-elegant')->value('price'));
        $this->assertSame(888000, Package::query()->where('slug', 'signature')->value('price'));
        $this->assertSame('Locally Edited Brand', Setting::query()->where('key', 'brand.name')->value('value'));
    }

    public function test_production_database_seeder_excludes_demo_accounts_and_transactions(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config([
            'seeding.template_prices.minimalist-elegant' => 271828,
            'seeding.package_prices.signature' => 314159,
        ]);
        config(['seeding.initial_users' => [
            'super-admin' => ['name' => 'Super Admin', 'email' => null, 'password' => null],
            'admin' => ['name' => 'Admin', 'email' => null, 'password' => null],
            'accounting' => ['name' => 'Accounting', 'email' => null, 'password' => null],
        ]]);

        $this->artisan('db:seed', [
            '--class' => DatabaseSeeder::class,
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('vouchers', 0);
        $this->assertDatabaseCount('invitations', 0);
        $this->assertDatabaseCount('financial_journals', 0);
        $this->assertDatabaseCount('portfolios', 0);
        $this->assertDatabaseCount('testimonials', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('payment_logs', 0);
        $this->assertDatabaseCount('contact_messages', 0);
        $this->assertDatabaseCount('templates', 5);
        $this->assertDatabaseCount('packages', 3);
        $this->assertSame(271828, Template::query()->where('slug', 'minimalist-elegant')->value('price'));
        $this->assertSame(314159, Package::query()->where('slug', 'signature')->value('price'));
        $this->assertFalse((bool) Page::query()->where('slug', 'terms')->value('is_published'));
        $this->assertSame(
            [],
            json_decode(Setting::query()->where('key', 'payment.enabled_methods')->value('value'), true)
        );
    }

    private function configureInitialUsers(): void
    {
        config(['seeding.initial_users' => [
            'super-admin' => [
                'name' => 'Seed Super Admin',
                'email' => 'seed-super@example.test',
                'password' => 'SeedPassword123!',
            ],
            'admin' => [
                'name' => 'Seed Admin',
                'email' => 'seed-admin@example.test',
                'password' => 'SeedPassword123!',
            ],
            'accounting' => [
                'name' => 'Seed Accounting',
                'email' => 'seed-accounting@example.test',
                'password' => 'SeedPassword123!',
            ],
        ]]);
    }
}
