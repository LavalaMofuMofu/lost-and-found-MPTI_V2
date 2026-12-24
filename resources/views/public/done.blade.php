<x-layout title="Laporan terkirim">
    <div x-data x-init="clearDraft('{{ $done['type'] === 'found' ? 'temuan' : 'hilang' }}')">
        <span class="grid h-16 w-16 place-items-center rounded-full bg-green text-white"><x-icon name="check" class="h-8 w-8"/></span>
        <h1 class="mt-6 text-4xl font-bold tracking-tight">{{ ['found' => 'Laporan terkirim', 'lost' => 'Laporan dicatat', 'claim' => 'Klaim terkirim'][$done['type']] }}</h1>
        @if ($done['type'] === 'found')
            <p class="mt-3 text-lg text-soft">Tunjukkan token ini saat mengantar barang.</p>
            <div class="card mt-8 p-7">
                <p class="dt">Token drop-off</p>
                <p class="mt-1 text-5xl font-bold tabular-nums tracking-wide sm:text-6xl">{{ substr($done['token'], 0, 3) }} {{ substr($done['token'], 3) }}</p>
                <dl class="mt-7 grid grid-cols-2 gap-5 border-t border-line pt-5"><div><dt class="dt">Antar ke</dt><dd class="dd">{{ $done['pos'] }}</dd></div><div><dt class="dt">Kode temuan</dt><dd class="dd">{{ $done['code'] }}</dd></div></dl>
            </div>
            <p class="hint">Laporan batal otomatis bila barang belum diantar dalam 3 hari.</p>
            <a href="{{ route('catalog') }}" class="btn-ink mt-8 w-full">Selesai</a>
        @else
            <p class="mt-3 text-lg text-soft">Simpan nomor tiket dan token ini. Token tidak bisa ditampilkan lagi.</p>
            <dl class="card mt-8 grid gap-6 p-7 sm:grid-cols-2"><div><dt class="dt">Nomor tiket</dt><dd class="text-3xl font-bold">{{ $done['code'] }}</dd></div><div><dt class="dt">Token</dt><dd class="text-3xl font-bold">{{ $done['token'] }}</dd></div></dl>
            @if ($done['type'] === 'claim')
                <p class="tone-sand mt-5 rounded-3xl px-5 py-4 font-medium">Datang ke {{ $done['pos'] }} dengan membawa KTM atau KTP asli dan nomor tiket ini.</p>
            @elseif ($done['candidates'])
                <p class="tone-green mt-5 rounded-3xl px-5 py-4 font-medium">Ada {{ $done['candidates'] }} barang yang mirip dengan laporanmu.</p>
            @endif
            <a href="{{ route('ticket.show', $done['code']) }}" class="btn-ink mt-8 w-full">Lihat tiket</a>
        @endif
    </div>
</x-layout>
