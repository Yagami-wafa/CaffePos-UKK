@php
    $user = auth()->user();
    $nav = match ($user?->role) {
        'admin' => [
            ['route' => 'admin.dashboard', 'label' => 'Stok & menu', 'match' => 'admin.dashboard'],
            ['route' => 'admin.orders.index', 'label' => 'Riwayat pesanan', 'match' => 'admin.orders.*'],
            ['route' => 'admin.shifts.index', 'label' => 'Shift kasir', 'match' => 'admin.shifts.*'],
            ['route' => 'admin.users.index', 'label' => 'Akun', 'match' => 'admin.users.*'],
        ],
        'cashier' => [
            ['route' => 'cashier.shift.index', 'label' => 'Shift', 'match' => 'cashier.shift.*'],
            ['route' => 'cashier.dashboard', 'label' => 'Pesanan', 'match' => 'cashier.dashboard'],
        ],
        default => [
            ['route' => 'customer.orders', 'label' => 'Riwayat saya', 'match' => 'customer.orders'],
        ],
    };
    $homeRoute = match ($user?->role) {
        'admin' => 'admin.dashboard',
        'cashier' => 'cashier.dashboard',
        default => 'home',
    };
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — CafePOS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/pos.js'])
</head>

<body class="min-h-screen bg-paper font-sans text-ink">
    <header class="sticky top-0 z-20 border-b border-line bg-paper/95 backdrop-blur">
        <div class="mx-auto flex min-h-[68px] w-[min(100%-24px,1180px)] items-center justify-between gap-3 max-[650px]:min-h-[60px]">
            <a class="inline-flex shrink-0 items-center gap-[11px] text-inherit no-underline" href="{{ route($homeRoute) }}">
                <span class="grid gap-px">
                    <strong class="font-display text-lg font-extrabold leading-tight max-[400px]:text-base">CafePOS</strong>
                    <small class="text-[10px] text-muted">{{ $user?->roleLabel() ?? 'Panel' }}</small>
                </span>
            </a>
            <div class="flex min-w-0 items-center gap-2 text-[13px] text-[#647068] max-[650px]:gap-1.5">
                <span class="hidden truncate text-xs sm:inline max-w-[180px]">{{ $user?->name }}</span>
                @if ($user?->role === 'admin')
                    <span class="badge-info hidden sm:inline-flex">Pemilik</span>
                @elseif ($user?->role === 'cashier')
                    <span class="badge-success hidden sm:inline-flex">Kasir</span>
                @endif
                <a href="{{ route('home') }}" class="btn-secondary btn-sm">Toko</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn-secondary btn-sm" type="submit">Keluar</button>
                </form>
            </div>
        </div>
        @if (count($nav) > 1)
            <nav class="no-scrollbar mx-auto flex w-[min(100%-24px,1180px)] gap-1 overflow-x-auto" aria-label="Navigasi panel">
                @foreach ($nav as $item)
                    @php $active = request()->routeIs($item['match']); @endphp
                    <a href="{{ route($item['route']) }}"
                        class="-mb-px shrink-0 border-b-2 px-3 py-2.5 text-xs font-bold whitespace-nowrap no-underline {{ $active ? 'border-forest text-forest-deep' : 'border-transparent text-[#7c867e] hover:text-ink' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        @endif
    </header>

    <main class="mx-auto w-[min(100%-24px,1180px)] py-6 pb-20 max-[650px]:py-5">
        @if (session('status'))
            <div class="mb-4 rounded border border-[#d5e8d9] bg-[#eef7ef] px-4 py-3 text-[13px] text-forest-deep" role="status">
                {{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 rounded border border-[#f0d2cf] bg-[#fff3f1] px-4 py-3 text-[13px] text-[#9c3932]" role="alert">
                {{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded border border-[#f0d2cf] bg-[#fff3f1] px-4 py-3 text-[13px] text-[#9c3932]" role="alert">
                <strong class="block">{{ $errors->count() }} data perlu diperbaiki:</strong>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>

</html>