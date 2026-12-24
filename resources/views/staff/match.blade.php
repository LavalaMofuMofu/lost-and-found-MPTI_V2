<x-layout wide title="Tinjau pasangan">
    <x-header :back="route('staff.matches')" title="Tinjau pasangan"/>
    @php $r = $match->lostReport; $i = $match->foundItem; $labels = ['category' => 'Kategori', 'color' => 'Warna', 'words' => 'Kata kunci', 'location' => 'Lokasi', 'time' => 'Waktu']; @endphp
    <div class="grid gap-5 lg:grid-cols-2">
        <section class="card p-7"><p class="chip tone-sand">Laporan hilang</p><h2 class="mt-4 text-2xl font-bold">{{ $r->title }}</h2><p class="mt-2 text-soft">{{ $r->description }}</p>
            <dl class="mt-5 grid grid-cols-2 gap-5"><div><dt class="dt">Warna, merek</dt><dd class="dd">{{ ucfirst($r->color) }}{{ $r->brand ? ', '.$r->brand : '' }}</dd></div><div><dt class="dt">Hilang</dt><dd class="dd">{{ $r->lost_at->translatedFormat('d M Y, H:i') }}</dd></div><div><dt class="dt">Lokasi</dt><dd class="dd">{{ $r->location->label() }}</dd></div><div><dt class="dt">Pelapor</dt><dd class="dd">{{ $r->contact_name }}</dd></div></dl>
            <a class="btn-soft mt-6" target="_blank" rel="noopener noreferrer" href="{{ App\Support\Phone::waLink($r->contact_info, 'Halo, kami dari '.$i->dropPoint->name.'. Ada barang yang mirip dengan laporan '.$r->code.'. Silakan cek tiket Anda.') }}">Hubungi lewat WhatsApp</a></section>
        <section class="card p-7"><p class="chip tone-green">Barang temuan</p><h2 class="mt-4 text-2xl font-bold">{{ $i->title }}</h2><p class="mt-2 text-soft">{{ $i->description }}</p>
            <dl class="mt-5 grid grid-cols-2 gap-5"><div><dt class="dt">Warna, merek</dt><dd class="dd">{{ ucfirst($i->color) }}{{ $i->brand ? ', '.$i->brand : '' }}</dd></div><div><dt class="dt">Ditemukan</dt><dd class="dd">{{ $i->found_at->translatedFormat('d M Y, H:i') }}</dd></div><div><dt class="dt">Lokasi</dt><dd class="dd">{{ $i->location->label() }}</dd></div><div><dt class="dt">Rak</dt><dd class="dd">{{ $i->storage_rack }}</dd></div></dl>
            <x-thumb :item="$i" class="mt-6 h-40 w-full rounded-3xl"/></section>
    </div>
    <section class="card mt-5 p-7"><div class="flex items-baseline justify-between"><h2 class="text-xl font-bold">Skor kemiripan</h2><span class="text-4xl font-bold tabular-nums">{{ round($match->score * 100) }}%</span></div>
        <div class="mt-5 grid grid-cols-5 gap-3">@foreach ($labels as $k => $label)<div><div class="hatch flex h-28 items-end overflow-hidden rounded-2xl"><div class="w-full rounded-2xl bg-green" style="height: {{ round(($match->score_detail[$k] ?? 0) * 100) }}%"></div></div><p class="mt-2 text-center text-xs sm:text-sm">{{ $label }}<br><strong class="tabular-nums">{{ round(($match->score_detail[$k] ?? 0) * 100) }}%</strong></p></div>@endforeach</div></section>
    @if ($match->status === 'SUGGESTED')
        <form method="post" action="{{ route('staff.match.review', $match) }}" class="mt-8 space-y-5">@csrf
            <x-input name="note" label="Catatan" type="textarea" optional maxlength="500"/>
            @error('decision')<p class="error">{{ $message }}</p>@enderror
            <div class="grid gap-3 sm:grid-cols-2"><button name="decision" value="cocok" class="btn-ink">Cocok</button><button name="decision" value="tidak" class="btn-clay">Tidak cocok</button></div></form>
    @else <p class="mt-6"><x-status :value="$match->status"/></p> @endif
</x-layout>
