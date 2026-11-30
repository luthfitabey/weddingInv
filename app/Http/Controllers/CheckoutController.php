<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\ManualPaymentRequest;
use App\Models\Order;
use App\Models\Template;
use App\Services\MidtransSnapService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(string $slug): View
    {
        $template = Template::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('purchase.checkout', ['template' => $template]);
    }

    public function store(CheckoutRequest $request, OrderService $service, MidtransSnapService $midtrans): RedirectResponse
    {
        $order = $service->create(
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

    public function retryMidtrans(Order $order, MidtransSnapService $midtrans): RedirectResponse
    {
        abort_unless(auth()->id() === $order->user_id, 403);
        abort_unless($order->status === OrderStatus::Pending && $order->payment?->method !== 'manual', 404);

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

        return view('purchase.invoice', ['order' => $order->load(['items.template', 'payment'])]);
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
