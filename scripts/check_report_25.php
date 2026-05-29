<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Services\JurnalKeuanganService;

$service = new JurnalKeuanganService();
$data24 = $service->generatePdfReport('2026-05-24', '2026-05-24', 'semua');
$data25 = $service->generatePdfReport('2026-05-25', '2026-05-25', 'semua');

echo "Tgl 24:\n";
echo "Saldo Kemarin: " . number_format($data24['saldoKemarin'], 0) . "\n";
echo "Sisa Saldo Kasir (Hari ini): " . number_format($data24['sisaSaldoKasir'], 0) . "\n";
echo "Pemasukan Kasir: " . number_format($data24['pemasukanKasir'], 0) . "\n";
echo "Pengeluaran Kasir: " . number_format($data24['pengeluaranKasir'], 0) . "\n";
echo "Total Pemasukan (Raw): " . number_format($data24['totalPemasukan'], 0) . "\n";
echo "Total Pengeluaran (Raw): " . number_format($data24['totalPengeluaran'], 0) . "\n\n";

echo "Tgl 25:\n";
echo "Saldo Kemarin: " . number_format($data25['saldoKemarin'], 0) . "\n";
echo "Sisa Saldo Kasir (Hari ini): " . number_format($data25['sisaSaldoKasir'], 0) . "\n";
