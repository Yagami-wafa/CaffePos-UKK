<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function product(array $overrides = []): Product
    {
        return Product::query()->create([
            'name' => 'Latte',
            'category' => 'Kopi',
            'price' => 21000,
            'description' => 'Latte susu',
            'image' => 'latte',
            'stock' => 5,
            ...$overrides,
        ]);
    }

    public function test_admin_can_create_update_and_delete_a_cashier_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Kasir Baru',
            'email' => 'kasir.baru@cafepos.test',
            'role' => 'cashier',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect();

        $cashier = User::query()->where('email', 'kasir.baru@cafepos.test')->firstOrFail();
        $this->assertSame('cashier', $cashier->role);

        $this->actingAs($admin)->put(route('admin.users.update', $cashier), [
            'name' => 'Kasir Diubah',
            'email' => 'kasir.baru@cafepos.test',
            'role' => 'customer',
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame('customer', $cashier->fresh()->role);
        $this->assertSame('Kasir Diubah', $cashier->fresh()->name);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $cashier))->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $cashier->id]);
    }

    public function test_admin_cannot_create_or_modify_an_admin_account_through_management(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Pemilik Kedua',
            'email' => 'pemilik2@cafepos.test',
            'role' => 'admin',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('role');

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_deactivated_account_cannot_log_in(): void
    {
        $user = User::factory()->create(['role' => 'cashier', 'is_active' => false]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_cashier_cannot_reach_account_management(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);

        $this->actingAs($cashier)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($cashier)->post(route('admin.users.store'), [])->assertForbidden();
    }

    public function test_admin_can_update_menu_details_and_keep_old_photo_when_not_replaced(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $product = $this->product();

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'name' => 'Latte Gula Aren',
            'category' => 'Kopi',
            'price' => 25000,
            'description' => 'Latte dengan gula aren',
        ])->assertRedirect(route('admin.dashboard'));

        $product->refresh();
        $this->assertSame('Latte Gula Aren', $product->name);
        $this->assertSame(25000, $product->price);
        $this->assertSame('latte', $product->image);
    }

    public function test_admin_can_replace_menu_photo_and_old_file_is_removed(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        Storage::disk('public')->put('products/old.jpg', 'x');
        $product = $this->product(['image' => 'products/old.jpg']);

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'name' => 'Latte',
            'category' => 'Kopi',
            'price' => 22000,
            'description' => 'Latte baru',
            'image' => UploadedFile::fake()->image('new.jpg'),
        ])->assertRedirect();

        Storage::disk('public')->assertMissing('products/old.jpg');
        $this->assertNotSame('products/old.jpg', $product->fresh()->image);
    }

    public function test_menu_with_sales_history_is_not_deleted_but_unsold_menu_is(): void
    {
        $admin = $this->admin();
        $sold = $this->product(['name' => 'Terjual']);
        $unsold = $this->product(['name' => 'Tidak terjual']);

        Order::query()->create([
            'public_id' => 'd1111111-1111-4111-8111-111111111111',
            'order_number' => 'CS-DEL-1',
            'customer_name' => 'Budi',
            'payment' => 'Tunai',
            'subtotal' => 21000,
            'tax' => 2100,
            'total' => 23100,
            'status' => 'pending',
        ])->items()->create([
            'product_id' => $sold->id,
            'product_name' => $sold->name,
            'unit_price' => $sold->price,
            'quantity' => 1,
        ]);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $sold))->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['id' => $sold->id]);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $unsold))->assertSessionHas('status');
        $this->assertDatabaseMissing('products', ['id' => $unsold->id]);
    }

    public function test_order_history_filters_guest_and_account_orders(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create(['role' => 'customer', 'name' => 'Pelanggan Akun']);

        $base = [
            'payment' => 'Tunai',
            'subtotal' => 10000,
            'tax' => 1000,
            'total' => 11000,
            'status' => 'pending',
        ];

        Order::query()->create([...$base, 'public_id' => 'e1111111-1111-4111-8111-111111111111', 'order_number' => 'CS-HIST-1', 'customer_name' => 'Tamu Satu']);
        Order::query()->create([...$base, 'public_id' => 'e2222222-2222-4222-8222-222222222222', 'order_number' => 'CS-HIST-2', 'customer_name' => 'Akun Satu', 'user_id' => $customer->id]);
        Order::query()->create([...$base, 'public_id' => 'e3333333-3333-4333-8333-333333333333', 'order_number' => 'CS-HIST-3', 'customer_name' => 'Lunas Satu', 'payment_status' => 'paid', 'status' => 'completed']);

        $this->actingAs($admin)->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('CS-HIST-1')
            ->assertSee('CS-HIST-2')
            ->assertSee('CS-HIST-3')
            ->assertSee('Tamu tanpa akun');

        $this->actingAs($admin)->get(route('admin.orders.index', ['audience' => 'guest']))
            ->assertSee('CS-HIST-1')
            ->assertDontSee('CS-HIST-2');

        $this->actingAs($admin)->get(route('admin.orders.index', ['audience' => 'account']))
            ->assertSee('CS-HIST-2')
            ->assertDontSee('CS-HIST-1');

        $this->actingAs($admin)->get(route('admin.orders.index', ['stage' => 'completed']))
            ->assertSee('CS-HIST-3')
            ->assertDontSee('CS-HIST-1');
    }

    public function test_cashier_can_complete_a_paid_order_only(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $this->openShiftFor($cashier);
        $order = Order::query()->create([
            'public_id' => 'f1111111-1111-4111-8111-111111111111',
            'order_number' => 'CS-COMP-1',
            'customer_name' => 'Sari',
            'payment' => 'Tunai',
            'subtotal' => 10000,
            'tax' => 1000,
            'total' => 11000,
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($cashier)->post(route('cashier.orders.complete', $order))->assertSessionHas('error');
        $this->assertSame('pending', $order->fresh()->status);

        $order->update(['payment_status' => 'paid', 'paid_at' => now()]);

        $this->actingAs($cashier)->post(route('cashier.orders.complete', $order))->assertSessionHas('status');
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame($cashier->id, $order->fresh()->completed_by);
        $this->assertNotNull($order->fresh()->completed_at);

        $this->getJson(route('orders.status', $order->public_id))->assertJsonPath('stage', 'completed');
    }

    public function test_cashier_dashboard_filters_by_stage_and_shows_menu_images(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $this->openShiftFor($cashier);
        $product = $this->product(['name' => 'Menu Bergambar']);

        $order = Order::query()->create([
            'public_id' => 'a1111111-1111-4111-8111-111111111111',
            'order_number' => 'CS-IMG-1',
            'customer_name' => 'Dewi',
            'payment' => 'Tunai',
            'subtotal' => 21000,
            'tax' => 2100,
            'total' => 23100,
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => $product->price,
            'quantity' => 1,
        ]);

        $this->actingAs($cashier)->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee('Menu Bergambar')
            ->assertSee('Verifikasi pembayaran')
            ->assertSee('Tandai selesai');

        $this->actingAs($cashier)->get(route('cashier.dashboard', ['stage' => 'completed']))
            ->assertDontSee('CS-IMG-1');

        $this->actingAs($cashier)->get(route('cashier.dashboard', ['stage' => 'unpaid']))
            ->assertSee('CS-IMG-1');
    }

    public function test_customer_order_history_can_be_filtered_by_stage(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $base = ['payment' => 'Tunai', 'subtotal' => 10000, 'tax' => 1000, 'total' => 11000];

        Order::query()->create([...$base, 'public_id' => 'b1111111-1111-4111-8111-111111111111', 'order_number' => 'CS-MINE-1', 'customer_name' => 'Saya', 'user_id' => $customer->id, 'status' => 'pending']);
        Order::query()->create([...$base, 'public_id' => 'b2222222-2222-4222-8222-222222222222', 'order_number' => 'CS-MINE-2', 'customer_name' => 'Saya Lunas', 'user_id' => $customer->id, 'status' => 'completed', 'payment_status' => 'paid']);

        $this->actingAs($customer)->get(route('customer.orders'))
            ->assertOk()
            ->assertSee('CS-MINE-1')
            ->assertSee('CS-MINE-2');

        $this->actingAs($customer)->get(route('customer.orders', ['stage' => 'completed']))
            ->assertSee('CS-MINE-2')
            ->assertDontSee('CS-MINE-1');
    }
}
