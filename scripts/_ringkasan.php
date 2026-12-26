<?php

// Ringkasan isi data untuk membandingkan keadaan sebelum dan sesudah pemulihan.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

foreach (['users', 'categories', 'found_items', 'item_photos', 'lost_reports', 'matches', 'claims', 'handovers', 'audit_logs'] as $table) {
    if (Illuminate\Support\Facades\Schema::hasTable($table)) {
        $rows = Illuminate\Support\Facades\DB::table($table)->orderBy('id')->get();
        echo str_pad($table, 14), str_pad((string) $rows->count(), 6), substr(hash('sha256', $rows->toJson()), 0, 12), "\n";
    }
}
$secret = App\Models\FoundItem::whereNotNull('hidden_attributes')->get()->map(fn ($i) => $i->hidden_attributes);
echo 'ciri rahasia terbaca ', $secret->filter()->count(), "\n";
$claims = app(App\Services\ClaimService::class);
$photos = app(App\Services\PhotoService::class);
$ok = App\Models\Handover::with('claim.foundItem')->get()->filter(fn ($h) => $claims->receiptIsIntact($h) && hash('sha256', $photos->readClaimantPhoto($h->claimant_photo_path)) === $h->photo_hash);
echo 'berita acara dan foto utuh ', $ok->count(), "\n";
$files = collect(Illuminate\Support\Facades\Storage::disk('public')->allFiles())->sort()->map(fn ($f) => $f.hash_file('sha256', Illuminate\Support\Facades\Storage::disk('public')->path($f)));
echo 'foto barang ', $files->count(), ' ', substr(hash('sha256', $files->implode('')), 0, 12), "\n";
