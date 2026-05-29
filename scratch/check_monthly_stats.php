<?php

use App\Models\JurnalKeuangan;
use App\Models\Perusahaan;
use Carbon\Carbon;

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$perusahaan = Perusahaan::first();
if (!$perusahaan) {
    echo "No company found!\n";
    exit;
}

echo "COMPANIES:\n";
foreach (Perusahaan::all() as $p) {
    echo "ID: {$p->id} | Name: {$p->name} | Saldo: {$p->saldo}\n";
}

$pId = $perusahaan->id; // Let's use the first one first or we can loop through all of them.
$month = 5;
$year = 2026;

foreach (Perusahaan::all() as $p) {
    echo "\n=== Perusahaan: {$p->name} (ID: {$p->id}) ===\n";
    
    // WITHOUT mempengaruhi_kas
    $pem_all = JurnalKeuangan::where('perusahaan_id', $p->id)
        ->whereMonth('tanggal', $month)
        ->whereYear('tanggal', $year)
        ->where('jenis_transaksi', 'Pemasukan')
        ->sum('nominal');
        
    $peng_all = JurnalKeuangan::where('perusahaan_id', $p->id)
        ->whereMonth('tanggal', $month)
        ->whereYear('tanggal', $year)
        ->where('jenis_transaksi', 'Pengeluaran')
        ->sum('nominal');

    // WITH mempengaruhi_kas = 1
    $pem_cash = JurnalKeuangan::where('perusahaan_id', $p->id)
        ->whereMonth('tanggal', $month)
        ->whereYear('tanggal', $year)
        ->where('jenis_transaksi', 'Pemasukan')
        ->where('mempengaruhi_kas', true)
        ->sum('nominal');
        
    $peng_cash = JurnalKeuangan::where('perusahaan_id', $p->id)
        ->whereMonth('tanggal', $month)
        ->whereYear('tanggal', $year)
        ->where('jenis_transaksi', 'Pengeluaran')
        ->where('mempengaruhi_kas', true)
        ->sum('nominal');
        
    echo "WITHOUT mempengaruhi_kas:\n";
    echo "  Pemasukan:   " . number_format($pem_all) . "\n";
    echo "  Pengeluaran: " . number_format($peng_all) . "\n";
    echo "WITH mempengaruhi_kas = 1:\n";
    echo "  Pemasukan:   " . number_format($pem_cash) . "\n";
    echo "  Pengeluaran: " . number_format($peng_cash) . "\n";
}
