<x-layout title="Lapor">
    <h1><span class="big-label block">Lapor</span><span class="big-value block">Apa yang terjadi?</span></h1>
    <div class="mt-10 grid gap-4">
        <a href="{{ route('found.create') }}" class="flex min-h-[132px] items-center justify-between gap-4 rounded-4xl bg-green px-7 py-6 text-white hover:bg-green-deep"><span><span class="block text-2xl font-bold">Saya menemukan barang</span><span class="mt-1 block text-white/90">Isi laporan, lalu antar ke pos satpam.</span></span><x-icon name="next"/></a>
        <a href="{{ route('lost.create') }}" class="flex min-h-[132px] items-center justify-between gap-4 rounded-4xl bg-sand px-7 py-6 hover:brightness-95"><span><span class="block text-2xl font-bold">Saya kehilangan barang</span><span class="mt-1 block">Sistem mencarikan barang yang mirip.</span></span><x-icon name="next"/></a>
    </div>
</x-layout>
