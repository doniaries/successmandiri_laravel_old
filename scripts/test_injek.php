<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$injek = DB::table("jurnal_keuangan")->where("nominal", 24808640)->first();
echo json_encode($injek);

