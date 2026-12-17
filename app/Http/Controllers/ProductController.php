<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $lowThreshold = (int) config('pos.low_stock_threshold', 5);

        $products = Product::with('category')
            ->when($request->filled('q'), function ($query) use ($request) {
                $v = trim((string) $request->q);
                $query->where(function ($sub) use ($v) {
                    $sub->where('name', 'like', "%{$v}%")
                        ->orWhere('sku', 'like', "%{$v}%");
                });
            })
            ->when($request->filled('category_id'), fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->stock_status === 'low', fn($q) => $q->where('stock', '>', 0)->where('stock', '<=', $lowThreshold))
            ->when($request->stock_status === 'empty', fn($q) => $q->where('stock', 0))
            ->when($request->stock_status === 'available', fn($q) => $q->where('stock', '>', $lowThreshold))
            ->when($request->filled('status'), fn($q) => $q->where('is_active', $request->status === 'active'))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('products.index', compact('products', 'categories', 'lowThreshold'));
    }

    public function create()
    {
        return view('products.form', [
            'product' => new Product(['is_active' => true, 'cost_price' => 0]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'sku' => 'required|string|max:50|unique:products,sku',
            'name' => 'required|string|max:150',
            'cost_price' => 'nullable|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'description' => 'nullable|string',
        ]);
        $data['sku'] = strtoupper(trim($data['sku']));
        $data['cost_price'] = (float) ($data['cost_price'] ?? 0);
        $data['is_active'] = $request->boolean('is_active', true);

        DB::transaction(function () use ($data, $request) {
            $product = Product::create($data);

            if ((int) $product->stock > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $request->user()?->id,
                    'type' => 'restock',
                    'quantity_change' => (int) $product->stock,
                    'stock_before' => 0,
                    'stock_after' => (int) $product->stock,
                    'reference' => 'INIT-' . $product->sku,
                    'notes' => 'Stok awal produk baru',
                ]);
            }
        });

        return redirect()->route('products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function show(Product $product)
    {
        $product->load('category');
        $movements = $product->stockMovements()
            ->with('user')
            ->latest()
            ->paginate(15);

        return view('products.show', compact('product', 'movements'));
    }

    public function edit(Product $product)
    {
        return view('products.form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'sku' => 'required|string|max:50|unique:products,sku,' . $product->id,
            'name' => 'required|string|max:150',
            'cost_price' => 'nullable|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'description' => 'nullable|string',
        ]);
        $data['sku'] = strtoupper(trim($data['sku']));
        $data['cost_price'] = (float) ($data['cost_price'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        DB::transaction(function () use ($product, $data, $request) {
            $oldStock = (int) $product->stock;
            $product->update($data);
            $diff = (int) $product->stock - $oldStock;

            if ($diff !== 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $request->user()?->id,
                    'type' => 'adjustment',
                    'quantity_change' => $diff,
                    'stock_before' => $oldStock,
                    'stock_after' => (int) $product->stock,
                    'reference' => 'EDIT-' . $product->sku,
                    'notes' => 'Perubahan stok via form edit produk',
                ]);
            }
        });

        return redirect()->route('products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function adjustStock(Request $request, Product $product)
    {
        $data = $request->validate([
            'adjustment' => 'required|integer|not_in:0',
            'notes' => 'nullable|string|max:255',
        ]);

        $adjustment = (int) $data['adjustment'];

        $result = DB::transaction(function () use ($product, $adjustment, $data, $request) {
            $locked = Product::lockForUpdate()->findOrFail($product->id);
            $oldStock = (int) $locked->stock;
            $newStock = $oldStock + $adjustment;

            if ($newStock < 0) {
                return null;
            }

            $locked->update(['stock' => $newStock]);

            StockMovement::create([
                'product_id' => $locked->id,
                'user_id' => $request->user()?->id,
                'type' => $adjustment > 0 ? 'restock' : 'adjustment',
                'quantity_change' => $adjustment,
                'stock_before' => $oldStock,
                'stock_after' => $newStock,
                'reference' => 'ADJ-' . now()->format('YmdHis'),
                'notes' => $data['notes'] ?? ($adjustment > 0 ? 'Penambahan stok cepat' : 'Koreksi pengurangan stok'),
            ]);

            return $newStock;
        });

        if ($result === null) {
            return back()->withErrors("Stok {$product->name} tidak boleh menjadi negatif.");
        }

        return back()->with('success', "Stok {$product->name} diperbarui menjadi {$result}.");
    }

    public function stockMovements(Request $request)
    {
        $movements = StockMovement::with(['product', 'user'])
            ->when($request->filled('type'), fn($q) => $q->where('type', $request->type))
            ->when($request->filled('q'), function ($query) use ($request) {
                $v = trim((string) $request->q);
                $query->where(function ($sub) use ($v) {
                    $sub->where('reference', 'like', "%{$v}%")
                        ->orWhere('notes', 'like', "%{$v}%")
                        ->orWhereHas('product', fn($pq) => $pq->where('name', 'like', "%{$v}%")->orWhere('sku', 'like', "%{$v}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('products.movements', compact('movements'));
    }

    public function destroy(Product $product)
    {
        if ($product->saleItems()->exists()) {
            return back()->withErrors('Produk tidak dapat dihapus karena sudah tercatat dalam riwayat transaksi. Nonaktifkan produk jika tidak lagi dijual.');
        }

        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }
}
