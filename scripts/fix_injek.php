<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

DB::table("jurnal_keuangan")
    ->where("id", 514)
    ->update([
        "tanggal" => "2026-05-24 23:59:59",
        "mempengaruhi_kas" => 0
    ]);

echo "Fixed transaction 514\n";

