<x-layout wide title="Klaim {{ $claim->code }}">
    <x-header :back="route('staff.claims')" :title="$claim->foundItem->title"/>
    <div class="flex flex-wrap items-center gap-3"><x-status :value="$claim->status"/><span class="text-soft">{{ $claim->code }}, rak {{ $claim->foundItem->storage_rack }}</span></div>
    <div class="mt-6 grid gap-5 lg:grid-cols-2">
        <section class="card p-7"><h2 class="text-sm font-semibold text-soft">Ciri menurut penemu</h2><p class="mt-2 text-xl font-semibold leading-relaxed">{{ $claim->foundItem->hidden_attributes ?: 'Tidak diisi. Periksa langsung pada barangnya.' }}</p></section>
        <section class="card p-7"><h2 class="text-sm font-semibold text-soft">Ciri menurut {{ $claim->claimant_name }}</h2><p class="mt-2 text-xl font-semibold leading-relaxed">{{ $claim->claimed_attributes }}</p></section>
    </div>
    <p class="mt-4 text-soft">Kata yang sama: <strong class="text-ink">{{ $similarity }}%</strong>. Angka ini hanya petunjuk karena orang bisa memakai kata berbeda untuk ciri yang sama.</p>
    @if ($claim->verification_note)<p class="mt-3 text-soft">Catatan {{ $claim->verifier?->name }}: <span class="text-ink">{{ $claim->verification_note }}</span></p>@endif
    @error('decision')<p class="error">{{ $message }}</p>@enderror

    @if ($claim->status === 'CLAIM_SUBMITTED')
        @if (! $first)
            <p class="tone-sand mt-8 rounded-3xl px-5 py-4 font-medium">Masih ada klaim lebih awal untuk barang ini. Selesaikan klaim itu dulu.</p>
        @else
            <form method="post" action="{{ route('staff.claim.verify', $claim) }}" class="mt-8 space-y-5">@csrf
                <label class="flex items-start gap-3 rounded-3xl bg-mist px-5 py-4 font-medium"><input type="checkbox" required class="mt-1 h-5 w-5 accent-green" formnovalidate>KTM atau KTP asli sudah saya periksa</label>
                <x-input name="note" label="Catatan" type="textarea" hint="Wajib diisi kalau ditolak. Pengklaim bisa membacanya." maxlength="500"/>
                <div class="grid gap-3 sm:grid-cols-2"><button name="decision" value="terima" class="btn-ink">Cirinya cocok, setujui</button><button name="decision" value="tolak" class="btn-clay" formnovalidate>Tolak klaim</button></div></form>
        @endif
    @elseif ($claim->status === 'VERIFIED_READY_FOR_HANDOVER')
        <section class="mt-10"><h2 class="text-2xl font-bold tracking-tight">Foto serah-terima</h2><p class="mt-1 text-soft">Ambil foto pengambil sambil memegang barang dan kartu identitasnya.</p>
            <form method="post" action="{{ route('staff.claim.handover', $claim) }}" enctype="multipart/form-data" class="mt-5" x-data="cameraField()" x-init="start()" @submit="stop()">@csrf
                <div class="hatch relative grid aspect-[4/3] max-w-2xl place-items-center overflow-hidden rounded-4xl">
                    <video x-ref="video" x-show="live && !shot" autoplay playsinline muted class="absolute inset-0 h-full w-full object-cover"></video>
                    <img x-show="shot" x-cloak :src="shot" alt="Hasil foto" class="absolute inset-0 h-full w-full object-cover">
                    <p x-show="!live && !shot" class="relative max-w-xs px-6 text-center font-medium" x-text="message"></p>
                </div>
                <input type="file" name="photo" accept="image/*" capture="user" x-ref="file" class="sr-only" id="handover-photo" @change="fromFile($event)" aria-label="Unggah foto serah-terima">
                @error('photo')<p class="error">{{ $message }}</p>@enderror
                <p class="error" x-show="needPhoto" x-cloak role="alert">Ambil foto dulu sebelum menyerahkan barang.</p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <button type="button" class="btn-soft" x-show="live && !shot" @click="snap()"><x-icon name="camera"/>Ambil foto</button>
                    <button type="button" class="btn-soft" x-show="shot" x-cloak @click="retake()">Ulangi foto</button>
                    <label for="handover-photo" class="btn-soft cursor-pointer" x-show="!live">Unggah foto</label>
                    <button class="btn-ink" @click="if (!shot) { $event.preventDefault(); needPhoto = true }">Serahkan barang</button>
                </div>
            </form>
            <details class="mt-10"><summary class="cursor-pointer font-semibold text-clay-deep">Barang tidak jadi diambil</summary>
                <form method="post" action="{{ route('staff.claim.cancel', $claim) }}" class="mt-4 space-y-4">@csrf<x-input name="note" label="Alasan" required maxlength="500"/><button class="btn-clay">Batalkan klaim</button></form></details></section>
    @elseif ($claim->status === 'COMPLETED')
        <a href="{{ route('staff.claim.receipt', $claim) }}" class="btn-ink mt-8">Lihat berita acara</a>
    @endif
</x-layout>
