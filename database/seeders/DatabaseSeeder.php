<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\Promo;
use App\Models\StockMovement;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@smartcash.test'],
            ['name' => 'Administrator', 'password' => 'password', 'role' => 'admin']
        );
        User::updateOrCreate(
            ['email' => 'kasir@smartcash.test'],
            ['name' => 'Kasir SmartCash', 'password' => 'password', 'role' => 'user']
        );

        StoreSetting::setMany([
            'store_name' => config('pos.store_name', 'SmartCash Mart'),
            'store_address' => config('pos.store_address', 'Jl. Ahmad Yani No. 12, Pringsewu'),
            'store_phone' => config('pos.store_phone', '(0729) 21000'),
            'receipt_footer' => config('pos.receipt_footer', 'Terima kasih telah berbelanja di SmartCash.'),
            'low_stock_threshold' => config('pos.low_stock_threshold', 5),
            'member_discount_rate' => config('pos.member_discount_rate', 5),
            'point_rupiah_value' => config('pos.point_rupiah_value', 100),
            'point_earn_divisor' => config('pos.point_earn_divisor', 10000),
        ]);

        $makanan = Category::firstOrCreate(['name' => 'Makanan'], ['description' => 'Produk makanan ringan & roti']);
        $minuman = Category::firstOrCreate(['name' => 'Minuman'], ['description' => 'Produk minuman dingin & hangat']);
        $kebutuhan = Category::firstOrCreate(['name' => 'Kebutuhan Harian'], ['description' => 'Kebutuhan rumah tangga & alat tulis']);

        $products = [
            ['sku' => 'MKN001', 'category_id' => $makanan->id, 'name' => 'Roti Cokelat', 'cost_price' => 8500, 'price' => 12000, 'stock' => 30, 'description' => 'Roti isi cokelat lembut'],
            ['sku' => 'MKN002', 'category_id' => $makanan->id, 'name' => 'Biskuit Gandum', 'cost_price' => 11000, 'price' => 15000, 'stock' => 24, 'description' => 'Biskuit gandum sehat 150g'],
            ['sku' => 'MNM001', 'category_id' => $minuman->id, 'name' => 'Air Mineral', 'cost_price' => 3000, 'price' => 5000, 'stock' => 50, 'description' => 'Air mineral 600 ml'],
            ['sku' => 'MNM002', 'category_id' => $minuman->id, 'name' => 'Kopi Susu Botol', 'cost_price' => 12500, 'price' => 18000, 'stock' => 18, 'description' => 'Kopi susu gula aren 250 ml'],
            ['sku' => 'KBH001', 'category_id' => $kebutuhan->id, 'name' => 'Tisu Wajah 250s', 'cost_price' => 9500, 'price' => 14000, 'stock' => 4, 'description' => 'Tisu lembut 2 ply'],
        ];

        foreach ($products as $row) {
            $product = Product::updateOrCreate(
                ['sku' => $row['sku']],
                [
                    'category_id' => $row['category_id'],
                    'name' => $row['name'],
                    'cost_price' => $row['cost_price'],
                    'price' => $row['price'],
                    'stock' => $row['stock'],
                    'is_active' => true,
                    'description' => $row['description'],
                ]
            );

            if (!$product->stockMovements()->exists()) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $admin->id,
                    'type' => 'restock',
                    'quantity_change' => (int) $product->stock,
                    'stock_before' => 0,
                    'stock_after' => (int) $product->stock,
                    'reference' => 'SEED-' . $product->sku,
                    'notes' => 'Stok awal katalog toko',
                ]);
            }
        }

        Member::firstOrCreate(
            ['phone' => '081234567890'],
            ['name' => 'Member Contoh', 'email' => 'member@example.test', 'points' => 150]
        );
        Member::firstOrCreate(
            ['phone' => '081298765432'],
            ['name' => 'Budi Santoso', 'email' => 'budi@example.test', 'points' => 620]
        );

        Promo::firstOrCreate(
            ['code' => 'HEMAT10'],
            [
                'name' => 'Promo Hemat Harian 10%',
                'discount_percent' => 10,
                'max_discount' => 30000,
                'min_purchase' => 0,
                'is_active' => true,
            ]
        );
        Promo::firstOrCreate(
            ['code' => 'BELANJA15'],
            [
                'name' => 'Promo Belanja Min. 100rb (15%)',
                'discount_percent' => 15,
                'max_discount' => 50000,
                'min_purchase' => 100000,
                'is_active' => true,
            ]
        );
    }
}
