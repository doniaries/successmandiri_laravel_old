<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

\App\Services\TenantManager::setTenant(\App\Models\Perusahaan::find(3));

$svc = app(\App\Services\JurnalKeuanganService::class);
$res24 = $svc->generatePdfReport('2026-05-24', '2026-05-24');

echo "saldoKemarin: " . $res24['saldoKemarin'] . "\n";
echo "Pemasukan Kasir: " . $res24['pemasukanKasir'] . "\n";
echo "Pengeluaran Kasir: " . $res24['pengeluaranKasir'] . "\n";
echo "SISA SALDO KASIR: " . $res24['sisaSaldoKasir'] . "\n";
