<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftTest extends TestCase
{
    use RefreshDatabase;

    private function cashier(): User
    {
        return User::factory()->create(['role' => 'cashier']);
    }

    private function product(): Product
    {
        return Product::query()->create([
            'name' => 'Americano',
            'category' => 'Kopi',
            'price' => 16000,
            'description' => 'Kopi hitam',
            'image' => 'americano',
            'stock' => 20,
        ]);
    }

    private function paidOrder(Shift $shift, string $payment, int $total): Order
    {
        return Order::query()->create([
            'public_id' => (string) \Illuminate\Support\Str::uuid(),
            'order_number' => 'CS-SHIFT-'.uniqid(),
            'customer_name' => 'Pemesan',
            'payment' => $payment,
            'subtotal' => $total,
            'tax' => 0,
            'total' => $total,
            'status' => 'confirmed',
            'payment_status' => 'paid',
            'paid_at' => now(),
            'shift_id' => $shift->id,
        ]);
    }

    public function test_cashier_cannot_serve_orders_before_starting_a_shift(): void
    {
        $cashier = $this->cashier();

        $this->actingAs($cashier)
            ->get(route('cashier.dashboard'))
            ->assertRedirect(route('cashier.shift.index'))
            ->assertSessionHas('error');

        $this->actingAs($cashier)
            ->get(route('cashier.shift.index'))
            ->assertOk()
            ->assertSee('Mulai shift');
    }

    public function test_cashier_starts_a_shift_with_opening_cash_then_serves_orders(): void
    {
        $cashier = $this->cashier();

        $this->actingAs($cashier)->post(route('cashier.shift.store'), [
            'opening_cash' => 200000,
            'opening_note' => 'Modal dari pemilik',
        ])->assertRedirect()->assertSessionHas('status');

        $shift = Shift::query()->firstOrFail();
        $this->assertSame(200000, $shift->opening_cash);
        $this->assertSame($cashier->id, $shift->user_id);
        $this->assertTrue($shift->isOpen());

        $this->actingAs($cashier)->get(route('cashier.dashboard'))->assertOk();
    }

    public function test_cashier_cannot_open_two_shifts_at_once(): void
    {
        $cashier = $this->cashier();

        $this->actingAs($cashier)->post(route('cashier.shift.store'), ['opening_cash' => 100000]);
        $this->actingAs($cashier)->post(route('cashier.shift.store'), ['opening_cash' => 50000])
            ->assertSessionHas('error');

        $this->assertSame(1, Shift::query()->count());
    }

    public function test_shift_totals_split_cash_from_cashless(): void
    {
        $cashier = $this->cashier();
        $this->actingAs($cashier)->post(route('cashier.shift.store'), ['opening_cash' => 100000]);
        $shift = Shift::query()->firstOrFail();

        $this->paidOrder($shift, 'Tunai', 30000);
        $this->paidOrder($shift, 'QRIS', 50000);
        $this->paidOrder($shift, 'Kartu debit', 20000);

        $this->assertSame(100000, $shift->revenue());
        $this->assertSame(3, $shift->paidOrderCount());
        // Hanya tunai yang menambah uang fisik di laci.
        $this->assertSame(130000, $shift->expectedCash());
        // Modal awal bukan pendapatan: yang bertambah di laci hanya transaksi tunai.
        $this->assertSame(30000, $shift->cashGain());
    }

    public function test_cashier_closes_shift_and_cash_difference_is_recorded(): void
    {
        $cashier = $this->cashier();
        $this->actingAs($cashier)->post(route('cashier.shift.store'), ['opening_cash' => 50000]);
        $shift = Shift::query()->firstOrFail();
        $this->paidOrder($shift, 'Tunai', 25000);

        // Fisik di laci 70.000, seharusnya 75.000 → kurang 5.000.
        $this->actingAs($cashier)->post(route('cashier.shift.close', $shift), [
            'closing_cash' => 70000,
            'closing_note' => 'Kurang kembalian',
        ])->assertRedirect(route('cashier.shift.index'))->assertSessionHas('status');

        $shift->refresh();
        $this->assertFalse($shift->isOpen());
        $this->assertSame(70000, $shift->closing_cash);
        $this->assertSame(-5000, $shift->cashDifference());
        $this->assertNotNull($shift->closed_at);

        // Setelah ditutup, kasir ditahan lagi sampai mulai shift baru.
        $this->actingAs($cashier)->get(route('cashier.dashboard'))
            ->assertRedirect(route('cashier.shift.index'));
    }

    public function test_closing_a_shift_twice_is_rejected(): void
    {
        $cashier = $this->cashier();
        $this->actingAs($cashier)->post(route('cashier.shift.store'), ['opening_cash' => 0]);
        $shift = Shift::query()->firstOrFail();

        $this->actingAs($cashier)->post(route('cashier.shift.close', $shift), ['closing_cash' => 0]);
        $this->actingAs($cashier)->post(route('cashier.shift.close', $shift), ['closing_cash' => 0])
            ->assertSessionHas('error');
    }

    public function test_cashier_cannot_close_another_cashiers_shift(): void
    {
        $owner = $this->cashier();
        $other = $this->cashier();

        $this->actingAs($owner)->post(route('cashier.shift.store'), ['opening_cash' => 10000]);
        $shift = Shift::query()->firstOrFail();

        $this->actingAs($other)
            ->post(route('cashier.shift.close', $shift), ['closing_cash' => 0])
            ->assertForbidden();

        $this->assertTrue($shift->fresh()->isOpen());
    }

    public function test_walk_in_order_is_attributed_to_the_open_shift(): void
    {
        $cashier = $this->cashier();
        $this->actingAs($cashier)->post(route('cashier.shift.store'), ['opening_cash' => 0]);
        $shift = Shift::query()->firstOrFail();
        $product = $this->product();

        $this->actingAs($cashier)->post(route('cashier.orders.store'), [
            'customer_name' => 'Dina',
            'payment' => 'Tunai',
            'quantities' => [$product->id => 1],
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame($shift->id, $order->shift_id);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame($order->total, $shift->expectedCash());
    }

    public function test_admin_sees_shift_summary_and_can_open_a_shift_for_a_cashier(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $cashier = $this->cashier();

        $this->actingAs($admin)->get(route('admin.shifts.index'))
            ->assertOk()
            ->assertSee('Buka shift untuk kasir')
            ->assertSee($cashier->email);

        $this->actingAs($admin)->post(route('admin.shifts.store'), [
            'user_id' => $cashier->id,
            'opening_cash' => 150000,
        ])->assertRedirect()->assertSessionHas('status');

        $shift = Shift::query()->firstOrFail();
        $this->assertSame($cashier->id, $shift->user_id);
        $this->assertStringContainsString('dibuka oleh pemilik', (string) $shift->opening_note);

        // Kasir sekarang bisa langsung melayani pesanan.
        $this->actingAs($cashier)->get(route('cashier.dashboard'))->assertOk();
    }

    public function test_admin_cannot_open_a_shift_for_a_non_cashier(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($admin)->post(route('admin.shifts.store'), [
            'user_id' => $customer->id,
            'opening_cash' => 1000,
        ])->assertSessionHasErrors('user_id');

        $this->assertSame(0, Shift::query()->count());
    }

    public function test_cashier_cannot_access_admin_shift_page(): void
    {
        $cashier = $this->cashier();

        $this->actingAs($cashier)->get(route('admin.shifts.index'))->assertForbidden();
        $this->actingAs($cashier)->post(route('admin.shifts.store'), [])->assertForbidden();
    }

    public function test_closed_shift_summary_shows_on_admin_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $cashier = $this->cashier();

        $shift = Shift::query()->create([
            'user_id' => $cashier->id,
            'opening_cash' => 100000,
            'closing_cash' => 130000,
            'status' => Shift::STATUS_CLOSED,
            'opened_at' => now()->subHours(4),
            'closed_at' => now()->subHour(),
        ]);
        $this->paidOrder($shift, 'Tunai', 30000);

        $this->actingAs($admin)->get(route('admin.shifts.index'))
            ->assertOk()
            ->assertSee($cashier->name)
            ->assertSee('Pas')
            ->assertSee('Rp 30.000');
    }
}