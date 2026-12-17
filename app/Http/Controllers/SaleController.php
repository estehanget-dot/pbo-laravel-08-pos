<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\Request;
use Throwable;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $sales = Sale::with(['user', 'member', 'promo'])
            ->when($user->role !== 'admin', fn($q) => $q->where('user_id', $user->id))
            ->when($request->filled('q'), fn($q) => $q->where('invoice', 'like', '%' . trim((string) $request->q) . '%'))
            ->when($request->filled('payment_method'), fn($q) => $q->where('payment_method', $request->payment_method))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('sales.index', compact('sales'));
    }

    public function create()
    {
        return view('sales.create', [
            'products' => Product::with('category')
                ->where('is_active', true)
                ->where('stock', '>', 0)
                ->orderBy('name')
                ->get(),
            'categories' => Category::orderBy('name')->get(),
            'members' => Member::orderBy('name')->get(),
            'promos' => Promo::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, SaleService $service)
    {
        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'member_id' => 'nullable|exists:members,id',
            'promo_id' => 'nullable|exists:promos,id',
            'use_promo' => 'nullable|boolean',
            'redeem_points' => 'nullable|integer|min:0',
            'payment_method' => 'required|in:cash,transfer,qris',
            'paid_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        try {
            $sale = $service->checkout($data, $request->user()->id);

            return redirect()->route('sales.show', $sale)->with('success', 'Transaksi berhasil disimpan.');
        } catch (Throwable $e) {
            return back()->withInput()->withErrors($e->getMessage());
        }
    }

    public function show(Request $request, Sale $sale, SaleService $service)
    {
        if ($request->user()->role !== 'admin' && $sale->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat transaksi ini.');
        }

        $sale->load(['items.product', 'member', 'user', 'promo', 'voidedBy']);
        $receiptObject = $service->receiptObject($sale);
        $receipt = $receiptObject->generateReceipt();
        $receiptText = $receiptObject->toPlainText();

        return view('sales.show', compact('sale', 'receipt', 'receiptText'));
    }

    public function void(Request $request, Sale $sale, SaleService $service)
    {
        $data = $request->validate([
            'void_reason' => 'required|string|max:255',
        ]);

        try {
            $service->voidSale($sale, $request->user()->id, $data['void_reason']);

            return redirect()
                ->route('sales.show', $sale)
                ->with('success', 'Transaksi berhasil dibatalkan. Stok produk dan poin member telah dikembalikan.');
        } catch (Throwable $e) {
            return back()->withErrors($e->getMessage());
        }
    }
}
