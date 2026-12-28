<x-layout wide>
    <div class="grid items-center gap-10 lg:grid-cols-[1fr_400px]">
        <div>
            <h1><span class="big-label block">Barang temuan</span>
                <span class="big-value block">{{ $waiting }} menunggu pemilik</span></h1>
            <p class="mt-4 max-w-md text-lg text-soft">Cari barangmu di semua pos satpam kampus. Tidak perlu daftar akun.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ route('found.create') }}" class="btn-ink"><x-icon name="plus"/>Saya menemukan barang</a>
                <a href="{{ route('lost.create') }}" class="btn-soft">Saya kehilangan barang</a>
                <a href="{{ route('guide') }}" class="btn text-soft hover:bg-mist hover:text-ink"><x-icon name="book" class="h-5 w-5"/>Cara kerja</a>
            </div>
        </div>
        {{-- Tumpukan kantong: ringkasan status barang --}}
        <dl class="card overflow-hidden p-4 pb-0">
            @foreach ([['Menunggu pemilik', $waiting, 'bg-green'], ['Sedang diklaim', $claimed, 'bg-sand text-ink'], ['Sudah kembali', $returned, 'bg-clay']] as $i => [$label, $n, $bg])
                <div class="{{ $bg }} {{ $i ? '-mt-6' : '' }} {{ $i === 1 ? '' : 'text-white' }} relative flex justify-between rounded-t-[1.75rem] px-6 pb-10 pt-4 font-semibold"><dt>{{ $label }}</dt><dd class="tabular-nums">{{ $n }}</dd></div>
            @endforeach
            <div class="relative -mx-4 -mt-6 rounded-t-[1.75rem] bg-white px-7 pb-6 pt-5">
                <dt class="text-sm text-soft">Total tercatat di pos</dt>
                <dd class="text-3xl font-bold tabular-nums">{{ $waiting + $claimed + $returned }}</dd>
            </div>
        </dl>
    </div>

    <form method="get" class="mt-12" x-data="{ open: {{ count(array_diff_key($filters, ['q' => 1])) ? 'true' : 'false' }} }" role="search">
        <div class="flex gap-3">
            <div class="relative flex-1">
                <label for="q" class="sr-only">Cari barang</label>
                <x-icon name="search" class="pointer-events-none absolute left-5 top-3.5 text-soft"/>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Cari dompet, kunci, laptop" class="field !rounded-full !pl-14">
            </div>
            <button type="button" class="btn-soft" @click="open = !open" :aria-expanded="open">Filter</button>
        </div>
        <div x-show="open" x-cloak class="mt-4 grid gap-4 rounded-4xl bg-mist p-5 sm:grid-cols-2 lg:grid-cols-5">
            <div><label class="label" for="f-cat">Kategori</label><select id="f-cat" name="category" class="field"><option value="">Semua</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(($filters['category'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div><label class="label" for="f-fac">Fakultas</label><select id="f-fac" name="faculty" class="field"><option value="">Semua</option>@foreach ($faculties as $f)<option value="{{ $f->id }}" @selected(($filters['faculty'] ?? '') == $f->id)>{{ $f->name }}</option>@endforeach</select></div>
            <div><label class="label" for="f-st">Status</label><select id="f-st" name="status" class="field"><option value="">Semua</option>@foreach (App\Models\FoundItem::PUBLIC_STATUSES as $s)<option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ App\Support\Status::label($s) }}</option>@endforeach</select></div>
            <div><label class="label" for="f-from">Dari tanggal</label><input id="f-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="field"></div>
            <div><label class="label" for="f-to">Sampai</label><input id="f-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="field"></div>
            <div class="flex gap-3 sm:col-span-2 lg:col-span-5"><button class="btn-ink">Terapkan</button><a href="{{ route('catalog') }}" class="btn">Hapus filter</a></div>
        </div>
    </form>

    @if ($items->isEmpty())
        <div class="hatch mt-10 rounded-4xl px-6 py-16 text-center">
            <h2 class="text-xl font-bold">Belum ada barang yang cocok</h2>
            <p class="mx-auto mt-2 max-w-sm text-soft">Buat laporan kehilangan. Sistem akan mencocokkannya setiap ada barang baru masuk.</p>
            <a href="{{ route('lost.create') }}" class="btn-ink mt-6">Lapor kehilangan</a>
        </div>
    @else
        <ul class="mt-10 grid gap-x-5 gap-y-8 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($items as $item)
                <li>
                    <a href="{{ route('item.show', $item) }}" class="group block rounded-4xl">
                        <div class="relative overflow-hidden rounded-4xl">
                            <x-thumb :item="$item" class="aspect-[4/3] w-full transition-transform duration-300 group-hover:scale-[1.02]"/>
                            <span class="absolute left-3 top-3"><x-status :value="$item->status"/></span>
                        </div>
                        <h2 class="mt-3 px-1 text-lg font-semibold leading-snug">{{ $item->title }}</h2>
                        <p class="mt-1 px-1 text-sm text-soft">{{ $item->location->label() }}<br>{{ $item->found_at->translatedFormat('d M Y') }}</p>
                    </a>
                </li>
            @endforeach
        </ul>
        {{ $items->links() }}
    @endif
    <p class="mt-16 text-center text-sm text-soft">Prototipe akademik Kelompok 7, Manajemen Proyek TI. Semua data di sini adalah data contoh.</p>
</x-layout>
