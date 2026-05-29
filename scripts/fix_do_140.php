<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

// ID 140 = DO-P3-20260524-0042
$trans = DB::table('transaksi_do')->where('id', 140)->first();
if ($trans) {
    DB::table('transaksi_do')->where('id', 140)->update([
        'cara_bayar' => 'belum dibayar'
    ]);
    echo "Updated Transaksi DO ID 140 to belum dibayar\n";
}

$jk = DB::table('jurnal_keuangan')->where('referensi_id', 140)->where('nominal', 18500020)->get();
foreach($jk as $j) {
    DB::table('jurnal_keuangan')->where('id', $j->id)->update([
        'mempengaruhi_kas' => 0
    ]);
    echo "Updated Jurnal Keuangan ID {$j->id} mempengaruhi_kas to 0\n";
}
