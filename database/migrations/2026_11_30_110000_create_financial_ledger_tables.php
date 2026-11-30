<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 120);
            $table->string('type', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('financial_journals', function (Blueprint $table) {
            $table->id();
            $table->string('journal_number', 40)->unique();
            $table->date('transaction_date');
            $table->string('description', 500);
            $table->string('reference_type', 80)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('status', 20)->default('draft');
            $table->string('idempotency_key', 160)->nullable()->unique();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('reversal_of_id')->nullable()->unique()->constrained('financial_journals')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'transaction_date']);
            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('financial_journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_journal_id')->constrained()->restrictOnDelete();
            $table->foreignId('financial_account_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('debit')->default(0);
            $table->unsignedBigInteger('credit')->default(0);
            $table->timestamps();
            $table->index(['financial_account_id', 'financial_journal_id'], 'fjl_account_journal_idx');
        });

        Schema::create('financial_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_number', 40)->unique();
            $table->string('category', 120);
            $table->unsignedBigInteger('amount');
            $table->date('expense_date');
            $table->text('description');
            $table->string('receipt_path')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('financial_journal_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->text('decision_note')->nullable();
            $table->timestamps();
            $table->index(['status', 'expense_date']);
        });

        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->string('withdrawal_number', 40)->unique();
            $table->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('bank_name', 120);
            $table->string('account_name', 150);
            $table->text('bank_account_number');
            $table->string('status', 20)->default('pending');
            $table->text('request_note')->nullable();
            $table->text('approval_note')->nullable();
            $table->string('proof_path')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('financial_journal_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('withdrawal_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('withdrawal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('previous_status', 20)->nullable();
            $table->string('new_status', 20);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['withdrawal_id', 'created_at']);
        });

        Schema::create('financial_reconciliation_runs', function (Blueprint $table) {
            $table->id();
            $table->date('period_start');
            $table->date('period_end');
            $table->string('status', 20);
            $table->unsignedInteger('matched_count')->default(0);
            $table->unsignedInteger('exception_count')->default(0);
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_at');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('financial_reconciliation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained('financial_reconciliation_runs')->cascadeOnDelete();
            $table->string('source_key', 160);
            $table->string('source_type', 60);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('reference', 120)->nullable();
            $table->unsignedBigInteger('expected_amount')->default(0);
            $table->unsignedBigInteger('actual_amount')->default(0);
            $table->bigInteger('difference')->default(0);
            $table->string('status', 20);
            $table->text('note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['run_id', 'source_key']);
            $table->index(['run_id', 'status']);
        });

        $now = now();
        DB::table('financial_accounts')->insert([
            ['code' => '1000', 'name' => 'Kas / Bank Settlement', 'type' => 'asset', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => '4000', 'name' => 'Pendapatan Penjualan', 'type' => 'revenue', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => '5000', 'name' => 'Beban Operasional', 'type' => 'expense', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => '3200', 'name' => 'Distribusi Penarikan', 'type' => 'contra_equity', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_reconciliation_items');
        Schema::dropIfExists('financial_reconciliation_runs');
        Schema::dropIfExists('withdrawal_status_histories');
        Schema::dropIfExists('withdrawals');
        Schema::dropIfExists('financial_expenses');
        Schema::dropIfExists('financial_journal_lines');
        Schema::dropIfExists('financial_journals');
        Schema::dropIfExists('financial_accounts');
    }
};
