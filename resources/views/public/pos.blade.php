<x-layout :title="$pos->name">
    <p class="big-label">Kamu di</p>
    <h1 class="big-value">{{ $pos->name }}</h1>
    <p class="mt-4 text-lg text-soft">Pilih yang sesuai dengan keperluanmu.</p>
    <div class="mt-8 grid gap-4">
        <a href="{{ route('found.create', ['pos' => $pos->qr_token]) }}" class="flex min-h-[112px] items-center justify-between rounded-4xl bg-green px-7 text-xl font-semibold text-white hover:bg-green-deep">Titip barang temuan<x-icon name="next"/></a>
        <a href="{{ route('catalog') }}" class="flex min-h-[112px] items-center justify-between rounded-4xl bg-sand px-7 text-xl font-semibold hover:brightness-95">Cari barang saya<x-icon name="next"/></a>
    </div>
</x-layout>
