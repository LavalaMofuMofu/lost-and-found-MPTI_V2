<x-layout title="Klaim barang">
    <x-header :back="route('item.show', $item)" title="Klaim barang"/>
    <div class="card mb-8 flex items-center gap-4 p-4">
        <x-thumb :item="$item" class="h-20 w-20 rounded-3xl"/>
        <div><p class="text-lg font-semibold">{{ $item->title }}</p><p class="text-sm text-soft">{{ $item->dropPoint->name }}</p></div>
    </div>
    <form method="post" action="{{ route('claim.store', $item) }}" class="space-y-6" x-data="{ busy: false }" @submit="busy = true">
        @csrf @include('partials.honeypot')
        <x-input name="claimed_attributes" label="Ciri yang hanya diketahui pemiliknya" type="textarea" required minlength="10" placeholder="Contoh: ada foto keluarga di dalam, resleting kanan macet" hint="Jangan ulangi yang sudah tampil di katalog. Hanya petugas pos yang bisa membaca jawabanmu."/>
        <x-input name="claimant_name" label="Nama lengkap" required autocomplete="name" hint="Samakan dengan KTM atau KTP yang akan kamu bawa."/>
        <x-input name="claimant_contact" label="Nomor WhatsApp" type="tel" required inputmode="tel" autocomplete="tel" placeholder="081234567890"/>
        <button class="btn-ink w-full" :disabled="busy">Kirim klaim</button>
    </form>
</x-layout>
