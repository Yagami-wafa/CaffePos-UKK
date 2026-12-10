<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChainedShiftTest extends TestCase
{
    use RefreshDatabase;

    private function cashier(string $name = 'Kasir'): User
    {
        return User::factory()->create(['role' => 'cashier', 'name' => $name]);
    }

    private function paidOrder(Shift $shift, string $payment, int $total): Order
    {
        return Order::query()->create([
            'public_id' => (string) Str::uuid(),
            'order_number' => 'CS-CHAIN-'.uniqid(),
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

    public function test_second_shift_suggests_the_closing_cash_of_the_first(): void
    {
        $first = $this->cashier('Kasir Pagi');

        $this->actingAs($first)->post(route('cashier.shift.store'), ['opening_cash' => 100000]);
        $shiftOne = Shift::query()->firstOrFail();
        $this->paidOrder($shiftOne, 'Tunai', 60000);
        $this->actingAs($first)->post(route('cashier.shift.close', $shiftOne), ['closing_cash' => 160000]);

        // Shift kedua dibuka kasir lain, memakai uang laci yang ditinggalkan
        // shift pertama.
        $second = $this->cashier('Kasir Sore');
        $this->actingAs($second)->get(route('cashier.shift.index'))
            ->assertOk()
            ->assertSee('Mulai shift berikutnya')
            ->assertSee('value="160000"', false);

        $this->actingAs($second)->post(route('cashier.shift.store'), ['opening_cash' => 160000]);

        $shiftTwo = Shift::query()->where('user_id', $second->id)->firstOrFail();
        $this->assertSame(160000, $shiftTwo->opening_cash);
        $this->assertSame('carry', $shiftTwo->opening_cash_source);
    }

    public function test_cashier_may_override_the_carried_amount(): void
    {
        $first = $this->cashier('Kasir Pagi');
        $this->actingAs($first)->post(route('cashier.shift.store'), ['opening_cash' => 0]);
        $shiftOne = Shift::query()->firstOrFail();
        $this->actingAs($first)->post(route('cashier.shift.close', $shiftOne), ['closing_cash' => 90000]);

        $second = $this->cashier('Kasir Sore');
        $this->actingAs($second)->post(route('cashier.shift.store'), [
            'opening_cash' => 40000,
            'opening_note' => 'Pemilik mengambil 50.000',
        ]);

        $shiftTwo = Shift::query()->where('user_id', $second->id)->firstOrFail();
        $this->assertSame(40000, $shiftTwo->opening_cash);
        $this->assertSame('manual', $shiftTwo->opening_cash_source);
    }

    public function test_daily_summary_is_reported_when_the_last_shift_closes(): void
    {
        $first = $this->cashier('Kasir Pagi');
        $this->actingAs($first)->post(route('cashier.shift.store'), ['opening_cash' => 50000]);
        $shiftOne = Shift::query()->firstOrFail();
        $this->paidOrder($shiftOne, 'Tunai', 40000);
        $this->paidOrder($shiftOne, 'QRIS', 25000);
        $this->actingAs($first)->post(route('cashier.shift.close', $shiftOne), ['closing_cash' => 90000]);

        $second = $this->cashier('Kasir Sore');
        $this->actingAs($second)->post(route('cashier.shift.store'), ['opening_cash' => 90000]);
        $shiftTwo = Shift::query()->where('user_id', $second->id)->firstOrFail();
        $this->paidOrder($shiftTwo, 'Tunai', 35000);

        // Masih ada shift berjalan: total harian belum dikunci.
        $this->actingAs($second)->post(route('cashier.shift.close', $shiftTwo), ['closing_cash' => 125000])
            ->assertRedirect(route('cashier.shift.index'))
            ->assertSessionHas('status');

        $daily = Shift::dailySummary();
        $this->assertSame(100000, $daily['revenue']);
        $this->assertSame(3, $daily['orders']);
        $this->assertSame(75000, $daily['cash']);
        $this->assertSame(25000, $daily['cashless']);
    }

    public function test_cashier_flow_stays_usable_without_the_staff_session_marker(): void
    {
        // Sesi staf tidak lagi diputus paksa setelah 8 jam; kasir tetap bisa
        // membuka dan menutup shift selama sesi Laravel masih hidup.
        $cashier = $this->cashier();
        $this->actingAs($cashier)->post(route('cashier.shift.store'), ['opening_cash' => 10000]);
        $shift = Shift::query()->firstOrFail();

        $this->actingAs($cashier)
            ->withSession(['auth_started_at' => now()->subDay()->timestamp])
            ->get(route('cashier.dashboard'))
            ->assertOk();

        $this->assertTrue($shift->refresh()->isOpen());
    }
}
