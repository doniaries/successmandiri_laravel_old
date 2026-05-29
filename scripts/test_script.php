<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$saldoDb = DB::table("perusahaan")->where("id", 3)->value("saldo");
$jurnalSum = DB::table("jurnal_keuangan")->where("perusahaan_id", 3)->where("mempengaruhi_kas", 1)->selectRaw("COALESCE(SUM(CASE WHEN jenis_transaksi=\"Pemasukan\" THEN nominal ELSE 0 END),0) - COALESCE(SUM(CASE WHEN jenis_transaksi=\"Pengeluaran\" THEN nominal ELSE 0 END),0) as total")->value("total");
$jurnalSumUpTo24 = DB::table("jurnal_keuangan")->where("perusahaan_id", 3)->where("mempengaruhi_kas", 1)->where("tanggal", "<=", "2026-05-24 23:59:59")->selectRaw("COALESCE(SUM(CASE WHEN jenis_transaksi=\"Pemasukan\" THEN nominal ELSE 0 END),0) - COALESCE(SUM(CASE WHEN jenis_transaksi=\"Pengeluaran\" THEN nominal ELSE 0 END),0) as total")->value("total");
echo json_encode(["saldoDb" => $saldoDb, "jurnalSum" => $jurnalSum, "jurnalSumUpTo24" => $jurnalSumUpTo24]);

