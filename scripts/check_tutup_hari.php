<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$tutup = DB::table('tutup_hari')->get();
echo "Data Tutup Hari:\n";
foreach($tutup as $t) {
    echo "Tgl: {$t->tanggal} | Saldo Sistem: {$t->saldo_akhir_sistem} | Saldo Fisik: {$t->saldo_akhir_fisik} | Selisih: {$t->selisih}\n";
}
