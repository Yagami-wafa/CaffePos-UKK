<div class="relative">
    <input id="password" name="password" type="password" autocomplete="{{ $autocomplete ?? 'current-password' }}" required
        class="h-[43px] w-full rounded border border-line bg-white pl-3 pr-[90px] text-ink [color-scheme:light]">
    <button class="absolute right-[9px] top-1/2 -translate-y-1/2 cursor-pointer border-0 bg-transparent p-[5px] text-[11px] font-bold text-forest"
        type="button" data-password-toggle aria-controls="password" aria-label="Tampilkan kata sandi"
        aria-pressed="false">Tampilkan</button>
</div>