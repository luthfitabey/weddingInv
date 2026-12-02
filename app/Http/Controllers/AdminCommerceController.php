<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Package;
use App\Models\PackageFeature;
use App\Models\Payment;
use App\Models\PaymentLog;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Models\UserPackageSubscription;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use App\Services\AccessService;
use App\Services\AuditActivityLogger;
use App\Services\FinancialLedgerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminCommerceController extends Controller
{
    public function packages(Request $request): View
    {
        return view('admin.packages.index', [
            'packages' => Package::query()->with('features')->orderBy('sort_order')->paginate(20),
            'editing' => $request->query('edit') ? Package::query()->with('features')->findOrFail($request->integer('edit')) : null,
        ]);
    }

    public function storePackage(Request $request): RedirectResponse
    {
        $attributes = $this->packageAttributes($request);
        $features = $this->features($attributes['features_text'] ?? '');
        unset($attributes['features_text']);
        $package = DB::transaction(function () use ($attributes, $features) {
            $package = Package::query()->create($attributes);
            $this->syncPackageFeatures($package, $features);

            return $package;
        });

        return redirect()->route('admin.packages.index')->with('success', "Paket {$package->name} berhasil dibuat.");
    }

    public function updatePackage(Request $request, Package $package): RedirectResponse
    {
        $attributes = $this->packageAttributes($request, $package);
        $features = $this->features($attributes['features_text'] ?? '');
        unset($attributes['features_text']);
        DB::transaction(function () use ($package, $attributes, $features): void {
            $package->update($attributes);
            $this->syncPackageFeatures($package, $features);
        });

        return back()->with('success', 'Paket berhasil diperbarui.');
    }

    public function destroyPackage(Package $package): RedirectResponse
    {
        if (
            DB::table('user_package_subscriptions')->where('package_id', $package->id)->exists()
            || DB::table('order_items')->where('package_id', $package->id)->exists()
        ) {
            throw ValidationException::withMessages(['package' => 'Paket yang sudah digunakan atau dipesan tidak dapat dihapus. Nonaktifkan paket agar riwayat tetap utuh.']);
        }

        $package->delete();

        return back()->with('success', 'Paket berhasil dihapus.');
    }

    public function vouchers(Request $request): View
    {
        return view('admin.vouchers.index', [
            'vouchers' => Voucher::query()->withCount(['redemptions as reserved_count' => fn ($query) => $query
                ->where('status', 'reserved')
                ->whereHas('order', fn ($order) => $order->where('status', OrderStatus::Pending)->where('expires_at', '>', now()))])->latest()->paginate(20),
            'templates' => Template::query()->orderBy('name')->get(['id', 'name']),
            'categories' => TemplateCategory::query()->orderBy('name')->get(['id', 'name']),
            'editing' => $request->query('edit') ? Voucher::query()->findOrFail($request->integer('edit')) : null,
        ]);
    }

    public function storeVoucher(Request $request): RedirectResponse
    {
        Voucher::query()->create($this->voucherAttributes($request));

        return back()->with('success', 'Voucher berhasil dibuat.');
    }

    public function updateVoucher(Request $request, Voucher $voucher): RedirectResponse
    {
        $voucher->update($this->voucherAttributes($request, $voucher));

        return back()->with('success', 'Voucher berhasil diperbarui.');
    }

    public function destroyVoucher(Voucher $voucher): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($voucher): bool {
            $lockedVoucher = Voucher::query()->whereKey($voucher->id)->lockForUpdate()->firstOrFail();
            $hasRedemptions = $lockedVoucher->redemptions()->exists();

            if ($lockedVoucher->used_count > 0 || $hasRedemptions) {
                $lockedVoucher->update(['is_active' => false]);

                return false;
            }

            $lockedVoucher->delete();

            return true;
        });

        return back()->with(
            'success',
            $deleted ? 'Voucher yang belum digunakan berhasil dihapus.' : 'Voucher dinonaktifkan; riwayat penukaran tetap tersimpan.'
        );
    }

    public function transactions(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_column(OrderStatus::cases(), 'value'))],
            'product_type' => ['nullable', Rule::in(['template', 'package'])],
            'method' => ['nullable', 'string', 'max:50'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $query = Order::query()->with(['user', 'items', 'payment']);
        $this->applyOrderFilters($query, $filters);

        return view('admin.transactions.index', [
            'orders' => $query->latest()->paginate(25)->withQueryString(),
            'filters' => $filters,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function showOrder(Order $order): View
    {
        return view('admin.transactions.show', [
            'order' => $order->load(['user', 'items.template', 'payments.logs', 'statusHistories.actor', 'voucher']),
        ]);
    }

    public function invoice(Order $order): View
    {
        $order->load(['user', 'items.template', 'items.package', 'payment']);

        return view('purchase.invoice', [
            'order' => $order,
            'subscription' => $order->packageSubscription,
        ]);
    }

    public function paymentProof(Payment $payment)
    {
        abort_unless($payment->method === 'manual' && $payment->proof_path, 404);
        abort_unless(Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->download($payment->proof_path, 'bukti-'.$payment->order_id.'.'.pathinfo($payment->proof_path, PATHINFO_EXTENSION));
    }

    public function verifyPayment(
        Request $request,
        Payment $payment,
        AccessService $access,
        FinancialLedgerService $ledger,
        AuditActivityLogger $audit,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $payment, $access, $ledger, $audit): void {
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::query()->whereKey($lockedPayment->order_id)->lockForUpdate()->firstOrFail();
            $this->ensurePendingManualPayment($lockedPayment, $order);
            $previousStatus = $order->status->value;

            $lockedPayment->update([
                'status' => PaymentStatus::Paid,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'rejection_reason' => null,
            ]);
            $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
            $ledger->recordRevenue($order, $lockedPayment, $request->user());
            PaymentLog::query()->create([
                'payment_id' => $lockedPayment->id,
                'idempotency_key' => 'manual:'.$lockedPayment->id.':paid',
                'event' => 'manual_approved',
                'payload' => ['verified_by' => $request->user()->id],
            ]);
            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'actor_id' => $request->user()->id,
                'previous_status' => $previousStatus,
                'new_status' => OrderStatus::Paid->value,
                'source' => 'manual',
                'note' => 'Bukti pembayaran diverifikasi admin.',
            ]);
            $this->redeemVoucher($order->id);
            $access->activatePaidOrder($order);
            $audit->record($request->user(), 'admin.payments.verify', Payment::class, $lockedPayment->id, [
                'amount' => (int) $order->total,
                'order_id' => $order->id,
            ], $request);
        });

        return back()->with('success', 'Pembayaran berhasil diverifikasi.');
    }

    public function rejectPayment(Request $request, Payment $payment, AuditActivityLogger $audit): RedirectResponse
    {
        $attributes = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);

        DB::transaction(function () use ($request, $payment, $attributes, $audit): void {
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = Order::query()->whereKey($lockedPayment->order_id)->lockForUpdate()->firstOrFail();
            $this->ensurePendingManualPayment($lockedPayment, $order);
            $previousStatus = $order->status->value;

            $lockedPayment->update([
                'status' => PaymentStatus::Failed,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'rejection_reason' => $attributes['reason'],
            ]);
            $order->update(['status' => OrderStatus::Failed]);
            PaymentLog::query()->create([
                'payment_id' => $lockedPayment->id,
                'idempotency_key' => 'manual:'.$lockedPayment->id.':rejected',
                'event' => 'manual_rejected',
                'payload' => ['verified_by' => $request->user()->id, 'reason' => $attributes['reason']],
            ]);
            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'actor_id' => $request->user()->id,
                'previous_status' => $previousStatus,
                'new_status' => OrderStatus::Failed->value,
                'source' => 'manual',
                'note' => $attributes['reason'],
            ]);
            VoucherRedemption::query()
                ->where('order_id', $order->id)
                ->where('status', 'reserved')
                ->lockForUpdate()
                ->update(['status' => 'released']);
            UserPackageSubscription::query()
                ->where('order_id', $order->id)
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);
            $audit->record($request->user(), 'admin.payments.reject', Payment::class, $lockedPayment->id, [
                'order_id' => $order->id,
            ], $request);
        });

        return back()->with('success', 'Pembayaran ditolak dan alasan dicatat.');
    }

    private function packageAttributes(Request $request, ?Package $package = null): array
    {
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('packages', 'slug')->ignore($package)],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'integer', 'min:0'],
            'invitation_quota' => ['required', 'integer', 'min:0'],
            'guest_quota' => ['required', 'integer', 'min:0'],
            'gallery_quota' => ['required', 'integer', 'min:0'],
            'template_quota' => ['required', 'integer', 'min:0'],
            'duration_days' => [
                Rule::requiredIf((int) $request->input('price', $package?->price ?? 0) > 0),
                'nullable',
                'integer',
                'min:1',
            ],
            'promotional_price' => ['nullable', 'integer', 'min:0', 'lte:price'],
            'promotion_starts_at' => ['nullable', 'date'],
            'promotion_ends_at' => ['nullable', 'date', 'after_or_equal:promotion_starts_at'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'features_text' => ['nullable', 'string', 'max:5000'],
        ]);
        $attributes['is_featured'] = $request->boolean('is_featured');
        $attributes['is_active'] = $request->boolean('is_active');

        return $attributes;
    }

    private function features(string $text): array
    {
        $features = [];
        foreach (preg_split('/\\R/', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $included = ! str_starts_with($line, '-');
            $name = trim(ltrim($line, '-'));
            if ($name !== '') {
                $features[mb_strtolower($name)] = ['name' => $name, 'is_included' => $included];
            }
        }

        return array_slice(array_values($features), 0, 50);
    }

    private function syncPackageFeatures(Package $package, array $features): void
    {
        $package->features()->delete();
        foreach ($features as $index => $feature) {
            PackageFeature::query()->create([
                'package_id' => $package->id,
                'name' => $feature['name'],
                'is_included' => $feature['is_included'],
                'sort_order' => $index,
            ]);
        }
    }

    private function voucherAttributes(Request $request, ?Voucher $voucher = null): array
    {
        $attributes = $request->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('vouchers', 'code')->ignore($voucher)],
            'type' => ['required', Rule::in(['fixed', 'percentage'])],
            'value' => ['required', 'integer', 'min:1', 'max:100000000'],
            'minimum_order' => ['required', 'integer', 'min:0'],
            'maximum_discount' => ['nullable', 'integer', 'min:1'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'eligible_template_ids' => ['nullable', 'array', 'max:100'],
            'eligible_template_ids.*' => ['integer', 'exists:templates,id'],
            'eligible_category_ids' => ['nullable', 'array', 'max:100'],
            'eligible_category_ids.*' => ['integer', 'exists:template_categories,id'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        if ($attributes['type'] === 'percentage' && $attributes['value'] > 100) {
            throw ValidationException::withMessages(['value' => 'Diskon persentase tidak boleh melebihi 100%.']);
        }
        $attributes['code'] = strtoupper($attributes['code']);
        $attributes['is_active'] = $request->boolean('is_active');
        if ($request->has('eligible_templates_present')) {
            $attributes['eligible_template_ids'] = $attributes['eligible_template_ids'] ?? null;
        }
        if ($request->has('eligible_categories_present')) {
            $attributes['eligible_category_ids'] = $attributes['eligible_category_ids'] ?? null;
        }

        return $attributes;
    }

    private function applyOrderFilters(Builder $query, array $filters): void
    {
        $query->when($filters['search'] ?? null, fn ($builder, $search) => $builder->where(function ($nested) use ($search): void {
            $nested->where('invoice_number', 'like', '%'.$search.'%')
                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
        }))
            ->when($filters['status'] ?? null, fn ($builder, $status) => $builder->where('status', $status))
            ->when($filters['product_type'] ?? null, fn ($builder, $type) => $builder->whereHas('items', fn ($item) => $item->where('product_type', $type)))
            ->when($filters['method'] ?? null, fn ($builder, $method) => $builder->whereHas('payments', fn ($payment) => $payment->where('method', $method)))
            ->when($filters['from'] ?? null, fn ($builder, $from) => $builder->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($builder, $to) => $builder->whereDate('created_at', '<=', $to));
    }

    private function ensurePendingManualPayment(Payment $payment, Order $order): void
    {
        if (
            $payment->method !== 'manual'
            || $payment->status !== PaymentStatus::PendingVerification
            || $order->status !== OrderStatus::Pending
            || ($order->expires_at && $order->expires_at->lte(now()))
            || ! $payment->proof_path
            || ! Storage::disk('local')->exists($payment->proof_path)
        ) {
            throw ValidationException::withMessages(['payment' => 'Pembayaran ini sudah diproses atau bukan pembayaran manual.']);
        }
    }

    private function redeemVoucher(int $orderId): void
    {
        $redemption = VoucherRedemption::query()->where('order_id', $orderId)->lockForUpdate()->first();
        if (! $redemption || $redemption->status !== 'reserved') {
            return;
        }

        $redemption->update(['status' => 'redeemed']);
        Voucher::query()->whereKey($redemption->voucher_id)->increment('used_count');
    }
}
