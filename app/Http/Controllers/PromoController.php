<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use Illuminate\Http\Request;

class PromoController extends Controller
{
    public function index(Request $request)
    {
        $promos = Promo::when($request->filled('q'), function ($query) use ($request) {
            $v = trim((string) $request->q);
            $query->where(function ($sub) use ($v) {
                $sub->where('code', 'like', "%{$v}%")
                    ->orWhere('name', 'like', "%{$v}%");
            });
        })
            ->when($request->filled('status'), fn($q) => $q->where('is_active', $request->status === 'active'))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('promos.index', compact('promos'));
    }

    public function create()
    {
        return view('promos.form', ['promo' => new Promo(['is_active' => true, 'max_discount' => 30000, 'min_purchase' => 0])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:promos,code',
            'name' => 'required|string|max:120',
            'discount_percent' => 'required|numeric|min:1|max:100',
            'max_discount' => 'required|numeric|min:0',
            'min_purchase' => 'required|numeric|min:0',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
        ]);
        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $request->boolean('is_active', true);

        Promo::create($data);

        return redirect()->route('promos.index')->with('success', 'Promo berhasil ditambahkan.');
    }

    public function edit(Promo $promo)
    {
        return view('promos.form', compact('promo'));
    }

    public function update(Request $request, Promo $promo)
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:promos,code,' . $promo->id,
            'name' => 'required|string|max:120',
            'discount_percent' => 'required|numeric|min:1|max:100',
            'max_discount' => 'required|numeric|min:0',
            'min_purchase' => 'required|numeric|min:0',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
        ]);
        $data['code'] = strtoupper(trim($data['code']));
        $data['is_active'] = $request->boolean('is_active');

        $promo->update($data);

        return redirect()->route('promos.index')->with('success', 'Promo berhasil diperbarui.');
    }

    public function destroy(Promo $promo)
    {
        $promo->delete();

        return back()->with('success', 'Promo berhasil dihapus.');
    }
}
