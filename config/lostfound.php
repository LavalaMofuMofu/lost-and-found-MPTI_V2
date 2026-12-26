<?php

return [
    // Batas kirim formulir publik per menit per alamat IP
    'report_limit' => env('REPORT_LIMIT_PER_MINUTE', 10),

    // Foto pengambil dihapus setelah sekian hari sejak serah-terima (SADD 5.7, UU No. 27 Tahun 2022)
    'claimant_photo_days' => (int) env('CLAIMANT_PHOTO_DAYS', 365),
];
