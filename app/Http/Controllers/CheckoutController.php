<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\ManualPaymentRequest;
use App\Models\Order;
use App\Models\Template;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(string $slug): View
    {
        $template = Template::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('purchase.checkout', ['template' => $template]);
    }

    public function store(CheckoutRequest $request, OrderService $service): RedirectResponse
    {
        $order = $service->create(
            $request->user()->id,
            $request->validated('template_slug'),
            $request->validated('voucher'),
            $request->validated('method')
        );

        $route = $request->validated('method') === 'manual'
            ? 'purchase.manual'
            : 'purchase.instruction';

        return redirect()->route($route, $order)->with('success', 'Pesanan berhasil dibuat.');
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
        $proofPath = $request->file('proof')->store('payment-proofs/'.$order->id, 'local');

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
