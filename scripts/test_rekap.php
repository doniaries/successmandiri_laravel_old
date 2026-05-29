<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$service = app(App\Services\JurnalKeuanganService::class);
$rekap = $service->getLaporanData("2026-05-24", "2026-05-24");
echo json_encode($rekap, JSON_PRETTY_PRINT);

