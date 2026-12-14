<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f7f7f2">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CafePOS — Pesan yang kamu suka')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/storefront.js'])
</head>

<body
    class="min-h-screen bg-cream bg-[radial-gradient(ellipse_at_50%_0%,#fff_0,#f2f3ee_63%)] font-sans text-ink max-[700px]:bg-paper"
    data-payment-gate="{{ in_array(auth()->user()?->role, ['admin', 'cashier'], true) ? '0' : '1' }}">
    <div id="appFrame"
        class="mx-auto min-h-screen w-full max-w-[1180px] bg-paper px-[42px] pb-[70px] shadow-[0_0_80px_#2335290b] max-[960px]:px-7 max-[700px]:px-[18px] max-[700px]:pb-[calc(78px+env(safe-area-inset-bottom))] max-[700px]:shadow-none max-[370px]:px-3.5">
        <header
            class="sticky top-0 z-[15] flex h-[88px] items-center justify-between border-b border-line bg-paper max-[700px]:h-[66px]">
            <a class="inline-flex items-center gap-[11px] text-inherit no-underline" href="#beranda" data-screen="home"
                aria-label="CafePOS Beranda">
                <span
                    class="grid size-[42px] place-items-center rounded-[15px] bg-mint text-forest max-[700px]:size-[37px] max-[700px]:rounded-[13px]"
                    aria-hidden="true">
                    <svg viewBox="0 0 32 32"
                        class="size-[26px] fill-none stroke-current [stroke-linecap:round] [stroke-linejoin:round] [stroke-width:1.8]">
                        <path d="M8 13h15v6a7 7 0 0 1-7 7h-1a7 7 0 0 1-7-7v-6Z" />
                        <path d="M23 15h2a3 3 0 0 1 0 6h-3M12 5c0 2 2 2 2 4m4-4c0 2 2 2 2 4" />
                    </svg>
                </span>
                <span class="grid gap-px">
                    <strong class="font-display text-lg font-extrabold leading-tight max-[700px]:text-base">CafePOS</strong>
                    <small class="text-[10px] text-muted">Good food, good mood</small>
                </span>
            </a>
            <nav class="flex h-full items-center gap-[33px] max-[700px]:hidden" aria-label="Navigasi utama">
                <button
                    class="relative h-full cursor-pointer border-0 bg-none px-0.5 pt-1 text-[13px] font-semibold text-[#737d76] data-[active=true]:text-forest-deep data-[active=true]:after:absolute data-[active=true]:after:inset-x-0 data-[active=true]:after:-bottom-px data-[active=true]:after:h-0.5 data-[active=true]:after:bg-forest"
                    data-screen="home" data-nav>Beranda</button>
                <button
                    class="relative h-full cursor-pointer border-0 bg-none px-0.5 pt-1 text-[13px] font-semibold text-[#737d76] data-[active=true]:text-forest-deep data-[active=true]:after:absolute data-[active=true]:after:inset-x-0 data-[active=true]:after:-bottom-px data-[active=true]:after:h-0.5 data-[active=true]:after:bg-forest"
                    data-screen="menu" data-nav>Menu</button>
                {{-- Pesanan dan riwayat jadi satu halaman: bagi pelanggan isinya
                     sama, daftar pesanannya sendiri. --}}
                <button
                    class="relative h-full cursor-pointer border-0 bg-none px-0.5 pt-1 text-[13px] font-semibold text-[#737d76] data-[active=true]:text-forest-deep data-[active=true]:after:absolute data-[active=true]:after:inset-x-0 data-[active=true]:after:-bottom-px data-[active=true]:after:h-0.5 data-[active=true]:after:bg-forest"
                    data-screen="orders" data-nav>Pesanan</button>
            </nav>
            <div class="flex items-center gap-3">
                @auth
                    @php
                        $dashboardRoute = match (auth()->user()->role) {
                            'admin' => 'admin.dashboard',
                            'cashier' => 'cashier.dashboard',
                            'customer' => 'customer.orders',
                            default => 'home',
                        };
                        $roleLabel = match (auth()->user()->role) {
                            'admin' => 'Admin',
                            'cashier' => 'Kasir',
                            default => 'Pelanggan',
                        };
                    @endphp
                    <a class="max-w-[180px] overflow-hidden text-ellipsis whitespace-nowrap text-[11px] font-bold text-forest-deep no-underline"
                        href="{{ route($dashboardRoute) }}">{{ auth()->user()->name }} · {{ $roleLabel }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button
                            class="cursor-pointer border-0 bg-transparent px-0 py-1.5 text-[10px] text-[#78837b]"
                            type="submit">Keluar</button></form>
                @else
                    <a class="max-w-[180px] overflow-hidden text-ellipsis whitespace-nowrap text-[11px] font-bold text-forest-deep no-underline"
                        href="{{ route('login') }}">Masuk</a>
                @endauth
                {{-- Di layar besar keranjang dibuka sebagai halaman penuh: panel
                     ringkasan beserta tombol checkout-nya hidup di sana. Popup
                     keranjang hanya untuk navigasi bawah di ponsel. --}}
                <button
                    class="relative grid size-[42px] cursor-pointer place-items-center rounded-full border border-line bg-white max-[700px]:size-[38px]"
                    data-screen="cart" aria-label="Buka keranjang">
                    <svg viewBox="0 0 24 24"
                        class="size-5 fill-none stroke-current [stroke-linecap:round] [stroke-linejoin:round] [stroke-width:1.6]">
                        <path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L21 8H6" />
                        <circle cx="10" cy="20" r="1" />
                        <circle cx="18" cy="20" r="1" />
                    </svg>
                    <span data-cart-count
                        class="absolute -right-[3px] -top-[3px] grid h-[17px] min-w-[17px] place-items-center rounded-[20px] bg-forest text-[10px] text-white">0</span>
                </button>
            </div>
        </header>

        <main class="pb-11 max-[700px]:pb-[15px]">
            @yield('content')
        </main>

        <nav class="hidden max-[700px]:fixed max-[700px]:inset-x-0 max-[700px]:bottom-0 max-[700px]:z-10 max-[700px]:grid max-[700px]:h-[calc(61px+env(safe-area-inset-bottom))] max-[700px]:grid-cols-5 max-[700px]:border-t max-[700px]:border-line max-[700px]:bg-white/95 max-[700px]:px-2 max-[700px]:pt-1.5 max-[700px]:pb-[env(safe-area-inset-bottom)] max-[700px]:backdrop-blur-xl"
            aria-label="Navigasi bawah">
            <button data-screen="home" data-nav
                class="grid min-w-0 cursor-pointer content-center justify-items-center gap-[3px] border-0 bg-none text-[#9ca69f] data-[active=true]:text-forest">
                <span class="grid h-[22px] place-items-center text-[22px] leading-none">⌂</span>
                <small class="text-[8px]">Beranda</small>
            </button>
            <button data-screen="menu" data-nav
                class="grid min-w-0 cursor-pointer content-center justify-items-center gap-[3px] border-0 bg-none text-[#9ca69f] data-[active=true]:text-forest">
                <span class="grid h-[22px] place-items-center text-[22px] leading-none">☷</span>
                <small class="text-[8px]">Menu</small>
            </button>
            <button data-cart-sheet-open
                class="grid min-w-0 cursor-pointer content-center justify-items-center gap-[3px] border-0 bg-none text-[#9ca69f]"
                aria-label="Buka keranjang">
                <span class="relative grid h-[22px] place-items-center text-[22px] leading-none">▤<i
                        data-cart-count
                        class="absolute -right-[6px] top-0 grid h-[15px] min-w-[15px] place-items-center rounded-[20px] bg-forest text-[9px] not-italic text-white">0</i></span>
                <small class="text-[8px]">Keranjang</small>
            </button>
            <button data-screen="orders" data-nav
                class="grid min-w-0 cursor-pointer content-center justify-items-center gap-[3px] border-0 bg-none text-[#9ca69f] data-[active=true]:text-forest">
                <span class="relative grid h-[22px] place-items-center text-[22px] leading-none">▤<i
                        data-order-dot
                        class="absolute -right-[3px] top-0 size-1.5 rounded-full border border-white bg-apricot"></i></span>
                <small class="text-[8px]">Pesanan</small>
            </button>
            <button data-screen="profile" data-nav
                class="grid min-w-0 cursor-pointer content-center justify-items-center gap-[3px] border-0 bg-none text-[#9ca69f] data-[active=true]:text-forest">
                <span class="grid h-[22px] place-items-center text-[22px] leading-none">♙</span>
                <small class="text-[8px]">Akun</small>
            </button>
        </nav>

        <div id="toast" role="status" aria-live="polite"
            class="pointer-events-none fixed left-1/2 top-[calc(100px+env(safe-area-inset-top))] z-30 w-[min(440px,calc(100vw-32px))] -translate-x-1/2 -translate-y-2 rounded-[7px] border border-[#5b8d70] bg-forest-deep py-[15px] pl-11 pr-[18px] text-center text-sm font-bold leading-snug text-white opacity-0 shadow-[0_8px_26px_#1c30274d] transition duration-200 max-[700px]:top-[calc(76px+env(safe-area-inset-top))] before:absolute before:left-[15px] before:top-1/2 before:grid before:size-5 before:-translate-y-1/2 before:place-items-center before:rounded-full before:bg-white before:text-[13px] before:font-extrabold before:text-forest-deep before:content-['✓'] data-[visible=true]:translate-y-0 data-[visible=true]:opacity-100 data-[error=true]:bg-rust data-[error=true]:before:text-rust data-[error=true]:before:content-['!']">
        </div>
    </div>
</body>

</html>