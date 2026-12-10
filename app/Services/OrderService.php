<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Shift;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     */
    public function create(
        array $data,
        array $items,
        ?User $customer,
        ?User $createdBy,
        bool $confirmImmediately = false,
        string $source = 'online',
    ): Order {
        return DB::transaction(function () use ($data, $items, $customer, $createdBy, $confirmImmediately, $source): Order {
            // Shift pemesan dicatat untuk semua sumber, bukan hanya pesanan
            // kasir: pesanan online yang lunas harus ikut terhitung di rekap
            // shift kasir yang memverifikasinya.
            $shiftId = Shift::openFor($createdBy ?? $customer)?->id;
            $products = collect($items)
                ->mapWithKeys(fn (array $item): array => [
                    (int) $item['product_id'] => (int) $item['quantity'],
                ])
                ->map(fn (int $quantity, int $productId): array => [
                    'product' => Product::query()->lockForUpdate()->findOrFail($productId),
                    'quantity' => $quantity,
                ]);

            foreach ($products as $entry) {
                if ($entry['product']->stock < $entry['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok '.$entry['product']->name.' tidak mencukupi.',
                    ]);
                }
            }

            $subtotal = $products->sum(
                fn (array $entry): int => $entry['product']->price * $entry['quantity']
            );
            $tax = (int) round($subtotal * 0.1);
            $order = Order::query()->create([
                'public_id' => (string) Str::uuid(),
                'order_number' => 'CS-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                'customer_name' => $data['customer_name'],
                'user_id' => $customer?->id,
                'created_by' => $createdBy?->id,
                'payment' => $data['payment'],
                'note' => $data['note'] ?? null,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $subtotal + $tax,
                'status' => $confirmImmediately ? 'confirmed' : 'pending',
                'confirmed_by' => $confirmImmediately ? $createdBy?->id : null,
                'confirmed_at' => $confirmImmediately ? now() : null,
                'source' => $source,
                'shift_id' => $shiftId,
                'payment_status' => $confirmImmediately ? 'paid' : 'unpaid',
                'paid_by' => $confirmImmediately ? $createdBy?->id : null,
                'paid_at' => $confirmImmediately ? now() : null,
            ]);

            foreach ($products as $entry) {
                $product = $entry['product'];
                $quantity = $entry['quantity'];
                $stockBefore = $product->stock;
                $product->decrement('stock', $quantity);

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $quantity,
                ]);

                StockMovement::query()->create([
                    'product_id' => $product->id,
                    'user_id' => $createdBy?->id ?? $customer?->id,
                    'action' => 'sale',
                    'quantity' => $quantity,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockBefore - $quantity,
                    'note' => 'Pesanan '.$order->order_number,
                ]);
            }

            return $order;
        });
    }
}
