<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Traits\FormatsCurrency;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReportService
{
    use FormatsCurrency;

    public function normalizeDateRange(?Carbon $from, ?Carbon $to): array
    {
        $start = ($from ?? now()->startOfMonth())->copy();
        $end = ($to ?? now())->copy();

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        return [$start, $end];
    }

    public function filteredQuery(
        Carbon $from,
        Carbon $to,
        ?string $paymentMethod = null,
        ?int $userId = null,
        ?string $search = null
    ): Builder {
        return Sale::with(['user', 'member', 'promo'])
            ->completed()
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($paymentMethod, fn(Builder $q, $v) => $q->where('payment_method', $v))
            ->when($userId, fn(Builder $q, $v) => $q->where('user_id', $v))
            ->when($search, fn(Builder $q, $v) => $q->where('invoice', 'like', "%{$v}%"));
    }

    public function summarize(
        Carbon $from,
        Carbon $to,
        ?string $paymentMethod = null,
        ?int $userId = null,
        ?string $search = null
    ): array {
        $baseQuery = $this->filteredQuery($from, $to, $paymentMethod, $userId, $search);

        $count = (clone $baseQuery)->count();
        $grossTotal = (float) (clone $baseQuery)->sum('subtotal');
        $discountTotal = (float) (clone $baseQuery)->sum('discount');
        $netTotal = (float) (clone $baseQuery)->sum('total');
        $average = $count > 0 ? round($netTotal / $count, 2) : 0.0;

        $paymentBreakdown = (clone $baseQuery)
            ->select('payment_method', DB::raw('COUNT(*) as total_count'), DB::raw('SUM(total) as total_amount'))
            ->groupBy('payment_method')
            ->get()
            ->keyBy('payment_method');

        $cogsTotal = (float) (SaleItem::query()
            ->whereHas('sale', function (Builder $q) use ($from, $to, $paymentMethod, $userId, $search) {
                $q->completed()
                    ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
                    ->when($paymentMethod, fn(Builder $sq, $v) => $sq->where('payment_method', $v))
                    ->when($userId, fn(Builder $sq, $v) => $sq->where('user_id', $v))
                    ->when($search, fn(Builder $sq, $v) => $sq->where('invoice', 'like', "%{$v}%"));
            })
            ->selectRaw('COALESCE(SUM(quantity * cost_price), 0) as total_cogs')
            ->value('total_cogs') ?? 0);

        $grossProfit = round($netTotal - $cogsTotal, 2);

        $topProducts = SaleItem::query()
            ->select('product_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(subtotal) as total_revenue'))
            ->whereHas('sale', function (Builder $q) use ($from, $to, $paymentMethod, $userId, $search) {
                $q->completed()
                    ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
                    ->when($paymentMethod, fn(Builder $sq, $v) => $sq->where('payment_method', $v))
                    ->when($userId, fn(Builder $sq, $v) => $sq->where('user_id', $v))
                    ->when($search, fn(Builder $sq, $v) => $sq->where('invoice', 'like', "%{$v}%"));
            })
            ->with('product:id,name,sku')
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->take(5)
            ->get();

        return [
            'count' => $count,
            'gross_total' => $grossTotal,
            'discount_total' => $discountTotal,
            'net_total' => $netTotal,
            'cogs_total' => $cogsTotal,
            'gross_profit' => $grossProfit,
            'average' => $average,
            'payment_breakdown' => $paymentBreakdown,
            'top_products' => $topProducts,
        ];
    }
}
