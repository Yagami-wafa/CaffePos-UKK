<section id="screen-orders" data-screen-section hidden
    class="animate-arrive min-h-[calc(100vh-202px)] pt-[37px] max-[700px]:min-h-[calc(100dvh-152px)] max-[700px]:pt-[25px]">
    <div class="mb-6 flex items-end justify-between max-[700px]:mb-[19px]">
        <div>
            <p class="mb-[7px] text-[9px] font-bold text-[#88928a] max-[700px]:text-[8px]">PESANAN &amp; RIWAYAT</p>
            <h1 id="orderTitle"
                class="m-0 font-display text-[28px] font-extrabold leading-[1.22] max-[700px]:text-[25px]">Pesanan</h1>
            <p class="mb-0 mt-1.5 text-[11px] text-muted">Semua pesananmu di perangkat ini — yang aktif maupun yang
                sudah lewat.</p>
        </div>
        <span id="orderStatusChip"
            class="rounded-sm border border-[#e8ebe5] bg-white px-[9px] py-[7px] text-[9px] text-[#829087] data-[active=true]:border-[#d9ecdf] data-[active=true]:bg-[#edf7f0] data-[active=true]:text-forest">Belum
            ada</span>
    </div>

    {{-- Daftar pesanan. Ketuk salah satu untuk melihat statusnya. --}}
    <div id="ordersListView">
        <div id="ordersList" class="grid gap-2.5"></div>

        <div id="ordersEmpty" hidden class="mx-auto mt-[75px] max-w-[400px] text-center">
            <span class="mx-auto mb-[17px] grid size-14 place-items-center rounded-full bg-mint text-[27px] text-forest">◷</span>
            <h2 class="mb-[7px] font-display text-lg font-extrabold">Belum ada pesanan</h2>
            <p class="mb-[18px] text-[11px] text-muted">Pesananmu akan muncul di sini setelah checkout.</p>
            <button data-screen="menu"
                class="mx-auto flex min-h-[46px] min-w-[165px] cursor-pointer items-center justify-center gap-[15px] rounded-sm border-0 bg-forest px-[15px] py-[11px] text-[11px] font-bold text-white hover:bg-forest-deep">Pesan
                sekarang <span class="text-[15px]">→</span></button>
        </div>
    </div>

    {{-- Daftar seluruh pesanan di perangkat ini (termasuk tamu). Digabung ke
         sini karena bagi pelanggan isinya sama dengan "riwayat". --}}
    <div id="ordersDeviceList" hidden class="mt-8 border-t border-line pt-5">
        <p class="mb-[7px] text-[9px] font-bold text-[#88928a] max-[700px]:text-[8px]">RIWAYAT DI PERANGKAT INI</p>
        <h2 class="mb-3 font-display text-base font-extrabold">Semua pesanan perangkat ini</h2>
        <div class="grid gap-2.5" data-history-list></div>
        <div id="emptyDeviceOrders" hidden class="mx-auto mt-5 max-w-[400px] text-center text-[11px] text-muted">
            Belum ada riwayat lain di perangkat ini.
        </div>
    </div>

    {{-- Status satu pesanan yang dipilih dari daftar di atas. --}}
    <div id="ordersDetail" hidden class="mx-auto mt-1 max-w-[510px]">
        <button data-orders-back
            class="mb-3 inline-flex cursor-pointer items-center gap-2 border-0 bg-none p-0 text-[10px] font-bold text-forest">←
            Semua pesanan</button>

        <div class="text-center">
            <div
                class="relative mx-auto my-[5px] mb-[13px] grid size-40 place-items-center rounded-full bg-[radial-gradient(circle,#f4e9d4_0,#f2f0e7_65%,#f8f8f4_66%)] max-[700px]:size-[140px]">
                <span class="absolute top-[17px] text-[28px] text-[#bd9678]">♨</span>
                <span class="relative z-[1] text-[68px] text-[#a86b41] [filter:sepia(.3)]">☕</span>
                <span
                    class="absolute bottom-[15px] right-[10px] z-[2] grid size-[35px] place-items-center rounded-full border-[3px] border-paper bg-forest text-lg text-white"
                    id="statusBadge">◷</span>
            </div>
            <p id="statusOverline"
                class="mb-1.5 flex items-center justify-center gap-[7px] text-[9px] font-bold text-forest max-[700px]:text-[8px]">
                MENUNGGU VERIFIKASI PEMBAYARAN</p>
            <h2 id="statusTitle"
                class="mb-[7px] font-display text-[19px] font-extrabold leading-tight max-[700px]:text-[17px]">Pesananmu menunggu
                verifikasi kasir</h2>
            <p id="statusDescription" class="mb-[21px] text-[11px] text-muted">Kasir akan segera memeriksa pesananmu.</p>
        </div>

        <div class="mb-3 grid grid-cols-3 gap-[11px] rounded border border-line bg-white px-3 py-[15px] text-left max-[700px]:gap-[7px] max-[700px]:px-2.5 max-[700px]:py-[13px] max-[370px]:grid-cols-1">
            <div class="grid gap-1.5">
                <span class="text-[8px] text-muted max-[700px]:text-[7px]">No. pesanan</span>
                <strong class="text-[10px] max-[700px]:text-[9px]" id="orderNumber">#CS-0001</strong>
            </div>
            <div class="grid gap-1.5 border-l border-line pl-[11px] max-[700px]:pl-[7px] max-[370px]:border-0 max-[370px]:p-0">
                <span class="text-[8px] text-muted max-[700px]:text-[7px]">Nama pemanggilan</span>
                <strong class="text-[10px] max-[700px]:text-[9px]" id="displayCustomerName">-</strong>
            </div>
            <div class="grid gap-1.5 border-l border-line pl-[11px] max-[700px]:pl-[7px] max-[370px]:border-0 max-[370px]:p-0">
                <span class="text-[8px] text-muted max-[700px]:text-[7px]">Total</span>
                <strong class="text-[10px] max-[700px]:text-[9px]" id="orderTotal">Rp 0</strong>
            </div>
        </div>

        <div data-qris-wrap hidden class="mb-[15px]">
            <x-qris />
        </div>

        <x-payment-proof />
        <div data-non-qris-wrap hidden
            class="mb-[15px] flex items-center gap-2.5 rounded border border-[#f3e2cd] bg-[#fdf6ec] p-3 text-left">
            <span class="grid size-6 flex-none place-items-center rounded-full bg-apricot text-xs text-white">!</span>
            <span class="grid gap-[3px]"><strong class="text-[10px] text-[#8a5a2c]">Bayar di kasir</strong><small
                    class="text-[9px] text-[#9a7b5a]">Tunjukkan nomor pesanan ini ke kasir untuk menyelesaikan
                    pembayaran.</small></span>
        </div>

        <div
            class="mb-[15px] flex items-center gap-2.5 rounded border border-[#dfece2] bg-[#eff6f0] p-3 text-left"
            id="paymentNote">
            <span class="grid size-6 flex-none place-items-center rounded-full bg-forest text-xs text-white">✓</span>
            <span class="grid gap-[3px]"><strong class="text-[10px]" id="paymentNoteTitle">Bayar di kasir</strong><small
                    class="text-[9px] text-[#718078]" id="paymentNoteCopy">Tunjukkan nomor pesanan ini ke kasir untuk
                    menyelesaikan pembayaran.</small></span>
        </div>

        <button data-screen="menu"
            class="min-h-10 w-full cursor-pointer rounded-sm border border-[#b9d4c1] bg-transparent text-[10px] font-bold text-forest">Pesan
            lagi <span class="ml-2">↗</span></button>
        <button id="refreshOrderStatus"
            class="mt-[11px] w-full cursor-pointer border-0 bg-none text-[9px] text-[#8b948c] underline">Perbarui status
            pesanan</button>
    </div>
</section>
