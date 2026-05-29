<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$rows = DB::table("transaksi_do")
    ->join("penjual", "transaksi_do.penjual_id", "=", "penjual.id")
    ->where("transaksi_do.tanggal", "LIKE", "2026-05-24%")
    ->where("transaksi_do.cara_bayar", "transfer")
    ->select("penjual.nama", "transaksi_do.sisa_bayar")
    ->get();
foreach($rows as $r) {
    echo $r->nama . ": " . $r->sisa_bayar . "\n";
}

