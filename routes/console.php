<?php

use App\Services\RetentionService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('lostfound:harian', function (RetentionService $retention) {
    $r = $retention->runDaily();
    $this->info("Dibatalkan: {$r['cancelled']}. Lewat masa simpan: {$r['expired']}. Foto pengambil dihapus: {$r['photos']}.");
})->purpose('Batalkan laporan yang tidak diantar 3 hari dan tandai barang yang lewat masa simpan');

Schedule::command('lostfound:harian')->dailyAt('01:00');
Schedule::exec('bash '.base_path('scripts/backup.sh'))->dailyAt('02:00');
