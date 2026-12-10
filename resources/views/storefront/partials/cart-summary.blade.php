{{-- Panel ringkasan + tombol lanjut. Dipindahkan oleh storefront.js ke
     dalam popup keranjang di layar kecil dan dikembalikan ke #cartSummary
     di layar lebar, jadi ringkasan tidak pernah tampil dua kali. --}}
<aside data-cart-summary class="rounded border border-line bg-white p-[18px] max-[700px]:p-[15px] max-[700px]:border-0 max-[700px]:bg-transparent max-[700px]:p-0">
    <div class="mb-5 flex justify-between font-display text-sm font-bold"><span>Ringkasan</span><span
            data-summary-count class="font-sans text-[10px] text-muted">0 item</span></div>
    <label class="mb-[7px] block text-[10px] font-bold" for="orderNote">Catatan pesanan <span
            class="ml-1 font-normal text-[#9aa39b]">opsional</span></label>
    <textarea id="orderNote" rows="2" placeholder="Contoh: tanpa gula, es sedikit..."
        class="mb-[17px] min-h-[63px] w-full resize-y rounded-sm border border-[#e8ece6] p-2.5 text-[10px] text-ink placeholder:text-[#abb2ac]"></textarea>
    <div class="my-[11px] flex justify-between text-[10px] text-[#78837b]"><span>Subtotal</span><strong
            data-subtotal class="font-semibold text-[#48544c]">Rp 0</strong></div>
    <div class="my-[11px] flex justify-between text-[10px] text-[#78837b]"><span>Pajak (10%)</span><strong
            data-tax class="font-semibold text-[#48544c]">Rp 0</strong></div>
    <div
        class="mb-[18px] mt-[15px] flex justify-between rounded-sm bg-[#f8faf6] px-2.5 py-2.5 border border-[#e6ece4] text-xs font-bold text-ink">
        <span>Total</span><strong data-total class="font-display text-[17px] font-extrabold text-ink">Rp 0</strong>
    </div>
    <button data-screen="payment"
        class="flex min-h-[46px] w-full cursor-pointer items-center justify-center gap-[15px] rounded-sm border-0 bg-forest px-[15px] py-[11px] text-[11px] font-bold text-white shadow-[0_3px_8px_#39795a25] transition hover:-translate-y-px hover:bg-forest-deep disabled:cursor-not-allowed disabled:opacity-45">Lanjut ke pembayaran <span class="text-[15px]">→</span></button>
    <p class="mb-0 mt-2.5 text-center text-[9px] text-[#98a199]">Pembayaran aman di kasir</p>
</aside>
