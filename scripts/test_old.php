<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$pid = 3;
$start = "2026-05-24 00:00:00";
$end = "2026-05-24 23:59:59";
$currentSaldo = DB::table("perusahaan")->where("id", $pid)->value("saldo");
$totalPemasukan = DB::table("jurnal_keuangan")->where("perusahaan_id", $pid)->whereBetween("tanggal", [$start, $end])->where("jenis_transaksi", "Pemasukan")->where("mempengaruhi_kas", 1)->sum("nominal");
$totalPengeluaran = DB::table("jurnal_keuangan")->where("perusahaan_id", $pid)->whereBetween("tanggal", [$start, $end])->where("jenis_transaksi", "Pengeluaran")->where("mempengaruhi_kas", 1)->sum("nominal");
$selisihPeriodeSemua = $totalPemasukan - $totalPengeluaran;
$pemasukanAfter = DB::table("jurnal_keuangan")->where("perusahaan_id", $pid)->where("tanggal", ">", $end)->where("jenis_transaksi", "Pemasukan")->where("mempengaruhi_kas", 1)->sum("nominal");
$pengeluaranAfter = DB::table("jurnal_keuangan")->where("perusahaan_id", $pid)->where("tanggal", ">", $end)->where("jenis_transaksi", "Pengeluaran")->where("mempengaruhi_kas", 1)->sum("nominal");
$saldoAkhirPeriode = $currentSaldo - ($pemasukanAfter - $pengeluaranAfter);
$saldoKemarin = $saldoAkhirPeriode - $selisihPeriodeSemua;

$pop = DB::table("jurnal_keuangan")->where("perusahaan_id", $pid)->whereBetween("tanggal", [$start, $end])->where("sumber_transaksi", "!=", "DO")->where("mempengaruhi_kas", 1)->where("jenis_transaksi", "Pemasukan")->sum("nominal");
$pengop = DB::table("jurnal_keuangan")->where("perusahaan_id", $pid)->whereBetween("tanggal", [$start, $end])->where("sumber_transaksi", "!=", "DO")->where("mempengaruhi_kas", 1)->where("jenis_transaksi", "Pengeluaran")->sum("nominal");
$do = DB::table("transaksi_do")->where("perusahaan_id", $pid)->whereBetween("tanggal", [$start, $end])->selectRaw("COALESCE(SUM(CASE WHEN cara_bayar=\"transfer\" THEN sisa_bayar ELSE 0 END),0) as tr, COALESCE(SUM(CASE WHEN cara_bayar=\"cair di luar\" THEN sisa_bayar ELSE 0 END),0) as cl, COALESCE(SUM(CASE WHEN cara_bayar=\"belum dibayar\" THEN sisa_bayar ELSE 0 END),0) as bb, COALESCE(SUM(pembayaran_hutang),0) as ph, COALESCE(SUM(sub_total),0) as bt")->first();
$pemasukanKasir = $saldoKemarin + $pop + $do->tr + $do->cl + $do->bb + $do->ph;
$pengeluaranKasir = $do->bt + $pengop;
$sisa = $pemasukanKasir - $pengeluaranKasir;
echo json_encode(["pemasukanKasir" => $pemasukanKasir, "pengeluaranKasir" => $pengeluaranKasir, "sisa" => $sisa]);

