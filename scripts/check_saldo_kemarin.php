<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$pid = 3;
$start = "2026-05-24 00:00:00";

$saldoKemarin = DB::table("jurnal_keuangan")
    ->where("perusahaan_id", $pid)
    ->where("tanggal", "<", $start)
    ->where("mempengaruhi_kas", 1)
    ->selectRaw("COALESCE(SUM(CASE WHEN jenis_transaksi=\"Pemasukan\" THEN nominal ELSE 0 END),0) - COALESCE(SUM(CASE WHEN jenis_transaksi=\"Pengeluaran\" THEN nominal ELSE 0 END),0) as total")
    ->value("total");

echo json_encode(["saldoKemarin" => (float) $saldoKemarin]);

