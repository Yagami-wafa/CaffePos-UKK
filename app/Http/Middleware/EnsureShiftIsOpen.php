<?php

namespace App\Http\Middleware;

use App\Models\Shift;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kasir wajib memulai shift (modal awal) sebelum melayani pesanan, supaya
 * setiap transaksi bisa dipertanggungjawabkan di rekap akhir shift.
 */
class EnsureShiftIsOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isCashier() && ! Shift::openFor($request->user())) {
            return redirect()
                ->route('cashier.shift.index')
                ->with('error', 'Mulai shift dengan mengisi modal awal sebelum melayani pesanan.');
        }

        return $next($request);
    }
}