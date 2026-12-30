@php
    $valuableNames = $categories->where('is_valuable', true)->pluck('name')->implode(', ');
    $flowSteps = [
        [
            'no' => '1',
            'actor' => 'Penemu',
            'icon' => 'plus',
            'badge' => 'bg-green text-white',
            'title' => 'Lapor temuan',
            'desc' => 'Unggah foto, isi detail & ciri rahasia tanpa perlu akun, lalu dapat token 6 angka.',
        ],
        [
            'no' => '2',
            'actor' => 'Penemu → Satpam',
            'icon' => 'pin',
            'badge' => 'bg-green-tint text-green-deep',
            'title' => 'Titip di pos',
            'desc' => "Antar barang fisik ke pos tujuan maks. {$dropOffDays} hari. Satpam input token & nomor rak.",
        ],
        [
            'no' => '3',
            'actor' => 'Sistem & Satpam',
            'icon' => 'link',
            'badge' => 'bg-sand-tint text-sand-deep',
            'title' => 'Katalog & cocokkan',
            'desc' => "Barang tayang di katalog publik dan dicocokkan otomatis dengan laporan hilang (skor ≥ {$threshold}%).",
        ],
        [
            'no' => '4',
            'actor' => 'Pemilik → Satpam',
            'icon' => 'lock',
            'badge' => 'bg-sand text-ink',
            'title' => 'Klaim & verifikasi',
            'desc' => 'Pemilik ajukan klaim dengan ciri rahasia, lalu datang ke pos membawa KTM atau KTP asli.',
        ],
        [
            'no' => '5',
            'actor' => 'Satpam & Pemilik',
            'icon' => 'check',
            'badge' => 'bg-ink text-white',
            'title' => 'Serah-terima',
            'desc' => 'Satpam mengambil foto bukti bertanda air dan menerbitkan Berita Acara digital.',
        ],
    ];
    $scoreBars = [
        ['Kategori barang', (int) round(($weights['category'] ?? 0.30) * 100), 'bg-green', 'Harus sama persis agar masuk kandidat'],
        ['Kemiripan kata', (int) round(($weights['words'] ?? 0.25) * 100), 'bg-green', 'Nama barang, merek, dan deskripsi (Jaccard)'],
        ['Warna barang', (int) round(($weights['color'] ?? 0.20) * 100), 'bg-sand', 'Sama persis 100%, satu kelompok warna 50%'],
        ['Lokasi kejadian', (int) round(($weights['location'] ?? 0.15) * 100), 'bg-sand', 'Titik sama 100%, satu fakultas 70%, lainnya 30%'],
        ['Selisih waktu', (int) round(($weights['time'] ?? 0.10) * 100), 'bg-clay', 'Ditemukan ≤ 1 hari penuh, menurun sampai 14 hari'],
    ];
    $faqs = [
        [
            'q' => 'Apakah mahasiswa, dosen, atau tamu harus membuat akun terlebih dahulu?',
            'a' => 'Tidak perlu. Seluruh layanan masyarakat kampus — mencari barang di katalog, melapor temuan, melapor kehilangan, mengklaim barang, dan mengecek status tiket — dapat langsung dipakai tanpa mendaftar atau login. Akun hanya digunakan oleh Satpam Pos, Pimpinan, dan Admin.',
        ],
        [
            'q' => 'Mengapa barang temuan yang baru saya laporkan belum muncul di katalog?',
            'a' => "Barang temuan baru akan tayang di katalog publik setelah barang fisiknya benar-benar diantar ke pos satpam tujuan dan diverifikasi oleh petugas menggunakan token 6 angka. Mekanisme ini mencegah laporan palsu. Bila barang tidak diantar dalam {$dropOffDays} hari, laporan otomatis dibatalkan.",
        ],
        [
            'q' => 'Apakah ciri rahasia saya aman dan bisa dilihat orang lain di katalog?',
            'a' => 'Aman. Ciri rahasia dienkripsi di basis data dan tidak pernah ditampilkan di katalog publik maupun API terbuka. Hanya petugas pos yang berwenang yang dapat membacanya saat membandingkan jawaban pengklaim untuk memastikan kepemilikan asli.',
        ],
        [
            'q' => 'Bagaimana jika saya lupa menyimpan token 8 karakter tiket kehilangan atau klaim?',
            'a' => 'Demi privasi, token 8 karakter hanya ditampilkan sekali dan disimpan dalam bentuk hash sehingga tidak bisa dipulihkan. Jika tiket sempat dibuka di perangkat yang sama, kamu masih bisa membukanya dari daftar "Dibuka di perangkat ini" di menu Tiket selama sesi peramban belum dihapus. Jika tidak, kamu dapat membuat laporan baru atau langsung menanyakan ke pos satpam penyimpanan dengan membawa KTM/KTP asli.',
        ],
        [
            'q' => 'Bagaimana jika ada lebih dari satu orang yang mengklaim barang yang sama?',
            'a' => 'Klaim tetap diterima oleh sistem dan masuk dalam antrean berdasarkan waktu masuk (pertama masuk, pertama diperiksa). Petugas akan memverifikasi klaim pertama terlebih dahulu. Jika klaim pertama ditolak atau dibatalkan, barulah klaim berikutnya diproses.',
        ],
        [
            'q' => 'Berapa lama barang dan foto serah-terima disimpan di sistem?',
            'a' => "Masa simpan barang di pos mengikuti ketentuan tiap kategori (umumnya 90 hari sejak barang diterima pos). Jika melewati masa simpan, admin mencatat pelepasan barang (hibah atau pemusnahan). Sementara itu, foto dokumentasi pengambil saat serah-terima disimpan terenkripsi selama {$photoDays} hari lalu dihapus otomatis demi privasi, sedangkan Berita Acara dan sidik digitalnya (SHA-256) tetap tersimpan.",
        ],
    ];
@endphp

<x-layout wide title="Panduan">
    {{-- Hero --}}
    <div class="grid items-start gap-8 lg:grid-cols-[1fr_360px]">
        <div>
            <h1>
                <span class="big-label block">Panduan pengguna</span>
                <span class="big-value block">Cara kerja sistem</span>
            </h1>
            <p class="mt-4 max-w-xl text-lg text-soft">
                Pahami alur pelaporan, pencocokan otomatis, verifikasi klaim, hingga serah-terima barang di seluruh pos satpam kampus.
            </p>
            <div class="mt-6 flex flex-wrap gap-2">
                <span class="chip tone-green"><x-icon name="check" class="h-4 w-4"/>Tanpa perlu akun</span>
                <span class="chip tone-sand"><x-icon name="pin" class="h-4 w-4"/>{{ $dropPoints->count() }} pos satpam aktif</span>
                <span class="chip tone-gray"><x-icon name="lock" class="h-4 w-4"/>Ciri rahasia terenkripsi</span>
            </div>
            <div class="mt-6 flex flex-wrap gap-3">
                <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-onboarding'))" class="btn-ink">Putar ulang pengenalan singkat</button>
                <a href="{{ route('catalog') }}" class="btn-soft">Buka katalog</a>
            </div>
        </div>

        <aside class="card p-5" aria-label="Aksi cepat">
            <p class="px-2 text-sm font-semibold text-soft">Mau langsung mulai?</p>
            <div class="mt-3 space-y-1">
                <a href="{{ route('found.create') }}" class="row-link">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-green text-white"><x-icon name="plus" class="h-5 w-5"/></span>
                    <span class="min-w-0 flex-1"><span class="block font-semibold">Saya menemukan barang</span><span class="block text-sm text-soft">Lapor &amp; dapat token 6 angka</span></span>
                    <x-icon name="next" class="h-5 w-5 text-soft"/>
                </a>
                <a href="{{ route('lost.create') }}" class="row-link">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-sand text-ink"><x-icon name="search" class="h-5 w-5"/></span>
                    <span class="min-w-0 flex-1"><span class="block font-semibold">Saya kehilangan barang</span><span class="block text-sm text-soft">Sistem carikan barang mirip</span></span>
                    <x-icon name="next" class="h-5 w-5 text-soft"/>
                </a>
                <a href="{{ route('ticket') }}" class="row-link">
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-mist text-ink"><x-icon name="ticket" class="h-5 w-5"/></span>
                    <span class="min-w-0 flex-1"><span class="block font-semibold">Cek status tiket</span><span class="block text-sm text-soft">Buka tiket HLG atau CLM</span></span>
                    <x-icon name="next" class="h-5 w-5 text-soft"/>
                </a>
            </div>
        </aside>
    </div>

    {{-- Bagian 1: Peta Alur Sistem End-to-End --}}
    <section class="mt-12" aria-labelledby="alur-lengkap">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="alur-lengkap" class="text-2xl font-bold tracking-tight sm:text-3xl">Alur lengkap sistem</h2>
                <p class="mt-1 text-soft">Lima tahap utama dari barang ditemukan sampai resmi kembali ke pemiliknya.</p>
            </div>
        </div>

        <ol class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($flowSteps as $i => $step)
                <li class="card relative flex flex-col p-5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="grid h-10 w-10 place-items-center rounded-2xl {{ $step['badge'] }} font-bold tabular-nums">
                            <x-icon :name="$step['icon']" class="h-5 w-5"/>
                        </span>
                        <span class="text-xs font-semibold text-faint">Tahap {{ $step['no'] }}</span>
                    </div>
                    <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-soft">{{ $step['actor'] }}</p>
                    <h3 class="mt-1 text-lg font-bold leading-snug">{{ $step['title'] }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-soft">{{ $step['desc'] }}</p>
                </li>
            @endforeach
        </ol>

        <div class="tone-sand mt-4 flex flex-wrap items-center justify-between gap-3 rounded-3xl px-5 py-4 text-sm">
            <p class="font-medium">
                <strong>Barang hilang belum ada di katalog?</strong> Buat <a href="{{ route('lost.create') }}" class="underline decoration-2 underline-offset-2">Laporan Kehilangan</a> agar sistem otomatis mencocokkan setiap ada barang temuan baru yang masuk ke pos.
            </p>
            <a href="{{ route('catalog') }}" class="font-semibold underline decoration-2 underline-offset-2">Lihat katalog →</a>
        </div>
    </section>

    {{-- Bagian 2: Panduan Langkah demi Langkah per Peran (Tab Interaktif) --}}
    <section class="mt-14" aria-labelledby="panduan-peran" x-data="{ tab: @js($initialTab) }">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h2 id="panduan-peran" class="text-2xl font-bold tracking-tight sm:text-3xl">Panduan langkah demi langkah</h2>
                <p class="mt-1 text-soft">Pilih situasi atau peranmu untuk melihat petunjuk rinci.</p>
            </div>
            <div role="tablist" aria-label="Pilih peran panduan" class="grid grid-cols-2 gap-1 rounded-3xl bg-mist p-1.5 sm:inline-flex sm:rounded-full">
                @foreach ([
                    ['temuan', 'Menemukan'],
                    ['hilang', 'Kehilangan'],
                    ['klaim', 'Mengklaim'],
                    ['petugas', 'Petugas & Admin'],
                ] as [$key, $label])
                    <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}"
                            :aria-selected="tab === '{{ $key }}'"
                            @click="tab = '{{ $key }}'"
                            :class="tab === '{{ $key }}' ? 'bg-white text-ink shadow-card' : 'text-soft hover:text-ink'"
                            class="min-h-[44px] rounded-2xl px-4 py-2 text-sm font-semibold transition-colors sm:rounded-full">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Panel 1: Menemukan Barang --}}
        <div id="panel-temuan" role="tabpanel" aria-labelledby="tab-temuan" x-show="tab === 'temuan'" x-cloak class="mt-6">
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ([
                    ['01', 'Buka formulir temuan atau pindai QR pos', 'Buka menu Lapor lalu pilih Saya menemukan barang. Kamu juga bisa langsung memindai QR code yang tertempel di pos satpam sehingga pos tujuan otomatis terpilih.'],
                    ['02', 'Lengkapi foto, detail, dan ciri rahasia', 'Unggah foto barang (otomatis dikompres di peramban), isi nama barang, kategori, warna, lokasi, serta pos tujuan. Jangan tulis nama atau nomor pribadi yang terlihat di dalam barang pada deskripsi umum.'],
                    ['03', 'Catat kode temuan dan token 6 angka', 'Setelah menekan Kirim laporan, layar menampilkan kode temuan (TMU-XXXXX) dan token drop-off 6 angka. Simpan atau tangkap layar token ini.'],
                    ['04', "Antar barang ke pos maksimal {$dropOffDays} hari", "Serahkan barang fisik ke pos satpam tujuan dan sebutkan token 6 angka. Petugas memverifikasi barang lalu menayangkannya di katalog. Jika lewat {$dropOffDays} hari tidak diantar, laporan batal otomatis."],
                ] as [$num, $title, $body])
                    <article class="card p-6">
                        <span class="chip tone-green tabular-nums">Langkah {{ $num }}</span>
                        <h3 class="mt-3 text-lg font-bold">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-soft">{{ $body }}</p>
                    </article>
                @endforeach
            </div>
            <div class="tone-green mt-5 flex flex-col justify-between gap-4 rounded-3xl p-5 sm:flex-row sm:items-center">
                <p class="text-sm font-medium">
                    <strong>Ciri rahasia wajib</strong> diisi untuk kategori barang berharga: {{ $valuableNames }}. Ciri ini dienkripsi dan tidak tampil di katalog.
                </p>
                <a href="{{ route('found.create') }}" class="btn-ink shrink-0"><x-icon name="plus" class="h-5 w-5"/>Lapor temuan</a>
            </div>
        </div>

        {{-- Panel 2: Kehilangan Barang --}}
        <div id="panel-hilang" role="tabpanel" aria-labelledby="tab-hilang" x-show="tab === 'hilang'" x-cloak class="mt-6">
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ([
                    ['01', 'Cari lebih dulu di Katalog', 'Gunakan kolom pencarian dan tombol Filter (kategori, fakultas, status, rentang tanggal) di halaman Katalog. Jika barangmu sudah ada, langsung ajukan klaim.'],
                    ['02', 'Buat laporan kehilangan bila belum ditemukan', 'Buka menu Lapor → Saya kehilangan barang. Isi nama barang, kategori, warna, lokasi terakhir terlihat, perkiraan waktu hilang, dan nomor WhatsApp aktif.'],
                    ['03', 'Simpan nomor tiket dan token 8 karakter', 'Setelah dikirim, catat nomor tiket (HLG-XXXXX) dan token 8 karakter. Token hanya ditampilkan satu kali dan dipakai untuk membuka status tiketmu.'],
                    ['04', 'Pantau kandidat barang mirip di menu Tiket', 'Buka menu Tiket kapan saja. Sistem menampilkan barang temuan yang mirip secara otomatis, termasuk bila barang baru masuk ke pos di hari berikutnya.'],
                ] as [$num, $title, $body])
                    <article class="card p-6">
                        <span class="chip tone-sand tabular-nums">Langkah {{ $num }}</span>
                        <h3 class="mt-3 text-lg font-bold">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-soft">{{ $body }}</p>
                    </article>
                @endforeach
            </div>

            {{-- Penjelasan Visual Pencocokan Otomatis --}}
            <div class="card mt-5 p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-lg font-bold">Bagaimana sistem mencocokkan laporan secara otomatis?</h3>
                        <p class="mt-1 text-sm text-soft">Sistem menghitung skor kemiripan dari lima komponen. Pasangan dengan skor minimal <strong>{{ $threshold }}%</strong> masuk daftar kandidat (maksimal {{ $maxCandidates }} kandidat teratas).</p>
                    </div>
                    <span class="chip tone-green">Ambang skor ≥ {{ $threshold }}%</span>
                </div>
                <div class="mt-5 space-y-3">
                    @foreach ($scoreBars as [$name, $pct, $color, $note])
                        <div>
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <span class="font-semibold">{{ $name }} <span class="font-normal text-soft">— {{ $note }}</span></span>
                                <span class="font-bold tabular-nums">{{ $pct }}%</span>
                            </div>
                            <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-mist">
                                <div class="h-full rounded-full {{ $color }}" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('catalog') }}" class="btn-soft">Cari di katalog</a>
                <a href="{{ route('lost.create') }}" class="btn-ink">Lapor kehilangan</a>
            </div>
        </div>

        {{-- Panel 3: Mengklaim Barang --}}
        <div id="panel-klaim" role="tabpanel" aria-labelledby="tab-klaim" x-show="tab === 'klaim'" x-cloak class="mt-6">
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ([
                    ['01', 'Buka detail barang dan tekan Ini barang saya', 'Buka barang yang sesuai dari Katalog atau dari daftar kandidat di tiket kehilanganmu, periksa lokasi pos penyimpanan, lalu tekan tombol Ini barang saya.'],
                    ['02', 'Sebutkan ciri kepemilikan yang tidak ada di katalog', 'Tulis ciri khusus yang hanya diketahui pemilik asli (misalnya isi dompet, gambar layar kunci, stiker, atau goresan tersembunyi), lalu isi nama dan nomor WhatsApp.'],
                    ['03', 'Simpan tiket klaim (CLM-XXXXX) dan token', 'Catat nomor tiket dan token 8 karakter yang muncul. Kamu bisa memantau apakah klaim sedang menunggu verifikasi, siap diambil, atau ditolak beserta alasannya.'],
                    ['04', 'Datang ke pos membawa KTM atau KTP asli', 'Kunjungi pos satpam tempat barang disimpan dengan membawa identitas asli dan nomor tiket. Setelah petugas memverifikasi ciri, dilakukan foto bukti serah-terima dan penerbitan Berita Acara.'],
                ] as [$num, $title, $body])
                    <article class="card p-6">
                        <span class="chip tone-clay tabular-nums">Langkah {{ $num }}</span>
                        <h3 class="mt-3 text-lg font-bold">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-soft">{{ $body }}</p>
                    </article>
                @endforeach
            </div>
            <div class="tone-sand mt-5 flex flex-col justify-between gap-4 rounded-3xl p-5 sm:flex-row sm:items-center">
                <p class="text-sm font-medium">
                    <strong>Antrean klaim adil (FIFO):</strong> Bila barang sedang diklaim orang lain, klaimmu tetap diterima dan diperiksa berurutan jika klaim sebelumnya tidak terbukti.
                </p>
                <div class="flex shrink-0 flex-wrap gap-2">
                    <a href="{{ route('catalog') }}" class="btn-ink">Buka katalog</a>
                    <a href="{{ route('ticket') }}" class="btn bg-white text-ink hover:bg-mist">Cek tiket</a>
                </div>
            </div>
        </div>

        {{-- Panel 4: Petugas & Admin --}}
        <div id="panel-petugas" role="tabpanel" aria-labelledby="tab-petugas" x-show="tab === 'petugas'" x-cloak class="mt-6 space-y-5">
            <div class="card p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="chip tone-green">Satpam Pos</span>
                        <h3 class="mt-2 text-xl font-bold">Alur kerja operasional di pos satpam</h3>
                    </div>
                    @auth
                        @if (in_array(auth()->user()->role, ['satpam', 'admin'], true))
                            <a href="{{ route('staff.dashboard') }}" class="btn-ink">Buka menu Pos</a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn-ink">Masuk petugas</a>
                    @endauth
                </div>
                <ol class="mt-5 grid gap-4 sm:grid-cols-2">
                    @foreach ([
                        ['1. Terima barang titipan', 'Di halaman Pos, masukkan token 6 angka dari penemu. Cocokkan kondisi fisik barang dengan fotonya, isi nomor rak penyimpanan, lalu tekan Terima dan tampilkan di katalog. Laporan yang tidak layak juga bisa dibatalkan.'],
                        ['2. Tinjau pasangan pencocokan', 'Buka menu Cocokkan untuk melihat pasangan laporan hilang dan barang temuan beserta rincian 5 komponen skor. Putuskan Cocok atau Tidak cocok, lalu hubungi pelapor lewat tombol WhatsApp.'],
                        ['3. Periksa klaim sesuai antrean', 'Buka menu Klaim dan pilih klaim yang menunggu. Bandingkan ciri rahasia terenkripsi dengan ciri dari pengklaim, periksa KTM atau KTP asli, lalu setujui atau tolak (penolakan wajib disertai alasan).'],
                        ['4. Serah-terima & Berita Acara', 'Pada klaim yang disetujui, ambil foto pengambil bersama barang dan kartu identitasnya (atau unggah foto bila kamera nonaktif), lalu tekan Serahkan barang. Berita acara bertanda hash SHA-256 langsung terbit dan bisa dicetak.'],
                    ] as [$title, $body])
                        <li class="rounded-3xl bg-mist p-5">
                            <h4 class="font-bold">{{ $title }}</h4>
                            <p class="mt-1.5 text-sm leading-relaxed text-soft">{{ $body }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="grid gap-5 lg:grid-cols-2">
                <article class="card p-6">
                    <span class="chip tone-sand">Pimpinan</span>
                    <h3 class="mt-3 text-xl font-bold">Pemantauan kinerja layanan</h3>
                    <p class="mt-2 text-sm leading-relaxed text-soft">
                        Menu <strong>Pantau</strong> menampilkan tingkat pengembalian barang (dibandingkan target operasional 70%), grafik perbandingan laporan temuan dan kehilangan dalam 6 bulan terakhir, serta daftar barang yang mendekati atau melewati masa simpan.
                    </p>
                    @auth
                        @if (in_array(auth()->user()->role, ['pimpinan', 'admin'], true))
                            <a href="{{ route('admin.dashboard') }}" class="btn-soft mt-5">Buka halaman Pantau</a>
                        @endif
                    @endauth
                </article>

                <article class="card p-6">
                    <span class="chip tone-ink">Admin</span>
                    <h3 class="mt-3 text-xl font-bold">Pengelolaan tata kelola &amp; data induk</h3>
                    <ul class="mt-3 space-y-2 text-sm text-soft">
                        <li><strong class="text-ink">Masa simpan:</strong> Mencatat pelepasan barang yang melewati batas simpan (dihibahkan atau dimusnahkan).</li>
                        <li><strong class="text-ink">Akun:</strong> Membuat akun baru serta mengaktifkan atau menonaktifkan akun petugas.</li>
                        <li><strong class="text-ink">Pos dan kategori:</strong> Mencetak poster QR code per pos satpam dan mengatur lama masa simpan tiap kategori.</li>
                        <li><strong class="text-ink">Jejak audit:</strong> Meninjau riwayat seluruh tindakan penting petugas dan tugas harian sistem.</li>
                    </ul>
                </article>
            </div>
        </div>
    </section>

    {{-- Bagian 3: Kode Tiket, Token, dan Arti Status --}}
    <section class="mt-14 grid gap-6 lg:grid-cols-2" aria-labelledby="kode-dan-status">
        <article class="card p-6">
            <h2 id="kode-dan-status" class="text-xl font-bold">Memahami kode &amp; token</h2>
            <p class="mt-1 text-sm text-soft">Setiap proses menghasilkan kode unik agar mudah dilacak tanpa akun.</p>
            <dl class="mt-5 space-y-4">
                <div class="rounded-3xl bg-mist p-4">
                    <dt class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold">TMU-XXXXX</span>
                        <span class="chip tone-green">Token drop-off 6 angka</span>
                    </dt>
                    <dd class="mt-1.5 text-sm text-soft">Kode barang temuan. Tunjukkan token 6 angka kepada satpam saat mengantar barang ke pos tujuan (maksimal {{ $dropOffDays }} hari).</dd>
                </div>
                <div class="rounded-3xl bg-mist p-4">
                    <dt class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold">HLG-XXXXX</span>
                        <span class="chip tone-sand">Token akses 8 karakter</span>
                    </dt>
                    <dd class="mt-1.5 text-sm text-soft">Tiket laporan kehilangan. Gunakan bersama token 8 karakter di menu <strong>Tiket</strong> untuk melihat kandidat barang mirip.</dd>
                </div>
                <div class="rounded-3xl bg-mist p-4">
                    <dt class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold">CLM-XXXXX</span>
                        <span class="chip tone-clay">Token akses 8 karakter</span>
                    </dt>
                    <dd class="mt-1.5 text-sm text-soft">Tiket pengajuan klaim barang. Dipakai untuk memantau hasil verifikasi satpam dan dibawa saat pengambilan di pos.</dd>
                </div>
            </dl>
            <p class="hint flex items-start gap-2"><x-icon name="lock" class="mt-0.5 h-4 w-4 shrink-0"/>Token 8 karakter hanya ditampilkan sekali saat laporan atau klaim berhasil dikirim.</p>
        </article>

        <article class="card p-6">
            <h2 class="text-xl font-bold">Arti status barang &amp; klaim</h2>
            <p class="mt-1 text-sm text-soft">Warna label menunjukkan posisi barang saat ini di dalam sistem.</p>
            <ul class="mt-5 space-y-3">
                @foreach ([
                    ['PENDING_DROP_OFF', 'Laporan temuan dibuat, menunggu penemu mengantar fisik barang ke pos.'],
                    ['AVAILABLE', 'Barang diterima satpam, tersimpan di rak pos, dan tampil di katalog publik.'],
                    ['MATCHED', 'Petugas mengonfirmasi barang cocok dengan salah satu laporan kehilangan.'],
                    ['CLAIMED', 'Barang sedang diajukan klaim dan menunggu pemeriksaan petugas pos.'],
                    ['VERIFIED_READY_FOR_HANDOVER', 'Klaim disetujui petugas; pemilik siap mengambil barang di pos dengan KTM/KTP asli.'],
                    ['RETURNED', 'Barang sudah diserahkan kembali kepada pemilik dan Berita Acara telah terbit.'],
                    ['EXPIRED', 'Barang melewati batas masa simpan dan menunggu tindak lanjut admin.'],
                ] as [$status, $desc])
                    <li class="flex flex-col items-start gap-1.5 border-b border-line/70 pb-3 last:border-0 last:pb-0 sm:flex-row sm:items-center sm:gap-3">
                        <span class="shrink-0"><x-status :value="$status"/></span>
                        <span class="text-sm text-soft">{{ $desc }}</span>
                    </li>
                @endforeach
            </ul>
        </article>
    </section>

    {{-- Bagian 4: Pos Satpam & Ketentuan Kategori (Data Dinamis dari Database) --}}
    <section class="mt-10 grid gap-6 lg:grid-cols-2" aria-labelledby="pos-dan-kategori">
        <article class="card p-6">
            <h2 id="pos-dan-kategori" class="text-xl font-bold">Pos satpam kampus ({{ $dropPoints->count() }} pos aktif)</h2>
            <p class="mt-1 text-sm text-soft">Barang temuan dapat dititipkan atau diambil pada pos yang tercantum di detail barang. Setiap pos juga memiliki poster QR code untuk pelaporan cepat.</p>
            <ul class="mt-5 flex flex-wrap gap-2">
                @foreach ($dropPoints as $dp)
                    <li class="chip tone-gray"><x-icon name="pin" class="h-4 w-4 text-green"/>{{ $dp->name }}</li>
                @endforeach
            </ul>
        </article>

        <article class="card p-6">
            <h2 class="text-xl font-bold">Ketentuan ciri rahasia &amp; masa simpan</h2>
            <p class="mt-1 text-sm text-soft">Kategori bernilai tinggi mewajibkan ciri rahasia untuk melindungi kepemilikan.</p>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-line text-xs uppercase tracking-wide text-soft">
                            <th class="pb-2 pr-3 font-semibold">Kategori</th>
                            <th class="pb-2 px-2 font-semibold">Ciri rahasia</th>
                            <th class="pb-2 pl-2 text-right font-semibold">Masa simpan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60">
                        @foreach ($categories as $cat)
                            <tr>
                                <td class="py-2.5 pr-3 font-medium">{{ $cat->name }}</td>
                                <td class="py-2.5 px-2">
                                    <span class="chip !px-2.5 !py-0.5 !text-xs {{ $cat->is_valuable ? 'tone-sand' : 'tone-gray' }}">
                                        {{ $cat->is_valuable ? 'Wajib' : 'Opsional' }}
                                    </span>
                                </td>
                                <td class="py-2.5 pl-2 text-right tabular-nums text-soft">{{ $cat->retention_days }} hari</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </article>
    </section>

    {{-- Bagian 5: Pertanyaan Umum (FAQ Accordion) --}}
    <section class="mt-14" aria-labelledby="faq" x-data="{ open: 0 }">
        <h2 id="faq" class="text-2xl font-bold tracking-tight sm:text-3xl">Pertanyaan umum</h2>
        <p class="mt-1 text-soft">Jawaban cepat untuk hal-hal yang paling sering ditanyakan pengguna.</p>
        <div class="mt-6 space-y-3">
            @foreach ($faqs as $idx => $faq)
                <div class="card overflow-hidden">
                    <button type="button"
                            @click="open = open === {{ $idx }} ? null : {{ $idx }}"
                            :aria-expanded="open === {{ $idx }}"
                            aria-controls="faq-panel-{{ $idx }}"
                            class="flex w-full items-center justify-between gap-4 px-6 py-5 text-left font-semibold hover:bg-mist/60">
                        <span>{{ $faq['q'] }}</span>
                        <x-icon name="down" class="h-5 w-5 text-soft transition-transform duration-200" x-bind:class="open === {{ $idx }} && 'rotate-180'"/>
                    </button>
                    <div id="faq-panel-{{ $idx }}" x-show="open === {{ $idx }}" x-cloak class="border-t border-line/60 px-6 pb-5 pt-4 text-sm leading-relaxed text-soft">
                        {{ $faq['a'] }}
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <p class="mt-16 text-center text-sm text-soft">Prototipe akademik Kelompok 7, Manajemen Proyek TI · Universitas Lambung Mangkurat.</p>
</x-layout>
