<section id="screen-profile" data-screen-section hidden
    class="animate-arrive min-h-[calc(100vh-202px)] pt-[37px] max-[700px]:min-h-[calc(100dvh-152px)] max-[700px]:pt-[25px]">
    <div class="mb-6 flex items-end justify-between">
        <div>
            <p class="mb-[7px] text-[9px] font-bold text-[#88928a] max-[700px]:text-[8px]">SENANG MELIHATMU</p>
            <h1 id="profileTitle"
                class="m-0 font-display text-[28px] font-extrabold leading-[1.22] max-[700px]:text-[25px]">Akun kamu</h1>
        </div>
        <span id="profileRoleBadge"
            class="rounded-[20px] bg-mint px-2.5 py-1.5 text-[11px] font-bold text-forest-deep">{{ auth()->user()?->role === 'customer' ? 'Pelanggan' : (auth()->user() ? ucfirst(auth()->user()->role) : 'Tamu') }}</span>
    </div>

    <div class="mt-2 flex items-center gap-[13px] rounded border border-line bg-white p-4">
        <div
            class="grid size-[46px] shrink-0 place-items-center rounded-full border-[3px] border-white bg-[#cc8e68] font-display text-sm font-bold text-white shadow-[0_2px_8px_#26372b15]">
            {{ strtoupper(substr(auth()->user()?->name ?? 'T', 0, 1)) }}</div>
        <div>
            <h2 class="mb-1 font-display text-[13px] font-bold">{{ auth()->user()?->name ?? 'Teman CafePOS' }}</h2>
            <p class="m-0 text-[10px] text-muted">{{ auth()->user()?->email ?? 'Belum masuk sebagai pelanggan' }}</p>
        </div>
        <span class="ml-auto text-forest">↗</span>
    </div>

    <div class="mt-[15px] border-t border-line">
        @auth
            <button data-screen="orders"
                class="flex w-full cursor-pointer items-center gap-3 border-b border-line bg-none p-4 text-left text-[11px]">
                <span class="text-base text-forest">▤</span> Pesanan &amp; riwayat <b class="ml-auto text-[#94a097]">→</b>
            </button>
        @else
            <a href="{{ route('login') }}"
                class="flex w-full items-center gap-3 border-b border-line bg-none p-4 text-[11px] no-underline text-ink">
                <span class="text-base text-forest">▤</span> Masuk untuk melihat pesanan <b class="ml-auto text-[#94a097]">→</b>
            </a>
            <a href="{{ route('register') }}"
                class="flex w-full items-center gap-3 border-b border-line bg-none p-4 text-[11px] no-underline text-ink">
                <span class="text-base text-forest">✚</span> Daftar akun pelanggan <b class="ml-auto text-[#94a097]">→</b>
            </a>
        @endauth
        <button data-screen="menu"
            class="flex w-full cursor-pointer items-center gap-3 border-b border-line bg-none p-4 text-left text-[11px]">
            <span class="text-base text-forest">♡</span> Menu favorit <b class="ml-auto text-[#94a097]">→</b>
        </button>
        <button data-screen="orders"
            class="flex w-full cursor-pointer items-center gap-3 border-b border-line bg-none p-4 text-left text-[11px]">
            <span class="text-base text-forest">▤</span> Pesanan &amp; riwayat <b class="ml-auto text-[#94a097]">→</b>
        </button>
        @auth
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="flex w-full cursor-pointer items-center gap-3 border-b border-line bg-none p-4 text-left text-[11px] text-[#a54b43]">
                    <span class="text-base">⏻</span> Keluar dari akun
                </button>
            </form>
        @endauth
    </div>
</section>