<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\JurnalKeuangan;
use App\Models\TransaksiDo;
use Carbon\Carbon;

$date = '2026-05-18';
$start = Carbon::parse($date)->startOfDay();
$end = Carbon::parse($date)->endOfDay();
$perusahaanId = 1; // Success Mandiri

// --- 1. Cara Widget (JurnalKeuangan query where mempengaruhi_kas = 1) ---
$pemasukanTodayTotal = (float) JurnalKeuangan::query()
    ->where('perusahaan_id', $perusahaanId)
    ->where('mempengaruhi_kas', true)
    ->whereBetween('tanggal', [$start, $end])
    ->where('jenis_transaksi', 'Pemasukan')
    ->sum('nominal');

$pengeluaranTodayTotal = (float) JurnalKeuangan::query()
    ->where('perusahaan_id', $perusahaanId)
    ->where('mempengaruhi_kas', true)
    ->whereBetween('tanggal', [$start, $end])
    ->where('jenis_transaksi', 'Pengeluaran')
    ->sum('nominal');

// Detail breakdown cara Widget:
$widgetTambahSaldo = JurnalKeuangan::where('perusahaan_id', $perusahaanId)
    ->where('mempengaruhi_kas', true)
    ->whereBetween('tanggal', [$start, $end])
    ->where('jenis_transaksi', 'Pemasukan')
    ->where('sumber_transaksi', 'Tambah Saldo')
    ->sum('nominal');

$widgetTransferDo = JurnalKeuangan::where('perusahaan_id', $perusahaanId)
    ->where('mempengaruhi_kas', true)
    ->whereBetween('tanggal', [$start, $end])
    ->where('jenis_transaksi', 'Pemasukan')
    ->where('sumber_transaksi', 'DO')
    ->where('sub_kategori', 'Tambah Saldo')
    ->sum('nominal');

$widgetOpsMasuk = JurnalKeuangan::where('perusahaan_id', $perusahaanId)
    ->where('mempengaruhi_kas', true)
    ->whereBetween('tanggal', [$start, $end])
    ->where('jenis_transaksi', 'Pemasukan')
    ->where('sumber_transaksi', 'Operasional')
    ->sum('nominal');

$widgetDoKeluar = JurnalKeuangan::where('perusahaan_id', $perusahaanId)
    ->where('mempengaruhi_kas', true)
    ->whereBetween('tanggal', [$start, $end])
    ->where('jenis_transaksi', 'Pengeluaran')
    ->where('sumber_transaksi', 'DO')
    ->sum('nominal');

$widgetOpsKeluar = JurnalKeuangan::where('perusahaan_id', $perusahaanId)
    ->where('mempengaruhi_kas', true)
    ->whereBetween('tanggal', [$start, $end])
    ->where('jenis_transaksi', 'Pengeluaran')
    ->where('sumber_transaksi', 'Operasional')
    ->sum('nominal');

echo "=== WIDGET CALCULATION (mempengaruhi_kas = 1) ===\n";
echo "Total Uang Masuk: Rp " . number_format($pemasukanTodayTotal, 0, ',', '.') . "\n";
echo " - Tambah Saldo: Rp " . number_format($widgetTambahSaldo, 0, ',', '.') . "\n";
echo " - Transfer DO: Rp " . number_format($widgetTransferDo, 0, ',', '.') . "\n";
echo " - Ops Masuk: Rp " . number_format($widgetOpsMasuk, 0, ',', '.') . "\n";
echo "Total Pengeluaran: Rp " . number_format($pengeluaranTodayTotal, 0, ',', '.') . "\n";
echo " - DO (T+Tr+Biaya): Rp " . number_format($widgetDoKeluar, 0, ',', '.') . "\n";
echo " - Ops Keluar: Rp " . number_format($widgetOpsKeluar, 0, ',', '.') . "\n";
echo "\n";


// --- 2. Cara PDF (generatePdfReport) ---
$transaksiDo = TransaksiDo::where('perusahaan_id', '=', $perusahaanId)
    ->whereBetween('tanggal', [$start, $end])
    ->get();

$operasional = JurnalKeuangan::where('perusahaan_id', '=', $perusahaanId)
    ->whereBetween('tanggal', [$start, $end])
    ->get();

$pembayaranTunai = $transaksiDo->where('cara_bayar', 'tunai')->sum('sisa_bayar');
$pembayaranTransfer = $transaksiDo->where('cara_bayar', 'transfer')->sum('sisa_bayar');
$pembayaranCairDiluar = $transaksiDo->where('cara_bayar', 'cair di luar')->sum('sisa_bayar');
$pembayaranBelumDibayar = $transaksiDo->where('cara_bayar', 'belum dibayar')->sum('sisa_bayar');

$pemasukanOperasional = $operasional->where('sumber_transaksi', '!=', 'DO')->where('jenis_transaksi', 'Pemasukan')->sum('nominal');
$pengeluaranOperasional = $operasional->where('sumber_transaksi', '!=', 'DO')->where('jenis_transaksi', 'Pengeluaran')->sum('nominal');

$totalBiaya = $transaksiDo->sum(fn($item) => ($item->biaya_lain ?? 0) + ($item->upah_bongkar ?? 0));
$totalBayarHutang = $transaksiDo->sum('pembayaran_hutang');
$totalSubTotal = $transaksiDo->sum('sub_total');

$totalPemasukanPdf = $pemasukanOperasional + $totalBayarHutang;
$totalPengeluaranPdf = $totalSubTotal + $pengeluaranOperasional;

echo "=== PDF CALCULATION (generatePdfReport) ===\n";
echo "Total Uang Masuk PDF: Rp " . number_format($totalPemasukanPdf, 0, ',', '.') . "\n";
echo " - Pemasukan Operasional (sumber != DO): Rp " . number_format($pemasukanOperasional, 0, ',', '.') . "\n";
echo " - Potongan Hutang DO: Rp " . number_format($totalBayarHutang, 0, ',', '.') . "\n";
echo "Total Pengeluaran PDF: Rp " . number_format($totalPengeluaranPdf, 0, ',', '.') . "\n";
echo " - Total Subtotal DO (Bruto): Rp " . number_format($totalSubTotal, 0, ',', '.') . "\n";
echo " - Pengeluaran Operasional (sumber != DO): Rp " . number_format($pengeluaranOperasional, 0, ',', '.') . "\n";
echo "Detail Transaksi DO PDF:\n";
echo " - Tonase: " . $transaksiDo->sum('tonase') . "\n";
echo " - Subtotal: Rp " . number_format($totalSubTotal, 0, ',', '.') . "\n";
echo " - Biaya (Lain+Bongkar): Rp " . number_format($totalBiaya, 0, ',', '.') . "\n";
echo " - Bayar Hutang DO: Rp " . number_format($totalBayarHutang, 0, ',', '.') . "\n";
echo " - Tunai: Rp " . number_format($pembayaranTunai, 0, ',', '.') . "\n";
echo " - Transfer: Rp " . number_format($pembayaranTransfer, 0, ',', '.') . "\n";
echo " - Cair Diluar: Rp " . number_format($pembayaranCairDiluar, 0, ',', '.') . "\n";
echo " - Belum Dibayar: Rp " . number_format($pembayaranBelumDibayar, 0, ',', '.') . "\n";
