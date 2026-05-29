<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$tgl = '2026-05-25';
$perusahaanId = 1;

$trans = DB::table('jurnal_keuangan')
    ->whereDate('tanggal', $tgl)
    ->get();

echo "Daftar Transaksi Kasir tgl $tgl:\n";
foreach ($trans as $t) {
    if ($t->jenis_transaksi == 'Pemasukan') {
        echo "[+] " . number_format($t->nominal, 0) . " | " . $t->sumber_transaksi . " | " . $t->kategori . " | " . $t->sub_kategori . " | " . $t->keterangan . "\n";
    } else {
        echo "[-] " . number_format($t->nominal, 0) . " | " . $t->sumber_transaksi . " | " . $t->kategori . " | " . $t->sub_kategori . " | " . $t->keterangan . "\n";
    }
}
