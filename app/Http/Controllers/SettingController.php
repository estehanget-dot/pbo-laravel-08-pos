<?php

namespace App\Http\Controllers;

use App\Models\StoreSetting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('settings.edit', [
            'settings' => [
                'store_name' => config('pos.store_name'),
                'store_address' => config('pos.store_address'),
                'store_phone' => config('pos.store_phone'),
                'receipt_footer' => config('pos.receipt_footer'),
                'low_stock_threshold' => config('pos.low_stock_threshold'),
                'member_discount_rate' => config('pos.member_discount_rate'),
                'point_rupiah_value' => config('pos.point_rupiah_value'),
                'point_earn_divisor' => config('pos.point_earn_divisor'),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'store_name' => 'required|string|max:100',
            'store_address' => 'nullable|string|max:255',
            'store_phone' => 'nullable|string|max:40',
            'receipt_footer' => 'required|string|max:255',
            'low_stock_threshold' => 'required|integer|min:1|max:500',
            'member_discount_rate' => 'required|numeric|min:0|max:100',
            'point_rupiah_value' => 'required|integer|min:1|max:100000',
            'point_earn_divisor' => 'required|integer|min:100|max:1000000',
        ]);

        StoreSetting::setMany([
            'store_name' => trim($data['store_name']),
            'store_address' => trim((string) ($data['store_address'] ?? '')),
            'store_phone' => trim((string) ($data['store_phone'] ?? '')),
            'receipt_footer' => trim($data['receipt_footer']),
            'low_stock_threshold' => (int) $data['low_stock_threshold'],
            'member_discount_rate' => (float) $data['member_discount_rate'],
            'point_rupiah_value' => (int) $data['point_rupiah_value'],
            'point_earn_divisor' => (int) $data['point_earn_divisor'],
        ]);

        return redirect()
            ->route('settings.edit')
            ->with('success', 'Pengaturan toko berhasil disimpan dan langsung aktif.');
    }
}
