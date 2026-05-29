<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$tanggal = '2026-05-24';
$firstNomor = 'DO-P3-20260524-0001';
$firstDo = DB::table('transaksi_do')->where('nomor', $firstNomor)->first();

if (!$firstDo) {
    echo "ERROR: {$firstNomor} tidak ditemukan.\n";
    exit(1);
}

$perusahaanId = (int) $firstDo->perusahaan_id;

$doRows = DB::table('transaksi_do')
    ->where('perusahaan_id', $perusahaanId)
    ->whereDate('tanggal', $tanggal)
    ->orderBy('tanggal')
    ->get([
        'id',
        'nomor',
        'tanggal',
        'penjual_id',
        'supir_id',
        'tonase',
        'harga_satuan',
        'sub_total',
        'upah_bongkar',
        'biaya_lain',
        'pembayaran_hutang',
        'sisa_bayar',
        'cara_bayar',
    ]);

$ops = DB::table('jurnal_keuangan')
    ->where('perusahaan_id', $perusahaanId)
    ->where('mempengaruhi_kas', true)
    ->where('sumber_transaksi', '!=', 'DO')
    ->whereDate('tanggal', $tanggal)
    ->selectRaw('
        COALESCE(SUM(CASE WHEN jenis_transaksi = "Pemasukan" THEN nominal ELSE 0 END), 0) as pemasukan,
        COALESCE(SUM(CASE WHEN jenis_transaksi = "Pengeluaran" THEN nominal ELSE 0 END), 0) as pengeluaran
    ')
    ->first();

$subTotal = (float) $doRows->sum('sub_total');
$pengeluaranOperasional = (float) ($ops->pengeluaran ?? 0);

echo "perusahaan_id={$perusahaanId}\n";
echo "count_do={$doRows->count()}\n";
echo "subtotal_do=" . number_format($subTotal, 0, ',', '.') . "\n";
echo "pengeluaran_operasional=" . number_format($pengeluaranOperasional, 0, ',', '.') . "\n";
echo "pengeluaran_total=" . number_format($subTotal + $pengeluaranOperasional, 0, ',', '.') . "\n";
echo "expected_subtotal_do=680.192.610\n";
echo "expected_pengeluaran_total=696.312.610\n\n";

echo "DO dengan sub_total 18.500.020:\n";
foreach ($doRows->where('sub_total', 18500020) as $row) {
    echo "- id={$row->id} nomor={$row->nomor} tanggal={$row->tanggal} tonase={$row->tonase} harga={$row->harga_satuan} sisa={$row->sisa_bayar} cara={$row->cara_bayar}\n";
}

echo "\nTop 10 DO berdasarkan tanggal:\n";
foreach ($doRows->take(10) as $row) {
    echo "- {$row->tanggal} {$row->nomor} sub=" . number_format((float) $row->sub_total, 0, ',', '.') . " sisa=" . number_format((float) $row->sisa_bayar, 0, ',', '.') . " cara={$row->cara_bayar}\n";
}
