{{-- Kolom yang sama untuk laporan temuan dan laporan hilang --}}
<x-input name="title" label="Nama barang" placeholder="Contoh: Dompet kulit" required maxlength="120"/>
<div class="grid gap-6 sm:grid-cols-2">
    <x-input name="category_id" label="Kategori" type="select" required x-model="category">
        <option value="">Pilih kategori</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>{{ $c->name }}</option>@endforeach
    </x-input>
    <x-input name="color" label="Warna utama" type="select" required>
        <option value="">Pilih warna</option>
        @foreach ($colors as $c)<option @selected(old('color') === $c) value="{{ $c }}">{{ ucfirst($c) }}</option>@endforeach
    </x-input>
</div>
<x-input name="brand" label="Merek" optional maxlength="60"/>
