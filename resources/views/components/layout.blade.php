@props(['title' => null, 'wide' => false])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <title>{{ $title ? $title.' · ' : '' }}Lost &amp; Found Kampus</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='9' fill='%233A5A40'/><circle cx='14' cy='14' r='6' fill='none' stroke='white' stroke-width='3'/><path d='M19 19l6 6' stroke='white' stroke-width='3' stroke-linecap='round'/></svg>">
    <link rel="preload" href="/fonts/figtree.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    <script defer src="{{ asset('js/app.js') }}?v={{ @filemtime(public_path('js/app.js')) }}"></script>
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
</head>
<body class="min-h-dvh pb-36">
<a href="#isi" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-ink focus:px-5 focus:py-3 focus:text-white">Langsung ke isi</a>
<main id="isi" class="mx-auto w-full px-5 pt-8 sm:px-8 sm:pt-12 {{ $wide ? 'max-w-6xl' : 'max-w-2xl' }}">
    @if (session('ok'))
        <p role="status" class="tone-green mb-8 flex items-center gap-3 rounded-3xl px-5 py-4 font-semibold"><x-icon name="check"/>{{ session('ok') }}</p>
    @endif
    {{ $slot }}
</main>
@include('partials.nav')
@if (request()->routeIs('catalog', 'guide'))
    @include('partials.onboarding')
@endif
</body>
</html>
