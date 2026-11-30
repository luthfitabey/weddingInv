<?php

namespace App\Services;

use App\Models\Order;
use App\Models\UserTemplateAccess;
use Illuminate\Support\Facades\DB;

class AccessService
{
    public function activatePaidOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);

            foreach ($order->items as $item) {
                UserTemplateAccess::query()->firstOrCreate(
                    [
                        'user_id' => $order->user_id,
                        'template_id' => $item->template_id,
                    ],
                    [
                        'order_id' => $order->id,
                        'activated_at' => now(),
                    ]
                );
            }
        });
    }
}
