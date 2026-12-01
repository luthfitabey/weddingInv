<?php

namespace App\Console\Commands;

use App\Models\UserPackageSubscription;
use Illuminate\Console\Command;

class ExpireSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire';

    protected $description = 'Mark ended package subscriptions as expired';

    public function handle(): int
    {
        $subscriptionsExpired = UserPackageSubscription::query()
            ->where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);
        $pendingExpired = UserPackageSubscription::query()
            ->where('status', 'pending')
            ->whereHas('order', fn ($order) => $order
                ->where('status', 'pending')
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now()))
            ->update(['status' => 'expired']);

        $this->info(($subscriptionsExpired + $pendingExpired).' subscription expired.');

        return self::SUCCESS;
    }
}
