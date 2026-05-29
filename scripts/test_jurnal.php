<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$date = "2026-05-24";
$transaksiDo = DB::table("transaksi_do")->whereDate("tanggal", $date)->get();
$doTransfer = $transaksiDo->where("cara_bayar", "transfer")->sum("sisa_bayar");
$doCairLuar = $transaksiDo->where("cara_bayar", "cair di luar")->sum("sisa_bayar");
$doBelumBayar = $transaksiDo->where("cara_bayar", "belum dibayar")->sum("sisa_bayar");
$doByrHutang = $transaksiDo->sum("pembayaran_hutang");
$doBiaya = $transaksiDo->sum(fn($item) => ($item->biaya_lain ?? 0) + ($item->upah_bongkar ?? 0));
$doSubTotal = $transaksiDo->sum("sub_total");

$pemasukanOperasional = DB::table("jurnal_keuangan")
    ->whereDate("tanggal", $date)
    ->where("kategori", "Operasional")
    ->where("jenis_transaksi", "Pemasukan")
    ->sum("nominal");
$pengeluaranOperasional = DB::table("jurnal_keuangan")
    ->whereDate("tanggal", $date)
    ->where("kategori", "Operasional")
    ->where("jenis_transaksi", "Pengeluaran")
    ->sum("nominal");

$saldoKemarin = DB::table("jurnal_keuangan")
    ->whereDate("tanggal", "<", $date)
    ->where("mempengaruhi_kas", true)
    ->sum(DB::raw("CASE WHEN jenis_transaksi = 'Pemasukan' THEN nominal ELSE -nominal END"));

$pengeluaranKasir = $doSubTotal + $pengeluaranOperasional;
$pemasukanKasir = $saldoKemarin + $pemasukanOperasional + $doTransfer + $doCairLuar + $doBelumBayar + $doByrHutang;
$sisaSaldoKasir = $pemasukanKasir - $pengeluaranKasir;

echo "doTransfer: $doTransfer\n";
echo "doCairLuar: $doCairLuar\n";
echo "doBelumBayar: $doBelumBayar\n";
echo "doByrHutang: $doByrHutang\n";
echo "doSubTotal: $doSubTotal\n";
echo "saldoKemarin: $saldoKemarin\n";
echo "pemasukanOperasional: $pemasukanOperasional\n";
echo "pengeluaranOperasional: $pengeluaranOperasional\n";
echo "pemasukanKasir: $pemasukanKasir\n";
echo "pengeluaranKasir: $pengeluaranKasir\n";
echo "sisaSaldoKasir: $sisaSaldoKasir\n";
