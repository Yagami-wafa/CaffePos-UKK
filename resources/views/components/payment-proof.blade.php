{{-- Kotak unggah + pratinjau bukti pembayaran. Dipakai di layar menunggu
     dan di detail pesanan; storefront.js mengisi action form, gambar, dan
     tautannya dari state pesanan yang sedang dibuka. --}}
<div data-proof-wrap hidden class="mb-[15px] rounded border border-line bg-white p-3 text-left">
    <strong class="text-[10px]">Bukti pembayaran</strong>
    <small data-proof-status class="mt-[3px] block text-[9px] text-muted"></small>

    <a data-proof-link hidden target="_blank" rel="noopener" class="mt-2 block">
        <img data-proof-image hidden src="" alt="Bukti pembayaran pesanan"
            class="max-h-[240px] w-full rounded border border-line object-contain bg-paper">
    </a>

    <form data-proof-form method="POST" enctype="multipart/form-data" class="mt-2.5 grid gap-2">
        @csrf
        <input data-proof-input type="file" name="proof" accept="image/png,image/jpeg,image/webp,application/pdf"
            aria-label="Pilih berkas bukti pembayaran"
            class="w-full rounded-sm border border-line bg-paper px-2 py-2 text-[10px] text-muted">
        <button data-proof-submit type="submit"
            class="flex min-h-[38px] w-full cursor-pointer items-center justify-center rounded-sm border border-[#b9d4c1] bg-transparent text-[10px] font-bold text-forest disabled:cursor-not-allowed disabled:opacity-45">Unggah
            bukti</button>
    </form>
</div>
