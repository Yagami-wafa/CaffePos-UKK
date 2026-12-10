@extends('layouts.panel')

@section('title', 'Pesanan Kasir')

@section('content')
    <div class="section-head">
        <div>
            <p class="mb-1 text-[9px] font-bold text-[#88928a]">HAK KASIR</p>
            <h1 class="m-0 font-display text-2xl font-extrabold leading-tight max-[650px]:text-xl">Pesanan</h1>
            <p class="m-0 mt-1 text-sm text-muted">Verifikasi pembayaran, siapkan pesanan, lalu tandai selesai.</p>
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="badge-danger">Belum bayar {{ $counts['unpaid'] }}</span>
            <span class="badge-info">Diproses {{ $counts['preparing'] }}</span>
            <span class="badge-success">Selesai {{ $counts['completed'] }}</span>
        </div>
    </div>

    @if ($shift)
        <div class="surface mb-4 flex flex-wrap items-center gap-3 px-4 py-3">
            <span class="badge-success">● Shift {{ $shift->durationLabel() }}</span>
            <span class="text-xs text-muted">Modal awal Rp
                {{ number_format($shift->opening_cash, 0, ',', '.') }} · penjualan lunas Rp
                {{ number_format($shift->revenue(), 0, ',', '.') }}</span>
            <a href="{{ route('cashier.shift.index') }}" class="btn-secondary btn-sm ml-auto">Rekap &amp; tutup shift</a>
        </div>
    @endif

    <nav class="no-scrollbar mb-4 flex gap-2 overflow-x-auto" aria-label="Filter status pesanan">
        @foreach (['' => 'Semua', 'unpaid' => 'Belum bayar', 'preparing' => 'Diproses', 'completed' => 'Selesai'] as $value => $label)
            <a href="{{ route('cashier.dashboard', $value === '' ? [] : ['stage' => $value]) }}"
                class="{{ $stage === $value ? 'badge-success' : 'badge-neutral' }} no-underline">{{ $label }}</a>
        @endforeach
    </nav>

    <section class="card mb-6" aria-labelledby="cashierPosTitle">
        <h2 id="cashierPosTitle" class="mb-1 font-display text-base font-bold">Buat pesanan pelanggan kafe</h2>
        <p class="mb-4 text-xs text-muted">Ketuk kartu menu untuk menambah jumlah. Stok berkurang dan pesanan langsung
            lunas.</p>

        <form method="POST" action="{{ route('cashier.orders.store') }}" class="grid gap-4" data-pos-form>
            @csrf
            <div class="grid grid-cols-2 gap-3 max-[650px]:grid-cols-1">
                <label class="field-label">Nama pelanggan <span class="text-[#b34d43]">*</span>
                    <input class="field-input" type="text" name="customer_name" maxlength="32"
                        value="{{ old('customer_name') }}" required>
                </label>
                <label class="field-label">Metode pembayaran <span class="text-[#b34d43]">*</span>
                    <select class="field-input" name="payment" required>
                        @foreach (['Tunai', 'QRIS', 'Kartu debit'] as $payment)
                            <option value="{{ $payment }}" @selected(old('payment', 'Tunai') === $payment)>{{ $payment }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="field-label col-span-full max-[650px]:col-auto">Catatan <span
                        class="font-normal text-muted">(opsional)</span>
                    <input class="field-input" type="text" name="note" maxlength="1000" value="{{ old('note') }}">
                </label>
            </div>

            <div class="grid grid-cols-4 gap-2.5 max-[960px]:grid-cols-3 max-[700px]:grid-cols-2 max-[400px]:grid-cols-1">
                @forelse ($products as $product)
                    @php $soldOut = $product->stock < 1; @endphp
                    <button type="button" data-pos-card data-product-id="{{ $product->id }}" @disabled($soldOut)
                        class="surface group relative overflow-hidden p-0 text-left {{ $soldOut ? 'cursor-not-allowed opacity-50' : 'cursor-pointer hover:-translate-y-0.5 hover:shadow-md' }} transition">
                        <span class="relative block aspect-[4/3] overflow-hidden bg-[#e7e5dc]">
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy"
                                class="size-full object-cover">
                            <span data-pos-count hidden
                                class="absolute right-2 top-2 grid size-7 place-items-center rounded-full bg-forest text-xs font-extrabold text-white">0</span>
                        </span>
                        <span class="grid gap-0.5 p-2.5">
                            <strong class="truncate text-xs">{{ $product->name }}</strong>
                            <small class="text-[10px] text-muted">Rp {{ number_format($product->price, 0, ',', '.') }} · stok
                                {{ $product->stock }}</small>
                        </span>
                    </button>
                    <input type="hidden" name="quantities[{{ $product->id }}]" value="0"
                        data-pos-input="{{ $product->id }}">
                @empty
                    <p class="col-span-full p-8 text-center text-muted">Belum ada menu untuk dipesan.</p>
                @endforelse
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                <span class="text-xs text-muted">Total item dipilih: <strong class="text-ink" data-pos-total>0</strong></span>
                <button class="btn-primary" type="submit" {{ $products->isEmpty() ? 'disabled' : '' }}
                    data-pos-submit>Buat dan konfirmasi pesanan</button>
            </div>
        </form>
    </section>

    <section class="mb-6" aria-labelledby="cashierStockTitle">
        <div class="section-head">
            <h2 id="cashierStockTitle" class="m-0 font-display text-base font-bold">Stok tersisa</h2>
            <span class="text-xs text-muted">{{ $products->count() }} menu</span>
        </div>
        <div class="grid grid-cols-4 gap-2.5 max-[960px]:grid-cols-3 max-[700px]:grid-cols-2">
            @foreach ($products as $product)
                <div class="surface flex items-center gap-2.5 p-2">
                    <img src="{{ $product->imageUrl() }}" alt="" loading="lazy"
                        class="size-11 flex-none rounded object-cover bg-[#e7e5dc]">
                    <span class="min-w-0">
                        <strong class="block truncate text-[11px]">{{ $product->name }}</strong>
                        <small
                            class="text-[10px] font-bold {{ $product->stock === 0 ? 'text-[#b34d43]' : 'text-forest-deep' }}">Stok
                            {{ $product->stock }}</small>
                    </span>
                </div>
            @endforeach
        </div>
    </section>

    <div class="grid gap-3">
        @forelse ($orders as $order)
            <article class="card max-[650px]:p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <span class="text-[9px] font-bold text-[#88928a]">{{ $order->order_number }}</span>
                        <h2 class="m-0 font-display text-base font-bold">{{ $order->customer_name }}</h2>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <x-stage-badge :order="$order" />
                        @if ($order->isGuestOrder())
                            <span class="badge-neutral">Tamu</span>
                        @else
                            <span class="badge-neutral">Akun</span>
                        @endif
                    </div>
                </div>

                {{-- Kartu bergambar supaya kasir bisa cocokkan pesanan tanpa membaca satu per satu. --}}
                <ul class="my-3 grid grid-cols-4 list-none gap-2 p-0 max-[960px]:grid-cols-3 max-[700px]:grid-cols-2">
                    @foreach ($order->items as $item)
                        <li class="surface flex items-center gap-2 p-2">
                            @if ($item->product)
                                <img src="{{ $item->product->imageUrl() }}" alt="" loading="lazy"
                                    class="size-11 flex-none rounded object-cover bg-[#e7e5dc]">
                            @else
                                <span
                                    class="grid size-11 flex-none place-items-center rounded bg-[#e7e5dc] text-[10px] text-muted">—</span>
                            @endif
                            <span class="min-w-0">
                                <strong class="block truncate text-[11px]">{{ $item->product_name }}</strong>
                                <small class="text-[10px] text-muted">× {{ $item->quantity }} · Rp
                                    {{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }}</small>
                            </span>
                        </li>
                    @endforeach
                </ul>

                @if ($order->note)
                    <p class="mb-3 rounded border border-[#f3e2cd] bg-[#fdf6ec] px-3 py-2 text-xs text-[#8a5a2c]">Catatan:
                        {{ $order->note }}</p>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3 text-[11px] text-muted">
                    <span>{{ $order->payment }} · {{ $order->source === 'cashier' ? 'Pesanan kasir' : 'Pesanan online' }} ·
                        {{ $order->created_at->format('d/m/Y H:i') }}</span>
                    <strong class="text-ink">Total Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
                </div>

                {{-- Bukti bayar dari pelanggan. Ditampilkan sebelum tombol
                     verifikasi supaya kasir memeriksanya lebih dulu. --}}
                @if ($order->hasPaymentProof())
                    <div class="mt-3 rounded border border-[#dfece2] bg-[#f4faf6] p-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="badge-success">Bukti dikirim pelanggan</span>
                            <a href="{{ $order->paymentProofUrl() }}" target="_blank" rel="noopener"
                                class="text-[11px] font-bold text-forest underline">Buka di tab baru ↗</a>
                        </div>
                        @if (str_ends_with((string) $order->payment_proof, '.pdf'))
                            <p class="mb-0 mt-1.5 text-[10px] text-muted">Berkas PDF — buka di tab baru untuk memeriksa.
                            </p>
                        @else
                            <a href="{{ $order->paymentProofUrl() }}" target="_blank" rel="noopener" class="mt-2 block">
                                <img src="{{ $order->paymentProofUrl() }}"
                                    alt="Bukti pembayaran pesanan {{ $order->order_number }}" loading="lazy"
                                    class="max-h-[220px] w-full rounded border border-line bg-paper object-contain">
                            </a>
                        @endif
                    </div>
                @elseif (! $order->isPaid() && $order->payment !== 'Tunai')
                    <p class="mb-0 mt-3 rounded border border-[#f3e2cd] bg-[#fdf6ec] px-3 py-2 text-[11px] text-[#8a5a2c]">
                        Pelanggan belum mengunggah bukti pembayaran. Pastikan uangnya benar-benar diterima sebelum
                        menekan verifikasi.</p>
                @endif

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    @unless ($order->isPaid())
                        <form method="POST" action="{{ route('cashier.orders.verify-payment', $order) }}">
                            @csrf
                            <button class="btn-warn" type="submit"
                                @if (! $order->hasPaymentProof()) onclick="return confirm('Belum ada bukti pembayaran dari pelanggan. Konfirmasi lunas sekarang?')" @endif>
                                {{ $order->hasPaymentProof() ? 'Periksa bukti & konfirmasi lunas' : 'Verifikasi pembayaran' }}
                            </button>
                        </form>
                    @endunless

                    @if ($order->isCompleted())
                        <span class="badge-success">✓ Selesai
                            {{ $order->completed_at?->format('d/m H:i') }}</span>
                    @else
                        <form method="POST" action="{{ route('cashier.orders.complete', $order) }}">
                            @csrf
                            <button class="btn-primary" type="submit"
                                {{ $order->isPaid() ? '' : 'disabled' }}>Tandai selesai</button>
                        </form>
                    @endif

                    @if ($order->status === 'pending')
                        <form method="POST" action="{{ route('cashier.orders.confirm', $order) }}">
                            @csrf
                            <button class="btn-secondary" type="submit">Konfirmasi pesanan</button>
                        </form>
                    @endif
                </div>

                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-muted">
                    @if ($order->paid_at)
                        <span>Lunas {{ $order->paid_at->format('d/m H:i') }} oleh {{ $order->payer?->name ?? 'kasir' }}</span>
                    @endif
                    @if ($order->confirmed_at)
                        <span>Dikonfirmasi {{ $order->confirmed_at->format('d/m H:i') }} oleh
                            {{ $order->confirmer?->name ?? 'kasir' }}</span>
                    @endif
                </div>
            </article>
        @empty
            <div class="card p-8 text-center">
                <h2 class="m-0 font-display text-base font-bold">Belum ada pesanan di filter ini</h2>
                <p class="mb-0 mt-1.5 text-[13px] text-muted">Pilih filter lain atau tunggu pesanan baru masuk.</p>
            </div>
        @endforelse
    </div>
@endsection