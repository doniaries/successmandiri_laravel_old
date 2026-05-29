<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$dos = DB::table("transaksi_do")
    ->whereDate("tanggal", "2026-05-24")
    ->get();

echo "System DO Bayar Hutang (Total): " . $dos->sum("pembayaran_hutang") . "\n";

