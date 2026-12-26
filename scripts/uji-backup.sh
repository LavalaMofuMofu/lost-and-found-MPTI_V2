#!/usr/bin/env bash
# Uji pemulihan: backup, hapus semua data, pulihkan, lalu bandingkan isinya.
# Hanya untuk laptop (APP_ENV=local), karena data benar-benar dihapus di tengah uji.
set -euo pipefail
cd "$(dirname "$0")/.."
source scripts/_basisdata.sh
[ "$(get APP_ENV)" = "local" ] || { echo "Dibatalkan: uji ini hanya boleh dijalankan saat APP_ENV=local." >&2; exit 1; }
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

php scripts/_ringkasan.php > "$tmp/sebelum"
arsip="$(scripts/backup.sh)"
echo "1. Backup dibuat: $arsip"
rm -rf storage/app/public/items storage/app/private/handovers storage/app/handovers
php artisan migrate:fresh --force --quiet
php scripts/_ringkasan.php > "$tmp/kosong"
cmp -s "$tmp/sebelum" "$tmp/kosong" && { echo "GAGAL: data tidak terhapus, uji tidak sah" >&2; exit 1; }
echo "2. Semua data dihapus"
mulai=$SECONDS
scripts/pulihkan.sh "$arsip" --ya > /dev/null
echo "3. Dipulihkan dalam $((SECONDS - mulai)) detik"
php scripts/_ringkasan.php > "$tmp/sesudah"
cat "$tmp/sesudah"
if cmp -s "$tmp/sebelum" "$tmp/sesudah"; then echo "LULUS: isi data sama persis seperti sebelum dihapus"
else echo "GAGAL: ada perbedaan. Arsip masih tersimpan di $arsip" >&2; diff "$tmp/sebelum" "$tmp/sesudah" >&2; exit 1; fi
