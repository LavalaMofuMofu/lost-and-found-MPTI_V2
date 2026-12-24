<x-layout wide title="Klaim">
    <x-header title="Klaim"/>
    @forelse ($claims as $c)
        <a href="{{ route('staff.claim', $c) }}" class="row-link mt-1"><x-thumb :item="$c->foundItem"/><span class="min-w-0 flex-1"><span class="block font-semibold">{{ $c->foundItem->title }}</span><span class="block text-sm text-soft">{{ $c->claimant_name }}, {{ $c->code }}</span></span><x-status :value="$c->status"/></a>
    @empty <div class="hatch rounded-4xl px-6 py-16 text-center text-lg font-semibold">Belum ada klaim</div> @endforelse
    {{ $claims->links() }}
</x-layout>
