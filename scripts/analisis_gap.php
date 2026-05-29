<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$date = $argv[1] ?? '2026-05-24';
$start = \Carbon\Carbon::parse($date)->startOfDay()->toDateTimeString();
$end = \Carbon\Carbon::parse($date)->endOfDay()->toDateTimeString();
$perusahaanId = 3;

echo "============ ANALISIS DETAIL UNTUK TANGGAL: $date ============\n\n";

// 1. Transaksi DO breakdown
$transaksiDo = DB::table('transaksi_do')
  ->where('perusahaan_id', $perusahaanId)
  ->whereBetween('tanggal', [$start, $end])
  ->get();

$total_sub_total = $transaksiDo->sum('sub_total');
$total_pembayaran_hutang = $transaksiDo->sum('pembayaran_hutang');
$do_belum_bayar = $transaksiDo->where('cara_bayar', 'belum dibayar')->sum('sisa_bayar');
$do_tunai = $transaksiDo->where('cara_bayar', 'tunai')->sum('sisa_bayar');
$do_transfer = $transaksiDo->where('cara_bayar', 'transfer')->sum('sisa_bayar');
$do_cair = $transaksiDo->where('cara_bayar', 'cair di luar')->sum('sisa_bayar');

echo "TRANSAKSI DO BREAKDOWN:\n";
echo "  Total Sub Total (semua DO): " . number_format($total_sub_total) . "\n";
echo "  DO Tunai (sisa_bayar): " . number_format($do_tunai) . "\n";
echo "  DO Transfer (sisa_bayar): " . number_format($do_transfer) . "\n";
echo "  DO Cair di Luar (sisa_bayar): " . number_format($do_cair) . "\n";
echo "  DO Belum Bayar (sisa_bayar): " . number_format($do_belum_bayar) . "\n";
echo "  DO Pembayaran Hutang: " . number_format($total_pembayaran_hutang) . "\n";
echo "  Validation: tunai + transfer + cair + belum = " . number_format($do_tunai + $do_transfer + $do_cair + $do_belum_bayar) . "\n";
echo "  Sum of Sisa Bayar dari DO: " . number_format($transaksiDo->sum('sisa_bayar')) . "\n\n";

// 2. Jurnal operasional breakdown
$jurnal = DB::table('jurnal_keuangan')
  ->where('perusahaan_id', $perusahaanId)
  ->whereBetween('tanggal', [$start, $end])
  ->get();

$jurnal_ops_pemasukan = $jurnal->where('sumber_transaksi', '!=', 'DO')->where('jenis_transaksi', 'Pemasukan')->sum('nominal');
$jurnal_ops_pengeluaran = $jurnal->where('sumber_transaksi', '!=', 'DO')->where('jenis_transaksi', 'Pengeluaran')->sum('nominal');

echo "JURNAL OPERASIONAL (NON-DO):\n";
echo "  Pemasukan Operasional: " . number_format($jurnal_ops_pemasukan) . "\n";
echo "  Pengeluaran Operasional: " . number_format($jurnal_ops_pengeluaran) . "\n\n";

// 3. Saldo kemarin
$saldo_kemarin = 0;
// Prefer perusahaan.sisa_saldo_kemarin snapshot as source of truth
$per = DB::table('perusahaan')->where('id', $perusahaanId)->first();
if ($per && isset($per->sisa_saldo_kemarin) && $per->sisa_saldo_kemarin != 0) {
  $saldo_kemarin = (float)$per->sisa_saldo_kemarin;
} else {
  $saldo_kemarin_obj = DB::table('jurnal_keuangan')
    ->where('perusahaan_id', $perusahaanId)
    ->where('tanggal', '<', $start)
    ->selectRaw('COALESCE(SUM(CASE WHEN jenis_transaksi = "Pemasukan" THEN nominal ELSE 0 END), 0) - COALESCE(SUM(CASE WHEN jenis_transaksi = "Pengeluaran" THEN nominal ELSE 0 END), 0) as saldo_kemarin')
    ->first();
  $saldo_kemarin = $saldo_kemarin_obj->saldo_kemarin ?? 0;
}

echo "SALDO KEMARIN (sebelum $date):\n";
echo "  Saldo Kemarin: " . number_format($saldo_kemarin) . "\n\n";

// 4. Current system calculation
$pemasukanKasir_sys = $jurnal_ops_pemasukan + $do_cair + $total_pembayaran_hutang;
$pengeluaranKasir_sys = ($total_sub_total - $do_belum_bayar) + $jurnal_ops_pengeluaran;
$sisaKasir_sys = $pemasukanKasir_sys - $pengeluaranKasir_sys;

echo "SISTEM SAAT INI (Logika Rekap Manual):\n";
echo "  Pemasukan = jurnal_ops_pemasukan + do_cair + pembayaran_hutang\n";
echo "             = " . number_format($jurnal_ops_pemasukan) . " + " . number_format($do_cair) . " + " . number_format($total_pembayaran_hutang) . "\n";
echo "             = " . number_format($pemasukanKasir_sys) . "\n";
echo "  Pengeluaran = (total_sub_total - do_belum_bayar) + jurnal_ops_pengeluaran\n";
echo "              = (" . number_format($total_sub_total) . " - " . number_format($do_belum_bayar) . ") + " . number_format($jurnal_ops_pengeluaran) . "\n";
echo "              = " . number_format($pengeluaranKasir_sys) . "\n";
echo "  Sisa = " . number_format($sisaKasir_sys) . "\n\n";

// 5. Possible manual calculation (if saldo kemarin included)
echo "JIKA REKAP MANUAL MENAMBAHKAN SALDO KEMARIN:\n";
$pemasukan_dengan_saldo = $saldo_kemarin + $pemasukanKasir_sys;
$sisa_dengan_saldo = $pemasukan_dengan_saldo - $pengeluaranKasir_sys;
echo "  Pemasukan = saldo_kemarin + pemasukan_kasir_sys\n";
echo "             = " . number_format($saldo_kemarin) . " + " . number_format($pemasukanKasir_sys) . "\n";
echo "             = " . number_format($pemasukan_dengan_saldo) . "\n";
echo "  Sisa = " . number_format($sisa_dengan_saldo) . "\n\n";

// 6. Data manual dari user (hardcoded dari attachment)
$manual_sisa = 3506940;
$manual_pemasukan = 699819550;
$manual_pengeluaran = 696312610;

echo "REKAP MANUAL DARI USER:\n";
echo "  Sisa Saldo: " . number_format($manual_sisa) . "\n";
echo "  Pemasukan: " . number_format($manual_pemasukan) . "\n";
echo "  Pengeluaran: " . number_format($manual_pengeluaran) . "\n";
echo "  Validasi: pemasukan - pengeluaran = " . number_format($manual_pemasukan - $manual_pengeluaran) . "\n\n";

// 7. Find the difference
echo "ANALISIS PERBEDAAN:\n";
$diff_pemasukan = $manual_pemasukan - $pemasukanKasir_sys;
$diff_pengeluaran = $manual_pengeluaran - $pengeluaranKasir_sys;
$diff_sisa = $manual_sisa - $sisaKasir_sys;

echo "  Perbedaan Pemasukan (manual - sistem): " . number_format($diff_pemasukan) . "\n";
echo "  Perbedaan Pengeluaran (manual - sistem): " . number_format($diff_pengeluaran) . "\n";
echo "  Perbedaan Sisa (manual - sistem): " . number_format($diff_sisa) . "\n\n";

// 8. Try to reverse engineer: what does manual include?
echo "HIPOTESIS - KOMPONEN YANG MUNGKIN DI REKAP MANUAL:\n";
$missing_pemasukan = $diff_pemasukan;
$missing_pengeluaran = $diff_pengeluaran;

echo "  Pemasukan tambahan yang perlu: " . number_format($missing_pemasukan) . "\n";
echo "  Pengeluaran tambahan yang perlu: " . number_format($missing_pengeluaran) . "\n";

// Check if it's DO tunai + transfer
$do_tunai_transfer = $do_tunai + $do_transfer;
echo "  DO Tunai + Transfer total: " . number_format($do_tunai_transfer) . "\n";
echo "  Apakah itu sumber perbedaan? (tunai+transfer vs cair+hutang)\n";
echo "    Sistem: cair + hutang = " . number_format($do_cair + $total_pembayaran_hutang) . "\n";
echo "    Manual: tunai + transfer = " . number_format($do_tunai_transfer) . "\n";
echo "    Beda: " . number_format($do_tunai_transfer - ($do_cair + $total_pembayaran_hutang)) . "\n\n";

// Check total all DO sisa_bayar
$all_do_sisa = $transaksiDo->sum('sisa_bayar');
echo "  Total Sisa Bayar DO (semua): " . number_format($all_do_sisa) . "\n";
echo "  Apakah manual hitung semua DO (termasuk belum bayar)?\n";
echo "    = operasional_pemasukan + all_do_sisa\n";
echo "    = " . number_format($jurnal_ops_pemasukan) . " + " . number_format($all_do_sisa) . "\n";
echo "    = " . number_format($jurnal_ops_pemasukan + $all_do_sisa) . "\n";
