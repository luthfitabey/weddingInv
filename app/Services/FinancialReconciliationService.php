<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\FinancialJournal;
use App\Models\FinancialReconciliationItem;
use App\Models\FinancialReconciliationRun;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FinancialReconciliationService
{
    public function run(string $from, string $to, User $actor): FinancialReconciliationRun
    {
        return DB::transaction(function () use ($from, $to, $actor): FinancialReconciliationRun {
            $run = FinancialReconciliationRun::query()->create([
                'period_start' => $from,
                'period_end' => $to,
                'status' => 'clean',
                'checked_by' => $actor->id,
                'checked_at' => now(),
            ]);
            $items = [];

            $orders = Order::query()->with('payment.logs')
                ->where(function ($query) use ($from, $to): void {
                    $query->whereBetween(DB::raw('DATE(paid_at)'), [$from, $to])
                        ->orWhereHas('payments', fn ($payments) => $payments
                            ->where('status', PaymentStatus::Paid->value)
                            ->whereBetween(DB::raw('DATE(updated_at)'), [$from, $to]));
                })->get();

            foreach ($orders as $order) {
                $payment = $order->payment;
                if (! $payment) {
                    continue;
                }
                $expected = $order->status === OrderStatus::Paid && $payment->status === PaymentStatus::Paid
                    ? (int) $order->total : 0;
                $manualEvidenceComplete = $payment->method !== 'manual'
                    || ($payment->verified_by !== null && $payment->verified_at !== null && $payment->proof_path !== null);
                $journal = FinancialJournal::query()
                    ->where('idempotency_key', 'revenue:payment:'.$payment->id)
                    ->with('lines.account')
                    ->first();
                $actual = $journal && $journal->status === 'posted'
                    ? (int) $journal->lines->where('account.code', '4000')->sum('credit')
                        - (int) $journal->lines->where('account.code', '4000')->sum('debit')
                    : 0;
                $consistent = $order->status === OrderStatus::Paid && $payment->status === PaymentStatus::Paid && $manualEvidenceComplete;
                $matched = $consistent && $expected === $actual;
                $items[] = [
                    'source_key' => 'payment:'.$payment->id,
                    'source_type' => $payment->method === 'manual' ? 'manual_payment' : 'midtrans_payment',
                    'source_id' => $payment->id,
                    'reference' => $order->invoice_number,
                    'expected_amount' => $expected,
                    'actual_amount' => $actual,
                    'difference' => $actual - $expected,
                    'status' => $matched ? 'matched' : 'unmatched',
                    'note' => $matched ? null : 'Status order/payment atau nilai pendapatan ledger tidak cocok.',
                ];
                if ($payment->method !== 'manual' && $consistent) {
                    $settlement = $payment->logs()->whereIn('event', ['capture', 'settlement'])->latest()->first();
                    $reported = $settlement?->payload['gross_amount'] ?? null;
                    $reportedAmount = is_numeric($reported) ? (int) round((float) $reported) : 0;
                    $reportedTransactionId = $settlement?->payload['transaction_id'] ?? null;
                    $gatewayMatched = $settlement
                        && $reportedAmount === (int) $order->total
                        && is_string($reportedTransactionId)
                        && $reportedTransactionId !== ''
                        && $reportedTransactionId === $payment->gateway_transaction_id;
                    $items[] = [
                        'source_key' => 'gateway:'.$payment->id,
                        'source_type' => 'midtrans_notification',
                        'source_id' => $payment->id,
                        'reference' => $order->invoice_number,
                        'expected_amount' => (int) $order->total,
                        'actual_amount' => $reportedAmount,
                        'difference' => $reportedAmount - (int) $order->total,
                        'status' => $gatewayMatched ? 'matched' : 'unmatched',
                        'note' => $gatewayMatched ? null : 'Notifikasi settlement tervalidasi atau referensi transaksi tidak cocok.',
                    ];
                }
            }

            $postedJournals = FinancialJournal::query()->where('status', 'posted')
                ->whereBetween('transaction_date', [$from, $to])->with('lines')->get();
            foreach ($postedJournals as $journal) {
                $debit = (int) $journal->lines->sum('debit');
                $credit = (int) $journal->lines->sum('credit');
                if ($debit !== $credit) {
                    $items[] = [
                        'source_key' => 'journal:'.$journal->id,
                        'source_type' => 'ledger',
                        'source_id' => $journal->id,
                        'reference' => $journal->journal_number,
                        'expected_amount' => $debit,
                        'actual_amount' => $credit,
                        'difference' => $credit - $debit,
                        'status' => 'unmatched',
                        'note' => 'Jurnal tidak seimbang.',
                    ];
                }
            }

            foreach ($items as $item) {
                $run->items()->create($item);
            }

            $exceptionCount = collect($items)->where('status', 'unmatched')->count();
            $run->update([
                'status' => $exceptionCount ? 'exceptions' : 'clean',
                'matched_count' => count($items) - $exceptionCount,
                'exception_count' => $exceptionCount,
            ]);

            return $run->load('items');
        });
    }

    public function review(FinancialReconciliationItem $item, User $actor, string $note): FinancialReconciliationItem
    {
        $item->update([
            'status' => 'reviewed',
            'note' => $note,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ]);

        return $item;
    }
}
