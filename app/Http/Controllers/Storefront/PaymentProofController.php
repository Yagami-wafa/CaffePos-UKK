<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentProofController extends Controller
{
    /**
     * Bukti pembayaran dikirim pelanggan dari halaman status pesanannya.
     * Pesanan ditemukan lewat `public_id`, bukan id berurutan, supaya nomor
     * pesanan orang lain tidak bisa ditebak.
     */
    public function store(Request $request, string $publicId): JsonResponse
    {
        $order = Order::query()->where('public_id', $publicId)->firstOrFail();

        abort_if($order->isPaid(), 422, 'Pesanan ini sudah lunas, bukti tidak diperlukan lagi.');

        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $previous = $order->payment_proof;
        $path = $request->file('proof')->store('payment-proofs', 'public');

        $order->update(['payment_proof' => $path]);

        // Berkas lama dibuang setelah baris tersimpan, supaya unggahan gagal
        // tidak meninggalkan pesanan tanpa bukti sama sekali.
        if ($previous !== null && $previous !== $path) {
            Storage::disk('public')->delete($previous);
        }

        return response()->json([
            'payment_proof_url' => $order->paymentProofUrl(),
            'has_payment_proof' => true,
        ], 201);
    }
}
