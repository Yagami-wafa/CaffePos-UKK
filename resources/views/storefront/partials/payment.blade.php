<section id="screen-payment" data-screen-section hidden
    class="animate-arrive relative min-h-[calc(100vh-202px)] pb-[105px] pt-[37px] max-[700px]:min-h-[calc(100dvh-152px)] max-[700px]:pb-[104px] max-[700px]:pt-[25px]">
    <div class="mb-6 flex items-center justify-start gap-[13px] max-[700px]:mb-[19px] max-[700px]:gap-2.5">
        <button data-back aria-label="Kembali"
            class="grid size-9 flex-none cursor-pointer place-items-center rounded-full border border-line bg-white text-lg max-[700px]:size-[33px]">←</button>
        <div>
            <p class="mb-1 text-[9px] font-bold text-[#88928a] max-[700px]:text-[8px]">LANGKAH 1 DARI 2</p>
            <h1 id="paymentTitle"
                class="m-0 font-display text-[23px] font-extrabold leading-[1.22] max-[700px]:text-[21px]">Pembayaran</h1>
        </div>
        <span class="ml-auto text-[10px] text-muted">01 / 02</span>
    </div>

    <div
        class="flex items-center justify-between rounded border border-line bg-white px-[20px] py-[18px] max-[700px]:p-4">
        <div class="grid gap-1"><span class="text-[10px] text-muted">Total pembayaran</span><strong data-total
                class="font-display text-[21px] font-extrabold max-[700px]:text-[19px]">Rp 0</strong></div>
        <span class="flex gap-1.5 rounded-sm bg-mint px-2.5 py-2 text-[10px] font-bold text-forest"><span>▤</span> <span
                data-summary-count>0 item</span></span>
    </div>

    <p class="mb-[11px] mt-[25px] text-xs font-bold max-[700px]:mt-[21px]">Pilih metode pembayaran</p>
    <div class="grid gap-[9px]">
        @foreach ([['Tunai', 'Bayar langsung di kasir', '▣', ''], ['QRIS', 'Scan dengan aplikasi pembayaran', 'QR', 'qris'], ['Kartu debit', 'Visa, Mastercard, dan lainnya', '▤', 'card']] as [$method, $hint, $icon, $variant])
            <label data-payment-option class="flex min-h-[66px] cursor-pointer items-center gap-3 rounded border border-line bg-white px-[13px] py-[11px] data-[selected=true]:border-[#63a27d] data-[selected=true]:shadow-[inset_0_0_0_1px_#63a27d]">
                <input type="radio" name="payment" value="{{ $method }}" class="pointer-events-none absolute opacity-0"
                    @checked($loop->first)>
                <span
                    class="grid size-[37px] flex-none place-items-center rounded-sm bg-[#edf7f0] text-base text-forest {{ $variant === 'qris' ? 'text-[10px] font-extrabold' : '' }} {{ $variant === 'card' ? 'bg-[#fcf0e8] text-[#b4734d]' : '' }}">{{ $icon }}</span>
                <span class="grid gap-[3px]"><strong class="text-[11px]">{{ $method }}</strong><small
                        class="text-[9px] text-muted">{{ $hint }}</small></span>
                <span data-radio-mark class="ml-auto size-[17px] rounded-full border-[1.5px] border-[#d2d9d3]"></span>
            </label>
        @endforeach
    </div>

    <div
        class="absolute inset-x-0 bottom-0 z-[4] bg-[linear-gradient(0deg,#f8f8f4_80%,#f8f8f400)] pt-[17px] max-[700px]:fixed max-[700px]:bottom-[calc(58px+env(safe-area-inset-bottom))] max-[700px]:px-[18px] max-[700px]:pb-3 max-[700px]:pt-3.5">
        <button data-screen="name"
            class="flex min-h-[46px] w-full cursor-pointer items-center justify-center gap-[15px] rounded-sm border-0 bg-forest px-[15px] py-[11px] text-[11px] font-bold text-white hover:bg-forest-deep">Lanjutkan
            <span class="text-[15px]">→</span></button>
        <p class="mb-0 mt-[9px] text-center text-[9px] text-[#96a098]">🔒 Transaksi aman dan nyaman</p>
    </div>
</section>