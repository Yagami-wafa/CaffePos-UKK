<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — CafePOS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/auth.js'])
</head>

<body class="min-h-screen bg-paper font-sans text-ink">
    <main
        class="mx-auto mt-[10vh] w-[min(100%-32px,420px)] rounded-[5px] border border-line bg-white p-[30px] text-ink [color-scheme:light] max-[650px]:p-6 max-[400px]:w-[calc(100%-24px)] max-[400px]:p-5">
        <a class="mb-[30px] inline-flex items-center gap-[11px] text-inherit no-underline"
            href="{{ route('home') }}">
            <span class="grid gap-px">
                <strong class="font-display text-lg font-extrabold leading-tight">CafePOS</strong>
                <small class="text-[10px] text-muted">@yield('subtitle')</small>
            </span>
        </a>
        <h1 class="mb-2 font-display text-[25px] font-extrabold leading-tight">@yield('heading')</h1>
        <p class="m-0 text-sm text-muted">@yield('description')</p>

        @if ($errors->any())
            <div class="mb-[18px] mt-[18px] rounded border border-[#f0d2cf] bg-[#fff3f1] px-[15px] py-3 text-[13px] text-[#9c3932]"
                role="alert">{{ $errors->first() }}</div>
        @endif

        @yield('form')

        <a class="text-xs text-forest no-underline" href="{{ route('home') }}">← Kembali ke halaman kafe</a>
    </main>
</body>

</html>