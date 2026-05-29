<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$pid = 3;
$start = "2026-05-24 00:00:00";
$end = "2026-05-24 23:59:59";
$doByrHutang = DB::table("transaksi_do")->where("perusahaan_id", $pid)->whereBetween("tanggal", [$start, $end])->sum("pembayaran_hutang");
echo json_encode(["doByrHutang" => (float) $doByrHutang]);

