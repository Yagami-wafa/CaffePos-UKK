<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'user_id',
        'opening_cash',
        'opening_cash_source',
        'closing_cash',
        'status',
        'opened_at',
        'closed_at',
        'opening_note',
        'closing_note',
    ];

    protected function casts(): array
    {
        return [
            'opening_cash' => 'integer',
            'closing_cash' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Pesanan dalam shift ini yang uangnya sudah diterima kasir.
     */
    public function paidOrders(): HasMany
    {
        return $this->orders()->where('payment_status', 'paid');
    }

    /** Total transaksi lunas selama shift. */
    public function revenue(): int
    {
        return (int) $this->paidOrders()->sum('total');
    }

    public function orderCount(): int
    {
        return $this->orders()->count();
    }

    public function paidOrderCount(): int
    {
        return $this->paidOrders()->count();
    }

    /**
     * Uang tunai yang seharusnya ada di laci: modal awal + transaksi tunai lunas.
     * QRIS dan kartu tidak menambah uang fisik di kasir.
     */
    public function expectedCash(): int
    {
        return $this->opening_cash + (int) $this->paidOrders()->where('payment', 'Tunai')->sum('total');
    }

    /** Selisih uang fisik yang dihitung kasir vs yang seharusnya ada. */
    public function cashDifference(): ?int
    {
        return $this->closing_cash === null ? null : $this->closing_cash - $this->expectedCash();
    }

    /**
     * Tambahan uang fisik di laci selama shift: modal akhir − modal awal.
     * Untuk shift yang belum ditutup, dipakai perkiraan kas seharusnya.
     *
     * Catatan: ini hanya uang tunai. Penjualan QRIS/kartu masuk ke rekening,
     * bukan ke laci, jadi tidak muncul di angka ini — pakai revenue() untuk
     * total penjualan.
     */
    public function cashGain(): int
    {
        return ($this->closing_cash ?? $this->expectedCash()) - $this->opening_cash;
    }

    public function durationLabel(): string
    {
        $end = $this->closed_at ?? now();
        $minutes = (int) $this->opened_at->diffInMinutes($end);

        return intdiv($minutes, 60).'j '.($minutes % 60).'m';
    }

    public static function openFor(?User $user): ?self
    {
        if (! $user) {
            return null;
        }

        return static::query()
            ->where('user_id', $user->id)
            ->where('status', self::STATUS_OPEN)
            ->latest('opened_at')
            ->first();
    }

    /**
     * Shift terakhir yang sudah ditutup oleh kasir mana pun. Modal akhirnya
     * jadi modal awal shift berikutnya — satu kafe bisa punya beberapa shift
     * berantai dalam sehari, dan uang di laci bersambung.
     */
    public static function lastClosed(): ?self
    {
        return static::query()
            ->where('status', self::STATUS_CLOSED)
            ->whereNotNull('closed_at')
            ->latest('closed_at')
            ->first();
    }

    /**
     * Modal akhir shift terakhir, atau null bila belum ada shift yang ditutup.
     */
    public static function carryOverCash(): ?int
    {
        return static::lastClosed()?->closing_cash;
    }

    /**
     * Isian modal awal yang disarankan: uang fisik terakhir di laci. Kasir
     * tetap boleh mengubahnya (misal pemilik mengambil sebagian uang).
     */
    public static function suggestedOpeningCash(): int
    {
        return static::lastClosed()?->closing_cash ?? 0;
    }

    /**
     * Rekap seluruh transaksi lunas pada satu tanggal — dipakai saat shift
     * terakhir hari itu ditutup.
     *
     * @return array{revenue: int, orders: int, cash: int, cashless: int}
     */
    public static function dailySummary(?string $date = null): array
    {
        $date ??= now()->toDateString();
        $paid = Order::query()
            ->where('payment_status', 'paid')
            ->whereDate('paid_at', $date);

        $cash = (int) (clone $paid)->where('payment', 'Tunai')->sum('total');
        $revenue = (int) (clone $paid)->sum('total');

        return [
            'revenue' => $revenue,
            'orders' => (clone $paid)->count(),
            'cash' => $cash,
            'cashless' => $revenue - $cash,
        ];
    }
}