<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
\App\Services\TenantManager::setTenant(\App\Models\Perusahaan::find(3));
$svc = app(\App\Services\JurnalKeuanganService::class);
$res = $svc->generatePdfReport('2026-05-24', '2026-05-24');
echo json_encode([
    'pemasukanKasir' => $res['pemasukanKasir'],
    'saldoKemarin' => $res['saldoKemarin'],
    'pemasukanOperasional' => $res['pemasukanOperasional'],
    'doTransfer' => $res['doTransfer'],
    'doCairLuar' => $res['doCairLuar'],
    'doBelumBayar' => $res['doBelumBayar'],
    'doByrHutang' => $res['doByrHutang']
], JSON_PRETTY_PRINT);
