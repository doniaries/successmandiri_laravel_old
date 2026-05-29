<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\TransaksiDo;

$txs = TransaksiDo::whereDate('tanggal', '2026-05-24')->get();
echo "Data Transaksi DO tanggal 2026-05-24:\n";
echo "Total: " . $txs->count() . "\n";
foreach($txs as $tx) {
    echo "- ID: {$tx->id} | Tanggal: {$tx->tanggal} | Status: {$tx->status} | Synced: {$tx->is_synced}\n";
}
