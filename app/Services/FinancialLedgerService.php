<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\FinancialAccount;
use App\Models\FinancialExpense;
use App\Models\FinancialJournal;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FinancialLedgerService
{
    public function postJournal(array $attributes, array $lines): FinancialJournal
    {
        try {
            return DB::transaction(function () use ($attributes, $lines): FinancialJournal {
                if (! empty($attributes['idempotency_key'])) {
                    $existing = FinancialJournal::query()
                        ->where('idempotency_key', $attributes['idempotency_key'])
                        ->first();
                    if ($existing) {
                        return $existing->load('lines.account');
                    }
                }

                if (count($lines) < 2) {
                    throw ValidationException::withMessages(['journal' => 'Jurnal harus memiliki minimal dua baris.']);
                }

                $debit = 0;
                $credit = 0;
                foreach ($lines as $line) {
                    $lineDebit = (int) ($line['debit'] ?? 0);
                    $lineCredit = (int) ($line['credit'] ?? 0);
                    if ($lineDebit < 0 || $lineCredit < 0 || (($lineDebit > 0) === ($lineCredit > 0))) {
                        throw ValidationException::withMessages(['journal' => 'Setiap baris harus berisi debit atau kredit positif, bukan keduanya.']);
                    }
                    $debit += $lineDebit;
                    $credit += $lineCredit;
                }
                if ($debit <= 0 || $debit !== $credit) {
                    throw ValidationException::withMessages(['journal' => 'Total debit dan kredit jurnal harus seimbang dan lebih besar dari nol.']);
                }
                $description = trim((string) ($attributes['description'] ?? ''));
                if ($description === '') {
                    throw ValidationException::withMessages(['journal' => 'Jurnal harus memiliki deskripsi.']);
                }

                $accountIds = collect($lines)->pluck('account_id')->unique();
                $accounts = FinancialAccount::query()
                    ->whereIn('id', $accountIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();
                if ($accounts->count() !== $accountIds->count() || $accounts->contains(fn ($account) => ! $account->is_active)) {
                    throw ValidationException::withMessages(['journal' => 'Akun jurnal tidak tersedia atau nonaktif.']);
                }

                $journal = FinancialJournal::query()->create([
                    'journal_number' => 'JRN-'.now()->format('Ymd').'-'.Str::ulid(),
                    'transaction_date' => $attributes['transaction_date'] ?? today(),
                    'description' => mb_substr($description, 0, 500),
                    'reference_type' => $attributes['reference_type'] ?? null,
                    'reference_id' => $attributes['reference_id'] ?? null,
                    'status' => 'draft',
                    'idempotency_key' => $attributes['idempotency_key'] ?? null,
                    'created_by' => $attributes['created_by'] ?? null,
                    'reversal_of_id' => $attributes['reversal_of_id'] ?? null,
                    'metadata' => $attributes['metadata'] ?? null,
                ]);

                foreach ($lines as $line) {
                    $journal->lines()->create([
                        'financial_account_id' => $line['account_id'],
                        'debit' => (int) ($line['debit'] ?? 0),
                        'credit' => (int) ($line['credit'] ?? 0),
                    ]);
                }

                $journal->update(['status' => 'posted', 'posted_at' => now()]);

                return $journal->load('lines.account');
            });
        } catch (QueryException $exception) {
            $idempotencyKey = $attributes['idempotency_key'] ?? null;
            if ($idempotencyKey) {
                $existing = FinancialJournal::query()->where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return $existing->load('lines.account');
                }
            }
            throw $exception;
        }
    }

    public function recordRevenue(Order $order, Payment $payment, ?User $actor = null): ?FinancialJournal
    {
        if ($order->status !== OrderStatus::Paid || $payment->status !== PaymentStatus::Paid) {
            throw ValidationException::withMessages(['payment' => 'Pendapatan hanya dapat dicatat dari pembayaran yang telah tervalidasi.']);
        }
        if ((int) $order->total === 0) {
            return null;
        }

        return $this->postJournal([
            'transaction_date' => $order->paid_at ?? now(),
            'description' => 'Pendapatan order '.$order->invoice_number,
            'reference_type' => 'order_payment',
            'reference_id' => $payment->id,
            'idempotency_key' => 'revenue:payment:'.$payment->id,
            'created_by' => $actor?->id,
            'metadata' => [
                'payment_method' => $payment->method,
                'gateway_transaction_id' => $payment->gateway_transaction_id,
                'invoice_number' => $order->invoice_number,
            ],
        ], [
            ['account_id' => $this->accountId('1000'), 'debit' => $order->total, 'credit' => 0],
            ['account_id' => $this->accountId('4000'), 'debit' => 0, 'credit' => $order->total],
        ]);
    }

    public function postExpense(FinancialExpense $expense, User $actor): FinancialJournal
    {
        if ($expense->status !== 'pending') {
            throw ValidationException::withMessages(['expense' => 'Pengeluaran ini sudah diproses.']);
        }

        return DB::transaction(function () use ($expense, $actor): FinancialJournal {
            $expense = FinancialExpense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();
            if ($expense->status !== 'pending') {
                throw ValidationException::withMessages(['expense' => 'Pengeluaran ini sudah diproses.']);
            }
            FinancialAccount::query()->where('code', '1000')->lockForUpdate()->firstOrFail();
            if ($this->availableBalance() < $expense->amount) {
                throw ValidationException::withMessages(['expense' => 'Saldo tersedia tidak cukup untuk menyetujui pengeluaran ini.']);
            }
            $journal = $this->postJournal([
                'transaction_date' => $expense->expense_date,
                'description' => 'Pengeluaran '.$expense->expense_number.' - '.$expense->category,
                'reference_type' => 'expense',
                'reference_id' => $expense->id,
                'idempotency_key' => 'expense:'.$expense->id,
                'created_by' => $actor->id,
            ], [
                ['account_id' => $this->accountId('5000'), 'debit' => $expense->amount, 'credit' => 0],
                ['account_id' => $this->accountId('1000'), 'debit' => 0, 'credit' => $expense->amount],
            ]);

            $expense->update([
                'status' => 'approved',
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'financial_journal_id' => $journal->id,
            ]);

            return $journal;
        });
    }

    public function postWithdrawal(Withdrawal $withdrawal, User $actor): FinancialJournal
    {
        return DB::transaction(function () use ($withdrawal, $actor): FinancialJournal {
            $withdrawal = Withdrawal::query()->whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            if ($withdrawal->status !== 'processing') {
                throw ValidationException::withMessages(['withdrawal' => 'Penarikan harus berada dalam status processing sebelum dibayar.']);
            }
            FinancialAccount::query()->where('code', '1000')->lockForUpdate()->firstOrFail();
            if ($this->balance('1000') < $withdrawal->amount) {
                throw ValidationException::withMessages(['withdrawal' => 'Saldo kas tidak cukup untuk menyelesaikan penarikan.']);
            }

            return $this->postJournal([
                'transaction_date' => today(),
                'description' => 'Penarikan '.$withdrawal->withdrawal_number,
                'reference_type' => 'withdrawal',
                'reference_id' => $withdrawal->id,
                'idempotency_key' => 'withdrawal:'.$withdrawal->id,
                'created_by' => $actor->id,
            ], [
                ['account_id' => $this->accountId('3200'), 'debit' => $withdrawal->amount, 'credit' => 0],
                ['account_id' => $this->accountId('1000'), 'debit' => 0, 'credit' => $withdrawal->amount],
            ]);
        });

    }

    public function reverse(FinancialJournal $journal, User $actor, string $reason): FinancialJournal
    {
        if (mb_strlen(trim($reason)) < 5) {
            throw ValidationException::withMessages(['reason' => 'Alasan reversal minimal 5 karakter.']);
        }

        return DB::transaction(function () use ($journal, $actor, $reason): FinancialJournal {
            $original = FinancialJournal::query()->whereKey($journal->id)->lockForUpdate()->firstOrFail();
            $existing = FinancialJournal::query()->where('reversal_of_id', $original->id)->first();
            if ($existing) {
                return $existing;
            }
            if ($original->status !== 'posted') {
                throw ValidationException::withMessages(['journal' => 'Hanya jurnal posted yang dapat dibalik.']);
            }

            $lines = $original->lines()->get()->map(fn ($line) => [
                'account_id' => $line->financial_account_id,
                'debit' => $line->credit,
                'credit' => $line->debit,
            ])->all();
            $reversal = $this->postJournal([
                'transaction_date' => today(),
                'description' => 'Reversal '.$original->journal_number.': '.$reason,
                'reference_type' => 'journal_reversal',
                'reference_id' => $original->id,
                'idempotency_key' => 'reversal:'.$original->id,
                'created_by' => $actor->id,
                'reversal_of_id' => $original->id,
            ], $lines);
            $original->update(['status' => 'reversed']);

            return $reversal;
        });
    }

    public function balance(string $accountCode, ?string $from = null, ?string $to = null): int
    {
        $account = FinancialAccount::query()->where('code', $accountCode)->firstOrFail();
        $totals = $account->lines()
            ->whereHas('journal', fn ($query) => $query->whereIn('status', ['posted', 'reversed'])
                ->when($from, fn ($builder) => $builder->whereDate('transaction_date', '>=', $from))
                ->when($to, fn ($builder) => $builder->whereDate('transaction_date', '<=', $to)))
            ->selectRaw('COALESCE(SUM(debit), 0) as debit_total, COALESCE(SUM(credit), 0) as credit_total')
            ->first();

        return in_array($account->type, ['asset', 'expense', 'contra_equity'], true)
            ? (int) $totals->debit_total - (int) $totals->credit_total
            : (int) $totals->credit_total - (int) $totals->debit_total;
    }

    public function availableBalance(): int
    {
        $held = Withdrawal::query()->whereIn('status', ['pending', 'approved', 'processing'])->sum('amount');

        return $this->balance('1000') - (int) $held;
    }

    private function accountId(string $code): int
    {
        return (int) FinancialAccount::query()->where('code', $code)->firstOrFail()->id;
    }
}
