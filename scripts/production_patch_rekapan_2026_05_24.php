<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$now = now();

$doUpdates = [
    'DO-P3-20260524-0001' => [
        'upah_bongkar' => 0,
        'biaya_lain' => 0,
        'sisa_bayar' => 10928960,
        'journals' => [
            ['jenis' => 'Pengeluaran', 'sub' => 'Bayar Tunai ke Penjual', 'nominal' => 10928960],
            ['jenis' => 'Pengeluaran', 'sub' => 'Upah Bongkar', 'nominal' => 0],
        ],
    ],
    'DO-P3-20260524-0015' => [
        'upah_bongkar' => 0,
        'biaya_lain' => 0,
        'sisa_bayar' => 12880560,
        'journals' => [
            ['jenis' => 'Pengeluaran', 'sub' => 'Bayar Tunai ke Penjual', 'nominal' => 12880560],
            ['jenis' => 'Pengeluaran', 'sub' => 'Biaya Lain', 'nominal' => 0],
        ],
    ],
    'DO-P3-20260524-0020' => [
        'upah_bongkar' => 0,
        'biaya_lain' => 0,
        'sisa_bayar' => 14634130,
        'journals' => [
            ['jenis' => 'Pemasukan', 'sub' => 'Tambah Saldo', 'nominal' => 14634130],
            ['jenis' => 'Pengeluaran', 'sub' => 'Bayar Transfer ke Penjual', 'nominal' => 14634130],
            ['jenis' => 'Pengeluaran', 'sub' => 'Upah Bongkar', 'nominal' => 0],
        ],
    ],
    'DO-P3-20260524-0021' => [
        'upah_bongkar' => 153000,
        'biaya_lain' => 0,
        'sisa_bayar' => 19799240,
        'journals' => [
            ['jenis' => 'Pemasukan', 'sub' => 'Tambah Saldo', 'nominal' => 19799240],
            ['jenis' => 'Pengeluaran', 'sub' => 'Bayar Transfer ke Penjual', 'nominal' => 19799240],
            ['jenis' => 'Pengeluaran', 'sub' => 'Upah Bongkar', 'nominal' => 153000],
        ],
    ],
    'DO-P3-20260524-0025' => [
        'upah_bongkar' => 0,
        'biaya_lain' => 0,
        'sisa_bayar' => 25674220,
        'journals' => [
            ['jenis' => 'Pengeluaran', 'sub' => 'Bayar Tunai ke Penjual', 'nominal' => 25674220],
            ['jenis' => 'Pengeluaran', 'sub' => 'Upah Bongkar', 'nominal' => 0],
            ['jenis' => 'Pengeluaran', 'sub' => 'Biaya Lain', 'nominal' => 0],
        ],
    ],
    'DO-P3-20260524-0034' => [
        'upah_bongkar' => 113000,
        'biaya_lain' => 0,
        'sisa_bayar' => 25432870,
        'journals' => [
            ['jenis' => 'Pemasukan', 'sub' => 'Tambah Saldo', 'nominal' => 25432870],
            ['jenis' => 'Pengeluaran', 'sub' => 'Bayar Transfer ke Penjual', 'nominal' => 25432870],
            ['jenis' => 'Pengeluaran', 'sub' => 'Upah Bongkar', 'nominal' => 113000],
        ],
    ],
];

$firstNomor = array_key_first($doUpdates);
$firstDo = DB::table('transaksi_do')->where('nomor', $firstNomor)->first();

if (!$firstDo) {
    echo "ERROR: {$firstNomor} tidak ditemukan. Pastikan data DO tanggal 2026-05-24 sudah ada di production.\n";
    exit(1);
}

$perusahaanId = (int) $firstDo->perusahaan_id;
echo "INFO: memakai perusahaan_id={$perusahaanId} dari {$firstNomor}.\n";

DB::transaction(function () use ($perusahaanId, $doUpdates, $now) {
    foreach ($doUpdates as $nomor => $data) {
        $do = DB::table('transaksi_do')
            ->where('perusahaan_id', $perusahaanId)
            ->where('nomor', $nomor)
            ->first();

        if (!$do) {
            echo "SKIP: {$nomor} tidak ditemukan.\n";
            continue;
        }

        DB::table('transaksi_do')
            ->where('id', $do->id)
            ->update([
                'upah_bongkar' => $data['upah_bongkar'],
                'biaya_lain' => $data['biaya_lain'],
                'sisa_bayar' => $data['sisa_bayar'],
                'updated_at' => $now,
            ]);

        foreach ($data['journals'] as $journal) {
            $updated = DB::table('jurnal_keuangan')
                ->where('perusahaan_id', $perusahaanId)
                ->where('sumber_transaksi', 'DO')
                ->where('nomor_referensi', $nomor)
                ->where('jenis_transaksi', $journal['jenis'])
                ->where('sub_kategori', $journal['sub'])
                ->update([
                    'nominal' => $journal['nominal'],
                    'updated_at' => $now,
                ]);

            if ($updated === 0 && $journal['nominal'] > 0 && $journal['sub'] === 'Upah Bongkar') {
                $base = DB::table('jurnal_keuangan')
                    ->where('perusahaan_id', $perusahaanId)
                    ->where('sumber_transaksi', 'DO')
                    ->where('nomor_referensi', $nomor)
                    ->where('sub_kategori', 'Pembelian Buah')
                    ->first();

                if ($base) {
                    DB::table('jurnal_keuangan')->insert([
                        'perusahaan_id' => $perusahaanId,
                        'tanggal' => $base->tanggal,
                        'jenis_transaksi' => 'Pengeluaran',
                        'kategori' => 'DO',
                        'sub_kategori' => 'Upah Bongkar',
                        'nominal' => $journal['nominal'],
                        'saldo_awal' => 0,
                        'saldo_akhir' => 0,
                        'sumber_transaksi' => 'DO',
                        'referensi_id' => $do->id,
                        'nomor_referensi' => $nomor,
                        'pihak_terkait' => $base->pihak_terkait,
                        'tipe_pihak' => $base->tipe_pihak,
                        'cara_pembayaran' => 'tunai',
                        'keterangan' => "Biaya Bongkar DO #{$nomor}",
                        'mempengaruhi_kas' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        echo "OK: {$nomor}\n";
    }

    DB::table('perusahaan')
        ->where('id', $perusahaanId)
        ->update([
            'sisa_saldo_kemarin' => 49894000,
            'tanggal_sisa_saldo' => '2026-05-23',
            'saldo' => 3506940,
            'updated_at' => $now,
        ]);
});

echo "DONE: rekapan 2026-05-24 disesuaikan ke Excel.\n";
