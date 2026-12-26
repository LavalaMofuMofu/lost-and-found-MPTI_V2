# Rilis, backup, dan pemulihan

## Tes sebelum rilis

Setiap push menjalankan `.github/workflows/tes.yml`: seluruh tes pada SQLite, PostgreSQL, dan MySQL, lalu uji backup dan pemulihan.

## Menjalankan di Railway

Isi berkas di dalam kontainer Railway hilang setiap kali deploy. Karena itu basis data dan foto harus disimpan di luar kontainer.

1. Tambahkan layanan PostgreSQL atau MySQL, lalu isi `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
2. Pasang volume pada folder `storage/app` supaya foto tidak hilang.
3. Isi `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, dan `APP_URL` (alamat https).
4. Perintah saat deploy: `php artisan migrate --force`. Jangan memakai `migrate:fresh` atau `--seed`, karena keduanya mengembalikan data ke awal.
5. Isi data contoh satu kali saja: `php artisan db:seed --force`.
6. Tugas harian butuh layanan cron yang menjalankan `php artisan schedule:run` tiap menit.

Untuk membuktikan data bertahan: kirim satu laporan uji, deploy ulang, lalu buka lagi tiketnya.

## Backup

`scripts/backup.sh` menyalin basis data dan foto ke satu arsip di `storage/backup`. Arsip yang lebih tua dari 14 hari dihapus. Penjadwal Laravel menjalankannya setiap pukul 02.00. Simpan salinan arsip dan `APP_KEY` di tempat lain, karena tanpa `APP_KEY` ciri rahasia dan foto pengambil tidak bisa dibuka.

## Pemulihan

`scripts/pulihkan.sh storage/backup/lostfound-....tar.gz --ya` menimpa data sekarang dengan isi arsip.

## Uji backup dan ketahanan

```bash
scripts/uji-backup.sh                                   # backup, hapus, pulihkan, bandingkan (hanya APP_ENV=local)
php scripts/uji-beban.php https://alamat-aplikasi 200 50  # 200 permintaan, 50 bersamaan
```

Uji beban lulus bila semua permintaan berhasil dan 95% selesai dalam 2,5 detik. Uptime 99% hanya bisa dibuktikan dengan pemantauan, misalnya UptimeRobot yang membuka `/up` setiap 5 menit.

## Rollback

1. `php artisan down`
2. Kembali ke versi sebelumnya, lalu `composer install --no-dev -o`.
3. Kalau rilis mengubah skema, pulihkan basis data dari backup.
4. `php artisan up`
