<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$tgl = '2026-05-24';
$perusahaanId = 1;

$trans = DB::table('jurnal_keuangan')
    ->whereDate('tanggal', $tgl)
    ->where('mempengaruhi_kas', 1)
    ->get();

$masuk = 0;
$keluar = 0;

echo "Daftar Transaksi Kasir tgl $tgl:\n";
foreach ($trans as $t) {
    if ($t->jenis_transaksi == 'Pemasukan') {
        $masuk += $t->nominal;
        echo "[+] " . number_format($t->nominal, 0) . " | " . $t->sumber_transaksi . " | " . $t->kategori . " | " . $t->sub_kategori . "\n";
    } else {
        $keluar += $t->nominal;
        echo "[-] " . number_format($t->nominal, 0) . " | " . $t->sumber_transaksi . " | " . $t->kategori . " | " . $t->sub_kategori . "\n";
    }
}
echo "-----------------------\n";
echo "Total Masuk  : " . number_format($masuk, 0) . "\n";
echo "Total Keluar : " . number_format($keluar, 0) . "\n";
echo "Net Hari Ini : " . number_format($masuk - $keluar, 0) . "\n";

$saldoKemarin24 = DB::table('jurnal_keuangan')
    ->where('tanggal', '<', $tgl)
    ->where('mempengaruhi_kas', 1)
    ->selectRaw('SUM(CASE WHEN jenis_transaksi = "Pemasukan" THEN nominal ELSE 0 END) - SUM(CASE WHEN jenis_transaksi = "Pengeluaran" THEN nominal ELSE 0 END) as saldo')
    ->value('saldo');
echo "Saldo Sblm 24: " . number_format($saldoKemarin24, 0) . "\n";
echo "Saldo Akhir 24: " . number_format($saldoKemarin24 + ($masuk - $keluar), 0) . "\n";

// Mari kita lihat DO stats on 24
$doStats = DB::table('transaksi_do')
    ->whereDate('tanggal', $tgl)
    ->selectRaw('
        SUM(sub_total) as sub_total,
        SUM(upah_bongkar) as upah,
        SUM(biaya_lain) as biaya,
        SUM(pembayaran_hutang) as potong_hutang,
        SUM(CASE WHEN cara_bayar="tunai" THEN sisa_bayar ELSE 0 END) as bayar_tunai,
        SUM(CASE WHEN cara_bayar!="tunai" THEN sisa_bayar ELSE 0 END) as bayar_non_tunai
    ')->first();
echo "--- INFO DO ---\n";
print_r($doStats);
