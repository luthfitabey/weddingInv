<?php

namespace App\Http\Controllers;

use App\Models\FinancialAccount;
use App\Models\FinancialExpense;
use App\Models\FinancialJournal;
use App\Models\FinancialReconciliationItem;
use App\Models\FinancialReconciliationRun;
use App\Models\Order;
use App\Models\Withdrawal;
use App\Models\WithdrawalStatusHistory;
use App\Services\AuditActivityLogger;
use App\Services\FinancialLedgerService;
use App\Services\FinancialReconciliationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountingController extends Controller
{
    public function __construct(
        private readonly FinancialLedgerService $ledger,
        private readonly AuditActivityLogger $audit,
    ) {}

    public function dashboard(Request $request): View
    {
        $filters = $this->dateFilters($request, true);
        $revenue = $this->ledger->balance('4000', $filters['from'], $filters['to']);
        $expenses = $this->ledger->balance('5000', $filters['from'], $filters['to']);
        $cash = $this->ledger->balance('1000');
        $held = (int) Withdrawal::query()->whereIn('status', ['pending', 'approved', 'processing'])->sum('amount');
        $withdrawn = $this->ledger->balance('3200', $filters['from'], $filters['to']);
        $chart = $this->chartData($filters['from'], $filters['to']);

        return view('accounting.dashboard', [
            'filters' => $filters,
            'chart' => $chart,
            'stats' => [
                'revenue' => $revenue,
                'net_revenue' => $revenue - $expenses,
                'expenses' => $expenses,
                'available' => $cash - $held,
                'held' => $held,
                'withdrawn' => $withdrawn,
                'pending_withdrawals' => Withdrawal::query()->where('status', 'pending')->count(),
                'paid_orders' => DB::table('financial_journals')->where('reference_type', 'order_payment')
                    ->where('status', 'posted')->distinct('reference_id')->count('reference_id'),
            ],
        ]);
    }

    public function revenue(Request $request): View
    {
        $filters = $this->dateFilters($request, true);
        $journals = $this->revenueQuery($filters)->latest('transaction_date')->paginate(25)->withQueryString();

        return view('accounting.revenue.index', compact('filters', 'journals'));
    }

    public function revenueShow(FinancialJournal $journal): View
    {
        abort_unless($journal->lines()->whereHas('account', fn ($query) => $query->where('code', '4000'))->exists(), 404);

        return view('accounting.journal-show', ['journal' => $journal->load('lines.account', 'creator')]);
    }

    public function expenses(Request $request): View
    {
        $filters = $this->dateFilters($request, true);
        $filters['status'] = $request->validate(['status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'cancelled'])]])['status'] ?? null;
        $query = FinancialExpense::query()->with(['creator', 'approver', 'journal'])
            ->when($filters['status'], fn ($builder, $status) => $builder->where('status', $status))
            ->when($filters['from'], fn ($builder, $from) => $builder->whereDate('expense_date', '>=', $from))
            ->when($filters['to'], fn ($builder, $to) => $builder->whereDate('expense_date', '<=', $to));

        return view('accounting.expenses.index', [
            'filters' => $filters,
            'expenses' => $query->latest('expense_date')->paginate(25)->withQueryString(),
        ]);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'category' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:5000'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        unset($attributes['receipt']);
        $path = $request->file('receipt')?->store('financial/expenses', 'local');
        try {
            DB::transaction(function () use ($request, $attributes, $path): void {
                $expense = FinancialExpense::query()->create([
                    'expense_number' => 'EXP-'.now()->format('Ymd').'-'.Str::ulid(),
                    'category' => $attributes['category'],
                    'amount' => $attributes['amount'],
                    'expense_date' => $attributes['expense_date'],
                    'description' => $attributes['description'],
                    'receipt_path' => $path,
                    'status' => 'pending',
                    'created_by' => $request->user()->id,
                ]);
                $this->audit->record($request->user(), 'accounting.expenses.create', FinancialExpense::class, $expense->id, [
                    'category' => $expense->category,
                    'amount' => $expense->amount,
                ], $request);
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return back()->with('success', 'Pengeluaran tersimpan dan menunggu persetujuan.');
    }

    public function updateExpense(Request $request, FinancialExpense $expense): RedirectResponse
    {
        abort_unless($expense->status === 'pending', 409, 'Pengeluaran yang sudah diproses tidak dapat diedit.');
        $attributes = $request->validate([
            'category' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:5000'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        unset($attributes['receipt']);
        $newPath = null;
        $oldPath = null;
        try {
            DB::transaction(function () use ($request, $expense, &$attributes, &$newPath, &$oldPath): void {
                $locked = FinancialExpense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== 'pending') {
                    throw ValidationException::withMessages(['expense' => 'Pengeluaran sudah diproses dan tidak dapat diedit.']);
                }
                $before = ['category' => $locked->category, 'amount' => $locked->amount];
                if ($request->hasFile('receipt')) {
                    $oldPath = $locked->receipt_path;
                    $newPath = $request->file('receipt')->store('financial/expenses', 'local');
                    $attributes['receipt_path'] = $newPath;
                }
                $locked->update($attributes);
                $this->audit->record($request->user(), 'accounting.expenses.update', FinancialExpense::class, $locked->id, [
                    'category_before' => $before['category'],
                    'category_after' => $locked->category,
                    'amount_before' => $before['amount'],
                    'amount_after' => $locked->amount,
                ], $request);
            });
        } catch (\Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }
            throw $exception;
        }
        if ($newPath && $oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function cancelExpense(Request $request, FinancialExpense $expense): RedirectResponse
    {
        $attributes = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        DB::transaction(function () use ($request, $expense, $attributes): void {
            $locked = FinancialExpense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();
            if (in_array($locked->status, ['cancelled', 'rejected'], true)) {
                throw ValidationException::withMessages(['expense' => 'Pengeluaran sudah dibatalkan atau ditolak.']);
            }
            if ($locked->financial_journal_id) {
                $this->ledger->reverse($locked->journal()->firstOrFail(), $request->user(), $attributes['reason']);
            }
            $locked->update(['status' => 'cancelled', 'decision_note' => $attributes['reason']]);
            $this->audit->record($request->user(), 'accounting.expenses.cancel', FinancialExpense::class, $locked->id, [
                'amount' => $locked->amount,
            ], $request);
        });

        return back()->with('success', 'Pengeluaran dibatalkan dan jurnal dibalik bila telah diposting.');
    }

    public function expenseReceipt(FinancialExpense $expense)
    {
        abort_unless($expense->receipt_path && Storage::disk('local')->exists($expense->receipt_path), 404);

        return Storage::disk('local')->download($expense->receipt_path, 'bukti-'.$expense->expense_number.'.'.pathinfo($expense->receipt_path, PATHINFO_EXTENSION));
    }

    public function ledger(Request $request): View
    {
        $filters = $this->dateFilters($request, true);
        $journals = FinancialJournal::query()->with(['creator', 'lines.account'])
            ->whereIn('status', ['posted', 'reversed'])
            ->when($filters['from'], fn ($query, $from) => $query->whereDate('transaction_date', '>=', $from))
            ->when($filters['to'], fn ($query, $to) => $query->whereDate('transaction_date', '<=', $to))
            ->latest('transaction_date')->paginate(30)->withQueryString();

        return view('accounting.ledger.index', [
            'filters' => $filters,
            'journals' => $journals,
            'accounts' => FinancialAccount::query()->orderBy('code')->get(),
        ]);
    }

    public function journalShow(FinancialJournal $journal): View
    {
        return view('accounting.journal-show', ['journal' => $journal->load('lines.account', 'creator')]);
    }

    public function reverseJournal(Request $request, FinancialJournal $journal): RedirectResponse
    {
        $attributes = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        $reversal = $this->ledger->reverse($journal, $request->user(), $attributes['reason']);
        $this->audit->record($request->user(), 'accounting.ledger.reverse', FinancialJournal::class, $journal->id, [
            'reversal_journal_id' => $reversal->id,
        ], $request);

        return back()->with('success', 'Jurnal koreksi berhasil diposting.');
    }

    public function reconciliation(Request $request): View
    {
        $runs = FinancialReconciliationRun::query()->with('items')->latest('checked_at')->paginate(10);
        $run = $request->integer('run')
            ? FinancialReconciliationRun::query()->with('items')->findOrFail($request->integer('run'))
            : $runs->first();

        return view('accounting.reconciliation.index', compact('runs', 'run'));
    }

    public function runReconciliation(Request $request, FinancialReconciliationService $reconciliation): RedirectResponse
    {
        $attributes = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $run = $reconciliation->run($attributes['from'], $attributes['to'], $request->user());
        if ($attributes['notes'] ?? null) {
            $run->update(['notes' => $attributes['notes']]);
        }
        $this->audit->record($request->user(), 'accounting.reconciliation.run', FinancialReconciliationRun::class, $run->id, [
            'status' => $run->status,
            'exception_count' => $run->exception_count,
        ], $request);

        return redirect()->route('accounting.reconciliation', ['run' => $run->id])->with('success', 'Rekonsiliasi selesai. Tidak ada perubahan otomatis pada data finansial.');
    }

    public function reviewReconciliation(
        Request $request,
        FinancialReconciliationItem $item,
        FinancialReconciliationService $reconciliation,
    ): RedirectResponse {
        $attributes = $request->validate(['note' => ['required', 'string', 'min:5', 'max:2000']]);
        abort_unless($item->status === 'unmatched', 409);
        $reconciliation->review($item, $request->user(), $attributes['note']);
        $item->run()->update([
            'exception_count' => $item->run->items()->where('status', 'unmatched')->count(),
            'status' => $item->run->items()->where('status', 'unmatched')->exists() ? 'exceptions' : 'reviewed',
        ]);

        return back()->with('success', 'Catatan pemeriksaan disimpan; data sumber tidak diubah.');
    }

    public function withdrawals(Request $request): View
    {
        return view('accounting.withdrawals.index', [
            'withdrawals' => Withdrawal::query()->with('history.actor')->where('requester_id', $request->user()->id)
                ->latest()->paginate(25),
            'availableBalance' => $this->ledger->availableBalance(),
        ]);
    }

    public function requestWithdrawal(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'bank_name' => ['required', 'string', 'max:120'],
            'account_name' => ['required', 'string', 'max:150'],
            'bank_account_number' => ['required', 'string', 'min:5', 'max:40', 'regex:/^[0-9 -]+$/'],
            'request_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $withdrawal = DB::transaction(function () use ($request, $attributes): Withdrawal {
            FinancialAccount::query()->where('code', '1000')->lockForUpdate()->firstOrFail();
            $available = $this->ledger->availableBalance();
            if ($attributes['amount'] > $available) {
                throw ValidationException::withMessages(['amount' => 'Nominal melebihi saldo yang tersedia.']);
            }
            $withdrawal = Withdrawal::query()->create([
                'withdrawal_number' => 'WD-'.now()->format('Ymd').'-'.Str::ulid(),
                'requester_id' => $request->user()->id,
                'amount' => $attributes['amount'],
                'bank_name' => $attributes['bank_name'],
                'account_name' => $attributes['account_name'],
                'bank_account_number' => $attributes['bank_account_number'],
                'status' => 'pending',
                'request_note' => $attributes['request_note'] ?? null,
            ]);
            $this->history($withdrawal, $request->user()->id, null, 'pending', 'Pengajuan dibuat.');

            return $withdrawal;
        });
        $this->audit->record($request->user(), 'accounting.withdrawals.request', Withdrawal::class, $withdrawal->id, [
            'amount' => $withdrawal->amount,
        ], $request);

        return back()->with('success', 'Permintaan penarikan menunggu persetujuan super-admin.');
    }

    public function cancelWithdrawal(Request $request, Withdrawal $withdrawal): RedirectResponse
    {
        DB::transaction(function () use ($request, $withdrawal): void {
            $locked = Withdrawal::query()->whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->requester_id === $request->user()->id && $locked->status === 'pending', 403);
            $locked->update(['status' => 'rejected', 'approval_note' => 'Dibatalkan oleh pemohon.']);
            $this->history($locked, $request->user()->id, 'pending', 'rejected', 'Dibatalkan oleh pemohon.');
        });

        return back()->with('success', 'Pengajuan penarikan dibatalkan.');
    }

    public function reports(Request $request): View
    {
        $filters = $this->dateFilters($request, true);
        $type = $request->validate(['type' => ['nullable', Rule::in(['revenue', 'expenses', 'ledger', 'withdrawals', 'transactions', 'balance', 'pnl', 'reconciliation'])]])['type'] ?? 'ledger';

        return view('accounting.reports.index', [
            'filters' => $filters,
            'type' => $type,
            'data' => $this->reportRows($type, $filters),
            'totals' => [
                'revenue' => $this->ledger->balance('4000', $filters['from'], $filters['to']),
                'expenses' => $this->ledger->balance('5000', $filters['from'], $filters['to']),
                'cash' => $this->ledger->balance('1000'),
                'withdrawals' => $this->ledger->balance('3200', $filters['from'], $filters['to']),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->dateFilters($request, true);
        $type = $request->validate(['type' => ['required', Rule::in(['revenue', 'expenses', 'ledger', 'withdrawals', 'transactions', 'balance', 'pnl', 'reconciliation'])]])['type'];
        $rows = $this->reportRows($type, $filters);
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        foreach (['Tanggal', 'Referensi', 'Keterangan', 'Nominal', 'Status'] as $index => $header) {
            $sheet->setCellValueExplicit([$index + 1, 1], $header, DataType::TYPE_STRING);
        }
        foreach ($rows as $index => $row) {
            foreach ([$row['date'], $row['reference'], $row['description'], (string) $row['amount'], $row['status']] as $column => $value) {
                $sheet->setCellValueExplicit([$column + 1, $index + 2], (string) $value, DataType::TYPE_STRING);
            }
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'elora-'.$type.'-'.$filters['from'].'-'.$filters['to'].'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function dateFilters(Request $request, bool $nullable = false): array
    {
        $validated = $request->validate([
            'from' => [$nullable ? 'nullable' : 'required', 'date'],
            'to' => [$nullable ? 'nullable' : 'required', 'date', 'after_or_equal:from'],
            'period' => ['nullable', Rule::in(['daily', 'weekly', 'monthly', 'yearly', 'range'])],
        ]);
        if ($nullable) {
            $validated['to'] = $validated['to'] ?? today()->toDateString();
            $validated['period'] = $validated['period'] ?? 'range';
            $to = Carbon::parse($validated['to']);
            if ($validated['period'] !== 'range') {
                $validated['from'] = match ($validated['period']) {
                    'daily' => $to->toDateString(),
                    'weekly' => $to->copy()->startOfWeek()->toDateString(),
                    'monthly' => $to->copy()->startOfMonth()->toDateString(),
                    'yearly' => $to->copy()->startOfYear()->toDateString(),
                };
            } else {
                $validated['from'] = $validated['from'] ?? now()->startOfMonth()->toDateString();
            }
        }

        return $validated;
    }

    private function revenueQuery(array $filters): Builder
    {
        return FinancialJournal::query()->whereIn('status', ['posted', 'reversed'])
            ->with(['lines.account', 'creator'])
            ->whereHas('lines.account', fn ($query) => $query->where('code', '4000'))
            ->when($filters['from'], fn ($query, $from) => $query->whereDate('transaction_date', '>=', $from))
            ->when($filters['to'], fn ($query, $to) => $query->whereDate('transaction_date', '<=', $to));
    }

    private function chartData(string $from, string $to): array
    {
        $rows = DB::table('financial_journal_lines')
            ->join('financial_journals', 'financial_journal_lines.financial_journal_id', '=', 'financial_journals.id')
            ->join('financial_accounts', 'financial_journal_lines.financial_account_id', '=', 'financial_accounts.id')
            ->where('financial_journals.status', 'posted')
            ->whereBetween('financial_journals.transaction_date', [$from, $to])
            ->whereIn('financial_accounts.code', ['4000', '5000'])
            ->selectRaw('financial_journals.transaction_date, financial_accounts.code, SUM(financial_journal_lines.debit) as debit, SUM(financial_journal_lines.credit) as credit')
            ->groupBy('financial_journals.transaction_date', 'financial_accounts.code')
            ->get();
        $start = Carbon::parse($from);
        $end = Carbon::parse($to);
        $labels = [];
        $revenues = [];
        $expenses = [];
        for ($date = $start->copy(); $date <= $end && count($labels) < 366; $date->addDay()) {
            $key = $date->toDateString();
            $labels[] = $date->format('d M');
            $revenues[] = (int) $rows->where('transaction_date', $key)->where('code', '4000')->sum('credit')
                - (int) $rows->where('transaction_date', $key)->where('code', '4000')->sum('debit');
            $expenses[] = (int) $rows->where('transaction_date', $key)->where('code', '5000')->sum('debit')
                - (int) $rows->where('transaction_date', $key)->where('code', '5000')->sum('credit');
        }

        return compact('labels', 'revenues', 'expenses');
    }

    private function reportRows(string $type, array $filters): array
    {
        if ($type === 'transactions') {
            return Order::query()->with(['user', 'payment'])
                ->whereBetween(DB::raw('DATE(created_at)'), [$filters['from'], $filters['to']])
                ->orderBy('created_at')->get()->map(fn ($order) => [
                    'date' => ($order->paid_at ?? $order->created_at)->toDateString(),
                    'reference' => $order->invoice_number,
                    'description' => $order->user->name.' · '.($order->payment?->method ?? 'belum dibayar'),
                    'amount' => (int) $order->total,
                    'status' => $order->status->value,
                ])->all();
        }
        if ($type === 'balance') {
            return FinancialAccount::query()->orderBy('code')->get()->map(fn ($account) => [
                'date' => $filters['to'],
                'reference' => $account->code,
                'description' => $account->name,
                'amount' => $this->ledger->balance($account->code, null, $filters['to']),
                'status' => $account->type,
            ])->all();
        }
        if ($type === 'pnl') {
            $revenue = $this->ledger->balance('4000', $filters['from'], $filters['to']);
            $expenses = $this->ledger->balance('5000', $filters['from'], $filters['to']);

            return [
                ['date' => $filters['from'].' — '.$filters['to'], 'reference' => '4000', 'description' => 'Pendapatan', 'amount' => $revenue, 'status' => 'revenue'],
                ['date' => $filters['from'].' — '.$filters['to'], 'reference' => '5000', 'description' => 'Pengeluaran', 'amount' => $expenses, 'status' => 'expense'],
                ['date' => $filters['from'].' — '.$filters['to'], 'reference' => 'NET', 'description' => 'Laba / rugi bersih', 'amount' => $revenue - $expenses, 'status' => 'net'],
            ];
        }
        if ($type === 'reconciliation') {
            return FinancialReconciliationRun::query()->with('items')
                ->whereDate('checked_at', '>=', $filters['from'])->whereDate('checked_at', '<=', $filters['to'])
                ->latest('checked_at')->get()->flatMap(function ($run): array {
                    if ($run->items->isEmpty()) {
                        return [[
                            'date' => $run->checked_at->toDateString(),
                            'reference' => 'REC-'.$run->id,
                            'description' => 'Tidak ada selisih · '.$run->notes,
                            'amount' => 0,
                            'status' => $run->status,
                        ]];
                    }

                    return $run->items->map(fn ($item) => [
                        'date' => $run->checked_at->toDateString(),
                        'reference' => $item->reference ?? 'REC-'.$run->id,
                        'description' => $item->source_type.' · '.$item->note,
                        'amount' => $item->difference,
                        'status' => $item->status,
                    ])->all();
                })->all();
        }
        if ($type === 'expenses') {
            return FinancialExpense::query()->where('status', 'approved')
                ->whereBetween('expense_date', [$filters['from'], $filters['to']])
                ->orderBy('expense_date')->get()->map(fn ($expense) => [
                    'date' => $expense->expense_date->toDateString(),
                    'reference' => $expense->expense_number,
                    'description' => $expense->category.' — '.$expense->description,
                    'amount' => $expense->amount,
                    'status' => $expense->status,
                ])->all();
        }
        if ($type === 'withdrawals') {
            return Withdrawal::query()->where('status', 'paid')->whereBetween(DB::raw('DATE(paid_at)'), [$filters['from'], $filters['to']])
                ->orderBy('paid_at')->get()->map(fn ($withdrawal) => [
                    'date' => $withdrawal->paid_at?->toDateString() ?? '',
                    'reference' => $withdrawal->withdrawal_number,
                    'description' => 'Penarikan '.$withdrawal->bank_name,
                    'amount' => $withdrawal->amount,
                    'status' => $withdrawal->status,
                ])->all();
        }

        $query = $type === 'revenue' ? $this->revenueQuery($filters) : FinancialJournal::query()
            ->whereIn('status', ['posted', 'reversed'])->with('lines.account')
            ->whereDate('transaction_date', '>=', $filters['from'])->whereDate('transaction_date', '<=', $filters['to']);

        return $query->orderBy('transaction_date')->get()->map(function (FinancialJournal $journal) use ($type): array {
            $amount = $type === 'revenue'
                ? (int) $journal->lines->where('account.code', '4000')->sum('credit') - (int) $journal->lines->where('account.code', '4000')->sum('debit')
                : (int) $journal->lines->sum('debit');

            return [
                'date' => $journal->transaction_date->toDateString(),
                'reference' => $journal->journal_number,
                'description' => $journal->description,
                'amount' => $amount,
                'status' => $journal->status,
            ];
        })->all();
    }

    private function history(Withdrawal $withdrawal, ?int $actorId, ?string $previous, string $next, ?string $note): void
    {
        WithdrawalStatusHistory::query()->create([
            'withdrawal_id' => $withdrawal->id,
            'actor_id' => $actorId,
            'previous_status' => $previous,
            'new_status' => $next,
            'note' => $note,
        ]);
    }
}
