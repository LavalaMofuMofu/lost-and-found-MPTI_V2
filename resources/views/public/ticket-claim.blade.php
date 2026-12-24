<x-layout :title="$claim->code">
    <x-header :back="route('ticket')" title="Klaim {{ $claim->foundItem->title }}"/>
    <div class="card p-6">
        <div class="flex items-center justify-between gap-3"><p class="font-semibold">{{ $claim->code }}</p><x-status :value="$claim->status"/></div>
        <p class="mt-5 border-t border-line pt-5 text-lg">
            @switch($claim->status)
                @case('CLAIM_SUBMITTED') Datang ke <strong>{{ $claim->foundItem->dropPoint->name }}</strong> dengan KTM atau KTP asli. Petugas akan memeriksa cirinya bersamamu. @break
                @case('VERIFIED_READY_FOR_HANDOVER') Klaim disetujui. Ambil barang di <strong>{{ $claim->foundItem->dropPoint->name }}</strong> dan bawa KTM atau KTP asli. @break
                @case('REJECTED') Klaim belum bisa diterima. Alasan petugas: <strong>{{ $claim->verification_note }}</strong> @break
                @case('COMPLETED') Barang sudah kamu terima. Senang barangnya kembali. @break
            @endswitch
        </p>
    </div>
</x-layout>
