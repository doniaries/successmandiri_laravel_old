<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$user = App\Models\User::first();
auth()->login($user);
App\Services\TenantManager::setTenant(App\Models\Perusahaan::find(3));
$service = app(App\Services\JurnalKeuanganService::class);
$report = $service->generatePdfReport("2026-05-24 00:00:00", "2026-05-24 23:59:59");
echo json_encode(["pemasukanKasir" => $report["pemasukanKasir"], "pengeluaranKasir" => $report["pengeluaranKasir"], "sisa" => $report["sisaSaldoKasir"]]);

