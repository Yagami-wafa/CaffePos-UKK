<section id="screen-name" data-screen-section hidden
    class="animate-arrive min-h-[calc(100vh-202px)] content-start pt-[37px] max-[700px]:min-h-[calc(100dvh-152px)] max-[700px]:pt-[25px]">
    <div class="mb-6 flex items-center justify-start gap-[13px] max-[700px]:mb-[19px] max-[700px]:gap-2.5">
        <button data-back aria-label="Kembali"
            class="grid size-9 flex-none cursor-pointer place-items-center rounded-full border border-line bg-white text-lg max-[700px]:size-[33px]">←</button>
        <div>
            <p class="mb-1 text-[9px] font-bold text-[#88928a] max-[700px]:text-[8px]">LANGKAH 2 DARI 2</p>
            <h1 id="nameTitle"
                class="m-0 font-display text-[23px] font-extrabold leading-[1.22] max-[700px]:text-[21px]">Nama pemanggilan
            </h1>
        </div>
        <span class="ml-auto text-[10px] text-muted">02 / 02</span>
    </div>

    <div
        class="mx-auto mb-5 mt-[45px] w-[min(100%,470px)] rounded-[5px] border border-line bg-white px-10 pb-7 pt-[34px] text-center max-[700px]:mt-7 max-[700px]:px-5 max-[700px]:py-6">
        <div
            class="mx-auto mb-5 flex size-[90px] items-center justify-center gap-[3px] rounded-full bg-[#edf5ef] text-forest max-[700px]:mb-[17px] max-[700px]:size-[76px]">
            <span class="rotate-180 text-[49px] max-[700px]:text-[42px]">◖</span><i
                class="text-xl not-italic text-[#86aa91]">)))</i>
        </div>
        <h2 class="mb-2 font-display text-lg font-extrabold">Siapa nama kamu?</h2>
        <p class="mx-auto mb-5 max-w-[280px] text-[10px] leading-relaxed text-muted">Kami akan memanggil namamu saat pesanan
            sudah siap.</p>
        <form id="nameForm">
            <label
                class="mb-[11px] flex h-[45px] items-center gap-2.5 rounded-sm border border-[#e6ebe5] bg-[#fbfcfa] px-3 text-[#9ba69e]">
                <span>◎</span>
                <input id="customerName" name="customerName" maxlength="32" placeholder="Contoh: Andi" required
                    aria-label="Nama pemanggilan, wajib diisi"
                    class="w-full border-0 bg-none text-[11px] outline-0 placeholder:text-[#a2aba4]" value="{{ auth()->user()?->name }}">
                <span class="font-extrabold text-[#b34d43]" aria-hidden="true">*</span>
            </label>
            <button type="submit" data-submit
                class="flex min-h-[46px] w-full cursor-pointer items-center justify-center gap-[15px] rounded-sm border-0 bg-forest px-[15px] py-[11px] text-[11px] font-bold text-white hover:bg-forest-deep disabled:cursor-not-allowed disabled:opacity-45">Simpan
                nama <span class="text-[15px]">→</span></button>
        </form>
        <small class="mt-[15px] block text-[9px] text-[#89978d]">ⓘ Pastikan nama yang kamu masukkan sudah benar.</small>
    </div>
</section>