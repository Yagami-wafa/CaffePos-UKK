<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentProofTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function unpaidOrder(string $payment = 'QRIS'): Order
    {
        $product = Product::query()->create([
            'name' => 'Latte',
            'category' => 'Kopi',
            'price' => 20000,
            'description' => 'Kopi susu',
            'image' => 'latte',
            'stock' => 5,
        ]);

        $response = $this->postJson(route('orders.store'), [
            'customer_name' => 'Sari',
            'payment' => $payment,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        return Order::query()->where('public_id', $response->json('public_id'))->firstOrFail();
    }

    public function test_customer_uploads_proof_and_status_reports_it(): void
    {
        $order = $this->unpaidOrder();

        $this->post(route('orders.payment-proof', $order->public_id), [
            'proof' => UploadedFile::fake()->image('transfer.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('has_payment_proof', true);

        $order->refresh();
        $this->assertNotNull($order->payment_proof);
        Storage::disk('public')->assertExists($order->payment_proof);

        $this->getJson(route('orders.status', $order->public_id))
            ->assertOk()
            ->assertJsonPath('has_payment_proof', true)
            ->assertJsonPath('payment_proof_url', $order->paymentProofUrl());
    }

    public function test_replacing_a_proof_deletes_the_previous_file(): void
    {
        $order = $this->unpaidOrder();

        $this->post(route('orders.payment-proof', $order->public_id), [
            'proof' => UploadedFile::fake()->image('pertama.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();
        $first = $order->refresh()->payment_proof;

        $this->post(route('orders.payment-proof', $order->public_id), [
            'proof' => UploadedFile::fake()->image('kedua.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $second = $order->refresh()->payment_proof;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_proof_is_rejected_for_paid_order_and_unsupported_file(): void
    {
        $order = $this->unpaidOrder();

        $this->post(route('orders.payment-proof', $order->public_id), [
            'proof' => UploadedFile::fake()->create('virus.exe', 10),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $order->update(['payment_status' => 'paid', 'paid_at' => now()]);

        $this->post(route('orders.payment-proof', $order->public_id), [
            'proof' => UploadedFile::fake()->image('telat.jpg'),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        Storage::disk('public')->assertDirectoryEmpty('payment-proofs');
        $this->assertNull($order->refresh()->payment_proof);
    }

    public function test_cashier_sees_the_proof_card_and_can_confirm_payment(): void
    {
        $order = $this->unpaidOrder();
        $this->post(route('orders.payment-proof', $order->public_id), [
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $cashier = User::factory()->create(['role' => 'cashier']);
        $this->openShiftFor($cashier);

        $this->actingAs($cashier)
            ->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee('Bukti dikirim pelanggan')
            ->assertSee('Periksa bukti & konfirmasi lunas');

        $this->actingAs($cashier)
            ->post(route('cashier.orders.verify-payment', $order))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('paid', $order->refresh()->payment_status);
    }

    public function test_unknown_proof_is_handled_without_server_error(): void
    {
        $this->post(route('orders.payment-proof', 'tidak-ada'), [
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ], ['Accept' => 'application/json'])->assertNotFound();
    }
}
