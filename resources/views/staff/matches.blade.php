<x-layout wide title="Cocokkan">
    <x-header title="Pasangan yang mirip" sub="Sistem hanya menyarankan. Kamu yang memutuskan cocok atau tidak."/>
    @forelse ($matches as $m)
        <a href="{{ route('staff.match', $m) }}" class="row-link mt-2 border border-line"><x-thumb :item="$m->foundItem"/><span class="min-w-0 flex-1"><span class="block font-semibold">{{ $m->foundItem->title }}</span><span class="block text-sm text-soft">Mirip laporan: {{ $m->lostReport->title }} ({{ $m->lostReport->contact_name }})</span></span><span class="text-2xl font-bold tabular-nums">{{ round($m->score * 100) }}%</span><x-icon name="next" class="h-5 w-5 text-soft"/></a>
    @empty <div class="hatch rounded-4xl px-6 py-16 text-center"><p class="text-lg font-semibold">Tidak ada yang perlu ditinjau</p><p class="mt-1 text-soft">Pasangan baru muncul setelah ada laporan atau barang masuk.</p></div> @endforelse
    {{ $matches->links() }}
</x-layout>
