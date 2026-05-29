<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Services\JurnalKeuanganService;

$service = new JurnalKeuanganService();
$data = $service->generatePdfReport('2026-05-24', '2026-05-24', 'semua');

echo "Sisa Saldo Kasir Tgl 24: " . number_format($data['sisaSaldoKasir'], 2) . "\n";
echo "Total Pemasukan Kasir: " . number_format($data['pemasukanKasir'], 2) . "\n";
echo "Total Pengeluaran Kasir: " . number_format($data['pengeluaranKasir'], 2) . "\n";
