<x-layout wide title="Barang">
    <x-header title="Barang"/>
    <form method="get" class="flex flex-wrap gap-3">
        <div class="min-w-[220px] flex-1"><label for="q" class="sr-only">Cari nama barang</label><input id="q" name="q" type="search" value="{{ $search }}" placeholder="Cari nama barang" class="field !rounded-full"></div>
        <div><label for="pos" class="sr-only">Pos</label><select id="pos" name="pos" class="field !rounded-full" onchange="this.form.submit()"><option value="0">Semua pos</option>@foreach ($posList as $p)<option value="{{ $p->id }}" @selected($pos === $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <button class="btn-ink">Cari</button>
    </form>
    <ul class="mt-6 divide-y divide-line">
        @forelse ($items as $i)
            <li class="py-1"><a href="{{ route('staff.item', $i) }}" class="row-link"><x-thumb :item="$i"/><span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $i->title }}</span><span class="block truncate text-sm text-soft">{{ $i->dropPoint->name }}{{ $i->storage_rack ? ', rak '.$i->storage_rack : '' }}</span></span><x-status :value="$i->status"/></a></li>
        @empty <li class="hatch mt-2 rounded-4xl px-6 py-14 text-center font-semibold">Tidak ada barang yang sesuai pencarian</li> @endforelse
    </ul>
    {{ $items->links() }}
</x-layout>
