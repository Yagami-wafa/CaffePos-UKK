<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StaffRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_adjust_stock_but_cashier_cannot(): void
    {
        $product = Product::query()->create([
            'name' => 'Es Kopi Susu',
            'category' => 'Kopi',
            'price' => 18000,
            'description' => 'Kopi susu',
            'image' => 'coffee',
            'stock' => 5,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $cashier = User::factory()->create(['role' => 'cashier']);

        $this->actingAs($admin)
            ->post(route('admin.stock.update', $product), ['action' => 'add', 'quantity' => 3])
            ->assertRedirect();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 8]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'action' => 'add',
            'stock_before' => 5,
            'stock_after' => 8,
        ]);

        $this->actingAs($cashier)
            ->post(route('admin.stock.update', $product), ['action' => 'remove', 'quantity' => 1])
            ->assertForbidden();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 8]);

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->post(route('admin.stock.update', $product), ['action' => 'remove', 'quantity' => 9])
            ->assertSessionHasErrors('quantity');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 8]);
    }

    public function test_admin_can_record_a_stocktake_and_review_its_history(): void
    {
        $product = Product::query()->create([
            'name' => 'Kopi Tubruk',
            'category' => 'Kopi',
            'price' => 14000,
            'description' => 'Kopi tubruk',
            'image' => 'tubruk',
            'stock' => 8,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.stock.update', $product), [
                'action' => 'opname',
                'quantity' => 6,
                'note' => 'Hitung stok rak pagi',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 6]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'action' => 'opname',
            'quantity' => 6,
            'stock_before' => 8,
            'stock_after' => 6,
            'note' => 'Hitung stok rak pagi',
        ]);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Riwayat mutasi stok')
            ->assertSee('Hitung stok rak pagi');
    }

    public function test_admin_can_create_product_with_a_photo_and_description(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Latte Vanila',
                'category' => 'Kopi',
                'price' => 24000,
                'description' => 'Espresso dengan susu dan vanila.',
                'stock' => 12,
                'image' => UploadedFile::fake()->image('latte.jpg'),
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $product = Product::query()->where('name', 'Latte Vanila')->firstOrFail();
        $this->assertSame('Espresso dengan susu dan vanila.', $product->description);
        $this->assertSame(12, $product->stock);
        $this->assertStringStartsWith('/storage/', $product->imageUrl());
        Storage::disk('public')->assertExists($product->image);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'action' => 'initial',
            'stock_before' => 0,
            'stock_after' => 12,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Latte Vanila')
            ->assertSee('Espresso dengan susu dan vanila.')
            ->assertSee($product->imageUrl());
    }

    public function test_cashier_cannot_create_products_and_product_description_is_required(): void
    {
        Storage::fake('public');
        $cashier = User::factory()->create(['role' => 'cashier']);

        $this->actingAs($cashier)
            ->post(route('admin.products.store'), [])
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->post(route('admin.products.store'), [
                'name' => 'Teh Lemon',
                'category' => 'Teh',
                'price' => 15000,
                'stock' => 5,
                'image' => UploadedFile::fake()->image('tea.png'),
            ])
            ->assertSessionHasErrors(['description']);

        $this->assertDatabaseMissing('products', ['name' => 'Teh Lemon']);
    }

    public function test_customer_checkout_stores_order_and_decreases_stock(): void
    {
        $product = Product::query()->create([
            'name' => 'Americano',
            'category' => 'Kopi',
            'price' => 16000,
            'description' => 'Kopi hitam',
            'image' => 'americano',
            'stock' => 4,
        ]);

        $response = $this->postJson(route('orders.store'), [
            'customer_name' => 'Andi',
            'payment' => 'Tunai',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'pending');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 2]);
        $this->assertDatabaseHas('orders', ['order_number' => $response->json('order_number'), 'total' => 35200]);
        $this->assertDatabaseHas('order_items', ['product_id' => $product->id, 'quantity' => 2]);
    }

    public function test_signed_in_customer_orders_are_associated_with_the_customer_account(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = Product::query()->create([
            'name' => 'Kopi Susu',
            'category' => 'Kopi',
            'price' => 18000,
            'description' => 'Kopi susu',
            'image' => 'kopi-susu',
            'stock' => 3,
        ]);

        $response = $this->actingAs($customer)->postJson(route('orders.store'), [
            'customer_name' => 'Ayu',
            'payment' => 'Tunai',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('orders', [
            'order_number' => $response->json('order_number'),
            'user_id' => $customer->id,
            'source' => 'online',
        ]);
    }

    public function test_cashier_can_create_and_confirm_a_walk_in_order(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $this->openShiftFor($cashier);
        $product = Product::query()->create([
            'name' => 'Cappuccino',
            'category' => 'Kopi',
            'price' => 20000,
            'description' => 'Espresso dan susu',
            'image' => 'cappuccino',
            'stock' => 5,
        ]);

        $this->actingAs($cashier)
            ->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee('Buat pesanan pelanggan kafe')
            ->assertSee('Cappuccino');

        $response = $this->actingAs($cashier)->post(route('cashier.orders.store'), [
            'customer_name' => 'Dina',
            'payment' => 'QRIS',
            'quantities' => [$product->id => 2],
        ]);

        $response->assertRedirect()
            ->assertSessionHas('status');
        $order = Order::query()->firstOrFail();
        $this->assertSame('confirmed', $order->status);
        $this->assertSame('cashier', $order->source);
        $this->assertSame($cashier->id, $order->created_by);
        $this->assertSame($cashier->id, $order->confirmed_by);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 3]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'action' => 'sale',
            'quantity' => 2,
            'stock_before' => 5,
            'stock_after' => 3,
        ]);
    }

    public function test_cashier_can_confirm_order_but_admin_cannot(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $cashier = User::factory()->create(['role' => 'cashier']);
        $order = Order::query()->create([
            'public_id' => 'b337e16c-1d1b-4988-9787-8fa71b78863d',
            'order_number' => 'CS-TEST-1',
            'customer_name' => 'Budi',
            'payment' => 'Tunai',
            'subtotal' => 10000,
            'tax' => 1000,
            'total' => 11000,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('cashier.orders.confirm', $order))
            ->assertForbidden();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending']);

        $this->openShiftFor($cashier);
        $this->actingAs($cashier)
            ->post(route('cashier.orders.confirm', $order))
            ->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'confirmed',
            'confirmed_by' => $cashier->id,
        ]);
        $this->getJson(route('orders.status', $order->public_id))
            ->assertOk()
            ->assertJsonPath('status', 'confirmed');
    }

    public function test_staff_login_redirects_to_the_dashboard_for_the_assigned_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->post(route('logout'))->assertRedirect(route('home'));

        $cashier = User::factory()->create(['role' => 'cashier']);
        $this->post(route('login.store'), [
            'email' => $cashier->email,
            'password' => 'password',
        ])->assertRedirect(route('cashier.dashboard'));
        $this->post(route('logout'))->assertRedirect(route('home'));

        $customer = User::factory()->create(['role' => 'customer']);
        $this->post(route('login.store'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));
    }

    public function test_customer_can_register_but_cannot_choose_a_privileged_role(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Buat akun pelanggan');

        $this->post(route('register.store'), [
            'name' => 'Nadia',
            'email' => 'nadia@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ])->assertRedirect(route('home'));

        $customer = User::query()->where('email', 'nadia@example.test')->firstOrFail();
        $this->assertSame('customer', $customer->role);
        $this->assertAuthenticatedAs($customer);
    }

    public function test_staff_dashboard_redirects_guests_to_staff_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_and_cashier_can_view_orders_and_cashier_sees_remaining_stock(): void
    {
        $product = Product::query()->create([
            'name' => 'Latte',
            'category' => 'Kopi',
            'price' => 21000,
            'description' => 'Latte',
            'image' => 'latte',
            'stock' => 7,
        ]);
        $order = Order::query()->create([
            'public_id' => 'b337e16c-1d1b-4988-9787-8fa71b78863d',
            'order_number' => 'CS-TEST-2',
            'customer_name' => 'Rina',
            'payment' => 'Tunai',
            'subtotal' => 21000,
            'tax' => 2100,
            'total' => 23100,
            'status' => 'pending',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => $product->price,
            'quantity' => 1,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Pesanan terbaru')
            ->assertSee('CS-TEST-2');

        $cashier = User::factory()->create(['role' => 'cashier']);
        $this->openShiftFor($cashier);

        $this->actingAs($cashier)
            ->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee('Stok tersisa')
            ->assertSee('Latte')
            ->assertSee('<small', false);
    }

    public function test_staff_login_supports_showing_the_password(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('type="password"', false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('Tampilkan kata sandi');
    }

    public function test_checkout_rejects_order_when_stock_is_insufficient(): void
    {
        $product = Product::query()->create([
            'name' => 'Matcha',
            'category' => 'Non Kopi',
            'price' => 22000,
            'description' => 'Matcha',
            'image' => 'matcha',
            'stock' => 1,
        ]);

        $this->postJson(route('orders.store'), [
            'customer_name' => 'Sari',
            'payment' => 'QRIS',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 1]);
    }
}
