<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\Promo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin CRUD',
            'email' => 'admin.crud@test.local',
            'password' => 'password123',
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_manage_categories_and_products_with_search_filter(): void
    {
        $this->actingAs($this->admin());

        $this->post('/categories', ['name' => 'Snack', 'description' => 'Camilan'])->assertRedirect('/categories');
        $category = Category::where('name', 'Snack')->firstOrFail();

        $this->post('/products', [
            'category_id' => $category->id,
            'sku' => 'SNK001',
            'name' => 'Keripik Kentang',
            'price' => 15000,
            'stock' => 20,
            'is_active' => 1,
        ])->assertRedirect('/products');

        $product = Product::where('sku', 'SNK001')->firstOrFail();
        $this->assertTrue($product->is_active);

        // Search + category filter (verifies SQL precedence fix)
        $otherCategory = Category::create(['name' => 'ATK']);
        Product::create([
            'category_id' => $otherCategory->id,
            'sku' => 'ATK001',
            'name' => 'Pulpen Keripik',
            'price' => 4000,
            'stock' => 15,
            'is_active' => true,
        ]);

        $this->get('/products?q=SNK001&category_id=' . $otherCategory->id)
            ->assertOk()
            ->assertDontSee('Keripik Kentang');

        $this->put("/products/{$product->id}", [
            'category_id' => $category->id,
            'sku' => 'SNK001',
            'name' => 'Keripik Kentang Pedas',
            'price' => 16000,
            'stock' => 25,
            'is_active' => 0,
        ])->assertRedirect('/products');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Keripik Kentang Pedas',
            'is_active' => 0,
        ]);

        // Stock adjustment
        $this->post("/products/{$product->id}/stock", ['adjustment' => 10])->assertRedirect();
        $this->assertSame(35, $product->fresh()->stock);

        $this->post("/products/{$product->id}/stock", ['adjustment' => -100])
            ->assertRedirect()
            ->assertSessionHasErrors();
        $this->assertSame(35, $product->fresh()->stock);

        $this->delete("/products/{$product->id}")->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_admin_can_manage_members_promos_and_users(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        // Member CRUD
        $this->post('/members', [
            'name' => 'Siti Aminah',
            'phone' => '081234000111',
            'email' => 'siti@test.local',
            'points' => null,
        ])->assertRedirect('/members');

        $member = Member::where('phone', '081234000111')->firstOrFail();
        $this->assertSame(0, $member->points);

        $this->get("/members/{$member->id}")
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('Regular');

        // Promo CRUD
        $this->post('/promos', [
            'code' => 'hemat20',
            'name' => 'Diskon 20 Persen',
            'discount_percent' => 20,
            'max_discount' => 25000,
            'min_purchase' => 50000,
            'is_active' => 1,
        ])->assertRedirect('/promos');

        $promo = Promo::where('code', 'HEMAT20')->firstOrFail();
        $this->assertSame('HEMAT20', $promo->code);

        // User CRUD
        $this->post('/users', [
            'name' => 'Kasir Baru',
            'email' => 'kasirbaru@test.local',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
        ])->assertRedirect('/users');

        $newUser = User::where('email', 'kasirbaru@test.local')->firstOrFail();
        $this->put("/users/{$newUser->id}", [
            'name' => 'Kasir Senior',
            'email' => 'kasirbaru@test.local',
            'role' => 'user',
        ])->assertRedirect('/users');
        $this->assertDatabaseHas('users', ['id' => $newUser->id, 'name' => 'Kasir Senior']);

        $this->delete("/users/{$newUser->id}")->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $newUser->id]);
    }

    public function test_admin_can_adjust_product_stock_with_audit_log_and_update_store_settings(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $category = Category::create(['name' => 'ATK']);
        $this->post('/products', [
            'category_id' => $category->id,
            'sku' => 'atk002',
            'name' => 'Buku Tulis',
            'cost_price' => 3500,
            'price' => 5000,
            'stock' => 10,
            'is_active' => 1,
        ])->assertRedirect('/products');

        $product = Product::where('sku', 'ATK002')->firstOrFail();
        $this->assertEquals(3500, (float) $product->cost_price);

        $this->post("/products/{$product->id}/stock", [
            'adjustment' => 15,
            'notes' => 'Restok mingguan',
        ])->assertRedirect();

        $this->assertSame(25, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'restock',
            'quantity_change' => 15,
            'stock_before' => 10,
            'stock_after' => 25,
        ]);

        $this->get("/products/{$product->id}")->assertOk()->assertSee('Restok mingguan');
        $this->get('/stok')->assertOk()->assertSee('Buku Tulis');

        // Store settings update
        $this->put('/pengaturan', [
            'store_name' => 'Toko Berkah Jaya',
            'store_address' => 'Jl. Merdeka No. 99',
            'store_phone' => '081200009999',
            'receipt_footer' => 'Belanja hemat setiap hari.',
            'low_stock_threshold' => 8,
            'member_discount_rate' => 5,
            'point_rupiah_value' => 100,
            'point_earn_divisor' => 10000,
        ])->assertRedirect('/pengaturan');

        $this->assertDatabaseHas('store_settings', [
            'key' => 'store_name',
            'value' => 'Toko Berkah Jaya',
        ]);
    }
}
