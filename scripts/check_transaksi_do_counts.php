<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$date = $argv[1] ?? '2026-05-24';
$start = \Carbon\Carbon::parse($date)->startOfDay()->toDateTimeString();
$end = \Carbon\Carbon::parse($date)->endOfDay()->toDateTimeString();
$perusahaanId = $argv[2] ?? 3;

$total = DB::table('transaksi_do')
  ->where('perusahaan_id', $perusahaanId)
  ->whereBetween('tanggal', [$start, $end])
  ->count();

$distinct = DB::table('transaksi_do')
  ->where('perusahaan_id', $perusahaanId)
  ->whereBetween('tanggal', [$start, $end])
  ->distinct('nomor')
  ->count('nomor');

echo "Date: $date, perusahaan_id=$perusahaanId\n";
echo "Total rows in transaksi_do: $total\n";
echo "Distinct nomor in transaksi_do: $distinct\n";

$dups = DB::table('transaksi_do')
  ->select('nomor', DB::raw('COUNT(*) as cnt'), DB::raw('GROUP_CONCAT(id) as ids'))
  ->where('perusahaan_id', $perusahaanId)
  ->whereBetween('tanggal', [$start, $end])
  ->groupBy('nomor')
  ->having('cnt', '>', 1)
  ->get();

if ($dups->count()) {
  echo "Duplicate nomor found:\n";
  foreach ($dups as $d) {
    echo " - {$d->nomor} : {$d->cnt} rows (ids: {$d->ids})\n";
  }
} else {
  echo "No duplicate nomor in DB for date.\n";
}
