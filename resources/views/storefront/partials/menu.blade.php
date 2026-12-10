<section id="screen-menu" data-screen-section hidden
    class="animate-arrive min-h-[calc(100vh-202px)] pt-[37px] max-[700px]:min-h-[calc(100dvh-152px)] max-[700px]:pt-[25px]">
    <div class="mb-6 flex items-end justify-between max-[700px]:mb-[19px]">
        <div>
            <p class="mb-[7px] text-[9px] font-bold text-[#88928a] max-[700px]:text-[8px]">PILIH YANG KAMU SUKA</p>
            <h1 id="menuTitle"
                class="m-0 font-display text-[28px] font-extrabold leading-[1.22] max-[700px]:text-[25px]">Menu kami</h1>
        </div>
        <span class="text-[10px] text-muted">{{ count($products) }} pilihan</span>
    </div>
    <label class="flex h-12 items-center gap-[11px] rounded border border-[#e8ebe5] bg-white px-3.5 max-[700px]:h-[45px]">
        <svg viewBox="0 0 24 24" class="size-[18px] fill-none stroke-[#89948c] [stroke-linecap:round] [stroke-width:1.7]">
            <circle cx="11" cy="11" r="7" />
            <path d="m16 16 4 4" />
        </svg>
        <input id="menuSearch" type="search" placeholder="Cari kopi, teh, camilan..." autocomplete="off"
            class="w-full border-0 bg-none text-xs text-ink outline-0 placeholder:text-[#a2aaa4]">
        <kbd class="flex-none rounded-sm border border-[#edf0ea] px-1.5 py-1 font-sans text-[9px] text-[#9aa39b]">⌘ K</kbd>
    </label>
    <div class="no-scrollbar -mx-0.5 mb-[22px] mt-[17px] flex gap-2 overflow-auto p-0.5 max-[700px]:mb-[18px] max-[700px]:mt-[13px]"
        role="group" aria-label="Filter kategori">
        @foreach (['Semua', 'Kopi', 'Non Kopi', 'Teh', 'Makanan'] as $category)
            <button data-filter="{{ $category }}" data-filter-chip
                class="flex-none cursor-pointer rounded-sm border border-[#e7ebe4] bg-white px-[13px] py-2 text-[10px] font-semibold text-[#68746b] data-[selected=true]:border-forest data-[selected=true]:bg-forest data-[selected=true]:text-white max-[700px]:px-[11px]">{{ $category }}</button>
        @endforeach
    </div>
    <div class="mb-[11px] flex justify-between text-[10px] text-[#758078]"><span data-menu-label
            class="font-bold text-ink">Semua menu</span><span>Harga termasuk pajak</span></div>
    <div class="grid grid-cols-4 gap-x-[15px] gap-y-[17px] max-[960px]:grid-cols-3 max-[700px]:grid-cols-2 max-[700px]:gap-x-2.5 max-[700px]:gap-y-[11px]">
        @foreach ($products as $product)
            @include('storefront.partials.product-card', ['ratio' => 'aspect-[1.3] max-[700px]:aspect-[1.18]'])
        @endforeach
    </div>
    <p id="emptySearch" hidden class="px-2.5 py-[50px] text-center text-xs text-muted">Menu yang kamu cari belum ada. Coba
        kata kunci lain.</p>
</section>