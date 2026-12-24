<x-layout title="Lapor kehilangan">
    <x-header :back="route('report')" title="Lapor kehilangan" sub="Sistem mencocokkan laporanmu dengan barang di semua pos, sekarang dan setiap ada barang baru."/>
    <form method="post" action="{{ route('lost.store') }}" class="space-y-6" x-data="reportForm('hilang', { category: '{{ old('category_id') }}', valuable: [] })" @submit="send($event)" @input.debounce.500ms="save()">
        @csrf @include('partials.honeypot')
        @include('partials.item-fields')
        <x-input name="description" label="Ciri barang" type="textarea" optional hint="Makin lengkap, makin mudah dicocokkan. Simpan ciri paling rahasia untuk saat klaim."/>
        <div class="grid gap-6 sm:grid-cols-2">
            <x-input name="last_location_id" label="Terakhir dilihat di" type="select" required>@include('partials.location-options', ['field' => 'last_location_id'])</x-input>
            <x-input name="lost_at" label="Perkiraan waktu hilang" type="datetime-local" required max="{{ now()->format('Y-m-d\TH:i') }}"/>
        </div>
        <x-input name="contact_name" label="Nama lengkap" required autocomplete="name"/>
        <x-input name="contact_info" label="Nomor WhatsApp" type="tel" required inputmode="tel" autocomplete="tel" placeholder="081234567890" hint="Hanya dilihat petugas pos."/>
        <p x-show="offline" x-cloak role="alert" class="tone-clay rounded-3xl px-5 py-4 font-medium">Koneksi terputus. Isian sudah disimpan di perangkat ini. Kirim lagi saat koneksi kembali.</p>
        <button class="btn-ink w-full" :disabled="busy" x-text="busy ? 'Mengirim…' : 'Kirim laporan'">Kirim laporan</button>
    </form>
</x-layout>
