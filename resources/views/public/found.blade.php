<x-layout title="Lapor barang temuan">
    <x-header :back="route('report')" title="Lapor barang temuan" sub="Terima kasih sudah peduli. Setelah ini kamu dapat token untuk ditunjukkan ke petugas pos."/>
    <form method="post" action="{{ route('found.store') }}" enctype="multipart/form-data" class="space-y-6"
          x-data="reportForm('temuan', { category: '{{ old('category_id') }}', valuable: @js($categories->where('is_valuable', true)->pluck('id')->map(fn ($i) => (string) $i)->values()) })" @submit="send($event)" @input.debounce.500ms="save()">
        @csrf @include('partials.honeypot')
        <x-photo/>
        @include('partials.item-fields')
        <x-input name="description" label="Deskripsi umum" type="textarea" optional hint="Bagian ini tampil di katalog. Jangan tulis nama atau nomor yang ada di dalam barang."/>
        <div>
            <label class="label" for="hidden_attributes">Ciri rahasia <span class="font-normal text-soft" x-text="isValuable ? '(wajib untuk kategori ini)' : '(opsional)'"></span></label>
            <textarea id="hidden_attributes" name="hidden_attributes" rows="3" class="field" :required="isValuable" placeholder="Contoh: isi dompet, gambar layar kunci, goresan">{{ old('hidden_attributes') }}</textarea>
            <p class="hint">Hanya dibaca petugas untuk memastikan pemilik asli. Tidak tampil di katalog.</p>
            @error('hidden_attributes')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-6 sm:grid-cols-2">
            <x-input name="location_id" label="Ditemukan di" type="select" required>@include('partials.location-options', ['field' => 'location_id'])</x-input>
            <x-input name="found_at" label="Waktu ditemukan" type="datetime-local" required :value="now()->format('Y-m-d\TH:i')" max="{{ now()->format('Y-m-d\TH:i') }}"/>
        </div>
        <x-input name="drop_point_id" label="Pos satpam tujuan" type="select" required hint="Antar barang ke pos ini paling lambat 3 hari.">
            <option value="">Pilih pos</option>
            @foreach ($pos as $p)<option value="{{ $p->id }}" @selected(old('drop_point_id', $selectedPos) == $p->id)>{{ $p->name }}</option>@endforeach
        </x-input>
        <div class="grid gap-6 sm:grid-cols-2">
            <x-input name="finder_name" label="Namamu" optional autocomplete="name"/>
            <x-input name="finder_contact" label="Nomor WhatsApp" type="tel" optional inputmode="tel" autocomplete="tel" placeholder="081234567890"/>
        </div>
        <p x-show="offline" x-cloak role="alert" class="tone-clay rounded-3xl px-5 py-4 font-medium">Koneksi terputus. Isian sudah disimpan di perangkat ini. Kirim lagi saat koneksi kembali.</p>
        <button class="btn-ink w-full" :disabled="busy" x-text="busy ? 'Mengirim…' : 'Kirim laporan'">Kirim laporan</button>
    </form>
</x-layout>
