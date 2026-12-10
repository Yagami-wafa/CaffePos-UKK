<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(Request $request): View
    {
        $current = Shift::openFor($request->user());

        return view('cashier.shift', [
            'current' => $current,
            'history' => Shift::query()
                ->where('user_id', $request->user()->id)
                ->withCount('orders')
                ->latest('opened_at')
                ->limit(20)
                ->get(),
            // Modal shift sebelumnya (kasir mana pun) jadi usulan modal awal,
            // supaya uang laci bersambung antar shift dalam satu hari.
            'carriedOver' => $current ? null : Shift::lastClosed(),
            'suggestedOpeningCash' => Shift::suggestedOpeningCash(),
            'daily' => Shift::dailySummary(),
            'dailyClosedCount' => Shift::query()->whereDate('closed_at', now()->toDateString())->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'opening_cash' => ['required', 'integer', 'min:0', 'max:100000000'],
            'opening_note' => ['nullable', 'string', 'max:500'],
        ]);

        $suggested = Shift::suggestedOpeningCash();

        $opened = DB::transaction(function () use ($request, $data, $suggested): bool {
            // Kunci baris kasir dulu supaya dua tab tidak membuka dua shift sekaligus.
            User::query()->lockForUpdate()->findOrFail($request->user()->id);

            if (Shift::openFor($request->user())) {
                return false;
            }

            Shift::query()->create([
                'user_id' => $request->user()->id,
                'opening_cash' => $data['opening_cash'],
                'opening_cash_source' => $data['opening_cash'] === $suggested ? 'carry' : 'manual',
                'opening_note' => $data['opening_note'] ?? null,
                'status' => Shift::STATUS_OPEN,
                'opened_at' => now(),
            ]);

            return true;
        });

        return back()->with(
            $opened ? 'status' : 'error',
            $opened ? 'Shift dimulai dengan modal awal Rp '.number_format($data['opening_cash'], 0, ',', '.').'.' : 'Kamu masih memiliki shift yang belum ditutup.'
        );
    }

    public function close(Request $request, Shift $shift): RedirectResponse
    {
        abort_unless($shift->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'closing_cash' => ['required', 'integer', 'min:0', 'max:100000000'],
            'closing_note' => ['nullable', 'string', 'max:500'],
        ]);

        $closed = DB::transaction(function () use ($shift, $data): bool {
            $locked = Shift::query()->lockForUpdate()->findOrFail($shift->id);

            if (! $locked->isOpen()) {
                return false;
            }

            $locked->update([
                'closing_cash' => $data['closing_cash'],
                'closing_note' => $data['closing_note'] ?? null,
                'status' => Shift::STATUS_CLOSED,
                'closed_at' => now(),
            ]);

            return true;
        });

        if (! $closed) {
            return back()->with('error', 'Shift ini sudah ditutup.');
        }

        $shift->refresh();
        $difference = (int) $shift->cashDifference();
        $daily = Shift::dailySummary();

        // Penjualan shift ditutup setelah shift terakhir hari itu ditutup.
        $dayClosed = Shift::query()->where('status', Shift::STATUS_OPEN)->doesntExist();

        $message = 'Shift ditutup. Selisih kas: '.($difference === 0
            ? 'pas'
            : ($difference > 0 ? '+' : '−').'Rp '.number_format(abs($difference), 0, ',', '.'));

        if ($dayClosed) {
            $message .= ' | Pendapatan hari ini Rp '.number_format($daily['revenue'], 0, ',', '.')
                .' dari '.$daily['orders'].' pesanan lunas (tunai Rp '.number_format($daily['cash'], 0, ',', '.')
                .' + non-tunai Rp '.number_format($daily['cashless'], 0, ',', '.').').';
        }

        return redirect()->route('cashier.shift.index')->with('status', $message);
    }
}