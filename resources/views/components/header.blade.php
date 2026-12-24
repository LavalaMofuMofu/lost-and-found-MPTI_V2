@props(['back' => null, 'title', 'sub' => null])
<header class="mb-8">
    <div class="flex items-center gap-4">
        @if ($back)
            <a href="{{ $back }}" class="no-print grid h-12 w-12 shrink-0 place-items-center rounded-full border border-line hover:bg-mist"><x-icon name="back"/><span class="sr-only">Kembali</span></a>
        @endif
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $title }}</h1>
    </div>
    @if ($sub)<p class="mt-3 max-w-prose text-soft">{{ $sub }}</p>@endif
</header>
