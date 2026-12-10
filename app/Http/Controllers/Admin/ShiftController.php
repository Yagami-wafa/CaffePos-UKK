<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $search = $request->string('q')->toString();

        $shifts = Shift::query()
            ->with('cashier')
            ->withCount('orders')
            ->when(in_array($status, ['open', 'closed'], true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->whereHas('cashier', fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
            ))
            ->latest('opened_at')
            ->paginate(20)
            ->withQueryString();

        // Satu query agregat: memuat semua pesanan tiap shift akan tumbuh tanpa batas.
        $closedRevenue = (int) DB::table('orders')
            ->join('shifts', 'shifts.id', '=', 'orders.shift_id')
            ->where('shifts.status', Shift::STATUS_CLOSED)
            ->where('orders.payment_status', 'paid')
            ->sum('orders.total');

        return view('admin.shifts', [
            'shifts' => $shifts,
            'filters' => ['status' => $status, 'q' => $search],
            'totals' => [
                'open' => Shift::query()->where('status', Shift::STATUS_OPEN)->count(),
                'closed' => Shift::query()->where('status', Shift::STATUS_CLOSED)->count(),
                'revenue' => $closedRevenue,
            ],
            'cashiersWithoutShift' => User::query()
                ->where('role', 'cashier')
                ->whereDoesntHave('shifts', fn ($query) => $query->where('status', Shift::STATUS_OPEN))
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Pemilik membuka shift atas nama kasir yang lupa memulai shift.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'opening_cash' => ['required', 'integer', 'min:0', 'max:100000000'],
            'opening_note' => ['nullable', 'string', 'max:500'],
        ]);

        $cashier = User::query()->findOrFail($data['user_id']);

        if (! $cashier->isCashier()) {
            throw ValidationException::withMessages(['user_id' => 'Shift hanya untuk akun kasir.']);
        }

        DB::transaction(function () use ($cashier, $data, $request): void {
            User::query()->lockForUpdate()->findOrFail($cashier->id);

            if (Shift::openFor($cashier)) {
                throw ValidationException::withMessages([
                    'user_id' => 'Kasir ini masih punya shift yang belum ditutup.',
                ]);
            }

            Shift::query()->create([
                'user_id' => $cashier->id,
                'opening_cash' => $data['opening_cash'],
                'opening_note' => trim(($data['opening_note'] ?? '').' (dibuka oleh pemilik: '.$request->user()->name.')') ?: null,
                'status' => Shift::STATUS_OPEN,
                'opened_at' => now(),
            ]);
        });

        return back()->with('status', 'Shift '.$cashier->name.' dibuka dengan modal awal Rp '.number_format($data['opening_cash'], 0, ',', '.').'.');
    }
}