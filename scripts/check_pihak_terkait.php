<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$data = \App\Models\JurnalKeuangan::where('sumber_transaksi', 'Operasional')
    ->whereNotNull('pihak_terkait')
    ->limit(5)
    ->get(['pihak_terkait', 'tipe_pihak', 'keterangan']);
dd($data->toArray());
