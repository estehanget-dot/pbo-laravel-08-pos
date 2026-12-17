<?php

namespace App\Services;

use App\Models\Member;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Sale;
use Illuminate\Support\Collection;

class DashboardService
{
    public function getSummary(): array
    {
        $salesToday = (float) Sale::completed()->whereDate('created_at', today())->sum('total');
        $discountToday = (float) Sale::completed()->whereDate('created_at', today())->sum('discount');
        $transactionsToday = Sale::completed()->whereDate('created_at', today())->count();
        $productsCount = Product::count();
        $membersCount = Member::count();
        $activePromosCount = Promo::active()->count();

        $lowStockThreshold = (int) config('pos.low_stock_threshold', 5);
        $lowStockProducts = Product::with('category')
            ->where('is_active', true)
            ->where('stock', '<=', $lowStockThreshold)
            ->orderBy('stock')
            ->take(6)
            ->get();

        $latestSales = Sale::with(['user', 'member'])
            ->latest()
            ->take(6)
            ->get();

        $weeklyTrend = $this->buildSevenDayTrend();

        return [
            'salesToday' => $salesToday,
            'discountToday' => $discountToday,
            'transactions' => $transactionsToday,
            'products' => $productsCount,
            'members' => $membersCount,
            'activePromos' => $activePromosCount,
            'lowStockProducts' => $lowStockProducts,
            'latest' => $latestSales,
            'weeklyTrend' => $weeklyTrend,
        ];
    }

    private function buildSevenDayTrend(): Collection
    {
        $start = now()->subDays(6)->startOfDay();
        $raw = Sale::completed()
            ->where('created_at', '>=', $start)
            ->get(['created_at', 'total'])
            ->groupBy(fn($sale) => $sale->created_at->format('Y-m-d'));

        $days = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $key = $date->format('Y-m-d');
            $dayTotal = (float) ($raw->get($key)?->sum('total') ?? 0);
            $days->push([
                'label' => $date->format('d/m'),
                'total' => $dayTotal,
            ]);
        }

        $max = max(1, (float) $days->max('total'));

        return $days->map(fn($d) => [
            'label' => $d['label'],
            'total' => $d['total'],
            'percent' => (int) round(($d['total'] / $max) * 100),
        ]);
    }
}
