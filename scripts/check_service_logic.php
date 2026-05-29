<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Print exactly what totalPemasukan and totalPengeluaran are calculated as!
$file = file_get_contents("app/Services/JurnalKeuanganService.php");
$lines = explode("\n", $file);
for ($i = 150; $i <= 180; $i++) {
    echo $i . ": " . $lines[$i] . "\n";
}

