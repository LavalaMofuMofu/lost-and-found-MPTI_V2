<x-layout title="Berita acara {{ $claim->code }}">
    <x-header :back="route('staff.claim', $claim)" title="Berita acara serah-terima"/>
    <div class="card overflow-hidden">@if ($photoUrl)<img src="{{ $photoUrl }}" alt="Foto serah-terima dengan tanda air" class="w-full bg-mist">@else<p class="hatch px-7 py-12 text-center font-semibold">Foto sudah dihapus karena melewati batas simpan</p>@endif
        <dl class="grid grid-cols-2 gap-5 p-7">
            <div><dt class="dt">Barang</dt><dd class="dd">{{ $claim->foundItem->title }}</dd></div><div><dt class="dt">Kode temuan</dt><dd class="dd">{{ $claim->foundItem->code }}</dd></div>
            <div><dt class="dt">Diterima oleh</dt><dd class="dd">{{ $claim->claimant_name }}</dd></div><div><dt class="dt">Nomor klaim</dt><dd class="dd">{{ $claim->code }}</dd></div>
            <div><dt class="dt">Diserahkan oleh</dt><dd class="dd">{{ $handover->officer->name }}</dd></div><div><dt class="dt">Waktu</dt><dd class="dd">{{ $handover->handed_at->translatedFormat('d M Y, H:i') }} WITA</dd></div>
            <div class="col-span-2"><dt class="dt">Token SHA-256</dt><dd class="mt-1 break-all font-mono text-sm">{{ $handover->receipt_hash }}</dd></div>
            <div class="col-span-2">@if ($intact)<span class="chip tone-green"><x-icon name="check" class="h-4 w-4"/>Isi berita acara utuh</span>@else<span class="chip tone-clay">Isi berita acara berubah setelah diterbitkan</span>@endif</div>
        </dl></div>
    <button type="button" onclick="print()" class="btn-ink no-print mt-6 w-full">Cetak</button>
</x-layout>
