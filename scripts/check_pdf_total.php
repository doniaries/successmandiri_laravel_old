<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\JurnalKeuangan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

$tanggal = '2026-05-24';
$perusahaan_id = 1;

$startOfDay = Carbon::parse($tanggal)->startOfDay();
$endOfDay = Carbon::parse($tanggal)->endOfDay();

// 1. Saldo Kemarin
$saldoKemarinObj = DB::table('jurnal_keuangan')
    ->where('perusahaan_id', $perusahaan_id)
    ->where('tanggal', '<', $startOfDay)
    ->where('mempengaruhi_kas', 1)
    ->selectRaw('
        COALESCE(SUM(CASE WHEN jenis_transaksi = "Pemasukan" THEN nominal ELSE 0 END), 0) -
        COALESCE(SUM(CASE WHEN jenis_transaksi = "Pengeluaran" THEN nominal ELSE 0 END), 0) as saldo_kemarin
    ')->first();
$saldoKemarin = (float)($saldoKemarinObj->saldo_kemarin ?? 0);

// 2. Transaksi Hari Ini
$transaksiHariIni = JurnalKeuangan::where('perusahaan_id', $perusahaan_id)
    ->where('tanggal', '>=', $startOfDay)
    ->where('tanggal', '<=', $endOfDay)
    ->where('mempengaruhi_kas', 1)
    ->get();

$pemasukanKasir = $saldoKemarin;
$pengeluaranKasir = 0;

foreach ($transaksiHariIni as $transaksi) {
    if ($transaksi->jenis_transaksi === 'Pemasukan') {
        $pemasukanKasir += $transaksi->nominal;
    } else {
        $pengeluaranKasir += $transaksi->nominal;
    }
}

echo "Saldo Kemarin: " . number_format($saldoKemarin, 0) . "\n";
echo "Total Pemasukan (termasuk saldo kemarin): " . number_format($pemasukanKasir, 0) . "\n";
echo "Total Pengeluaran: " . number_format($pengeluaranKasir, 0) . "\n";
echo "Sisa Saldo Kasir (PDF): " . number_format($pemasukanKasir - $pengeluaranKasir, 0) . "\n";
