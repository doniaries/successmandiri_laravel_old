<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\TransaksiDo;
use App\Models\Penjual;
use App\Models\Supir;

// Set default perusahaan 3
$perusahaanId = 3; 

$penjual = Penjual::firstOrCreate([
    'nama' => 'MAHFUD', 
    'perusahaan_id' => $perusahaanId
]);

$supir = Supir::firstOrCreate([
    'nama' => 'IWAN', 
    'perusahaan_id' => $perusahaanId
]);

// Auth untuk Observer
auth()->loginUsingId(1);
\App\Services\TenantManager::setTenant(\App\Models\Perusahaan::find($perusahaanId));

$do1 = TransaksiDo::create([
    'tanggal' => '2026-05-24',
    'perusahaan_id' => $perusahaanId,
    'penjual_id' => $penjual->id,
    'supir_id' => $supir->id,
    'tonase' => 8558,
    'harga_satuan' => 2885,
    'sub_total' => 24689830,
    'cara_bayar' => 'transfer',
    'sisa_bayar' => 24689830,
    'status' => 'Selesai',
    'user_id' => 1
]);

$do2 = TransaksiDo::create([
    'tanggal' => '2026-05-24',
    'perusahaan_id' => $perusahaanId,
    'penjual_id' => $penjual->id,
    'supir_id' => $supir->id,
    'tonase' => 6966,
    'harga_satuan' => 2885,
    'sub_total' => 20096910,
    'cara_bayar' => 'transfer',
    'sisa_bayar' => 20096910,
    'status' => 'Selesai',
    'user_id' => 1
]);

echo "Injected DO and Jurnal for MAHFUD and IWAN!\n";
