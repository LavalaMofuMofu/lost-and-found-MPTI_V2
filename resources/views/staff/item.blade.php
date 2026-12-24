<x-layout wide :title="$item->title">
    <x-header :back="route('staff.items')" :title="$item->title"/>
    <div class="grid gap-8 lg:grid-cols-2">
        <div><x-thumb :item="$item" class="aspect-[4/3] w-full rounded-4xl"/>
            <dl class="mt-6 grid grid-cols-2 gap-5">
                <div><dt class="dt">Status</dt><dd class="mt-1"><x-status :value="$item->status"/></dd></div>
                <div><dt class="dt">Kode temuan</dt><dd class="dd">{{ $item->code }}</dd></div>
                <div><dt class="dt">Ditemukan di</dt><dd class="dd">{{ $item->location->label() }}</dd></div>
                <div><dt class="dt">Waktu</dt><dd class="dd">{{ $item->found_at->translatedFormat('d M Y, H:i') }}</dd></div>
                <div><dt class="dt">Pos</dt><dd class="dd">{{ $item->dropPoint->name }}</dd></div>
                @if ($item->received_at)<div><dt class="dt">Rak</dt><dd class="dd">{{ $item->storage_rack }}</dd></div>
                <div><dt class="dt">Diterima oleh</dt><dd class="dd">{{ $item->receiver?->name }}, {{ $item->received_at->translatedFormat('d M Y') }}</dd></div>
                <div><dt class="dt">Batas simpan</dt><dd class="dd">{{ $item->expires_at->translatedFormat('d M Y') }}</dd></div>@endif
            </dl>
            @if ($item->description)<p class="mt-5 text-soft">{{ $item->description }}</p>@endif
        </div>
        <div class="space-y-5">
            @if (! $canProcess)
                <p class="tone-sand rounded-3xl px-5 py-4 font-medium">Barang ini berada di pos lain. Kamu bisa melihatnya, tetapi hanya petugas {{ $item->dropPoint->name }} yang bisa memprosesnya.</p>
            @else
                <section class="card p-6"><h2 class="flex items-center gap-2 font-bold"><x-icon name="lock" class="h-5 w-5"/>Ciri rahasia dari penemu</h2><p class="mt-2">{{ $item->hidden_attributes ?: 'Tidak diisi oleh penemu.' }}</p>
                    <h3 class="mt-5 text-sm text-soft">Penemu</h3><p class="font-semibold">{{ $item->finder_name ?: 'Tidak menyebutkan nama' }}</p>
                    @if ($item->finder_contact)<a class="btn-soft mt-3" target="_blank" rel="noopener noreferrer" href="{{ App\Support\Phone::waLink($item->finder_contact) }}">Hubungi lewat WhatsApp</a>@endif</section>
                @if ($item->status === 'PENDING_DROP_OFF')
                    <section class="card p-6"><h2 class="text-xl font-bold">Terima barang</h2><p class="mt-1 text-soft">Pastikan barang dan fotonya sama, lalu simpan di rak.</p>
                        <form method="post" action="{{ route('staff.receive', $item) }}" class="mt-5 space-y-5">@csrf @method('patch')
                            <x-input name="token" label="Token drop-off" :value="$token" inputmode="numeric" maxlength="6" required/>
                            <x-input name="storage_rack" label="Nomor rak" placeholder="Contoh: B2" maxlength="30" required/>
                            <button class="btn-ink w-full">Terima dan tampilkan di katalog</button></form>
                        <form method="post" action="{{ route('staff.reject', $item) }}" class="mt-3" onsubmit="return confirm('Batalkan laporan ini?')">@csrf @method('patch')<button class="btn w-full text-clay-deep">Batalkan laporan</button></form></section>
                @endif
                @if ($item->claims->isNotEmpty())
                    <section class="card p-6"><h2 class="text-xl font-bold">Klaim</h2>@foreach ($item->claims as $c)<a class="row-link -mx-3 mt-1" href="{{ route('staff.claim', $c) }}"><span class="flex-1 font-semibold">{{ $c->claimant_name }}</span><x-status :value="$c->status"/></a>@endforeach</section>
                @endif
            @endif
        </div>
    </div>
</x-layout>
