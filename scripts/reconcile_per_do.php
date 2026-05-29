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

$transaksiDo = DB::table('transaksi_do')
  ->where('perusahaan_id', $perusahaanId)
  ->whereBetween('tanggal', [$start, $end])
  ->orderBy('tanggal')
  ->get();

$outPath = __DIR__ . "/reconcile_{$date}.csv";
$out = fopen($outPath, 'w');
if (!$out) {
  echo "Failed to open $outPath\n";
  exit(1);
}

fputcsv($out, ['do_id', 'no_do', 'tanggal', 'sub_total', 'sisa_bayar', 'pembayaran_hutang', 'sum_jurnal_pengeluaran', 'sum_jurnal_pemasukan', 'count_jurnal', 'jurnal_ids', 'diff_pengeluaran_vs_subtotal', 'diff_pemasukan_vs_sisa']);

foreach ($transaksiDo as $do) {
  $no_do = $do->nomor ?? ($do->no_do ?? ($do->kode ?? null));
  $no_do_search = $no_do ? "%" . $no_do . "%" : null;

  $jurnalRows = [];
  if ($no_do_search) {
    $jurnalRows = DB::table('jurnal_keuangan')
      ->where('perusahaan_id', $perusahaanId)
      ->whereBetween('tanggal', [$start, $end])
      ->where(function ($q) use ($no_do_search) {
        $q->where('keterangan', 'like', $no_do_search)
          ->orWhere('keterangan', 'like', str_replace('DO-', 'DO ', $no_do_search));
      })
      ->orderBy('tanggal')
      ->get();
  }

  $sum_jurnal_pengeluaran = $jurnalRows->where('jenis_transaksi', 'Pengeluaran')->sum('nominal');
  $sum_jurnal_pemasukan = $jurnalRows->where('jenis_transaksi', 'Pemasukan')->sum('nominal');
  $count_jurnal = $jurnalRows->count();
  $jurnal_ids = $jurnalRows->pluck('id')->take(10)->implode('|');

  $diff_pengeluaran = $sum_jurnal_pengeluaran - ($do->sub_total ?? 0);
  $diff_pemasukan = $sum_jurnal_pemasukan - ($do->sisa_bayar ?? 0);

  fputcsv($out, [
    $do->id,
    $no_do,
    $do->tanggal,
    $do->sub_total,
    $do->sisa_bayar,
    $do->pembayaran_hutang,
    $sum_jurnal_pengeluaran,
    $sum_jurnal_pemasukan,
    $count_jurnal,
    $jurnal_ids,
    $diff_pengeluaran,
    $diff_pemasukan,
  ]);
}

fclose($out);
echo "Wrote reconcile CSV: $outPath\n";
