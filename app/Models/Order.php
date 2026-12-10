<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Order extends Model
{
    /** Pesanan menunggu verifikasi pembayaran kasir. */
    public const STAGE_UNPAID = 'unpaid';

    /** Pembayaran lunas, pesanan sedang disiapkan. */
    public const STAGE_PREPARING = 'preparing';

    /** Pesanan sudah diserahkan ke pelanggan. */
    public const STAGE_COMPLETED = 'completed';

    protected $fillable = [
        'public_id',
        'order_number',
        'customer_name',
        'user_id',
        'created_by',
        'shift_id',
        'payment',
        'note',
        'subtotal',
        'tax',
        'total',
        'status',
        'confirmed_by',
        'confirmed_at',
        'completed_by',
        'completed_at',
        'source',
        'payment_status',
        'payment_proof',
        'paid_by',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function hasPaymentProof(): bool
    {
        return $this->payment_proof !== null;
    }

    /**
     * URL bukti pembayaran. Path relatif dipetakan lewat disk `public` supaya
     * berganti host (localhost, LAN, ngrok) tidak memutus tautannya.
     * ponytail: disk lokal saja; tukar ke `Storage::disk('s3')->url()` bila
     * berkas pindah ke object storage.
     */
    public function paymentProofUrl(): ?string
    {
        return $this->payment_proof === null
            ? null
            : Storage::disk('public')->url($this->payment_proof);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Tahap pesanan yang dipakai seluruh tampilan: unpaid → preparing → completed.
     */
    public function stage(): string
    {
        return match (true) {
            $this->isCompleted() => self::STAGE_COMPLETED,
            $this->isPaid() => self::STAGE_PREPARING,
            default => self::STAGE_UNPAID,
        };
    }

    public function stageLabel(): string
    {
        return match ($this->stage()) {
            self::STAGE_COMPLETED => 'Selesai',
            self::STAGE_PREPARING => 'Diproses',
            default => 'Belum bayar',
        };
    }

    public function stageDescription(): string
    {
        return match ($this->stage()) {
            self::STAGE_COMPLETED => 'Pesanan sudah selesai dan diserahkan.',
            self::STAGE_PREPARING => 'Pembayaran lunas. Pesanan sedang disiapkan.',
            default => 'Selesaikan pembayaran di kasir agar pesanan diproses.',
        };
    }

    public function isGuestOrder(): bool
    {
        return $this->user_id === null;
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
