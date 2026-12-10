<?php

namespace Tests;

use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Kasir wajib punya shift terbuka; helper ini dipakai tes yang hanya peduli
     * pada alur pesanan, bukan pada alur shift.
     */
    protected function openShiftFor(User $cashier, int $openingCash = 0): Shift
    {
        return Shift::query()->create([
            'user_id' => $cashier->id,
            'opening_cash' => $openingCash,
            'status' => Shift::STATUS_OPEN,
            'opened_at' => now(),
        ]);
    }
}