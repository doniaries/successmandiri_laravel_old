<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$pid = 3;
$start = "2026-05-24 00:00:00";
$end = "2026-05-24 23:59:59";
$rows = DB::table("transaksi_do")->join("penjual", "transaksi_do.penjual_id", "=", "penjual.id")->where("transaksi_do.perusahaan_id", $pid)->whereBetween("transaksi_do.tanggal", [$start, $end])->where("transaksi_do.pembayaran_hutang", ">", 0)->select("penjual.nama", "transaksi_do.pembayaran_hutang")->get();
echo json_encode($rows);

