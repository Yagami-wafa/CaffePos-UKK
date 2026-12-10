<section id="screen-home" data-screen-section
    class="animate-arrive min-h-[calc(100vh-202px)] pt-[37px] max-[700px]:min-h-[calc(100dvh-152px)] max-[700px]:pt-[25px]">
    <div class="mb-[23px] flex items-end justify-between max-[700px]:mb-5 max-[700px]:items-center">
        <div>
            <p class="mb-[9px] flex items-center gap-[7px] text-[9px] font-bold text-[#88928a] max-[700px]:text-[8px]">
                <span class="size-[7px] rounded-full bg-[#63a47a] shadow-[0_0_0_3px_#63a47a1a]"></span> Buka hari ini ·
                08.00–22.00
            </p>
            <h1
                class="m-0 font-display text-[27px] font-extrabold leading-[1.22] max-[700px]:max-w-[250px] max-[700px]:text-[23px] max-[370px]:text-xl">
                Halo, selamat datang<span class="text-apricot">.</span></h1>
            <p class="mb-0 mt-1.5 text-xs text-muted max-[700px]:text-[11px]">Temukan teman terbaik untuk harimu.</p>
        </div>
        <div class="grid size-10 place-items-center rounded-full border-[3px] border-white bg-[#cc8e68] font-display text-sm font-bold text-white shadow-[0_2px_8px_#26372b15] max-[700px]:size-9"
            aria-label="Profil pengguna">{{ strtoupper(substr(auth()->user()?->name ?? 'A', 0, 1)) }}</div>
    </div>

    <button
        class="group relative block h-[258px] w-full cursor-pointer overflow-hidden rounded border-0 bg-[#5a4736] p-0 text-left text-white max-[700px]:h-[clamp(190px,55vw,260px)]"
        data-screen="menu" aria-label="Lihat menu pilihan">
        <img src="https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=1200&q=85"
            alt="Es kopi susu dengan espresso dan susu" fetchpriority="high"
            class="absolute inset-0 size-full object-cover object-[center_54%] transition-transform duration-700 ease-[cubic-bezier(.2,.7,.2,1)] group-hover:scale-[1.035]">
        <span
            class="absolute inset-0 bg-[linear-gradient(90deg,#1f2922d9_0%,#28352d9c_38%,#26322d0d_77%),linear-gradient(0deg,#18241c4d,transparent_46%)]"></span>
        <span
            class="absolute left-[clamp(24px,6vw,62px)] top-1/2 grid -translate-y-1/2 justify-items-start max-[700px]:left-[22px]">
            <span class="mb-[13px] text-[9px] font-bold text-[#f2c89e] max-[700px]:text-[8px]">PILIHAN BARISTA</span>
            <strong class="font-display text-[32px] font-bold leading-[1.14] max-[700px]:text-[27px] max-[370px]:text-2xl">Rasa
                nikmat,<br>jeda sejenak.</strong>
            <span
                class="mt-[18px] inline-flex items-center gap-5 rounded-sm border border-white/35 bg-white px-3.5 py-2.5 text-[10px] font-bold text-[#344238] max-[700px]:mt-3.5 max-[700px]:px-[11px] max-[700px]:py-[9px] max-[700px]:text-[9px]">Jelajahi
                menu <span class="text-[15px] text-forest" aria-hidden="true">↗</span></span>
        </span>
        <span class="absolute bottom-5 right-5 flex items-center gap-2 text-[9px]">01 <i
                class="h-px w-[27px] bg-white/60"></i> 03</span>
    </button>

    <div class="mb-[15px] mt-9 flex items-end justify-between max-[700px]:mt-7">
        <div>
            <p class="mb-[5px] text-[8px] font-bold text-[#88928a]">DIBUAT HARI INI</p>
            <h2 class="m-0 font-display text-[19px] font-extrabold leading-tight max-[700px]:text-lg">Menu favorit</h2>
        </div>
        <button class="cursor-pointer border-0 bg-none p-0 text-[11px] font-bold text-forest" data-screen="menu"
            data-home-all>Lihat semua <span class="ml-1 text-sm">→</span></button>
    </div>

    {{-- Filter kategori di beranda: pelanggan memilih kategori favorit tanpa
         pindah halaman. Kartu yang tampil dibatasi 8 supaya beranda tetap
         ringkas. --}}
    <div class="no-scrollbar mb-[15px] flex gap-2 overflow-auto"
        role="group" aria-label="Filter kategori beranda">
        @foreach (['Semua', 'Kopi', 'Non Kopi', 'Teh', 'Makanan'] as $category)
            <button data-home-filter="{{ $category }}"
                class="flex-none cursor-pointer rounded-sm border border-[#e7ebe4] bg-white px-[13px] py-2 text-[10px] font-semibold text-[#68746b] data-[selected=true]:border-forest data-[selected=true]:bg-forest data-[selected=true]:text-white">{{ $category }}</button>
        @endforeach
    </div>

    <div id="homeProducts"
        class="grid grid-cols-4 gap-[15px] max-[960px]:grid-cols-3 max-[700px]:grid-cols-2 max-[700px]:gap-2.5">
        @foreach ($products as $product)
            @include('storefront.partials.product-card')
        @endforeach
    </div>
    <p id="homeEmpty" hidden class="mb-0 mt-4 text-center text-[11px] text-muted">Belum ada menu di kategori ini.</p>

    <div
        class="mt-[22px] flex min-h-[65px] items-center gap-3.5 rounded border border-[#e5ece3] bg-[linear-gradient(100deg,#eef5ed,#f6f7f0)] px-4 py-3 max-[700px]:mt-[15px] max-[700px]:gap-2.5 max-[700px]:p-[11px]">
        <span class="text-2xl text-[#bd8053] max-[700px]:text-[21px]">✳</span>
        <span class="grid gap-[3px]"><strong class="font-display text-[11px] font-bold max-[700px]:text-[10px]">Diracik
                dengan sepenuh hati</strong><small class="text-[9px] text-muted max-[700px]:text-[8px]">Bijinya pilihan,
                harinya jadi lebih baik.</small></span>
        <span class="ml-auto text-[17px] text-forest">↗</span>
    </div>

    <section class="mt-5 rounded border border-line bg-white p-[18px]" aria-labelledby="cafeInfoTitle">
        <p class="mb-1.5 text-[9px] font-bold text-[#88928a]">TENTANG KAMI</p>
        <h2 id="cafeInfoTitle" class="mb-[7px] font-display text-[15px] font-bold">CafePOS, pesan kopi jadi lebih mudah.
        </h2>
        <p class="max-w-[700px] text-[11px] leading-relaxed text-muted">CafePOS adalah kafe dengan pemesanan digital yang
            memudahkanmu menjelajahi menu, memesan, dan memantau pesanan dalam satu tempat.</p>
    </section>
</section>