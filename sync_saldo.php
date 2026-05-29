<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$perusahaans = \App\Models\Perusahaan::all();
foreach ($perusahaans as $perusahaan) {
    $pemasukan = \App\Models\JurnalKeuangan::where('perusahaan_id', $perusahaan->id)
        ->where('mempengaruhi_kas', true)
        ->where('jenis_transaksi', 'Pemasukan')
        ->sum('nominal');

    $pengeluaran = \App\Models\JurnalKeuangan::where('perusahaan_id', $perusahaan->id)
        ->where('mempengaruhi_kas', true)
        ->where('jenis_transaksi', 'Pengeluaran')
        ->sum('nominal');

    $saldo_seharusnya = $pemasukan - $pengeluaran;
    echo "Perusahaan ID: {$perusahaan->id} | Saldo DB: {$perusahaan->saldo} | Saldo Seharusnya: {$saldo_seharusnya}\n";
    
    // Perbarui saldo ke nilai yang seharusnya
    $perusahaan->update(['saldo' => $saldo_seharusnya]);
    
    // Clear cache dashboard agar balance terbaru muncul
    \Illuminate\Support\Facades\Cache::flush();
}
echo "Selesai sinkronisasi saldo.\n";
