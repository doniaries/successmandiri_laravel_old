<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$perusahaanId = 3;
$tanggal = '2026-05-24';
$extraNomor = 'DO-P3-20260524-0043';

$doCount = DB::table('transaksi_do')
    ->where('perusahaan_id', $perusahaanId)
    ->whereDate('tanggal', $tanggal)
    ->count();

$extraDo = DB::table('transaksi_do')
    ->where('perusahaan_id', $perusahaanId)
    ->where('nomor', $extraNomor)
    ->whereDate('tanggal', $tanggal)
    ->first();

if (!$extraDo) {
    echo "SKIP: {$extraNomor} tidak ditemukan untuk perusahaan_id={$perusahaanId} tanggal {$tanggal}.\n";
    exit(0);
}

$looksLikeExpectedExtra =
    $doCount === 43
    && (float) $extraDo->tonase === 6446.0
    && (float) $extraDo->harga_satuan === 2870.0
    && (float) $extraDo->sub_total === 18500020.0
    && (float) $extraDo->biaya_lain === 65000.0
    && (float) $extraDo->sisa_bayar === 18435020.0
    && strtolower((string) $extraDo->cara_bayar) === 'tunai';

if (!$looksLikeExpectedExtra) {
    echo "ABORT: {$extraNomor} ditemukan, tapi datanya tidak cocok dengan baris ekstra yang terdeteksi.\n";
    echo "count_do={$doCount}, id={$extraDo->id}, tonase={$extraDo->tonase}, harga={$extraDo->harga_satuan}, sub_total={$extraDo->sub_total}, biaya_lain={$extraDo->biaya_lain}, sisa_bayar={$extraDo->sisa_bayar}, cara={$extraDo->cara_bayar}\n";
    exit(1);
}

DB::transaction(function () use ($perusahaanId, $extraDo, $extraNomor) {
    $deletedJournals = DB::table('jurnal_keuangan')
        ->where('perusahaan_id', $perusahaanId)
        ->where('sumber_transaksi', 'DO')
        ->where(function ($query) use ($extraDo, $extraNomor) {
            $query
                ->where('referensi_id', $extraDo->id)
                ->orWhere('nomor_referensi', $extraNomor);
        })
        ->delete();

    $deletedDo = DB::table('transaksi_do')
        ->where('id', $extraDo->id)
        ->delete();

    DB::table('notifications')
        ->where('data', 'like', "%{$extraNomor}%")
        ->delete();

    DB::table('perusahaan')
        ->where('id', $perusahaanId)
        ->update([
            'sisa_saldo_kemarin' => 49894000,
            'tanggal_sisa_saldo' => '2026-05-23',
            'saldo' => 3506940,
            'updated_at' => now(),
        ]);

    echo "OK: hapus DO {$extraNomor} id={$extraDo->id}, jurnal terhapus={$deletedJournals}, transaksi_do terhapus={$deletedDo}.\n";
});

$newCount = DB::table('transaksi_do')
    ->where('perusahaan_id', $perusahaanId)
    ->whereDate('tanggal', '2026-05-24')
    ->count();

$subTotal = DB::table('transaksi_do')
    ->where('perusahaan_id', $perusahaanId)
    ->whereDate('tanggal', '2026-05-24')
    ->sum('sub_total');

echo "DONE: count_do={$newCount}, subtotal_do=" . number_format((float) $subTotal, 0, ',', '.') . "\n";
