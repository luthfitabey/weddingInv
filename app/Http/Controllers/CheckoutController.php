<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\ManualPaymentRequest;
use App\Models\Order;
use App\Models\Package;
use App\Models\Template;
use App\Services\AccessService;
use App\Services\MidtransSnapService;
use App\Services\OrderService;
use App\Services\PaymentMethodService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(string $slug, PaymentMethodService $paymentMethods, AccessService $access): View|RedirectResponse
    {
        $template = Template::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();
        if (! $template->is_premium || (int) $template->price === 0) {
            return redirect()->route('public.template', $template->slug)
                ->with('status', 'Template gratis tidak memerlukan checkout.');
        }
        if ($access->canUseTemplate((int) auth()->id(), $template)) {
            return redirect()->route('public.template', $template->slug)
                ->with('status', 'Anda sudah dapat menggunakan template ini.');
        }

        return view('purchase.checkout', [
            'template' => $template,
            'package' => null,
            'enabledMethods' => $paymentMethods->enabledMethods(),
            'methodLabels' => $paymentMethods->labels(),
        ]);
    }

    public function createPackage(string $slug, PaymentMethodService $paymentMethods): View
    {
        return view('purchase.checkout', [
            'template' => null,
            'package' => Package::query()->with('features')->where('slug', $slug)->where('is_active', true)->firstOrFail(),
            'enabledMethods' => $paymentMethods->enabledMethods(),
            'methodLabels' => $paymentMethods->labels(),
        ]);
    }

    public function store(CheckoutRequest $request, OrderService $service, MidtransSnapService $midtrans): RedirectResponse
    {
        $order = $request->validated('package_slug')
            ? $service->createPackage(
                $request->user()->id,
                $request->validated('package_slug'),
                $request->validated('voucher'),
                $request->validated('method')
            )
            : $service->create(
                $request->user()->id,
                $request->validated('template_slug'),
                $request->validated('voucher'),
                $request->validated('method')
            );

        if ($request->validated('method') === 'manual') {
            return redirect()->route('purchase.manual', $order)->with('success', 'Pesanan berhasil dibuat.');
        }

        try {
            $payment = $midtrans->createTransaction($order);
        } catch (ValidationException $exception) {
            return redirect()->route('purchase.instruction', $order)->withErrors($exception->errors());
        }

        return redirect()->away($payment->snap_redirect_url);
    }

    public function retryMidtrans(
        Order $order,
        MidtransSnapService $midtrans,
        PaymentMethodService $paymentMethods,
    ): RedirectResponse {
        abort_unless(auth()->id() === $order->user_id, 403);
        abort_unless(
            $order->status === OrderStatus::Pending
            && $order->payment?->method !== 'manual'
            && (! $order->expires_at || $order->expires_at->gt(now())),
            404
        );
        if (! in_array($order->payment?->method, $paymentMethods->enabledMethods(), true)) {
            throw ValidationException::withMessages([
                'payment' => 'Metode pembayaran pesanan ini sudah tidak tersedia.',
            ]);
        }

        try {
            $payment = $midtrans->createTransaction($order);
        } catch (ValidationException $exception) {
            return redirect()->route('purchase.instruction', $order)->withErrors($exception->errors());
        }

        return redirect()->away($payment->snap_redirect_url);
    }

    public function instruction(Order $order): View
    {
        abort_unless(auth()->id() === $order->user_id, 403);

        return view('purchase.instruction', ['order' => $order->load(['items.template', 'payment'])]);
    }

    public function manual(Order $order): View
    {
        abort_unless(auth()->id() === $order->user_id, 403);

        return view('purchase.manual', ['order' => $order->load('payment')]);
    }

    public function uploadManual(ManualPaymentRequest $request, Order $order): RedirectResponse
    {
        abort_unless(auth()->id() === $order->user_id, 403);

        $payment = $order->payments()->latest('id')->firstOrFail();
        if (
            $payment->method !== 'manual'
            || ! in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::PendingVerification], true)
            || $order->status !== OrderStatus::Pending
            || ($order->expires_at && $order->expires_at->lte(now()))
        ) {
            throw ValidationException::withMessages(['proof' => 'Bukti pembayaran tidak dapat diubah setelah transaksi diproses.']);
        }

        $proofPath = $request->file('proof')->store('payment-proofs/'.$order->id, 'local');
        if ($payment->proof_path) {
            Storage::disk('local')->delete($payment->proof_path);
        }

        $payment->update([
            'status' => 'pending_verification',
            'proof_path' => $proofPath,
        ]);

        return redirect()->route('purchase.status', $order)
            ->with('success', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi.');
    }

    public function status(Order $order): View
    {
        abort_unless(auth()->id() === $order->user_id, 403);

        return view('purchase.status', ['order' => $order->load('payment')]);
    }

    public function invoice(Order $order): View
    {
        abort_unless(auth()->id() === $order->user_id, 403);

        $order->load(['user', 'items.template', 'items.package', 'payment']);

        return view('purchase.invoice', [
            'order' => $order,
            'subscription' => $order->packageSubscription,
        ]);
    }

    public function payments(): View
    {
        $orders = Order::query()
            ->with(['items.template', 'payment'])
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(20);

        return view('purchase.payments', ['orders' => $orders]);
    }
}
