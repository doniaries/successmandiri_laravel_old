<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$tgl = '2026-05-24';
$perusahaanId = 1;

$trans = DB::table('transaksi_do')
    ->whereDate('tanggal', $tgl)
    ->whereRaw('ABS(sub_total - 18500000) < 1000000') // around 18.5M
    ->get();

foreach($trans as $t) {
    echo "ID: {$t->id} | No: {$t->nomor} | SubTotal: {$t->sub_total} | Cara Bayar: {$t->cara_bayar} | Sisa Bayar: {$t->sisa_bayar}\n";
}

$jk = DB::table('jurnal_keuangan')
    ->whereDate('tanggal', $tgl)
    ->where('nominal', 18500020)
    ->get();

foreach($jk as $j) {
    echo "JK ID: {$j->id} | Nominal: {$j->nominal} | Referensi ID: {$j->referensi_id} | Mempengaruhi Kas: {$j->mempengaruhi_kas}\n";
}
