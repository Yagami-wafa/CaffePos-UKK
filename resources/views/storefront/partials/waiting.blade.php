<section id="screen-waiting" data-screen-section hidden
    class="animate-arrive min-h-[calc(100vh-202px)] pt-[37px] max-[700px]:min-h-[calc(100dvh-152px)] max-[700px]:pt-[25px]">
    <div class="mx-auto mt-6 max-w-[510px] rounded-[5px] border border-line bg-white p-8 text-center max-[700px]:p-6">
        <div
            class="relative mx-auto mb-[13px] grid size-[120px] place-items-center rounded-full bg-[radial-gradient(circle,#fdf1dd_0,#f4f2e9_68%,#f8f8f4_69%)] max-[700px]:size-[100px]">
            <span class="text-[52px] max-[700px]:text-[44px]">🧾</span>
            <span
                class="absolute bottom-[6px] right-[6px] grid size-[34px] place-items-center rounded-full border-[3px] border-white bg-apricot text-base text-white">◷</span>
        </div>
        <p class="mb-1.5 text-[9px] font-bold text-apricot max-[700px]:text-[8px]">MENUNGGU VERIFIKASI PEMBAYARAN</p>
        <h1 id="waitingTitle" class="mb-[7px] font-display text-xl font-extrabold leading-tight max-[700px]:text-lg">
            Pesananmu sedang diverifikasi kasir</h1>
        <p class="mb-5 text-[11px] leading-relaxed text-muted" id="waitingCopy">Selesaikan pembayaran di kasir, lalu kasir
            akan menandai pesananmu <strong>Lunas</strong>. Halaman ini otomatis diperbarui.</p>

        <div class="mb-[18px] grid grid-cols-3 gap-[11px] rounded border border-line bg-paper px-3 py-[15px] text-left max-[700px]:gap-[7px] max-[370px]:grid-cols-1">
            <div class="grid gap-1.5"><span class="text-[8px] text-muted">No. pesanan</span><strong
                    class="text-[10px]" id="waitingOrderNumber">#CS-0001</strong></div>
            <div class="grid gap-1.5 border-l border-line pl-[11px] max-[370px]:border-0 max-[370px]:p-0"><span
                    class="text-[8px] text-muted">Nama</span><strong class="text-[10px]"
                    id="waitingCustomerName">-</strong></div>
            <div class="grid gap-1.5 border-l border-line pl-[11px] max-[370px]:border-0 max-[370px]:p-0"><span
                    class="text-[8px] text-muted">Tagihan</span><strong class="text-[10px]"
                    id="waitingTotal">Rp 0</strong></div>
        </div>

        <div data-qris-wrap hidden class="mb-[18px]">
            <x-qris />
        </div>

        <div class="mb-[18px] text-left">
            <x-payment-proof />
        </div>
        <div data-non-qris-wrap hidden
            class="mb-[18px] flex items-center gap-2.5 rounded border border-[#dfece2] bg-[#eff6f0] p-3 text-left">
            <span class="grid size-6 flex-none place-items-center rounded-full bg-forest text-xs text-white">✓</span>
            <span class="grid gap-[3px]"><strong class="text-[10px]">Bayar di kasir</strong><small
                    class="text-[9px] text-[#718078]">Tunjukkan nomor pesanan ini ke kasir, lalu kasir menandai
                    lunas.</small></span>
        </div>

        <div class="mb-[18px] flex items-center gap-2.5 rounded border border-[#f3e2cd] bg-[#fdf6ec] p-3 text-left">
            <span class="grid size-6 flex-none place-items-center rounded-full bg-apricot text-xs text-white">!</span>
            <span class="grid gap-[3px]"><strong class="text-[10px] text-[#8a5a2c]">Halaman lain dikunci sementara</strong><small
                    class="text-[9px] text-[#9a7b5a]">Kamu bisa menjelajah menu lagi setelah pembayaran diverifikasi
                    kasir.</small></span>
        </div>

        <button id="waitingRefresh"
            class="flex min-h-[46px] w-full cursor-pointer items-center justify-center gap-3 rounded-sm border-0 bg-forest px-[15px] py-[11px] text-[11px] font-bold text-white hover:bg-forest-deep disabled:cursor-not-allowed disabled:opacity-45">Perbarui
            status <span class="text-[15px]">⟳</span></button>
        <p class="mb-0 mt-2.5 text-[9px] text-[#98a199]">Status diperiksa otomatis setiap 8 detik.</p>
    </div>
</section>