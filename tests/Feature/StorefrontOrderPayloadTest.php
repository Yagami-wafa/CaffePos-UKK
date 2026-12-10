<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman pelanggan memulihkan status pesanan dari server. Kalau `payment`
 * tidak ikut dikirim, pelanggan QRIS kehilangan kode QR-nya sehingga pesanan
 * tampak seperti harus dibayar di kasir.
 */
class StorefrontOrderPayloadTest extends TestCase
{
    use RefreshDatabase;

    private function product(int $stock = 5): Product
    {
        return Product::query()->create([
            'name' => 'Es Kopi Susu',
            'category' => 'Kopi',
            'price' => 18000,
            'description' => 'Espresso dan susu',
            'image' => 'kopi',
            'stock' => $stock,
        ]);
    }

    public function test_guest_checkout_succeeds_and_returns_the_fields_the_page_needs(): void
    {
        $product = $this->product();

        $this->postJson(route('orders.store'), [
            'customer_name' => 'Tamu',
            'payment' => 'QRIS',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])
            ->assertCreated()
            ->assertJsonPath('payment', 'QRIS')
            ->assertJsonPath('customer_name', 'Tamu')
            ->assertJsonPath('payment_status', 'unpaid')
            ->assertJsonPath('stage', 'unpaid')
            ->assertJsonPath('subtotal', 18000)
            ->assertJsonPath('tax', 1800)
            ->assertJsonPath('total', 19800)
            ->assertJsonPath('status', 'pending')
            ->assertJsonStructure(['order_number', 'public_id']);

        $this->assertDatabaseHas('orders', ['customer_name' => 'Tamu', 'user_id' => null]);
    }

    public function test_status_endpoint_reports_the_payment_method_of_a_guest_order(): void
    {
        $product = $this->product();

        $publicId = $this->postJson(route('orders.store'), [
            'customer_name' => 'Tamu QRIS',
            'payment' => 'QRIS',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->json('public_id');

        $this->getJson(route('orders.status', $publicId))
            ->assertOk()
            ->assertJsonPath('payment', 'QRIS')
            ->assertJsonPath('customer_name', 'Tamu QRIS')
            ->assertJsonPath('total', 39600);
    }

    public function test_status_endpoint_still_reports_non_qris_methods(): void
    {
        $product = $this->product();

        $publicId = $this->postJson(route('orders.store'), [
            'customer_name' => 'Tamu Tunai',
            'payment' => 'Tunai',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->json('public_id');

        $this->getJson(route('orders.status', $publicId))
            ->assertOk()
            ->assertJsonPath('payment', 'Tunai');
    }

    public function test_guest_checkout_is_rejected_when_stock_runs_out(): void
    {
        $product = $this->product(stock: 1);

        $this->postJson(route('orders.store'), [
            'customer_name' => 'Tamu',
            'payment' => 'Tunai',
            'items' => [['product_id' => $product->id, 'quantity' => 5]],
        ])->assertStatus(422)->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_status_endpoint_returns_not_found_for_an_unknown_order(): void
    {
        $this->getJson(route('orders.status', '11111111-2222-4333-8444-555555555555'))
            ->assertNotFound();
    }
}
