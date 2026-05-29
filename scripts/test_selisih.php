<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$pid = 3;
$start = "2026-05-24 00:00:00";
$end = "2026-05-24 23:59:59";
$p = DB::table("jurnal_keuangan")->where("perusahaan_id", $pid)->whereBetween("tanggal", [$start, $end])->where("jenis_transaksi", "Pemasukan")->where("mempengaruhi_kas", 1)->sum("nominal");
$peng = DB::table("jurnal_keuangan")->where("perusahaan_id", $pid)->whereBetween("tanggal", [$start, $end])->where("jenis_transaksi", "Pengeluaran")->where("mempengaruhi_kas", 1)->sum("nominal");
echo json_encode(["pemasukan" => $p, "pengeluaran" => $peng, "selisih" => $p - $peng]);

