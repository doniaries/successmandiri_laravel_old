<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$pid = 3;
$start = "2026-05-24 00:00:00";
$end = "2026-05-24 23:59:59";

$doStats = DB::table("transaksi_do")
    ->where("perusahaan_id", $pid)
    ->whereBetween("tanggal", [$start, $end])
    ->selectRaw("SUM(sub_total) as sub_total, SUM(pengambilan_biaya) as pengambilan_biaya, SUM(tunai) as tunai, SUM(transfer) as transfer, SUM(cair_di_luar) as cair")
    ->first();

// Also Operasional
// Operasional Masuk
$operasionalMasuk = DB::table("jurnal_keuangan")
    ->where("perusahaan_id", $pid)
    ->whereBetween("tanggal", [$start, $end])
    ->where("mempengaruhi_kas", 1)
    ->where("sumber_transaksi", "!=", "Tutup Hari") // just in case
    ->where("jenis_transaksi", "Pemasukan")
    ->sum("nominal");

// Operasional Keluar
$operasionalKeluar = DB::table("jurnal_keuangan")
    ->where("perusahaan_id", $pid)
    ->whereBetween("tanggal", [$start, $end])
    ->where("mempengaruhi_kas", 1)
    ->where("sumber_transaksi", "!=", "Tutup Hari")
    ->where("jenis_transaksi", "Pengeluaran")
    ->sum("nominal");

echo json_encode([
    "operasionalMasuk" => (float) $operasionalMasuk,
    "operasionalKeluar" => (float) $operasionalKeluar,
    "doSubTotal" => (float) $doStats->sub_total,
    "doBiaya" => (float) $doStats->pengambilan_biaya,
    "doTunai" => (float) $doStats->tunai,
    "doTransfer" => (float) $doStats->transfer,
    "doCair" => (float) $doStats->cair,
]);

