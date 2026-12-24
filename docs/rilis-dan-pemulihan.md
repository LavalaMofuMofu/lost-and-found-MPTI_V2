# Rilis, backup, dan rollback

Prosedur ini disiapkan untuk staging dan produksi. Pada UAS, sistem dijalankan di lingkungan lokal; langkah server di bawah belum pernah dijalankan pada VPS.

## Build dan integrasi

Setiap push menjalankan `.github/workflows/tes.yml`: memasang dependensi, lalu menjalankan seluruh tes pada SQLite dan PostgreSQL.

## Rilis

1. Pastikan tes lulus di branch `main`.
2. Beri tag, misalnya `v0.9.0`.
3. Di server: jalankan `scripts/backup.sh`, ambil tag, lalu `composer install --no-dev -o`, `php artisan migrate --force`, `php artisan optimize`.
4. Buka `/up`. Status 200 berarti aplikasi menyala.

## Backup dan pemulihan

`scripts/backup.sh` menyalin basis data dan folder foto ke satu arsip bertanggal. Simpan arsip dan `APP_KEY` di tempat yang berbeda.

Pemulihan: ekstrak arsip, kembalikan basis data (`pg_restore` atau salin berkas SQLite), kembalikan `storage/app`, lalu cek satu berita acara lama masih bertanda "utuh".

## Rollback

1. `php artisan down`
2. Kembali ke tag sebelumnya, lalu `composer install --no-dev -o`.
3. Kalau rilis mengubah skema, pulihkan basis data dari backup langkah 3 di atas.
4. `php artisan up`
