<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shift;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $stage = $request->string('stage')->toString();

        return view('cashier.dashboard', [
            'orders' => Order::query()
                ->with('items.product')
                ->when($stage === 'unpaid', fn ($query) => $query->where('payment_status', 'unpaid'))
                ->when($stage === 'preparing', fn ($query) => $query->where('payment_status', 'paid')->where('status', '!=', 'completed'))
                ->when($stage === 'completed', fn ($query) => $query->where('status', 'completed'))
                ->latest()
                ->get(),
            'products' => Product::query()->orderBy('name')->get(),
            'stage' => $stage,
            'shift' => $request->user()->activeShift(),
            'counts' => [
                'unpaid' => Order::query()->where('payment_status', 'unpaid')->count(),
                'preparing' => Order::query()->where('payment_status', 'paid')->where('status', '!=', 'completed')->count(),
                'completed' => Order::query()->where('status', 'completed')->count(),
            ],
        ]);
    }

    public function store(Request $request, OrderService $orderService): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:32'],
            'payment' => ['required', 'in:Tunai,QRIS,Kartu debit'],
            'note' => ['nullable', 'string', 'max:1000'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $quantities = collect($data['quantities'])
            ->map(fn (string|int $quantity): int => (int) $quantity)
            ->filter(fn (int $quantity): bool => $quantity > 0);

        if ($quantities->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Pilih setidaknya satu menu untuk pesanan.',
            ]);
        }

        $productIds = $quantities->keys()
            ->filter(fn (string|int $id): bool => ctype_digit((string) $id))
            ->map(fn (string|int $id): int => (int) $id)
            ->values();
        $existingProductIds = Product::query()
            ->whereIn('id', $productIds)
            ->pluck('id')
            ->map(fn (int $id): int => $id);

        if ($productIds->count() !== $quantities->count() || $existingProductIds->count() !== $quantities->count()) {
            throw ValidationException::withMessages([
                'items' => 'Salah satu menu yang dipilih sudah tidak tersedia.',
            ]);
        }

        $items = $quantities->map(fn (int $quantity, string|int $productId): array => [
            'product_id' => (int) $productId,
            'quantity' => $quantity,
        ])->values()->all();

        $order = $orderService->create(
            $data,
            $items,
            null,
            $request->user(),
            confirmImmediately: true,
            source: 'cashier',
        );

        return back()->with('status', 'Pesanan '.$order->order_number.' berhasil dibuat dan dikonfirmasi.');
    }

    public function confirm(Order $order): RedirectResponse
    {
        $confirmed = DB::transaction(function () use ($order): bool {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->status !== 'pending') {
                return false;
            }

            $lockedOrder->update([
                'status' => 'confirmed',
                'confirmed_by' => auth()->id(),
                'confirmed_at' => now(),
            ]);

            return true;
        });

        return back()->with(
            $confirmed ? 'status' : 'error',
            $confirmed ? 'Pesanan '.$order->order_number.' berhasil dikonfirmasi.' : 'Pesanan ini sudah dikonfirmasi.'
        );
    }

    public function verifyPayment(Order $order): RedirectResponse
    {
        $verified = DB::transaction(function () use ($order): bool {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->isPaid()) {
                return false;
            }

            $lockedOrder->update([
                'payment_status' => 'paid',
                'paid_by' => auth()->id(),
                'paid_at' => now(),
                'shift_id' => $lockedOrder->shift_id ?? Shift::openFor(auth()->user())?->id,
            ]);

            return true;
        });

        return back()->with(
            $verified ? 'status' : 'error',
            $verified
                ? 'Pembayaran pesanan '.$order->order_number.' berhasil diverifikasi.'
                : 'Pembayaran pesanan ini sudah diverifikasi.'
        );
    }

    public function complete(Order $order): RedirectResponse
    {
        $result = DB::transaction(function () use ($order): string {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($lockedOrder->isCompleted()) {
                return 'already';
            }

            if (! $lockedOrder->isPaid()) {
                return 'unpaid';
            }

            $lockedOrder->update([
                'status' => 'completed',
                'completed_by' => auth()->id(),
                'completed_at' => now(),
            ]);

            return 'done';
        });

        return match ($result) {
            'done' => back()->with('status', 'Pesanan '.$order->order_number.' ditandai selesai.'),
            'unpaid' => back()->with('error', 'Pesanan '.$order->order_number.' belum lunas, verifikasi pembayarannya lebih dulu.'),
            default => back()->with('error', 'Pesanan ini sudah ditandai selesai.'),
        };
    }
}
