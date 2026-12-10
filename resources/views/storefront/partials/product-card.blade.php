<article class="min-w-0 overflow-hidden rounded border border-[#ebede8] bg-white transition hover:-translate-y-[3px] hover:shadow-[0_9px_24px_#26372b10] group"
    data-product data-id="{{ $product['id'] }}" data-name="{{ $product['name'] }}"
    data-price="{{ $product['price'] }}" data-stock="{{ $product['stock'] }}"
    data-category="{{ $product['category'] }}"
    data-search="{{ strtolower($product['name'] . ' ' . $product['description']) }}">
    <div class="relative overflow-hidden bg-[#e7e5dc] {{ $ratio ?? 'aspect-[1.24]' }} max-[700px]:aspect-[1.33]">
        <img src="{{ $product->imageUrl() }}" alt="{{ $product['name'] }}" loading="lazy"
            class="block size-full object-cover transition duration-500 group-hover:scale-[1.04]">
        <span
            class="absolute left-[9px] top-[9px] rounded-sm bg-white/95 px-[7px] py-[5px] text-[8px] font-bold text-[#46534a] max-[700px]:left-[7px] max-[700px]:top-[7px] max-[700px]:px-1.5 max-[700px]:py-1">{{ $product['category'] }}</span>
        <button
            class="absolute bottom-[9px] right-[9px] size-[29px] cursor-pointer rounded-full border-0 bg-forest text-[21px] leading-none text-white transition hover:scale-110 hover:bg-forest-deep disabled:cursor-not-allowed disabled:opacity-45 max-[700px]:bottom-[7px] max-[700px]:right-[7px] max-[700px]:size-[27px]"
            data-add="{{ $product['id'] }}" aria-label="Tambah {{ $product['name'] }}"
            {{ $product['stock'] < 1 ? 'disabled' : '' }}>+</button>
    </div>
    <div class="px-3 pb-[13px] pt-[11px] max-[700px]:px-2.5 max-[700px]:pb-[11px] max-[700px]:pt-[9px]">
        <h3
            class="mb-1 overflow-hidden text-ellipsis whitespace-nowrap font-display text-xs font-bold leading-snug max-[700px]:text-[11px]">
            {{ $product['name'] }}</h3>
        <p
            class="mb-2 min-h-[26px] overflow-hidden text-[9px] leading-[1.4] text-[#939b94] max-[700px]:min-h-[25px] max-[700px]:text-[8px]">
            {{ $product['description'] }}</p>
        <strong class="text-[11px] text-forest-deep max-[700px]:text-[10px]">Rp
            {{ number_format($product['price'], 0, ',', '.') }}</strong>
    </div>
</article>