<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reportService)
    {
        [$from, $to] = $reportService->normalizeDateRange(
            $request->date('from'),
            $request->date('to')
        );

        $isAdmin = $request->user()->role === 'admin';
        $paymentMethod = $request->filled('payment_method') ? (string) $request->payment_method : null;
        $userId = $isAdmin
            ? ($request->filled('user_id') ? (int) $request->user_id : null)
            : $request->user()->id;
        $search = $request->filled('q') ? trim((string) $request->q) : null;

        $sales = $reportService->filteredQuery($from, $to, $paymentMethod, $userId, $search)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $summary = $reportService->summarize($from, $to, $paymentMethod, $userId, $search);
        $cashiers = $isAdmin ? User::orderBy('name')->get(['id', 'name', 'role']) : collect();

        return view('reports.index', [
            'sales' => $sales,
            'from' => $from,
            'to' => $to,
            'total' => $summary['net_total'],
            'summary' => $summary,
            'cashiers' => $cashiers,
            'isAdmin' => $isAdmin,
        ]);
    }

    public function export(Request $request, ReportService $reportService)
    {
        [$from, $to] = $reportService->normalizeDateRange(
            $request->date('from'),
            $request->date('to')
        );

        $isAdmin = $request->user()->role === 'admin';
        $paymentMethod = $request->filled('payment_method') ? (string) $request->payment_method : null;
        $userId = $isAdmin
            ? ($request->filled('user_id') ? (int) $request->user_id : null)
            : $request->user()->id;
        $search = $request->filled('q') ? trim((string) $request->q) : null;

        $sales = $reportService->filteredQuery($from, $to, $paymentMethod, $userId, $search)
            ->latest()
            ->get();

        $filename = 'laporan-penjualan-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($sales) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Invoice', 'Tanggal', 'Kasir', 'Member', 'Metode', 'Subtotal', 'Diskon', 'Total', 'Dibayar', 'Kembalian']);

            foreach ($sales as $sale) {
                fputcsv($handle, [
                    $sale->invoice,
                    $sale->created_at->format('Y-m-d H:i:s'),
                    $sale->user->name ?? '-',
                    $sale->member?->name ?? 'Umum',
                    strtoupper($sale->payment_method),
                    $sale->subtotal,
                    $sale->discount,
                    $sale->total,
                    $sale->paid_amount,
                    $sale->change_amount,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
