@extends('layouts.panel')

@section('title', 'Riwayat Pesanan')

@section('content')
    <div class="section-head">
        <div>
            <p class="mb-1 text-[9px] font-bold text-[#88928a]">AKUN PELANGGAN</p>
            <h1 class="m-0 font-display text-2xl font-extrabold leading-tight max-[650px]:text-xl">Riwayat pesanan</h1>
            <p class="m-0 mt-1 text-sm text-muted">Semua pesanan yang dibuat dengan akun {{ auth()->user()->email }}.</p>
        </div>
        <a href="{{ route('home') }}" class="btn-secondary">← Ke kafe</a>
    </div>

    <div class="mb-4 grid grid-cols-4 gap-3 max-[960px]:grid-cols-2 max-[400px]:grid-cols-1">
        @foreach ([
            ['label' => 'Semua', 'value' => $counts['all']],
            ['label' => 'Belum bayar', 'value' => $counts['unpaid']],
            ['label' => 'Diproses', 'value' => $counts['preparing']],
            ['label' => 'Selesai', 'value' => $counts['completed']],
        ] as $tile)
            <div class="surface p-4">
                <span class="text-[10px] font-bold text-muted">{{ $tile['label'] }}</span>
                <strong class="mt-1 block font-display text-2xl font-extrabold">{{ $tile['value'] }}</strong>
            </div>
        @endforeach
    </div>

    <nav class="no-scrollbar mb-4 flex gap-2 overflow-x-auto" aria-label="Filter status">
        @foreach (['' => 'Semua', 'unpaid' => 'Belum bayar', 'preparing' => 'Diproses', 'completed' => 'Selesai'] as $value => $label)
            <a href="{{ route('customer.orders', $value === '' ? [] : ['stage' => $value]) }}"
                class="{{ $stage === $value ? 'badge-success' : 'badge-neutral' }} no-underline">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="grid gap-3">
        @forelse ($orders as $order)
            <article class="card max-[650px]:p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <span class="text-[9px] font-bold text-[#88928a]">{{ $order->order_number }}</span>
                        <h2 class="m-0 font-display text-base font-bold">{{ $order->customer_name }}</h2>
                    </div>
                    <x-stage-badge :order="$order" />
                </div>

                <ul class="my-3 grid grid-cols-4 list-none gap-2 p-0 max-[960px]:grid-cols-3 max-[700px]:grid-cols-2">
                    @foreach ($order->items as $item)
                        <li class="surface flex items-center gap-2 p-2">
                            @if ($item->product)
                                <img src="{{ $item->product->imageUrl() }}" alt="" loading="lazy"
                                    class="size-11 flex-none rounded object-cover bg-[#e7e5dc]">
                            @else
                                <span class="grid size-11 flex-none place-items-center rounded bg-[#e7e5dc] text-[10px] text-muted">—</span>
                            @endif
                            <span class="min-w-0">
                                <strong class="block truncate text-[11px]">{{ $item->product_name }}</strong>
                                <small class="text-[10px] text-muted">× {{ $item->quantity }}</small>
                            </span>
                        </li>
                    @endforeach
                </ul>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3 text-[11px] text-muted">
                    <span>{{ $order->payment }} · {{ $order->created_at->format('d/m/Y H:i') }}</span>
                    <strong class="text-ink">Total Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
                </div>
                <p class="mb-0 mt-2 text-[11px] text-muted">{{ $order->stageDescription() }}</p>
            </article>
        @empty
            <div class="card p-8 text-center">
                <h2 class="m-0 font-display text-base font-bold">Belum ada pesanan di filter ini</h2>
                <p class="mb-0 mt-1.5 text-[13px] text-muted">Pesanan yang kamu buat akan muncul di sini.</p>
            </div>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <div class="mt-5">{{ $orders->links() }}</div>
    @endif
@endsection