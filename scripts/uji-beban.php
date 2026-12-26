<?php

// Uji ketahanan sederhana: banyak permintaan bersamaan ke halaman yang hanya dibaca.
// Pakai: php scripts/uji-beban.php https://alamat-aplikasi [jumlah=200] [bersamaan=20]
$base = rtrim($argv[1] ?? '', '/') ?: exit("Sebutkan alamat aplikasinya.\n");
$total = max(1, (int) ($argv[2] ?? 200));
$parallel = min($total, max(1, (int) ($argv[3] ?? 20)));
$paths = ['/', '/?q=dompet', '/lapor/temuan', '/tiket', '/up'];
$times = [];
$codes = [];
$sent = 0;
$pool = curl_multi_init();
$add = function () use (&$sent, $base, $paths, $pool) {
    $c = curl_init($base.$paths[$sent++ % count($paths)]);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30]);
    curl_multi_add_handle($pool, $c);
};
$start = microtime(true);
while ($sent < $parallel) {
    $add();
}
do {
    curl_multi_exec($pool, $running);
    while ($info = curl_multi_info_read($pool)) {
        $c = $info['handle'];
        $code = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        $codes[$code] = ($codes[$code] ?? 0) + 1;
        $times[] = curl_getinfo($c, CURLINFO_TOTAL_TIME);
        curl_multi_remove_handle($pool, $c);
        if ($sent < $total) {
            $add();
        }
    }
    curl_multi_select($pool, 0.2);
} while ($running || count($times) < $total);
sort($times);
$at = fn (float $p) => $times[(int) min(count($times) - 1, floor($p * count($times)))];
$ok = $codes[200] ?? 0;
printf("Permintaan : %d, %d bersamaan, selesai %.1f detik\n", $total, $parallel, microtime(true) - $start);
printf("Berhasil   : %d (%.1f%%)\n", $ok, 100 * $ok / $total);
printf("Waktu      : median %.2f detik, 95%% di bawah %.2f detik, terlama %.2f detik\n", $at(.5), $at(.95), end($times));
printf("Kode       : %s\n", json_encode($codes));
exit($ok === $total && $at(.95) <= 2.5 ? 0 : 1);
