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
$perusahaanId = $argv[2] ?? 3;
$manual_pemasukan = isset($argv[3]) ? (float)$argv[3] : 699819550;
$manual_pengeluaran = isset($argv[4]) ? (float)$argv[4] : 696312610;

$transaksiDo = DB::table('transaksi_do')
  ->where('perusahaan_id', $perusahaanId)
  ->whereBetween('tanggal', [$start, $end])
  ->orderBy('tanggal')
  ->get();

$jurnal_ops = DB::table('jurnal_keuangan')
  ->where('perusahaan_id', $perusahaanId)
  ->whereBetween('tanggal', [$start, $end])
  ->where('sumber_transaksi', '!=', 'DO')
  ->get();

$jurnal_ops_pemasukan = $jurnal_ops->where('jenis_transaksi', 'Pemasukan')->sum('nominal');
$jurnal_ops_pengeluaran = $jurnal_ops->where('jenis_transaksi', 'Pengeluaran')->sum('nominal');

$total_sub_total = $transaksiDo->sum('sub_total');
$total_sisa_bayar = $transaksiDo->sum('sisa_bayar');

$doTunai = $transaksiDo->where('cara_bayar', 'tunai')->sum('sisa_bayar');
$doTransfer = $transaksiDo->where('cara_bayar', 'transfer')->sum('sisa_bayar');
$doCair = $transaksiDo->where('cara_bayar', 'cair di luar')->sum('sisa_bayar');
$doBelum = $transaksiDo->where('cara_bayar', 'belum dibayar')->sum('sisa_bayar');
$doHutang = $transaksiDo->sum('pembayaran_hutang');

$totalDoPayments = $doTunai + $doTransfer + $doCair + $doBelum + $doHutang;

echo "Date: $date\n";
echo "Manual pemasukan: " . number_format($manual_pemasukan) . "\n";
echo "Manual pengeluaran: " . number_format($manual_pengeluaran) . "\n\n";

echo "Jurnal operasional pemasukan: " . number_format($jurnal_ops_pemasukan) . "\n";
echo "Jurnal operasional pengeluaran: " . number_format($jurnal_ops_pengeluaran) . "\n\n";

echo "Transaksi DO totals:\n";
echo "  total_sub_total: " . number_format($total_sub_total) . "\n";
echo "  total_sisa_bayar: " . number_format($total_sisa_bayar) . "\n";
echo "  doTunai: " . number_format($doTunai) . "\n";
echo "  doTransfer: " . number_format($doTransfer) . "\n";
echo "  doCair: " . number_format($doCair) . "\n";
echo "  doBelum: " . number_format($doBelum) . "\n";
echo "  doHutang: " . number_format($doHutang) . "\n";
echo "  totalDoPayments: " . number_format($totalDoPayments) . "\n\n";

$needed_from_do = $manual_pemasukan - $jurnal_ops_pemasukan;
echo "Needed DO component to match manual pemasukan = manual_pemasukan - jurnal_ops_pemasukan = " . number_format($needed_from_do) . "\n\n";

// print per-DO lines
echo "Per-DO details (no_do, sub_total, sisa_bayar, pembayaran_hutang, cara_bayar):\n";
foreach ($transaksiDo as $d) {
  echo implode('|', [
    $d->id,
    $d->nomor,
    number_format($d->sub_total),
    number_format($d->sisa_bayar),
    number_format($d->pembayaran_hutang),
    $d->cara_bayar
  ]) . "\n";
}

// Attempt to find subset sums matching needed_from_do by method combos
$methods = [
  'tunai' => $doTunai,
  'transfer' => $doTransfer,
  'cair' => $doCair,
  'belum' => $doBelum,
  'hutang' => $doHutang,
];

echo "\nMethod combos:\n";
$keys = array_keys($methods);
$found = [];
for ($mask = 1; $mask < (1 << count($keys)); $mask++) {
  $sum = 0;
  $combo = [];
  for ($i = 0; $i < count($keys); $i++) if ($mask & (1 << $i)) {
    $sum += $methods[$keys[$i]];
    $combo[] = $keys[$i];
  }
  if ($sum == $needed_from_do) {
    $found[] = $combo;
  }
  echo implode('+', $combo) . ' = ' . number_format($sum) . "\n";
}

if (count($found) > 0) {
  echo "\nExact method combo found:\n";
  print_r($found);
} else {
  echo "\nNo exact method combo equals needed DO component.\n";
}

// Suggest next step: list top DOs by sisa_bayar descending
$sorted = $transaksiDo->sortByDesc('sisa_bayar');
echo "\nTop DO by sisa_bayar:\n";
foreach ($sorted->take(10) as $d) {
  echo implode('|', [$d->id, $d->nomor, number_format($d->sisa_bayar), $d->cara_bayar]) . "\n";
}

return 0;
