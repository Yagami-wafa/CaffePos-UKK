<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function store(Request $request, OrderService $orderService): JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:32'],
            'payment' => ['required', 'in:Tunai,QRIS,Kartu debit'],
            'note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $customer = $request->user()?->role === 'customer' ? $request->user() : null;
        $order = $orderService->create($data, $data['items'], $customer, null);

        return response()->json($this->payload($order), 201);
    }

    public function status(string $publicId): JsonResponse
    {
        $order = Order::query()->where('public_id', $publicId)->firstOrFail();

        return response()->json($this->payload($order));
    }

    /**
     * Bentuk data yang dikirim ke peramban. `payment` wajib ada di sini:
     * status pesanan di halaman pelanggan dipulihkan dari server, dan tanpa
     * metode pembayaran aplikasi tidak tahu QRIS perlu ditampilkan.
     *
     * @return array<string, mixed>
     */
    private function payload(Order $order): array
    {
        return [
            'order_number' => $order->order_number,
            'public_id' => $order->public_id,
            'customer_name' => $order->customer_name,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'payment' => $order->payment,
            'stage' => $order->stage(),
            'subtotal' => $order->subtotal,
            'tax' => $order->tax,
            'total' => $order->total,
            'payment_proof_url' => $order->paymentProofUrl(),
            'has_payment_proof' => $order->hasPaymentProof(),
        ];
    }
}
