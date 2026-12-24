@forelse ($items as $i)
    @php $days = (int) floor(now()->diffInDays($i->expires_at, false)); @endphp
    <div class="flex flex-wrap items-center gap-4 border-b border-line py-4"><span class="min-w-[180px] flex-1"><span class="block font-semibold">{{ $i->title }}</span><span class="block text-sm text-soft">{{ $i->dropPoint->name }}, rak {{ $i->storage_rack }}</span></span>
        <span class="chip {{ $days < 0 || $i->status === 'EXPIRED' ? 'tone-clay' : 'tone-sand' }}">{{ $days < 0 || $i->status === 'EXPIRED' ? 'Lewat '.abs($days).' hari' : "Sisa {$days} hari" }}</span>
        @if ($action && $i->status === 'EXPIRED')
            <form method="post" action="{{ route('admin.dispose', $i) }}" class="flex gap-2" onsubmit="return confirm('Catat pelepasan barang ini? Tindakan ini tidak bisa dibatalkan.')">@csrf<button name="method" value="dihibahkan" class="btn-soft">Hibahkan</button><button name="method" value="dimusnahkan" class="btn-clay">Musnahkan</button></form>
        @endif</div>
@empty <div class="hatch mt-4 rounded-4xl px-6 py-12 text-center font-semibold">Tidak ada barang yang mendekati batas simpan</div> @endforelse
