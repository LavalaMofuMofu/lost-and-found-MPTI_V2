@php
$autoOpen = ! auth()->check() && request()->routeIs('catalog');
$steps = [
    [
        'badge' => 'Langkah 1 dari 3',
        'tone' => 'tone-green',
        'image' => asset('images/onboarding-1.jpg'),
        'alt' => 'Ilustrasi katalog barang temuan lintas pos satpam tanpa daftar akun',
        'title' => 'Cari & lapor tanpa perlu akun',
        'body' => 'Semua barang temuan dari 13 pos satpam kampus terkumpul di satu katalog. Mahasiswa dan dosen bisa langsung mencari atau melapor tanpa registrasi.',
        'points' => ['Terbuka untuk seluruh civitas', 'Pencarian cepat per kategori & fakultas'],
    ],
    [
        'badge' => 'Langkah 2 dari 3',
        'tone' => 'tone-sand',
        'image' => asset('images/onboarding-2.jpg'),
        'alt' => 'Ilustrasi alur penemu: foto barang, dapat token 6 angka, antar ke pos satpam',
        'title' => 'Menemukan barang? Foto, dapat token, antar ke pos',
        'body' => 'Isi formulir temuan dan unggah foto barang. Kamu langsung mendapat token 6 angka untuk ditunjukkan saat menitipkan barang ke pos satpam tujuan dalam 3 hari.',
        'points' => ['Foto otomatis dikompres di browser', 'Token 6 angka mempercepat serah titipan'],
    ],
    [
        'badge' => 'Langkah 3 dari 3',
        'tone' => 'tone-clay',
        'image' => asset('images/onboarding-3.jpg'),
        'alt' => 'Ilustrasi alur klaim pemilik: verifikasi ciri rahasia, KTM atau KTP, dan serah-terima aman',
        'title' => 'Kehilangan barang? Verifikasi aman dengan ciri rahasia',
        'body' => 'Jika barangmu ada di katalog, ajukan klaim dengan menyebut ciri rahasia yang tidak ditampilkan ke publik. Jika belum ada, buat laporan hilang lalu pantau kandidat lewat menu Tiket.',
        'points' => ['Ciri rahasia hanya dibaca petugas pos', 'Pengambilan di pos wajib membawa KTM / KTP asli'],
    ],
];
@endphp
<div x-data="onboardingGuide({{ $autoOpen ? 'true' : 'false' }}, {{ count($steps) }})"
     x-show="open" x-cloak
     @open-onboarding.window="replay()"
     @keydown.escape.window="if (open) dismiss()"
     @wheel="blockBgScroll($event)"
     @touchmove="blockBgScroll($event)"
     role="dialog" aria-modal="true" aria-labelledby="onboarding-title"
     class="no-print fixed inset-0 z-50 flex items-end justify-center overscroll-none bg-ink/45 p-3 backdrop-blur-sm sm:items-center sm:p-5">
    <div x-ref="card" @click.outside="dismiss()" class="card no-scrollbar relative max-h-[92dvh] w-full max-w-lg overflow-y-auto overscroll-contain p-5 sm:p-6">
        <div class="grid grid-cols-3 items-center">
            <div></div>
            <div class="flex items-center gap-1.5 justify-self-center">
                @foreach ($steps as $i => $_)
                    <button type="button" @click="step = {{ $i }}"
                            aria-label="Langkah {{ $i + 1 }} dari {{ count($steps) }}"
                            :aria-current="step === {{ $i }} ? 'step' : null"
                            class="h-2 rounded-full transition-all"
                            :class="step === {{ $i }} ? 'w-7 bg-green' : 'w-2 bg-line hover:bg-faint'"></button>
                @endforeach
            </div>
            <button type="button" @click="dismiss()" class="justify-self-end rounded-full px-3 py-1.5 text-sm font-semibold text-soft transition-colors hover:bg-mist hover:text-ink">
                Lewati
            </button>
        </div>

        @foreach ($steps as $i => $s)
            <div x-show="step === {{ $i }}" class="mt-3">
                <div class="overflow-hidden rounded-3xl border border-line/70 bg-mist">
                    <img src="{{ $s['image'] }}" alt="{{ $s['alt'] }}" class="aspect-[16/9] max-h-56 w-full object-cover" width="1200" height="675">
                </div>
                <div class="mt-4">
                    <span class="chip {{ $s['tone'] }}">{{ $s['badge'] }}</span>
                    <h2 id="{{ $i === 0 ? 'onboarding-title' : 'onboarding-step-'.$i }}" class="mt-2.5 text-xl font-bold leading-snug tracking-tight text-ink sm:text-2xl">{{ $s['title'] }}</h2>
                    <p class="mt-2 text-[15px] leading-relaxed text-soft">{{ $s['body'] }}</p>
                    <ul class="mt-3 space-y-1.5">
                        @foreach ($s['points'] as $pt)
                            <li class="flex items-center gap-2.5 text-sm font-medium text-ink">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-green-tint text-green-deep"><x-icon name="check" class="h-3.5 w-3.5"/></span>
                                <span>{{ $pt }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endforeach

        <div class="mt-5 flex items-center justify-between gap-3">
            <button type="button" x-show="step > 0" @click="prev()" class="btn-soft">Kembali</button>
            <a href="{{ route('guide') }}" x-show="step === 0" @click="dismiss()" class="text-sm font-semibold text-soft underline-offset-4 hover:text-ink hover:underline">Lihat panduan lengkap</a>
            <button type="button" x-show="step < total - 1" @click="next()" class="btn-ink ml-auto">Lanjut<x-icon name="next" class="h-5 w-5"/></button>
            <button type="button" x-show="step === total - 1" @click="dismiss()" class="btn-ink ml-auto">Mulai pakai</button>
        </div>
    </div>
</div>
