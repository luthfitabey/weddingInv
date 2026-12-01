<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\AdminActivityLog;
use App\Models\FinancialAccount;
use App\Models\FinancialExpense;
use App\Models\FinancialJournal;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Template;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\FinancialLedgerService;
use App\Services\OrderService;
use App\Services\PaymentWebhookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccountingAndSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'dashboard.view', 'users.view', 'users.manage', 'accounting.view',
            'accounting.manage', 'withdrawals.manage', 'withdrawals.approve',
            'security.manage', 'audit.view', 'payments.verify',
        ] as $permission) {
            Permission::findOrCreate($permission);
        }
        Role::findOrCreate('accounting')->syncPermissions([
            'accounting.view', 'accounting.manage', 'withdrawals.manage',
        ]);
        Role::findOrCreate('admin')->syncPermissions(['dashboard.view', 'payments.verify']);
        Role::findOrCreate('super-admin')->syncPermissions(Permission::all());
        Role::findOrCreate('user');
    }

    public function test_journals_must_balance_are_idempotent_and_can_only_be_corrected_by_reversal(): void
    {
        $actor = $this->user();
        $cash = FinancialAccount::query()->where('code', '1000')->firstOrFail();
        $revenue = FinancialAccount::query()->where('code', '4000')->firstOrFail();
        $ledger = app(FinancialLedgerService::class);
        $attributes = [
            'description' => 'Manual receipt',
            'reference_type' => 'test',
            'reference_id' => 1,
            'idempotency_key' => 'test:receipt:1',
            'created_by' => $actor->id,
        ];
        $lines = [
            ['account_id' => $cash->id, 'debit' => 12000, 'credit' => 0],
            ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 12000],
        ];
        $journal = $ledger->postJournal($attributes, $lines);
        $duplicate = $ledger->postJournal($attributes, $lines);

        $this->assertSame($journal->id, $duplicate->id);
        $this->assertSame(12000, $ledger->balance('1000'));
        $this->assertSame(12000, $ledger->balance('4000'));
        $this->assertDatabaseCount('financial_journals', 1);
        try {
            $ledger->postJournal(['description' => 'Unbalanced'], [
                ['account_id' => $cash->id, 'debit' => 1, 'credit' => 0],
                ['account_id' => $revenue->id, 'debit' => 0, 'credit' => 2],
            ]);
            $this->fail('An unbalanced journal must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('journal', $exception->errors());
        }
        $this->assertDatabaseCount('financial_journals', 1);

        try {
            $journal->update(['description' => 'Changed']);
            $this->fail('Posted journal edits must be rejected.');
        } catch (LogicException) {
            $this->assertSame('posted', $journal->fresh()->status);
        }
        $reversal = $ledger->reverse($journal, $actor, 'Correction');
        $this->assertSame('reversed', $journal->fresh()->status);
        $this->assertSame('posted', $reversal->fresh()->status);
        $this->assertSame(0, $ledger->balance('1000'));
        $this->assertSame(0, $ledger->balance('4000'));
        $this->assertSame($reversal->id, $ledger->reverse($journal, $actor, 'Duplicate request')->id);
        $this->assertDatabaseCount('financial_journals', 2);
    }

    public function test_paid_webhook_posts_revenue_once_and_reconciliation_reports_discrepancies_without_mutation(): void
    {
        [$order, $payment] = $this->unsettledOrder();
        $this->settle($order, $payment);
        $this->settle($order, $payment);
        $this->assertSame(1, FinancialJournal::query()->where('idempotency_key', 'revenue:payment:'.$payment->id)->count());

        $orphanOrder = Order::factory()->create(['status' => OrderStatus::Paid, 'paid_at' => today(), 'total' => 5000]);
        $orphanPayment = $orphanOrder->payments()->create(['method' => 'manual', 'status' => PaymentStatus::Paid]);
        $accountant = $this->withRole('accounting');
        $response = $this->actingAs($accountant)->post(route('accounting.reconciliation.run'), [
            'from' => today()->toDateString(),
            'to' => today()->toDateString(),
            'notes' => 'Daily check',
        ]);
        $response->assertRedirect();
        $this->assertSame(OrderStatus::Paid, $orphanOrder->fresh()->status);
        $this->assertDatabaseHas('financial_reconciliation_items', [
            'source_key' => 'payment:'.$orphanPayment->id,
            'status' => 'unmatched',
            'expected_amount' => 5000,
            'actual_amount' => 0,
        ]);
        $this->assertDatabaseHas('financial_reconciliation_items', [
            'source_key' => 'gateway:'.$payment->id,
            'source_type' => 'midtrans_notification',
            'status' => 'matched',
        ]);
    }

    public function test_manual_expense_requires_super_admin_approval_and_posts_balanced_journal(): void
    {
        [$order, $payment] = $this->unsettledOrder();
        $this->settle($order, $payment);
        Storage::fake('local');
        $accountant = $this->withRole('accounting');
        $this->actingAs($accountant)->post(route('accounting.expenses.store'), [
            'category' => 'Operasional',
            'amount' => 50000,
            'expense_date' => today()->toDateString(),
            'description' => 'Hosting',
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
        ])->assertRedirect();
        $expense = FinancialExpense::query()->firstOrFail();
        $this->assertSame('pending', $expense->status);
        $this->assertSame(0, app(FinancialLedgerService::class)->balance('5000'));

        $superAdmin = $this->withRole('super-admin');
        $this->actingAs($superAdmin)->post(route('super.expenses.decision', [$expense, 'approve']), [
            'note' => 'Bukti diperiksa',
        ])->assertRedirect();
        $expense->refresh();
        $this->assertSame('approved', $expense->status);
        $this->assertSame($superAdmin->id, $expense->approved_by);
        $this->assertSame(50000, app(FinancialLedgerService::class)->balance('5000'));
        $this->assertSame(99000, app(FinancialLedgerService::class)->balance('1000'));
        $journal = $expense->journal()->firstOrFail();
        $this->assertSame($journal->lines()->sum('debit'), $journal->lines()->sum('credit'));

        $this->actingAs($accountant)->post(route('accounting.expenses.cancel', $expense), [
            'reason' => 'Tagihan dibatalkan',
        ])->assertRedirect();
        $this->assertSame('cancelled', $expense->fresh()->status);
        $this->assertSame(0, app(FinancialLedgerService::class)->balance('5000'));
        $this->assertSame(149000, app(FinancialLedgerService::class)->balance('1000'));
        $tooLarge = FinancialExpense::query()->create([
            'expense_number' => 'EXP-TOO-LARGE',
            'category' => 'Operasional',
            'amount' => 200000,
            'expense_date' => today(),
            'description' => 'Melampaui saldo kas',
            'status' => 'pending',
            'created_by' => $accountant->id,
        ]);
        $this->actingAs($superAdmin)->post(route('super.expenses.decision', [$tooLarge, 'approve']), [])
            ->assertSessionHasErrors('expense');
        $this->assertSame('pending', $tooLarge->fresh()->status);
    }

    public function test_manual_payment_verification_posts_revenue_once_to_the_ledger(): void
    {
        Storage::fake('local');
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true, 'is_premium' => true]);
        $owner = $this->user();
        $order = app(OrderService::class)->create($owner->id, $template->slug, null, 'manual');
        $payment = $order->payment()->firstOrFail();
        $this->actingAs($owner)->post(route('purchase.manual.upload', $order), [
            'proof' => UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf'),
        ])->assertRedirect();
        $admin = $this->withRole('admin');
        $this->actingAs($admin)->post(route('admin.payments.verify', $payment))->assertRedirect();
        $this->assertSame(149000, app(FinancialLedgerService::class)->balance('4000'));
        $this->assertSame(1, FinancialJournal::query()->where('idempotency_key', 'revenue:payment:'.$payment->id)->count());
        $this->post(route('admin.payments.verify', $payment))->assertSessionHasErrors('payment');
        $this->assertSame(1, FinancialJournal::query()->where('idempotency_key', 'revenue:payment:'.$payment->id)->count());
    }

    public function test_withdrawal_reserves_balance_and_posts_once_after_super_admin_approval(): void
    {
        [$order, $payment] = $this->unsettledOrder();
        $this->settle($order, $payment);
        $accountant = $this->withRole('accounting');
        $this->actingAs($accountant)->post(route('accounting.withdrawals.store'), [
            'amount' => 100000,
            'bank_name' => 'Bank Test',
            'account_name' => 'Accounting',
            'bank_account_number' => '1234567890',
            'request_note' => 'Pencairan rutin',
        ])->assertRedirect();
        $withdrawal = Withdrawal::query()->firstOrFail();
        $this->assertSame(49000, app(FinancialLedgerService::class)->availableBalance());
        $this->assertNotSame('1234567890', $withdrawal->getRawOriginal('bank_account_number'));
        $this->assertArrayNotHasKey('bank_account_number', $withdrawal->toArray());

        $this->from(route('accounting.withdrawals.index'))->actingAs($accountant)
            ->post(route('accounting.withdrawals.store'), [
                'amount' => 50000,
                'bank_name' => 'Bank Test',
                'account_name' => 'Accounting',
                'bank_account_number' => '1234567890',
            ])->assertSessionHasErrors('amount');

        $superAdmin = $this->withRole('super-admin');
        $this->actingAs($superAdmin)->post(route('super.withdrawals.approve', $withdrawal), ['note' => 'Diperiksa'])->assertRedirect();
        $this->post(route('super.withdrawals.processing', $withdrawal), ['note' => 'Dikirim ke bank'])->assertRedirect();
        Storage::fake('local');
        $this->post(route('super.withdrawals.paid', $withdrawal), [
            'note' => 'Transfer selesai',
            'proof' => UploadedFile::fake()->create('transfer.pdf', 100, 'application/pdf'),
        ])->assertRedirect();
        $this->assertSame('paid', $withdrawal->fresh()->status);
        $this->assertSame(49000, app(FinancialLedgerService::class)->balance('1000'));
        $this->assertSame(100000, app(FinancialLedgerService::class)->balance('3200'));
        $this->assertSame(4, $withdrawal->history()->count());
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'super.withdrawals.paid', 'subject_id' => $withdrawal->id]);

        $this->actingAs($accountant)->post(route('accounting.withdrawals.store'), [
            'amount' => 40000,
            'bank_name' => 'Bank Test',
            'account_name' => 'Accounting',
            'bank_account_number' => '1234567890',
        ])->assertRedirect();
        $rejected = Withdrawal::query()->latest('id')->firstOrFail();
        $this->actingAs($superAdmin)->post(route('super.withdrawals.reject', $rejected), [
            'note' => 'Rekening perlu diperiksa',
        ])->assertRedirect();
        $this->assertSame('rejected', $rejected->fresh()->status);
        $this->assertSame(49000, app(FinancialLedgerService::class)->availableBalance());
    }

    public function test_super_admin_can_manage_roles_and_admins_but_protected_role_and_accounts_are_immutable(): void
    {
        Notification::fake();
        $superAdmin = $this->withRole('super-admin');
        $this->actingAs($superAdmin)->get(route('super.roles.index'))->assertOk();
        $this->post(route('super.roles.store'), [
            'name' => 'finance-reviewer',
            'permissions' => ['accounting.view'],
        ])->assertRedirect();
        $role = Role::findByName('finance-reviewer');
        $this->assertTrue($role->hasPermissionTo('accounting.view'));
        $generalUser = $this->user();
        $this->patch(route('super.roles.assign-user', $generalUser), ['role' => 'finance-reviewer'])->assertRedirect();
        $this->assertTrue($generalUser->fresh()->hasRole('finance-reviewer'));
        $this->put(route('super.roles.permissions', $role), ['permissions' => []])->assertRedirect();
        $this->assertFalse($role->fresh()->hasPermissionTo('accounting.view'));

        $protected = Role::findByName('super-admin');
        $this->put(route('super.roles.permissions', $protected), ['permissions' => []])->assertForbidden();
        $this->delete(route('super.roles.destroy', $protected))->assertForbidden();

        $this->post(route('super.admins.store'), [
            'name' => 'Finance Officer',
            'email' => 'finance.officer@example.test',
            'whatsapp' => '+628123456789',
            'role' => 'accounting',
        ])->assertRedirect();
        $created = User::query()->where('email', 'finance.officer@example.test')->firstOrFail();
        $this->assertTrue($created->hasRole('accounting'));
        $this->assertNull($created->email_verified_at);
        Notification::assertCount(2);
        $this->put(route('super.admins.update', $created), [
            'name' => 'Finance Officer Renamed',
            'email' => 'finance.renamed@example.test',
            'whatsapp' => '+628123456789',
            'role' => 'admin',
            'is_active' => true,
        ])->assertRedirect();
        $this->assertNull($created->fresh()->email_verified_at);
        $this->assertTrue($created->fresh()->hasRole('admin'));

        $admin = $this->withRole('admin');
        $this->actingAs($admin)->get(route('super.roles.index'))->assertForbidden();
        $this->put(route('super.admins.update', $superAdmin), [
            'name' => 'Escalated',
            'email' => $superAdmin->email,
            'role' => 'admin',
            'is_active' => true,
        ])->assertForbidden();
    }

    public function test_accounting_and_super_admin_pages_render_and_exports_are_excel(): void
    {
        [$order, $payment] = $this->unsettledOrder();
        $this->settle($order, $payment);
        $accountant = $this->withRole('accounting');
        $this->actingAs($accountant)->get(route('accounting.dashboard'))->assertOk()->assertSee('Pendapatan Bersih');
        $this->get(route('dashboard.accounting'))->assertRedirect(route('accounting.dashboard'));
        $this->get(route('accounting.revenue.index'))->assertOk()->assertSee($order->invoice_number);
        $this->get(route('accounting.expenses.index'))->assertOk();
        $this->get(route('accounting.ledger.index'))->assertOk();
        $this->get(route('accounting.reconciliation'))->assertOk();
        $this->get(route('accounting.withdrawals.index'))->assertOk();
        $this->get(route('accounting.reports.index'))->assertOk();
        $this->get(route('accounting.reports.export', [
            'type' => 'revenue',
            'from' => today()->toDateString(),
            'to' => today()->toDateString(),
        ]))->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $superAdmin = $this->withRole('super-admin');
        $this->actingAs($superAdmin)->get(route('dashboard.super-admin'))->assertRedirect(route('super.roles.index'));
        $this->actingAs($superAdmin)->get(route('super.roles.index'))->assertOk()->assertSee('Assign role');
        $this->get(route('super.admins.index'))->assertOk();
        $this->get(route('super.withdrawals.index'))->assertOk();
        $this->get(route('super.expenses.index'))->assertOk();
        $this->get(route('super.audit.index'))->assertOk();
        $this->get(route('super.security.index'))->assertOk();
    }

    public function test_security_settings_control_failed_login_limiter_and_audit_excludes_passwords(): void
    {
        $superAdmin = $this->withRole('super-admin');
        $this->actingAs($superAdmin)->put(route('super.security.update'), [
            'login_attempts' => 3,
            'login_decay_minutes' => 5,
        ])->assertRedirect();
        $this->assertSame('3', Setting::query()->where('key', 'security.login_attempts')->value('value'));
        $this->assertSame('5', Setting::query()->where('key', 'security.login_decay_minutes')->value('value'));

        auth()->logout();
        $this->post(route('login.store'), [
            'email' => $superAdmin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->post(route('logout'))->assertRedirect(route('public.home'));
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'auth.login.succeeded', 'actor_id' => $superAdmin->id]);
        $this->assertDatabaseHas('admin_activity_logs', ['action' => 'auth.logout', 'actor_id' => $superAdmin->id]);
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->post(route('login.store'), [
                'email' => 'not-a-user@example.test',
                'password' => 'never-store-this-password',
            ])->assertSessionHasErrors('email');
        }
        $this->assertSame(3, AdminActivityLog::query()->where('action', 'auth.login.failed')->count());
        $this->assertStringNotContainsString('never-store-this-password', json_encode(
            AdminActivityLog::query()->where('action', 'auth.login.failed')->pluck('context')
        ));
        $this->post(route('login.store'), [
            'email' => 'not-a-user@example.test',
            'password' => 'another-attempt',
        ])->assertSessionHasErrors('email');
        $this->assertSame(3, AdminActivityLog::query()->where('action', 'auth.login.failed')->count());
    }

    private function user(): User
    {
        return User::factory()->create(['is_active' => true, 'email_verified_at' => now()]);
    }

    private function withRole(string $role): User
    {
        $user = $this->user();
        $user->assignRole($role);

        return $user;
    }

    /**
     * @return array{Order, Payment}
     */
    private function unsettledOrder(): array
    {
        $template = Template::factory()->create(['price' => 149000, 'is_active' => true, 'is_premium' => true]);
        $order = app(OrderService::class)->create($this->user()->id, $template->slug);

        return [$order, $order->payment()->firstOrFail()];
    }

    private function settle(Order $order, Payment $payment): void
    {
        config(['services.midtrans.server_key' => 'finance-test-key']);
        $statusCode = '200';
        $grossAmount = (string) $order->total;
        app(PaymentWebhookService::class)->handle([
            'order_id' => $order->gateway_order_id,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => hash('sha512', $order->gateway_order_id.$statusCode.$grossAmount.'finance-test-key'),
            'transaction_status' => 'settlement',
            'transaction_id' => 'FINANCE-'.$payment->id,
            'payment_type' => 'bank_transfer',
        ]);
    }
}
