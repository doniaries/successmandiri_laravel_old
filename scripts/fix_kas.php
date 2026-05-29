<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    // 1. Ubah mempengaruhi_kas menjadi false untuk transaksi DO dengan nominal 18500020
    $updatedCount = \App\Models\JurnalKeuangan::where('nominal', 18500020)
        ->where('kategori', 'DO')
        ->update(['mempengaruhi_kas' => false]);

    // 2. Clear Cache Laporan
    \Illuminate\Support\Facades\Artisan::call('cache:clear');
    
    echo "=================================================\n";
    echo "✓ SUKSES: Data berhasil diperbaiki!\n";
    echo "✓ Jumlah data yang diperbaiki: {$updatedCount} baris\n";
    echo "✓ Cache Laravel berhasil dibersihkan.\n";
    echo "=================================================\n";
    echo "Silakan cek kembali laporan online Anda.\n";
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
