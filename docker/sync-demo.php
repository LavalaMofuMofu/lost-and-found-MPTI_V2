<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (in_array('--count', $argv, true)) {
    echo App\Models\User::count();
    exit(0);
}

$pw = config('lostfound.demo_password', 'DemoKelompok7');
$emails = [
    'admin@lostfound.test',
    'pimpinan@lostfound.test',
    'satpam.ft@lostfound.test',
    'satpam.rektorat@lostfound.test',
];

$updated = 0;
foreach (App\Models\User::whereIn('email', $emails)->get() as $u) {
    $u->password = $pw;
    $u->is_active = true;
    $u->save();
    $updated++;
}

echo "Synced {$updated} demo accounts.\n";
