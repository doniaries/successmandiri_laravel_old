<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

\App\Services\TenantManager::setTenant(\App\Models\Perusahaan::find(3));

$svc = app(\App\Services\JurnalKeuanganService::class);
$res24 = $svc->generatePdfReport('2026-05-24', '2026-05-24');

echo "saldoKemarin: " . $res24['saldoKemarin'] . "\n";
echo "pemasukanOperasional: " . $res24['pemasukanOperasional'] . "\n";
echo "doTransfer: " . $res24['doTransfer'] . "\n";
echo "doCairLuar: " . $res24['doCairLuar'] . "\n";
echo "doBelumBayar: " . $res24['doBelumBayar'] . "\n";
echo "doByrHutang: " . $res24['doByrHutang'] . "\n";
echo "doTunai: " . $res24['doTunai'] . "\n";
echo "doSubTotal: " . $res24['totalSubTotal'] . "\n";
echo "pengeluaranOperasional: " . $res24['pengeluaranOperasional'] . "\n";
echo "TOTAL PEMASUKAN: " . $res24['pemasukanKasir'] . "\n";
echo "TOTAL PENGELUARAN: " . $res24['pengeluaranKasir'] . "\n";
echo "SISA SALDO: " . $res24['sisaSaldoKasir'] . "\n";
