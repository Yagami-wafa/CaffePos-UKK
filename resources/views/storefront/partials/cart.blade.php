<section id="screen-cart" data-screen-section hidden
    class="animate-arrive min-h-[calc(100vh-202px)] pt-[37px] max-[700px]:min-h-[calc(100dvh-152px)] max-[700px]:pt-[25px]">
    <div class="mb-6 flex items-center justify-start gap-[13px] max-[700px]:mb-[19px] max-[700px]:gap-2.5">
        <button data-back aria-label="Kembali"
            class="grid size-9 flex-none cursor-pointer place-items-center rounded-full border border-line bg-white text-lg max-[700px]:size-[33px]">←</button>
        <div>
            <p class="mb-1 text-[9px] font-bold text-[#88928a] max-[700px]:text-[8px]">HAMPIR JADI</p>
            <h1 id="cartTitle"
                class="m-0 font-display text-[23px] font-extrabold leading-[1.22] max-[700px]:text-[21px]">Keranjang</h1>
        </div>
        <button data-clear-cart hidden
            class="ml-auto cursor-pointer border-0 bg-none p-0 text-[11px] font-bold text-forest max-[700px]:text-[9px]">Kosongkan</button>
    </div>

    <div id="cartLayout"
        class="grid grid-cols-[minmax(0,1.5fr)_minmax(270px,.8fr)] items-start gap-[23px] max-[700px]:flex max-[700px]:flex-col max-[700px]:gap-3.5">
        <div id="cartItems" class="grid gap-2.5 max-[700px]:w-full"></div>
        <div id="cartSummaryHost" class="max-[700px]:w-full">
            @include('storefront.partials.cart-summary')
        </div>
    </div>

    <div id="emptyCart" hidden class="mx-auto mt-[75px] max-w-[400px] text-center">
        <span class="mx-auto mb-[17px] grid size-14 place-items-center rounded-full bg-mint text-[27px] text-forest">＋</span>
        <h2 class="mb-[7px] font-display text-lg font-extrabold">Keranjangmu masih kosong</h2>
        <p class="mb-[18px] text-[11px] text-muted">Yuk, pilih minuman favoritmu dulu.</p>
        <button data-screen="menu"
            class="mx-auto flex min-h-[46px] min-w-[165px] cursor-pointer items-center justify-center gap-[15px] rounded-sm border-0 bg-forest px-[15px] py-[11px] text-[11px] font-bold text-white hover:bg-forest-deep">Lihat
            menu <span class="text-[15px]">→</span></button>
    </div>
</section>

{{-- Popup keranjang: panel naik dari bawah supaya pelanggan tidak perlu
     menggulir ke atas saat belanja dari navigasi bawah. Isinya dipindahkan
     dari panel ringkasan oleh storefront.js. --}}
<div id="cartSheet" data-cart-sheet data-open="false" hidden
    class="fixed inset-0 z-30" role="dialog" aria-modal="true" aria-labelledby="cartSheetTitle">
    <button type="button" data-sheet-dismiss aria-label="Tutup keranjang"
        class="absolute inset-0 cursor-pointer border-0 bg-[#1c2b231f] opacity-0 transition-opacity duration-250 data-[open=true]:opacity-100"></button>
    <div data-sheet-panel data-open="false"
        class="absolute inset-x-0 bottom-0 flex max-h-[86dvh] flex-col rounded-t-[18px] border-t border-line bg-paper py-[18px] shadow-[0_-12px_34px_#1c302726] transition-transform duration-300 ease-[cubic-bezier(.2,.7,.2,1)] translate-y-full data-[open=true]:translate-y-0 max-[700px]:max-h-[86dvh]">
        <div class="mx-auto mb-3 h-1 w-11 flex-none rounded-full bg-[#d8ded6]"></div>
        <div class="mb-3.5 flex flex-none items-center justify-between px-[18px] max-[370px]:px-3.5">
            <h2 id="cartSheetTitle" class="m-0 font-display text-base font-extrabold">Keranjang
                <span data-summary-count class="ml-1 font-sans text-[10px] font-normal text-muted">0 item</span>
            </h2>
            <button type="button" data-sheet-dismiss aria-label="Tutup keranjang"
                class="size-8 cursor-pointer rounded-full border border-line bg-white text-base leading-none">×</button>
        </div>
        <div data-sheet-body
            class="min-h-0 flex-1 overflow-y-auto px-[18px] pb-[calc(18px+env(safe-area-inset-bottom))] max-[370px]:px-3.5">
            <div data-sheet-items class="grid gap-2.5"></div>
            <div data-sheet-summary></div>
        </div>
    </div>
</div>
