<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $number = fake()->unique()->numerify('INV-2026-######');

        return [
            'user_id' => User::factory(),
            'invoice_number' => $number,
            'gateway_order_id' => 'ELR-'.$number.'-'.fake()->bothify('????'),
            'status' => OrderStatus::Pending,
            'subtotal' => 149000,
            'discount' => 0,
            'total' => 149000,
            'expires_at' => now()->addHours(24),
        ];
    }
}
