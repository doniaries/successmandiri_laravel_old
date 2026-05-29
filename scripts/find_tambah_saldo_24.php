<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$tgl = '2026-05-24';
$perusahaanId = 1;

$jk = DB::table('jurnal_keuangan')
    ->whereDate('tanggal', $tgl)
    ->where('jenis_transaksi', 'Pemasukan')
    ->where('sub_kategori', 'Tambah Saldo')
    ->get();

foreach($jk as $j) {
    echo "JK ID: {$j->id} | Nominal: {$j->nominal} | Referensi ID: {$j->referensi_id} | Mempengaruhi Kas: {$j->mempengaruhi_kas} | Keterangan: {$j->keterangan}\n";
}
