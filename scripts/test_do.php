<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$pid = 3;
$start = "2026-05-24 00:00:00";
$end = "2026-05-24 23:59:59";
$jurnal_do = DB::table("jurnal_keuangan")->where("perusahaan_id", $pid)->whereBetween("tanggal", [$start, $end])->where("sumber_transaksi", "DO")->where("mempengaruhi_kas", 1)->selectRaw("COALESCE(SUM(CASE WHEN jenis_transaksi=\"Pemasukan\" THEN nominal ELSE 0 END),0) - COALESCE(SUM(CASE WHEN jenis_transaksi=\"Pengeluaran\" THEN nominal ELSE 0 END),0) as val")->value("val");
$do = DB::table("transaksi_do")->where("perusahaan_id", $pid)->whereBetween("tanggal", [$start, $end])->selectRaw("COALESCE(SUM(CASE WHEN cara_bayar=\"transfer\" THEN sisa_bayar ELSE 0 END),0) + COALESCE(SUM(CASE WHEN cara_bayar=\"cair di luar\" THEN sisa_bayar ELSE 0 END),0) + COALESCE(SUM(CASE WHEN cara_bayar=\"belum dibayar\" THEN sisa_bayar ELSE 0 END),0) + COALESCE(SUM(pembayaran_hutang),0) - COALESCE(SUM(sub_total),0) as val")->value("val");
echo json_encode(["jurnal_do" => $jurnal_do, "transaksi_do" => $do, "diff" => $jurnal_do - $do]);

