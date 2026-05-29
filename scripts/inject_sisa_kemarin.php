<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

$perusahaanId = $argv[1] ?? 3;
$amount = isset($argv[2]) ? (float)$argv[2] : 49894000.0;
$date = $argv[3] ?? '2026-05-23';

$startDate = Carbon::parse($date)->startOfDay()->toDateTimeString();

echo "Injecting sisa saldo kemaren for perusahaan_id={$perusahaanId} amount=" . number_format($amount) . " date={$date}\n";

DB::beginTransaction();
try {
  // record current snapshot
  $per = DB::table('perusahaan')->where('id', $perusahaanId)->first();
  echo "Current perusahaan.sisa_saldo_kemarin: " . number_format($per->sisa_saldo_kemarin ?? 0) . "\n";

  // insert jurnal pemasukan representing saldo kemarin (mempengaruhi_kas = true so it shows in kasir)
  $insertId = DB::table('jurnal_keuangan')->insertGetId([
    'perusahaan_id' => $perusahaanId,
    'tanggal' => $startDate,
    'jenis_transaksi' => 'Pemasukan',
    'kategori' => 'Saldo',
    'sub_kategori' => 'Injek Saldo Kemaren',
    'nominal' => $amount,
    'mempengaruhi_kas' => 1,
    'cara_pembayaran' => 'injek',
    'nomor_referensi' => 'INJEK-' . strtoupper(uniqid()),
    'sumber_transaksi' => 'Injek',
    'referensi_id' => 0,
    'pihak_terkait' => 'ManualInjek',
    'tipe_pihak' => 'lainnya',
    'keterangan' => "Injek saldo kemaren untuk rekap manual - set by script",
    'created_at' => Carbon::now()->toDateTimeString(),
    'updated_at' => Carbon::now()->toDateTimeString(),
  ]);

  echo "Inserted jurnal_keuangan id={$insertId}\n";

  // update perusahaan.sisa_saldo_kemarin and tanggal_sisa_saldo
  DB::table('perusahaan')->where('id', $perusahaanId)->update([
    'sisa_saldo_kemarin' => $amount,
    'tanggal_sisa_saldo' => $date,
    'updated_at' => Carbon::now()->toDateTimeString(),
  ]);

  DB::commit();
  echo "Committed. perusahaan.sisa_saldo_kemarin updated to " . number_format($amount) . "\n";
} catch (\Exception $e) {
  DB::rollBack();
  echo "Error injecting: " . $e->getMessage() . "\n";
  exit(1);
}

// run analysis
passthru("php scripts/analisis_gap.php $date");

return 0;
