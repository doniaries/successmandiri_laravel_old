<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$date = $argv[1] ?? '2026-05-24';
$start = \Carbon\Carbon::parse($date)->startOfDay()->toDateTimeString();
$end = \Carbon\Carbon::parse($date)->endOfDay()->toDateTimeString();
$perusahaanId = 3; // adjust if needed or detect first

// fetch transaksi_do
$transaksiDo = DB::table('transaksi_do')
  ->where('perusahaan_id', $perusahaanId)
  ->whereBetween('tanggal', [$start, $end])
  ->orderBy('tanggal')
  ->get();

// fetch jurnal_keuangan
$jurnal = DB::table('jurnal_keuangan')
  ->where('perusahaan_id', $perusahaanId)
  ->whereBetween('tanggal', [$start, $end])
  ->orderBy('tanggal')
  ->get();

// aggregate transaksi_do
$total_sub_total = $transaksiDo->sum('sub_total');
$total_pembayaran_hutang = $transaksiDo->sum('pembayaran_hutang');
$do_belum_bayar = $transaksiDo->where('cara_bayar', 'belum dibayar')->sum('sisa_bayar');
$do_tunai = $transaksiDo->where('cara_bayar', 'tunai')->sum('sisa_bayar');
$do_transfer = $transaksiDo->where('cara_bayar', 'transfer')->sum('sisa_bayar');
$do_cair = $transaksiDo->where('cara_bayar', 'cair di luar')->sum('sisa_bayar');

// aggregate jurnal
$jurnal_ops_pemasukan = $jurnal->where('sumber_transaksi', '!=', 'DO')->where('jenis_transaksi', 'Pemasukan')->sum('nominal');
$jurnal_ops_pengeluaran = $jurnal->where('sumber_transaksi', '!=', 'DO')->where('jenis_transaksi', 'Pengeluaran')->sum('nominal');

$jurnal_do_pemasukan = $jurnal->where('sumber_transaksi', 'DO')->where('jenis_transaksi', 'Pemasukan')->sum('nominal');
$jurnal_do_pengeluaran = $jurnal->where('sumber_transaksi', 'DO')->where('jenis_transaksi', 'Pengeluaran')->sum('nominal');

$total_pemasukan_jurnal = $jurnal->where('jenis_transaksi', 'Pemasukan')->sum('nominal');
$total_pengeluaran_jurnal = $jurnal->where('jenis_transaksi', 'Pengeluaran')->sum('nominal');

// Manual rekap logic (as we agreed):
// pemasukanKasir = pemasukanOperasional + do_cair + total_pembayaran_hutang
// pengeluaranKasir = total_sub_total - do_belum_bayar + pengeluaranOperasional
$pemasukanKasir_manual = $jurnal_ops_pemasukan + $do_cair + $total_pembayaran_hutang;
$pengeluaranKasir_manual = ($total_sub_total - $do_belum_bayar) + $jurnal_ops_pengeluaran;
$sisaKasir_manual = $pemasukanKasir_manual - $pengeluaranKasir_manual;

// Also compute system jurnal-based kas calculation (include DO tunai as pengeluaran)
// System earlier computed with jurnalAll where mempengaruhi_kas true, but we compare raw

echo "Report comparison for date: $date (perusahaan_id=$perusahaanId)\n\n";

echo "Transaksi DO aggregates:\n";
echo "  total_sub_total: " . number_format($total_sub_total) . "\n";
echo "  total_pembayaran_hutang: " . number_format($total_pembayaran_hutang) . "\n";
echo "  do_belum_bayar: " . number_format($do_belum_bayar) . "\n";
echo "  do_tunai: " . number_format($do_tunai) . "\n";
echo "  do_transfer: " . number_format($do_transfer) . "\n";
echo "  do_cair: " . number_format($do_cair) . "\n\n";

echo "Jurnal aggregates:\n";
echo "  jurnal_ops_pemasukan: " . number_format($jurnal_ops_pemasukan) . "\n";
echo "  jurnal_ops_pengeluaran: " . number_format($jurnal_ops_pengeluaran) . "\n";
echo "  jurnal_do_pemasukan: " . number_format($jurnal_do_pemasukan) . "\n";
echo "  jurnal_do_pengeluaran: " . number_format($jurnal_do_pengeluaran) . "\n";
echo "  total_pemasukan_jurnal: " . number_format($total_pemasukan_jurnal) . "\n";
echo "  total_pengeluaran_jurnal: " . number_format($total_pengeluaran_jurnal) . "\n\n";

echo "Manual kasir calculation (rules):\n";
echo "  pemasukanKasir_manual: " . number_format($pemasukanKasir_manual) . "\n";
echo "  pengeluaranKasir_manual: " . number_format($pengeluaranKasir_manual) . "\n";
echo "  sisaKasir_manual: " . number_format($sisaKasir_manual) . "\n\n";

// Find top jurnal rows contributing to DO pengeluaran and pemasukan
$top_jurnal_do_pengeluaran = $jurnal->where('sumber_transaksi', 'DO')->where('jenis_transaksi', 'Pengeluaran')->sortByDesc('nominal')->take(10);
$top_jurnal_do_pemasukan = $jurnal->where('sumber_transaksi', 'DO')->where('jenis_transaksi', 'Pemasukan')->sortByDesc('nominal')->take(10);

if ($top_jurnal_do_pengeluaran->count()) {
  echo "Top jurnal DO Pengeluaran rows:\n";
  foreach ($top_jurnal_do_pengeluaran as $r) {
    echo "  id={$r->id} tanggal={$r->tanggal} nominal=" . number_format($r->nominal) . " cara_pembayaran={$r->cara_pembayaran} keterangan={$r->keterangan}\n";
  }
  echo "\n";
}

if ($top_jurnal_do_pemasukan->count()) {
  echo "Top jurnal DO Pemasukan rows:\n";
  foreach ($top_jurnal_do_pemasukan as $r) {
    echo "  id={$r->id} tanggal={$r->tanggal} nominal=" . number_format($r->nominal) . " cara_pembayaran={$r->cara_pembayaran} keterangan={$r->keterangan}\n";
  }
  echo "\n";
}

// Identify transaksi_do rows where cara_bayar is 'tunai' or 'transfer' (pengeluaran kasir) and print few
$do_tunai_rows = $transaksiDo->where('cara_bayar', 'tunai')->take(10);
$do_transfer_rows = $transaksiDo->where('cara_bayar', 'transfer')->take(10);

if ($do_tunai_rows->count()) {
  echo "Sample transaksi_do tunai rows:\n";
  foreach ($do_tunai_rows as $r) {
    echo "  id={$r->id} tanggal={$r->tanggal} sub_total=" . number_format($r->sub_total) . " sisa_bayar=" . number_format($r->sisa_bayar) . " pembayaran_hutang=" . number_format($r->pembayaran_hutang) . "\n";
  }
  echo "\n";
}

if ($do_transfer_rows->count()) {
  echo "Sample transaksi_do transfer rows:\n";
  foreach ($do_transfer_rows as $r) {
    echo "  id={$r->id} tanggal={$r->tanggal} sub_total=" . number_format($r->sub_total) . " sisa_bayar=" . number_format($r->sisa_bayar) . "\n";
  }
  echo "\n";
}

// Find jurnal rows where mempengaruhi_kas flag is 0 but nominal is non-zero (these might be excluded in other flows)
$non_kas_rows = $jurnal->where('mempengaruhi_kas', 0)->where('nominal', '!=', 0);
if ($non_kas_rows->count()) {
  echo "Example jurnal rows with mempengaruhi_kas=0:\n";
  foreach ($non_kas_rows->take(10) as $r) {
    echo "  id={$r->id} tanggal={$r->tanggal} sumber={$r->sumber_transaksi} jenis={$r->jenis_transaksi} nominal=" . number_format($r->nominal) . " keterangan={$r->keterangan}\n";
  }
  echo "\n";
}

// Final note: recommend reconciliation
echo "Recommendation: reconcile transaksi_do totals (sub_total and sisa_bayar) with jurnal DO entries (sumber_transaksi='DO').\n";
echo "Highlight rows above (DO pengeluaran/pemasukan) that differ or look unexpected.\n";
