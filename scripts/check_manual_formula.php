<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

$date = $argv[1] ?? '2026-05-24';
$start = Carbon::parse($date)->startOfDay()->toDateTimeString();
$end = Carbon::parse($date)->endOfDay()->toDateTimeString();
$perusahaanId = 3;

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

$jurnal = DB::table('jurnal_keuangan')
  ->where('perusahaan_id', $perusahaanId)
  ->whereBetween('tanggal', [$start, $end])
  ->get();

$jurnal_ops_pemasukan = $jurnal->where('sumber_transaksi', '!=', 'DO')->where('jenis_transaksi', 'Pemasukan')->sum('nominal');
$jurnal_ops_pengeluaran = $jurnal->where('sumber_transaksi', '!=', 'DO')->where('jenis_transaksi', 'Pengeluaran')->sum('nominal');

// Manual formula per user: pemasukan = total bayar hutang + tunai + transfer + cair + belum
$totalDoPayments = $total_pembayaran_hutang + $do_tunai + $do_transfer + $do_cair + $do_belum_bayar;
$pemasukan_manual = $totalDoPayments + $jurnal_ops_pemasukan; // include operasional pemasukan
$pengeluaran_manual = $total_sub_total + $jurnal_ops_pengeluaran; // operasional + sub_total
$sisa_manual = $pemasukan_manual - $pengeluaran_manual;

echo "Manual Formula Results for $date:\n";
echo "  total_sub_total: " . number_format($total_sub_total) . "\n";
echo "  total_pembayaran_hutang: " . number_format($total_pembayaran_hutang) . "\n";
echo "  do_tunai: " . number_format($do_tunai) . "\n";
echo "  do_transfer: " . number_format($do_transfer) . "\n";
echo "  do_cair: " . number_format($do_cair) . "\n";
echo "  do_belum_bayar: " . number_format($do_belum_bayar) . "\n";
echo "  totalDoPayments: " . number_format($totalDoPayments) . "\n";
echo "  jurnal_ops_pemasukan: " . number_format($jurnal_ops_pemasukan) . "\n";
echo "  jurnal_ops_pengeluaran: " . number_format($jurnal_ops_pengeluaran) . "\n";

echo "\n  pemasukan_manual: " . number_format($pemasukan_manual) . "\n";
echo "  pengeluaran_manual: " . number_format($pengeluaran_manual) . "\n";
echo "  sisa_manual: " . number_format($sisa_manual) . "\n";

return 0;
