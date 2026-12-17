<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_report_filters_and_csv_export(): void
    {
        $admin = User::create([
            'name' => 'Admin Report',
            'email' => 'admin.rep@test.local',
            'password' => 'password123',
            'role' => 'admin',
        ]);
        $kasir = User::create([
            'name' => 'Kasir Report',
            'email' => 'kasir.rep@test.local',
            'password' => 'password123',
            'role' => 'user',
        ]);

        $cat = Category::create(['name' => 'Umum']);
        $product = Product::create([
            'category_id' => $cat->id,
            'sku' => 'UMM01',
            'name' => 'Sabun Mandi',
            'price' => 10000,
            'stock' => 3,
            'is_active' => true,
        ]);

        $saleAdmin = Sale::create([
            'invoice' => 'POS-ADMIN-01',
            'user_id' => $admin->id,
            'subtotal' => 20000,
            'discount' => 0,
            'total' => 20000,
            'payment_method' => 'cash',
            'paid_amount' => 20000,
            'change_amount' => 0,
        ]);
        SaleItem::create([
            'sale_id' => $saleAdmin->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 10000,
            'subtotal' => 20000,
        ]);

        $saleKasir = Sale::create([
            'invoice' => 'POS-KASIR-01',
            'user_id' => $kasir->id,
            'subtotal' => 10000,
            'discount' => 0,
            'total' => 10000,
            'payment_method' => 'qris',
            'paid_amount' => 10000,
            'change_amount' => 0,
        ]);
        SaleItem::create([
            'sale_id' => $saleKasir->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 10000,
            'subtotal' => 10000,
        ]);

        // Dashboard shows low stock product
        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Sabun Mandi')
            ->assertSee('POS-ADMIN-01');

        // Admin report sees both and can filter by payment_method
        $this->get('/laporan?payment_method=qris')
            ->assertOk()
            ->assertSee('POS-KASIR-01')
            ->assertDontSee('POS-ADMIN-01');

        // Kasir report only sees own sales
        $this->actingAs($kasir)
            ->get('/laporan')
            ->assertOk()
            ->assertSee('POS-KASIR-01')
            ->assertDontSee('POS-ADMIN-01');

        // CSV Export works
        $export = $this->actingAs($admin)->get('/laporan/export');
        $export->assertOk();
        $export->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
