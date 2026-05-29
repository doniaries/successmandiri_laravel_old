<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$names = ["ANE", "MANSYAH", "PIJAN", "UCOK"];
foreach($names as $name) {
    $row = DB::table("transaksi_do")
        ->join("penjual", "transaksi_do.penjual_id", "=", "penjual.id")
        ->where("penjual.nama", "LIKE", "%".$name."%")
        ->where("transaksi_do.tanggal", "LIKE", "2026-05-24%")
        ->select("penjual.nama", "transaksi_do.sisa_bayar", "transaksi_do.cara_bayar")
        ->first();
    echo json_encode($row) . "\n";
}

