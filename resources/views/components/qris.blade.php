@props(['qr' => null])
{{-- Satu gambar QRIS statis milik kafe. Ganti CAFEPOS_QRIS_IMAGE atau berkas di public/img/. --}}
@php $qr ??= config('cafepos.qris_image'); @endphp
<figure class="surface grid gap-3 p-4 text-center">
    <img src="{{ $qr }}" alt="Kode QRIS pembayaran CafePOS" width="220" height="220"
        class="mx-auto size-[220px] rounded bg-white max-[370px]:size-[180px]" loading="lazy">
    <figcaption class="grid gap-1">
        <strong class="text-xs">Scan untuk bayar</strong>
        <small class="text-[10px] text-muted">Masukkan nominal tagihan di aplikasi pembayaranmu setelah scan.</small>
    </figcaption>
</figure>
