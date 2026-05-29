<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$data = App\Models\JurnalKeuangan::whereDate('tanggal', '2026-05-24')->where('mempengaruhi_kas', true)->get();
$in = $data->where('jenis_transaksi', 'Pemasukan')->sum('nominal');
$out = $data->where('jenis_transaksi', 'Pengeluaran')->sum('nominal');
echo "IN: $in | OUT: $out\n";
foreach ($data->where('jenis_transaksi', 'Pemasukan')->groupBy('cara_pembayaran') as $cb => $items) {
    echo "IN [$cb]: " . $items->sum('nominal') . "\n";
}
foreach ($data->where('jenis_transaksi', 'Pengeluaran')->groupBy('cara_pembayaran') as $cb => $items) {
    echo "OUT [$cb]: " . $items->sum('nominal') . "\n";
}
