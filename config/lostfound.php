<?php

return [
    // Batas kirim formulir publik per menit per alamat IP
    'report_limit' => env('REPORT_LIMIT_PER_MINUTE', 10),

    // Kata sandi bawaan untuk 4 akun demo (tampil di halaman masuk)
    'demo_password' => env('DEMO_PASSWORD', 'DemoKelompok7'),
];
