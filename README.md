# Sistem Lost and Found Kampus

Prototipe web untuk melaporkan, mencocokkan, dan mengembalikan barang hilang di kampus. Dibuat Kelompok 7 untuk UAS Manajemen Proyek TI. **Semua data bawaan adalah data contoh.** Prototipe ini belum diuji untuk dipakai di server produksi.

## Menjalankan di laptop

Butuh PHP 8.2 atau lebih baru (ekstensi `pdo_sqlite`, `gd`, `mbstring`, `openssl`) dan Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Di Windows, ganti `cp` dengan `copy` dan `touch database/database.sqlite` dengan `type nul > database\database.sqlite`.

Buka http://localhost:8000. Kata sandi akun contoh muncul di terminal saat `migrate --seed`. Supaya tetap sama setiap kali, isi `SEED_PASSWORD` di `.env` sebelum menjalankan seeder.

| Akun contoh | Peran |
| --- | --- |
| admin@lostfound.test | Admin |
| pimpinan@lostfound.test | Pimpinan |
| satpam.ft@lostfound.test | Satpam Pos FT |
| satpam.rektorat@lostfound.test | Satpam Pos Rektorat |

Mengulang data dari awal: `php artisan migrate:fresh --seed`.

### Memakai PostgreSQL atau MySQL

Buat basis data kosong, lalu ubah `DB_CONNECTION=pgsql` atau `mysql` dan isi `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` di `.env`.

## Mengubah tampilan

CSS hasil build sudah disertakan. Kalau mengubah kelas di `resources/views`, jalankan `npm install` sekali, lalu `npm run build`.

## Menguji

```bash
vendor/bin/phpunit --testdox                      # semua tes
vendor/bin/phpunit --exclude-group antarmuka      # backend saja
```

Tes dalam grup `antarmuka` membuka halaman web, jadi baru bisa lulus setelah berkas tampilan tersedia.

Uji backup, pemulihan, dan beban dijelaskan di `docs/rilis-dan-pemulihan.md`.

Hasil rinci uji pencocokan tersimpan di `storage/app/uji/pencocokan.txt`.

## Tugas terjadwal

`php artisan lostfound:harian` membatalkan laporan yang tidak diantar dalam 3 hari, menandai barang yang lewat masa simpan, dan menghapus foto pengambil setelah 365 hari (`CLAIMANT_PHOTO_DAYS`). Di server, jalankan lewat cron: `* * * * * php artisan schedule:run`.

## Backend dan frontend

Backend berisi basis data, aturan bisnis, controller, REST API, dan tes. Frontend berisi `resources/views`, `resources/css`, `public/css`, `public/js`, `public/fonts`, `package.json`, dan `tailwind.config.js`. Selama frontend belum digabung, REST API dan `/up` sudah bisa dipakai, tetapi halaman web belum.

## Susunan kode

| Folder | Isi |
| --- | --- |
| `app/Services` | Aturan bisnis: laporan, pencocokan, klaim, foto, retensi |
| `app/Http/Controllers` | Halaman web |
| `app/Http/Controllers/Api` | REST API `/api/v1` (kontrak: `docs/openapi.yaml`) |
| `resources/views` | Tampilan |
| `tests` | Tes otomatis |
| `docs` | Panduan pengguna, panduan rilis, dan kontrak API |

## Keamanan

Di server, isi `APP_DEBUG=false`. Jangan mengunggah berkas `.env`. Kunci `APP_KEY` dipakai untuk mengenkripsi ciri rahasia dan foto pengambil. Kalau kunci itu hilang, data tersebut tidak bisa dibuka lagi.
