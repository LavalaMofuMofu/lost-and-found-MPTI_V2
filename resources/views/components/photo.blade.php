@props(['label' => 'Foto barang', 'hint' => null])
<div x-data="photoField()">
    <span class="label" id="photo-label">{{ $label }}</span>
    <label class="hatch relative grid min-h-[200px] cursor-pointer place-items-center overflow-hidden rounded-4xl border border-line focus-within:ring-2 focus-within:ring-green">
        <img x-show="preview" x-cloak :src="preview" alt="Pratinjau foto" class="absolute inset-0 h-full w-full object-cover">
        <span x-show="!preview" class="btn bg-white shadow-card"><x-icon name="camera"/>Ambil atau pilih foto</span>
        <input type="file" name="photo" accept="image/*" class="absolute inset-0 cursor-pointer opacity-0" aria-labelledby="photo-label" @change="pick($event)" required>
    </label>
    <p class="hint" x-text="info || @js($hint ?? 'JPG, PNG, atau WebP, maksimal 15 MB. Foto dikecilkan otomatis sebelum dikirim.')"></p>
    <p class="error" x-show="error" x-text="error" x-cloak role="alert"></p>
    @error('photo')<p class="error">{{ $message }}</p>@enderror
</div>
