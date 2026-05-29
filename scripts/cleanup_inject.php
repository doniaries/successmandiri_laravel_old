<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Perusahaan;
use App\Models\TutupHari;
use Illuminate\Support\Facades\DB;

DB::transaction(function() {
    // 1. Cari Jurnal Keuangan yang salah masuk tadi
    $jurnalSalah = DB::table('jurnal_keuangan')
        ->where('perusahaan_id', 1)
        ->where('sumber_transaksi', 'Tutup Hari')
        ->where('keterangan', 'Suntikan Dana Penyesuaian Saldo Awal (Selisih Sistem vs Kas Manual)')
        ->orderBy('id', 'desc')
        ->first();

    if ($jurnalSalah) {
        $saldoAsli = $jurnalSalah->saldo_awal;

        // 2. Kembalikan saldo perusahaan CV SUCCESS MANDIRI ke semula
        $perusahaan = Perusahaan::find(1);
        if ($perusahaan) {
            $perusahaan->saldo = $saldoAsli;
            $perusahaan->save();
        }

        // 3. Hapus record Jurnal Keuangan tersebut
        DB::table('jurnal_keuangan')->where('id', $jurnalSalah->id)->delete();

        // 4. Hapus record Tutup Hari yang terkait
        TutupHari::where('id', $jurnalSalah->referensi_id)->delete();

        echo "BERHASIL MEMBERSIHKAN DATA!\n";
        echo "Saldo CV SUCCESS MANDIRI telah dikembalikan ke angka semula: Rp " . number_format($saldoAsli, 0, ',', '.') . "\n";
        echo "Riwayat Jurnal dan Tutup Hari yang salah sudah dihapus.\n";
    } else {
        echo "Data salah tidak ditemukan. Mungkin sudah dibersihkan sebelumnya.\n";
    }
});
