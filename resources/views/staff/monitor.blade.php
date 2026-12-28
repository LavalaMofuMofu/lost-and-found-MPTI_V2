<x-layout wide title="Pantau">
    @php $max = max(1, collect($stats['monthly'])->max(fn ($m) => max($m['found'], $m['lost']))); $c = 2 * M_PI * 84; @endphp
    <h1><span class="big-label block">Tingkat pengembalian</span><span class="big-value block">{{ str_replace('.', ',', $stats['recovery_rate']) }}%</span></h1>
    <p class="mt-3 text-soft">{{ $stats['returned'] }} dari {{ $stats['found'] }} barang yang diterima pos sudah kembali. Target operasional 70%.</p>
    @if (auth()->user()->isAdmin())<div class="mt-6 flex flex-wrap gap-3">@foreach ([['admin.retention', 'Masa simpan'], ['admin.users', 'Akun'], ['admin.master', 'Pos dan kategori'], ['admin.audit', 'Jejak audit'], ['guide', 'Panduan']] as [$r, $l])<a class="btn-soft" href="{{ route($r) }}">{{ $l }}</a>@endforeach</div>@endif
    <div class="mt-10 grid gap-5 lg:grid-cols-[340px_1fr]">
        <section class="card grid place-items-center p-7" aria-label="Diagram tingkat pengembalian">
            <div class="relative"><svg viewBox="0 0 200 200" class="h-60 w-60 -rotate-90" aria-hidden="true"><circle cx="100" cy="100" r="84" fill="none" stroke="#E9EBEE" stroke-width="24"/><circle cx="100" cy="100" r="84" fill="none" stroke="#3A5A40" stroke-width="24" stroke-linecap="round" stroke-dasharray="{{ $c * $stats['recovery_rate'] / 100 }} {{ $c }}"/></svg>
                <div class="absolute inset-0 grid place-content-center text-center"><span class="text-3xl font-bold tabular-nums">{{ $stats['returned'] }}</span><span class="text-sm text-soft">kembali</span></div></div>
        </section>
        <section class="card p-7"><div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-xl font-bold">Laporan per bulan</h2><div class="flex gap-4 text-sm"><span class="flex items-center gap-2"><i class="h-3 w-3 rounded-full bg-green"></i>Temuan</span><span class="flex items-center gap-2"><i class="h-3 w-3 rounded-full bg-sand"></i>Kehilangan</span></div></div>
            <div class="mt-6 grid h-56 grid-cols-6 items-end gap-3">@foreach ($stats['monthly'] as $m)<div class="flex h-full flex-col justify-end"><div class="flex h-full items-end justify-center gap-1.5">@foreach ([['found', 'bg-green'], ['lost', 'bg-sand']] as [$k, $bg])<div class="flex h-full w-full max-w-[34px] flex-col justify-end"><span class="mb-1 text-center text-xs font-bold tabular-nums">{{ $m[$k] ?: '' }}</span><div class="{{ $m[$k] ? $bg : 'hatch' }} rounded-lg" style="height: {{ $m[$k] ? 88 * $m[$k] / $max : 3 }}%"></div></div>@endforeach</div><span class="mt-2 text-center text-sm text-soft">{{ $m['label'] }}</span></div>@endforeach</div></section>
    </div>
    <h2 class="mt-12 text-2xl font-bold tracking-tight">Mendekati atau lewat masa simpan</h2>
    @include('partials.expiring', ['items' => $expiring, 'action' => false])
</x-layout>
