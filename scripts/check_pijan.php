<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$row = DB::table("transaksi_do")
    ->join("penjual", "transaksi_do.penjual_id", "=", "penjual.id")
    ->where("penjual.nama", "LIKE", "%PIJAN%")
    ->where("transaksi_do.tanggal", "LIKE", "2026-05-24%")
    ->select("transaksi_do.sisa_bayar", "transaksi_do.cara_bayar", "transaksi_do.pembayaran_hutang")
    ->first();
echo json_encode($row);

