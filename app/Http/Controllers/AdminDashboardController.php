<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Enums\OrderStatus;
use App\Models\AdminActivityLog;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Package;
use App\Models\Template;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'period' => ['nullable', 'in:7d,30d,90d,12m'],
        ]);
        $period = $filters['period'] ?? '12m';
        [$start, $interval, $format] = match ($period) {
            '7d' => [now()->subDays(6)->startOfDay(), 'day', 'Y-m-d'],
            '30d' => [now()->subDays(29)->startOfDay(), 'day', 'Y-m-d'],
            '90d' => [now()->subDays(89)->startOfDay(), 'day', 'Y-m-d'],
            default => [now()->subMonths(11)->startOfMonth(), 'month', 'Y-m'],
        };
        $cursor = CarbonImmutable::parse($start);
        $end = CarbonImmutable::now();
        $labels = [];
        $keys = [];

        while ($cursor <= $end) {
            $key = $cursor->format($format);
            $keys[] = $key;
            $labels[] = $interval === 'month' ? $cursor->translatedFormat('M Y') : $cursor->translatedFormat('j M');
            $cursor = $interval === 'month' ? $cursor->addMonth() : $cursor->addDay();
        }

        $registrations = array_fill_keys($keys, 0);
        foreach (User::query()->where('created_at', '>=', $start)->get(['created_at']) as $user) {
            $key = $user->created_at->format($format);
            if (array_key_exists($key, $registrations)) {
                $registrations[$key]++;
            }
        }

        $revenue = array_fill_keys($keys, 0);
        foreach (Order::query()->where('status', OrderStatus::Paid)
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', $start)
            ->get(['paid_at', 'total']) as $order) {
            $key = $order->paid_at->format($format);
            if (array_key_exists($key, $revenue)) {
                $revenue[$key] += (int) $order->total;
            }
        }

        $topTemplates = OrderItem::query()
            ->selectRaw('template_id, SUM(quantity) as sales')
            ->whereHas('order', fn ($query) => $query->where('status', OrderStatus::Paid))
            ->with('template:id,name')
            ->groupBy('template_id')
            ->orderByDesc('sales')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'period' => $period,
            'chart' => [
                'labels' => $labels,
                'registrations' => array_values($registrations),
                'revenue' => array_values($revenue),
            ],
            'topTemplates' => $topTemplates,
            'recentActivity' => AdminActivityLog::query()
                ->with('actor:id,name')
                ->latest()
                ->limit(8)
                ->get(),
            'stats' => [
                'users' => User::query()->count(),
                'active_users' => User::query()->where('is_active', true)->count(),
                'invitations' => Invitation::query()->count(),
                'published_invitations' => Invitation::query()->where('status', InvitationStatus::Published)->count(),
                'templates' => Template::query()->count(),
                'template_sales' => (int) OrderItem::query()
                    ->whereNotNull('template_id')
                    ->whereHas('order', fn ($query) => $query->where('status', OrderStatus::Paid))
                    ->sum('quantity'),
                'packages' => Package::query()->count(),
                'orders' => Order::query()->count(),
                'pending_orders' => Order::query()->where('status', OrderStatus::Pending)->count(),
                'paid_orders' => Order::query()->where('status', OrderStatus::Paid)->count(),
                'revenue' => (int) Order::query()->where('status', OrderStatus::Paid)->sum('total'),
                'period_revenue' => array_sum($revenue),
            ],
        ]);
    }
}
