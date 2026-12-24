<x-layout wide title="Pos">
    @php $max = max(1, $week->max('n')); @endphp
    <h1><span class="big-label block">{{ auth()->user()->dropPoint?->name ?? 'Semua pos' }}</span><span class="big-value block">{{ $stored }} barang disimpan</span></h1>
    <div class="mt-10 grid gap-5 lg:grid-cols-2">
        <form method="post" action="{{ route('staff.token') }}" class="card flex flex-col justify-between p-7">@csrf
            <div><label for="token" class="text-2xl font-bold tracking-tight">Terima barang titipan</label><p class="mt-1 text-soft">Minta token 6 angka dari penemu.</p></div>
            <div class="mt-6"><input id="token" name="token" inputmode="numeric" autocomplete="off" required maxlength="8" placeholder="000 000" class="field !min-h-[76px] text-center text-4xl font-bold tabular-nums tracking-widest">
                @error('token')<p class="error">{{ $message }}</p>@enderror
                <button class="btn-ink mt-4 w-full">Cari barang</button></div>
        </form>
        <section class="card p-7" aria-labelledby="minggu">
            <div class="flex items-center justify-between"><h2 id="minggu" class="text-xl font-bold">Diterima minggu ini</h2><span class="chip tone-gray">{{ $week->sum('n') }} barang</span></div>
            <div class="mt-6 grid h-44 grid-cols-7 items-end gap-3">
                @foreach ($week as $d)
                    <div class="flex h-full flex-col justify-end"><span class="mb-1 text-center text-sm font-bold tabular-nums {{ $d['n'] ? '' : 'invisible' }}">{{ $d['n'] }}</span>
                        <div class="{{ $d['n'] ? 'bg-green' : 'hatch' }} rounded-xl" style="height: {{ $d['n'] ? 12 + 68 * $d['n'] / $max : 4 }}%"></div><span class="mt-2 text-center text-xs text-soft">{{ $d['label'] }}</span></div>
                @endforeach
            </div>
        </section>
    </div>
    <div class="mt-5 grid gap-5 sm:grid-cols-2">
        <a href="{{ route('staff.matches') }}" class="flex items-center justify-between rounded-4xl bg-green px-7 py-6 text-white hover:bg-green-deep"><span><span class="block text-3xl font-bold tabular-nums">{{ $matches }}</span>pasangan perlu ditinjau</span><x-icon name="next"/></a>
        <a href="{{ route('staff.items') }}" class="flex items-center justify-between rounded-4xl bg-sand px-7 py-6 hover:brightness-95"><span><span class="block text-3xl font-bold tabular-nums">{{ $pending }}</span>barang belum diantar penemu</span><x-icon name="next"/></a>
    </div>
    <h2 class="mt-12 text-2xl font-bold tracking-tight">Klaim berjalan</h2>
    @forelse ($claims as $c)
        <a href="{{ route('staff.claim', $c) }}" class="row-link mt-2"><span class="min-w-0 flex-1"><span class="block font-semibold">{{ $c->foundItem->title }}</span><span class="block text-sm text-soft">{{ $c->claimant_name }}, {{ $c->code }}</span></span><x-status :value="$c->status"/></a>
    @empty <p class="mt-3 text-soft">Tidak ada klaim yang menunggu.</p> @endforelse
</x-layout>
