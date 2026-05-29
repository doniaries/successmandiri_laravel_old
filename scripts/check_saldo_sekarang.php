<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$pemasukan = DB::table("jurnal_keuangan")
    ->where("mempengaruhi_kas", 1)
    ->where("jenis_transaksi", "Pemasukan")
    ->sum("nominal");

$pengeluaran = DB::table("jurnal_keuangan")
    ->where("mempengaruhi_kas", 1)
    ->where("jenis_transaksi", "Pengeluaran")
    ->sum("nominal");

echo "Pemasukan: $pemasukan\n";
echo "Pengeluaran: $pengeluaran\n";
echo "Sisa Saldo: " . ($pemasukan - $pengeluaran) . "\n";

