<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$records = DB::table('tambah_saldo')->get();
echo "Total Tambah Saldo Records: " . $records->count() . "\n\n";
foreach ($records as $r) {
    echo "ID: {$r->id} | UUID: {$r->client_uuid} | Perusahaan: {$r->perusahaan_id} | User: {$r->user_id} | Tanggal: {$r->tanggal} | Nominal: {$r->nominal} | Keterangan: {$r->keterangan}\n";
}

$jurnal = DB::table('jurnal_keuangan')->where('sumber_transaksi', 'Tambah Saldo')->get();
echo "\nTotal Jurnal Keuangan (Tambah Saldo): " . $jurnal->count() . "\n\n";
foreach ($jurnal as $j) {
    echo "ID: {$j->id} | Ref ID: {$j->referensi_id} | Tanggal: {$j->tanggal} | Nominal: {$j->nominal} | Saldo Awal: {$j->saldo_awal} | Saldo Akhir: {$j->saldo_akhir} | Keterangan: {$j->keterangan}\n";
}
