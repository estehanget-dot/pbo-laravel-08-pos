<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function seedPosData(): array
    {
        $kasir = User::create([
            'name' => 'Kasir POS',
            'email' => 'kasir.pos@test.local',
            'password' => 'password123',
            'role' => 'user',
        ]);
        $category = Category::create(['name' => 'Makanan']);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'MKN-100',
            'name' => 'Roti Bakar',
            'cost_price' => 12000,
            'price' => 20000,
            'stock' => 10,
            'is_active' => true,
        ]);
        $member = Member::create([
            'name' => 'Andi',
            'phone' => '0819000001',
            'points' => 50,
        ]);
        $promo = Promo::create([
            'code' => 'HEMAT10',
            'name' => 'Hemat 10%',
            'discount_percent' => 10,
            'max_discount' => 30000,
            'min_purchase' => 0,
            'is_active' => true,
        ]);

        return compact('kasir', 'product', 'member', 'promo');
    }

    public function test_checkout_updates_stock_applies_discounts_and_loyalty_points(): void
    {
        extract($this->seedPosData());
        $this->actingAs($kasir);

        // Subtotal = 5 * 20000 = 100000
        // Member 5% = 5000, Promo 10% = 10000, Redeem 30 pts = 3000 -> Total discount = 18000 -> Total = 82000
        // Points earned = floor(82000 / 10000) = 8; Final member points = 50 - 30 + 8 = 28
        $response = $this->post('/kasir', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5],
            ],
            'member_id' => $member->id,
            'promo_id' => $promo->id,
            'redeem_points' => 30,
            'payment_method' => 'cash',
            'paid_amount' => 100000,
        ]);

        $sale = Sale::firstOrFail();
        $response->assertRedirect(route('sales.show', $sale));

        $this->assertEquals(100000, (float) $sale->subtotal);
        $this->assertEquals(5000, (float) $sale->member_discount);
        $this->assertEquals(10000, (float) $sale->promo_discount);
        $this->assertEquals(3000, (float) $sale->points_discount);
        $this->assertEquals(18000, (float) $sale->discount);
        $this->assertEquals(82000, (float) $sale->total);
        $this->assertEquals(18000, (float) $sale->change_amount);
        $this->assertSame(30, $sale->points_redeemed);
        $this->assertSame(8, $sale->points_earned);

        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(28, $member->fresh()->points);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'sale',
            'quantity_change' => -5,
            'reference' => $sale->invoice,
        ]);

        // Report calculates gross profit (net_total 82000 - COGS (5 * 12000 = 60000) = 22000)
        $this->get('/laporan')
            ->assertOk()
            ->assertSee('Estimasi Laba Kotor')
            ->assertSee('Rp 22.000');

        $this->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee($sale->invoice)
            ->assertSee('Roti Bakar');
    }

    public function test_checkout_aggregates_duplicate_items_and_rejects_insufficient_stock(): void
    {
        extract($this->seedPosData());
        $this->actingAs($kasir);

        // 6 + 6 = 12 > stock 10
        $response = $this->from('/kasir')->post('/kasir', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 6],
                ['product_id' => $product->id, 'quantity' => 6],
            ],
            'payment_method' => 'cash',
            'paid_amount' => 300000,
        ]);

        $response->assertRedirect('/kasir');
        $response->assertSessionHasErrors();
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame(0, Sale::count());
    }

    public function test_checkout_rejects_insufficient_payment_with_clear_error(): void
    {
        extract($this->seedPosData());
        $this->actingAs($kasir);

        $response = $this->from('/kasir')->post('/kasir', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
            'payment_method' => 'cash',
            'paid_amount' => 10000,
        ]);

        $response->assertRedirect('/kasir');
        $response->assertSessionHasErrors();
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame(0, Sale::count());
    }

    public function test_product_with_sales_cannot_be_deleted(): void
    {
        extract($this->seedPosData());
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin.del@test.local',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $this->actingAs($kasir)->post('/kasir', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'qris',
            'paid_amount' => 20000,
        ]);

        $this->actingAs($admin)
            ->from('/products')
            ->delete("/products/{$product->id}")
            ->assertRedirect('/products')
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_admin_can_void_sale_and_restore_stock_and_member_points(): void
    {
        extract($this->seedPosData());
        $admin = User::create([
            'name' => 'Admin Void',
            'email' => 'admin.void@test.local',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $this->actingAs($kasir)->post('/kasir', [
            'items' => [['product_id' => $product->id, 'quantity' => 5]],
            'member_id' => $member->id,
            'promo_id' => $promo->id,
            'redeem_points' => 30,
            'payment_method' => 'cash',
            'paid_amount' => 100000,
        ]);

        $sale = Sale::firstOrFail();
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(28, $member->fresh()->points);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'sale',
            'quantity_change' => -5,
            'reference' => $sale->invoice,
        ]);

        // Report calculates gross profit (net_total 82000 - COGS (5 * 12000 = 60000) = 22000)
        $this->get('/laporan')
            ->assertOk()
            ->assertSee('Estimasi Laba Kotor')
            ->assertSee('Rp 22.000');

        // Kasir cannot void
        $this->actingAs($kasir)
            ->post("/transaksi/{$sale->id}/void", ['void_reason' => 'Tes kasir'])
            ->assertForbidden();

        // Admin voids the sale
        $this->actingAs($admin)
            ->post("/transaksi/{$sale->id}/void", ['void_reason' => 'Salah input jumlah'])
            ->assertRedirect(route('sales.show', $sale));

        $sale->refresh();
        $this->assertTrue($sale->isVoided());
        $this->assertSame('Salah input jumlah', $sale->void_reason);
        $this->assertSame($admin->id, $sale->voided_by);
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame(50, $member->fresh()->points);

        // Voided sale is excluded from reports
        $this->get('/laporan')
            ->assertOk()
            ->assertDontSee($sale->invoice);
    }
}
