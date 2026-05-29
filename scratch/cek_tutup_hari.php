<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\TutupHari;

$closings = TutupHari::orderBy('tanggal', 'desc')->take(5)->get();

echo "=== DAFTAR TUTUP HARI TERBARU ===\n";
foreach ($closings as $c) {
    echo "ID: {$c->id} | Tanggal: {$c->tanggal->toDateString()} | Perusahaan: {$c->perusahaan_id} | Status: {$c->status} | Created: {$c->created_at}\n";
}

$now = now();
echo "\nWaktu Server Sekarang: " . $now->toDateTimeString() . " (" . $now->timezoneName . ")\n";
