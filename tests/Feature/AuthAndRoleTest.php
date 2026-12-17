<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_protected_routes(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/kasir')->assertRedirect('/login');
        $this->get('/products')->assertRedirect('/login');
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::create([
            'name' => 'Kasir Test',
            'email' => 'kasir@test.local',
            'password' => 'password123',
            'role' => 'user',
        ]);

        $response = $this->post('/login', [
            'email' => 'kasir@test.local',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_kasir_cannot_access_admin_only_routes(): void
    {
        $kasir = User::create([
            'name' => 'Kasir',
            'email' => 'kasir2@test.local',
            'password' => 'password123',
            'role' => 'user',
        ]);
        $category = Category::create(['name' => 'Minuman']);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'SKU-01',
            'name' => 'Teh Botol',
            'price' => 5000,
            'stock' => 10,
            'is_active' => true,
        ]);
        $member = Member::create(['name' => 'Budi', 'phone' => '0811111111', 'points' => 10]);

        $this->actingAs($kasir);

        $this->get('/dashboard')->assertOk();
        $this->get('/kasir')->assertOk();
        $this->get('/products')->assertOk();
        $this->get('/members')->assertOk();

        // Admin-only routes must return 403
        $this->get('/users')->assertForbidden();
        $this->get('/categories')->assertForbidden();
        $this->get('/promos')->assertForbidden();
        $this->get('/stok')->assertForbidden();
        $this->get('/pengaturan')->assertForbidden();
        $this->get('/products/create')->assertForbidden();
        $this->get("/products/{$product->id}/edit")->assertForbidden();
        $this->post("/products/{$product->id}/stock", ['adjustment' => 5])->assertForbidden();
        $this->delete("/products/{$product->id}")->assertForbidden();
        $this->delete("/members/{$member->id}")->assertForbidden();
    }

    public function test_authenticated_user_can_update_profile_and_password(): void
    {
        $kasir = User::create([
            'name' => 'Kasir Awal',
            'email' => 'kasir.profil@test.local',
            'password' => 'password123',
            'role' => 'user',
        ]);

        $this->actingAs($kasir);

        $this->get('/profil')->assertOk()->assertSee('Kasir Awal');

        $this->put('/profil', [
            'name' => 'Kasir Baru',
            'email' => 'kasir.profil@test.local',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $kasir->id, 'name' => 'Kasir Baru']);

        $this->put('/profil/password', [
            'current_password' => 'password123',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertRedirect();

        $this->post('/logout');
        $this->post('/login', [
            'email' => 'kasir.profil@test.local',
            'password' => 'newpassword123',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($kasir);
    }

    public function test_admin_can_access_all_admin_routes(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.local',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        $this->get('/users')->assertOk();
        $this->get('/categories')->assertOk();
        $this->get('/promos')->assertOk();
        $this->get('/products/create')->assertOk();
    }
}
