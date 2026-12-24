<x-layout wide :title="$item->title">
    <x-header :back="route('catalog')" title="Detail barang"/>
    <div class="grid gap-8 lg:grid-cols-2">
        <x-thumb :item="$item" class="aspect-[4/3] w-full rounded-4xl"/>
        <div>
            <x-status :value="$item->status"/>
            <h2 class="mt-4 text-3xl font-bold tracking-tight">{{ $item->title }}</h2>
            @if ($item->description)<p class="mt-3 max-w-prose text-soft">{{ $item->description }}</p>@endif
            <dl class="mt-7 grid grid-cols-2 gap-x-6 gap-y-5">
                <div><dt class="dt">Ditemukan di</dt><dd class="dd">{{ $item->location->label() }}</dd></div>
                <div><dt class="dt">Waktu</dt><dd class="dd">{{ $item->found_at->translatedFormat('d M Y, H:i') }}</dd></div>
                <div><dt class="dt">Kategori</dt><dd class="dd">{{ $item->category->name }}</dd></div>
                <div><dt class="dt">Warna</dt><dd class="dd">{{ ucfirst($item->color) }}</dd></div>
                <div><dt class="dt">Disimpan di</dt><dd class="dd">{{ $item->dropPoint->name }}</dd></div>
                <div><dt class="dt">Kode temuan</dt><dd class="dd">{{ $item->code }}</dd></div>
            </dl>
            <a href="{{ route('claim.create', $item) }}" class="btn-ink mt-8 w-full sm:w-auto">Ini barang saya</a>
            <p class="hint flex max-w-prose gap-2"><x-icon name="lock" class="h-5 w-5"/>Beberapa ciri sengaja tidak ditampilkan. Kamu akan diminta menyebutkannya saat klaim.</p>
            @if ($item->status === 'CLAIMED')<p class="tone-sand mt-4 rounded-3xl px-5 py-4 text-sm font-medium">Barang ini sedang diklaim orang lain. Klaimmu tetap diterima dan diperiksa setelah klaim sebelumnya selesai.</p>@endif
        </div>
    </div>
</x-layout>
