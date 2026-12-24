<x-layout :title="$report->code">
    <x-header :back="route('ticket')" :title="$report->title"/>
    <div class="card p-6">
        <div class="flex items-center justify-between gap-3"><p class="font-semibold">{{ $report->code }}</p><x-status :value="$report->status"/></div>
        <dl class="mt-5 grid grid-cols-2 gap-5 border-t border-line pt-5"><div><dt class="dt">Terakhir dilihat</dt><dd class="dd">{{ $report->location->label() }}</dd></div><div><dt class="dt">Waktu hilang</dt><dd class="dd">{{ $report->lost_at->translatedFormat('d M Y, H:i') }}</dd></div></dl>
    </div>
    <h2 class="mt-10 text-2xl font-bold tracking-tight">Barang yang mirip</h2>
    @forelse ($matches as $m)
        <a href="{{ route('item.show', $m->foundItem) }}" class="row-link mt-3 border border-line">
            <x-thumb :item="$m->foundItem" class="h-20 w-20 rounded-2xl"/>
            <span class="min-w-0 flex-1"><span class="block font-semibold">{{ $m->foundItem->title }}</span><span class="block text-sm text-soft">{{ $m->foundItem->location->label() }}</span>
                @if ($m->status === 'CONFIRMED')<span class="chip tone-green mt-2">Dinyatakan cocok oleh petugas</span>@endif</span>
            <span class="text-right"><span class="block text-xl font-bold tabular-nums">{{ round($m->score * 100) }}%</span><span class="text-xs text-soft">kemiripan</span></span>
        </a>
    @empty
        <div class="hatch mt-4 rounded-4xl px-6 py-12 text-center"><p class="font-semibold">Belum ada yang mirip</p><p class="mt-1 text-soft">Laporanmu dicek lagi setiap ada barang baru masuk. Buka tiket ini kapan saja.</p></div>
    @endforelse
</x-layout>
