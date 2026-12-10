<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(string $paymentStatus = 'unpaid'): Order
    {
        return Order::query()->create([
            'public_id' => 'b337e16c-1d1b-4988-9787-8fa71b78863d',
            'order_number' => 'CS-PAY-1',
            'customer_name' => 'Budi',
            'payment' => 'QRIS',
            'subtotal' => 10000,
            'tax' => 1000,
            'total' => 11000,
            'status' => 'pending',
            'payment_status' => $paymentStatus,
        ]);
    }

    public function test_checkout_creates_unpaid_order_and_status_reports_it(): void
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
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated()->assertJsonPath('payment_status', 'unpaid');

        $this->getJson(route('orders.status', $response->json('public_id')))
            ->assertOk()
            ->assertJsonPath('payment_status', 'unpaid')
            ->assertJsonPath('total', $response->json('total'));
    }

    public function test_cashier_can_verify_payment_and_it_is_idempotent(): void
    {
        $cashier = User::factory()->create(['role' => 'cashier']);
        $this->openShiftFor($cashier);
        $order = $this->makeOrder();

        $this->actingAs($cashier)
            ->post(route('cashier.orders.verify-payment', $order))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'paid',
            'paid_by' => $cashier->id,
        ]);

        $this->actingAs($cashier)
            ->post(route('cashier.orders.verify-payment', $order))
            ->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_admin_and_guests_cannot_verify_payment(): void
    {
        $order = $this->makeOrder();

        $this->post(route('cashier.orders.verify-payment', $order))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('cashier.orders.verify-payment', $order))
            ->assertForbidden();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'unpaid']);
    }

    public function test_customer_role_can_only_see_own_order_history(): void
    {
        $me = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);
        $this->makeOrder()->update(['customer_name' => 'Pesanan saya', 'user_id' => $me->id]);
        Order::query()->create([
            'public_id' => 'c1111111-1111-4111-8111-111111111111',
            'order_number' => 'CS-PAY-2',
            'customer_name' => 'Pesanan orang lain',
            'user_id' => $other->id,
            'payment' => 'Tunai',
            'subtotal' => 5000,
            'tax' => 500,
            'total' => 5500,
            'status' => 'pending',
        ]);

        $this->actingAs($me)
            ->get(route('customer.orders'))
            ->assertOk()
            ->assertSee('Pesanan saya')
            ->assertDontSee('Pesanan orang lain');

        $this->actingAs(User::factory()->create(['role' => 'cashier']))
            ->get(route('customer.orders'))
            ->assertForbidden();
    }

    public function test_walk_in_order_is_immediately_marked_paid(): void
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

        $this->actingAs($cashier)->post(route('cashier.orders.store'), [
            'customer_name' => 'Dina',
            'payment' => 'Tunai',
            'quantities' => [$product->id => 1],
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame($cashier->id, $order->paid_by);
        $this->assertNotNull($order->paid_at);
    }
}
