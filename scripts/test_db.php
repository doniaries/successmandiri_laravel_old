<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\JurnalKeuangan;
use Carbon\Carbon;

function getSaldoKemarin($dateString) {
    $date = Carbon::parse($dateString)->startOfDay();
    $pemasukan = JurnalKeuangan::where('mempengaruhi_kas', 1)
        ->where('jenis_transaksi', 'Pemasukan')
        ->where('tanggal', '<', $date)
        ->sum('nominal');
        
    $pengeluaran = JurnalKeuangan::where('mempengaruhi_kas', 1)
        ->where('jenis_transaksi', 'Pengeluaran')
        ->where('tanggal', '<', $date)
        ->sum('nominal');
        
    return $pemasukan - $pengeluaran;
}

echo "Saldo Kemarin sebelum 24 Mei 2026: Rp " . number_format(getSaldoKemarin('2026-05-24'), 0, ',', '.') . "\n";
echo "Saldo Kemarin sebelum 25 Mei 2026: Rp " . number_format(getSaldoKemarin('2026-05-25'), 0, ',', '.') . "\n";
