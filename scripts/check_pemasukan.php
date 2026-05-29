<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$pid = 3;
$start = "2026-05-24 00:00:00";
$end = "2026-05-24 23:59:59";

$doTunai = DB::table("transaksi_do")->where("perusahaan_id", $pid)->whereBetween("tanggal", [$start, $end])->where("cara_bayar", "tunai")->sum("sisa_bayar");
$doTransfer = DB::table("transaksi_do")->where("perusahaan_id", $pid)->whereBetween("tanggal", [$start, $end])->where("cara_bayar", "transfer")->sum("sisa_bayar");
$doCairLuar = DB::table("transaksi_do")->where("perusahaan_id", $pid)->whereBetween("tanggal", [$start, $end])->where("cara_bayar", "cair di luar")->sum("sisa_bayar");
$doBiaya = DB::table("transaksi_do")->where("perusahaan_id", $pid)->whereBetween("tanggal", [$start, $end])->selectRaw("SUM(upah_bongkar + biaya_lain) as total")->value("total");

$operasionalMasuk = DB::table("jurnal_keuangan")
    ->where("perusahaan_id", $pid)
    ->whereBetween("tanggal", [$start, $end])
    ->where("mempengaruhi_kas", 1)
    ->where("jenis_transaksi", "Pemasukan")
    ->where("sumber_transaksi", "!=", "DO")
    ->sum("nominal");

echo json_encode([
    "doTunai" => (float) $doTunai,
    "doTransfer" => (float) $doTransfer,
    "doCairLuar" => (float) $doCairLuar,
    "doBiaya" => (float) $doBiaya,
    "opMasuk" => (float) $operasionalMasuk
]);

