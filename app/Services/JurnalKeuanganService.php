<?php

namespace App\Services;

use App\Models\{TransaksiDo, TransaksiOperasional, Perusahaan, JurnalKeuangan};
use Carbon\Carbon;
use Illuminate\Support\Facades\{DB, Log};

class JurnalKeuanganService
{
    public function getLaporanData($startDate, $endDate)
    {
        try {
            // 1. Get current data perusahaan
            $perusahaan = \App\Services\TenantManager::getTenant() ?? Perusahaan::firstOrFail();

            $startDateOnly = substr($startDate, 0, 10);
            $endDateOnly = substr($endDate, 0, 10);

            // NOTE: removed cache to ensure report reflects latest DB state (requested)
            // 2. Get all transactions in date range with proper eager loading
            $laporan = JurnalKeuangan::with(['transaksiDo', 'operasional'])
                ->whereBetween('tanggal', [
                    Carbon::parse($startDateOnly)->startOfDay(),
                    Carbon::parse($endDateOnly)->endOfDay()
                ])
                ->get();

            // 3. Calculate totals correctly (include all records regardless of mempengaruhi_kas)
            $pemasukan = $laporan->where('jenis_transaksi', 'Pemasukan')->sum('nominal');
            $pengeluaran = $laporan->where('jenis_transaksi', 'Pengeluaran')->sum('nominal');

            // Breakdown by categories
            $pembaranHutang = $laporan->where('sub_kategori', 'Bayar Hutang')->sum('nominal');
            $pemasukkanSisa = $laporan->where('sub_kategori', 'Sisa')->sum('nominal');

            // DO Calculations
            $totalDO = $laporan->where('kategori', 'DO')
                ->where('jenis_transaksi', 'Pengeluaran')
                ->sum('nominal');

            // Operational Calculations
            $totalOperasional = $laporan->where('kategori', 'Operasional')
                ->where('jenis_transaksi', 'Pengeluaran')
                ->sum('nominal');

            // Payment Method Breakdown
            $pembayaran = [
                'tunai' => $laporan->where('cara_pembayaran', 'tunai')->sum('sisa_bayar'),
                'transfer' => $laporan->where('cara_pembayaran', 'transfer')->sum('sisa_bayar'),
                'cair_diluar' => $laporan->where('cara_pembayaran', 'cair di luar')->sum('sisa_bayar'),
                'belum_dibayar' => $laporan->where('cara_pembayaran', 'belum dibayar')->sum('sisa_bayar'),
                'total' => $laporan->sum('sisa_bayar')
            ];

            // Calculate final totals
            $totalPemasukan = $pemasukan;
            $totalPengeluaran = $pengeluaran;

            // Log calculations for debugging
            Log::info('Perhitungan Laporan (no-cache):', [
                'range' => "$startDate - $endDate",
                'pemasukan' => $totalPemasukan,
                'pengeluaran' => $totalPengeluaran,
                'pembayaran_hutang' => $pembaranHutang,
                'total_do' => $totalDO,
                'total_operasional' => $totalOperasional,
                'breakdown_pembayaran' => $pembayaran
            ]);

            return [
                'perusahaan' => $perusahaan,
                'transaksi' => $laporan,
                'totalPemasukan' => $totalPemasukan,
                'totalPengeluaran' => $totalPengeluaran,
                'pembayaranHutang' => $pembaranHutang,
                'totalDO' => $totalDO,
                'totalOperasional' => $totalOperasional,
                'pembayaran' => $pembayaran,
                'startDate' => $startDate,
                'endDate' => $endDate,
                'tanggal' => $startDate
            ];
        } catch (\Exception $e) {
            Log::error('Error generating report:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }




    public function generatePdfReport($startDate, $endDate, $reportType = 'semua')
    {
        try {
            $perusahaan = \App\Services\TenantManager::getTenant();
            if (!$perusahaan) {
                $user = auth()->user();
                $perusahaan = $user && $user->perusahaan_id ? $user->perusahaan : Perusahaan::firstOrFail();
            }
            $perusahaanId = $perusahaan->id;

            $startDateOnly = substr($startDate, 0, 10);
            $endDateOnly = substr($endDate, 0, 10);
            $startDateTime = Carbon::parse($startDateOnly)->startOfDay();
            $endDateTime = Carbon::parse($endDateOnly)->endOfDay();

            // NOTE: removed cache wrapper to always reflect latest DB state
            // compute report directly
            // fetch transaksi DO if requested
            $transaksiDo = collect();
            if ($reportType === 'semua' || $reportType === 'do') {
                $transaksiDo = TransaksiDo::query()
                    ->with(['penjual:id,nama', 'supir:id,nama'])
                    ->where('perusahaan_id', '=', $perusahaanId, 'and')
                    ->whereBetween('tanggal', [$startDateTime, $endDateTime])
                    ->orderBy('tanggal', 'asc')
                    ->get([
                        'id',
                        'perusahaan_id',
                        'tanggal',
                        'penjual_id',
                        'supir_id',
                        'tonase',
                        'sub_total',
                        'biaya_lain',
                        'upah_bongkar',
                        'pembayaran_hutang',
                        'sisa_bayar',
                        'cara_bayar',
                    ]);
            }

            // Ambil jurnal operasional saja; jurnal DO tidak dibutuhkan untuk render PDF ini.
            $operasional = \App\Models\JurnalKeuangan::query()
                ->where('perusahaan_id', '=', $perusahaanId, 'and')
                ->where('mempengaruhi_kas', true)
                ->where('sumber_transaksi', '!=', 'DO')
                ->whereBetween('tanggal', [$startDateTime, $endDateTime])
                ->orderBy('tanggal', 'asc')
                ->get([
                    'id',
                    'tanggal',
                    'jenis_transaksi',
                    'kategori',
                    'sub_kategori',
                    'nominal',
                    'sumber_transaksi',
                    'pihak_terkait',
                    'keterangan',
                    'mempengaruhi_kas',
                ]);

            // Hitung pemasukan dan pengeluaran operasional murni (Non-DO) dari jurnal kas.
            $pemasukanOperasional = $operasional
                ->where('jenis_transaksi', 'Pemasukan')
                ->sum('nominal');
            $pengeluaranOperasional = $operasional
                ->where('jenis_transaksi', 'Pengeluaran')
                ->sum('nominal');

            // Formula rekap kasir mengikuti workbook rekapan:
            // masuk = saldo/penambahan + bayar hutang + transfer + cair di luar + belum bayar
            // keluar = subtotal DO + pengeluaran operasional.
            $totalSubTotal = $transaksiDo->sum('sub_total');
            $doBelumBayar = $transaksiDo
                ->filter(fn($item) => $this->normalizePaymentMethod($item->cara_bayar) === 'belum dibayar')
                ->sum('sisa_bayar');
            $doTunai = $transaksiDo
                ->filter(fn($item) => $this->normalizePaymentMethod($item->cara_bayar) === 'tunai')
                ->sum('sisa_bayar');
            $doTransfer = $transaksiDo
                ->filter(fn($item) => $this->normalizePaymentMethod($item->cara_bayar) === 'transfer')
                ->sum('sisa_bayar');
            $doCairLuar = $transaksiDo
                ->filter(fn($item) => $this->normalizePaymentMethod($item->cara_bayar) === 'cair di luar')
                ->sum('sisa_bayar');
            $doByrHutang = $transaksiDo->sum('pembayaran_hutang');

            $pembayaranTunai = $doTunai;
            $pembayaranTransfer = $doTransfer;
            $pembayaranCairDiluar = $doCairLuar;
            $pembayaranBelumDibayar = $doBelumBayar;

            // Total pemasukan/pengeluaran per periode mengikuti formula workbook.
            $totalPemasukan = $pemasukanOperasional + $doByrHutang + $doTransfer + $doCairLuar + $doBelumBayar;
            $totalPengeluaran = $totalSubTotal + $pengeluaranOperasional;

            // Hitung seluruh komponen DO (untuk data tabel bawah)
            $totalBiaya = $transaksiDo->sum(fn($item) => ($item->biaya_lain ?? 0) + ($item->upah_bongkar ?? 0));
            $totalBiayaLain = $transaksiDo->sum('biaya_lain');
            $totalUpahBongkar = $transaksiDo->sum('upah_bongkar');
            $totalBayarHutang = $doByrHutang;
            $totalSubTotal = $transaksiDo->sum('sub_total');

            // Hitung total lainnya
            $totalTonase = $transaksiDo->sum('tonase');

            // Hitung sisa saldo (Selisih periode)
            $selisihPeriode = $totalPemasukan - $totalPengeluaran;

            // Fetch current company balance
            $currentSaldo = $perusahaan ? $perusahaan->saldo : 0;

            // Prepare breakdown for return
            $pembayaran = [
                'tunai' => $pembayaranTunai,
                'transfer' => $pembayaranTransfer,
                'cairDiluar' => $pembayaranCairDiluar,
                'belumDibayar' => $pembayaranBelumDibayar,
            ];

            $transaksiCount = [
                'total' => $transaksiDo->count(),
                'tunai' => $transaksiDo->filter(fn($item) => $this->normalizePaymentMethod($item->cara_bayar) === 'tunai')->count(),
                'transfer' => $transaksiDo->filter(fn($item) => $this->normalizePaymentMethod($item->cara_bayar) === 'transfer')->count(),
                'cairDiluar' => $transaksiDo->filter(fn($item) => $this->normalizePaymentMethod($item->cara_bayar) === 'cair di luar')->count(),
                'belumDibayar' => $transaksiDo->filter(fn($item) => $this->normalizePaymentMethod($item->cara_bayar) === 'belum dibayar')->count(),
            ];

            $saldoKemarin = $this->calculateSaldoKemarin($perusahaanId, $startDateOnly);
            $selisihPeriodeSemua = $totalPemasukan - $totalPengeluaran;

            // ==========================================
            // KASIR'S REKAPAN LOGIC:
            // Rumus mengikuti workbook rekapan kasir yang dipakai sebagai acuan.

            $tambahSaldoTotal = 0;
            $feeTotal = 0;

            $baseIncoming = $saldoKemarin + $pemasukanOperasional;

            $pemasukanKasir = $baseIncoming + $doByrHutang + $doTransfer + $doCairLuar + $doBelumBayar;
            $pengeluaranKasir = $pengeluaranOperasional + $totalSubTotal;

            // Sisa Saldo Kasir = Pemasukan Kasir - Pengeluaran Kasir
            $sisaSaldoKasir = $pemasukanKasir - $pengeluaranKasir;

            $pengeluaranDo = $totalSubTotal;
            $pemasukanDo = $doByrHutang + $doTransfer + $doCairLuar + $doBelumBayar;

            return [
                'perusahaan' => $perusahaan,
                'transaksiDo' => $transaksiDo,
                'operasional' => $operasional,
                'totalPemasukan' => $totalPemasukan,
                'totalPengeluaran' => $totalPengeluaran,
                'selisihPeriode' => $selisihPeriodeSemua,
                'pemasukanKasir' => $pemasukanKasir,
                'pengeluaranKasir' => $pengeluaranKasir,
                'sisaSaldoKasir' => $sisaSaldoKasir,
                'saldoKemarin' => $saldoKemarin,
                'tambahSaldoTotal' => $tambahSaldoTotal ?? 0,
                'feeTotal' => $feeTotal ?? 0,
                'baseIncoming' => $baseIncoming ?? ($saldoKemarin + ($tambahSaldoTotal ?? 0) + ($feeTotal ?? 0)),
                'pemasukanOperasional' => $pemasukanOperasional,
                'pengeluaranOperasional' => $pengeluaranOperasional,
                'doTunai' => $doTunai,
                'doTransfer' => $doTransfer,
                'doCairLuar' => $doCairLuar,
                'doBelumBayar' => $doBelumBayar,
                'doByrHutang' => $doByrHutang,
                'currentSaldo' => $currentSaldo,
                'pembayaran' => $pembayaran,
                'transaksiCount' => $transaksiCount,
                'totalTonase' => $totalTonase,
                'totalSubTotal' => $totalSubTotal,
                'totalBiaya' => $totalBiaya,
                'totalBiayaLain' => $totalBiayaLain,
                'totalUpahBongkar' => $totalUpahBongkar,
                'totalBayarHutang' => $totalBayarHutang,
                'pemasukanOperasional' => $pemasukanOperasional,
                'pengeluaranOperasional' => $pengeluaranOperasional,
                'pemasukanDo' => $pemasukanDo,
                'pengeluaranDo' => $pengeluaranDo,
                'tanggal' => $startDate,
                'startDate' => $startDate,
                'endDate' => $endDate,
            ];
        } catch (\Exception $e) {
            Log::error('Error generating report:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    private function normalizePaymentMethod(?string $paymentMethod): string
    {
        $paymentMethod = str_replace('_', ' ', strtolower(trim((string) $paymentMethod)));

        return match ($paymentMethod) {
            'cair diluar' => 'cair di luar',
            default => $paymentMethod,
        };
    }

    private function calculateSaldoKemarin(int $perusahaanId, string $startDateOnly): float
    {
        $perusahaanRecord = DB::table('perusahaan')->where('id', $perusahaanId)->first();
        $tanggalKemarin = Carbon::parse($startDateOnly)->subDay()->toDateString();

        if (!$perusahaanRecord) {
            return 0.0;
        }

        $saldo = (float) $perusahaanRecord->sisa_saldo_kemarin;
        $tanggalSnapshot = $perusahaanRecord->tanggal_sisa_saldo
            ? Carbon::parse($perusahaanRecord->tanggal_sisa_saldo)->toDateString()
            : null;

        if ($tanggalSnapshot === $tanggalKemarin) {
            return $saldo;
        }

        if ($tanggalSnapshot && Carbon::parse($tanggalSnapshot)->lessThan(Carbon::parse($tanggalKemarin))) {
            $movement = $this->calculateRekapanMovement(
                $perusahaanId,
                Carbon::parse($tanggalSnapshot)->addDay()->toDateString(),
                $tanggalKemarin,
            );

            return $saldo + $movement;
        }

        $saldoKemarinObj = DB::table('jurnal_keuangan')
            ->select(DB::raw('COALESCE(SUM(CASE WHEN jenis_transaksi = "Pemasukan" THEN nominal ELSE 0 END), 0) - COALESCE(SUM(CASE WHEN jenis_transaksi = "Pengeluaran" THEN nominal ELSE 0 END), 0) as saldo_kemarin'))
            ->where('perusahaan_id', $perusahaanId)
            ->where('mempengaruhi_kas', true)
            ->where('tanggal', '<', Carbon::parse($startDateOnly)->startOfDay())
            ->first();

        return (float) ($saldoKemarinObj->saldo_kemarin ?? 0);
    }

    private function calculateRekapanMovement(int $perusahaanId, string $startDateOnly, string $endDateOnly): float
    {
        $start = Carbon::parse($startDateOnly)->startOfDay();
        $end = Carbon::parse($endDateOnly)->endOfDay();

        if ($start->greaterThan($end)) {
            return 0.0;
        }

        $operasional = DB::table('jurnal_keuangan')
            ->where('perusahaan_id', $perusahaanId)
            ->where('mempengaruhi_kas', true)
            ->where('sumber_transaksi', '!=', 'DO')
            ->whereBetween('tanggal', [$start, $end])
            ->selectRaw('
                COALESCE(SUM(CASE WHEN jenis_transaksi = "Pemasukan" THEN nominal ELSE 0 END), 0) as pemasukan,
                COALESCE(SUM(CASE WHEN jenis_transaksi = "Pengeluaran" THEN nominal ELSE 0 END), 0) as pengeluaran
            ')
            ->first();

        $doStats = DB::table('transaksi_do')
            ->where('perusahaan_id', $perusahaanId)
            ->whereBetween('tanggal', [$start, $end])
            ->selectRaw('
                COALESCE(SUM(sub_total), 0) as sub_total,
                COALESCE(SUM(pembayaran_hutang), 0) as bayar_hutang,
                COALESCE(SUM(CASE WHEN cara_bayar = "transfer" THEN sisa_bayar ELSE 0 END), 0) as transfer,
                COALESCE(SUM(CASE WHEN cara_bayar IN ("cair di luar", "cair diluar", "cair_diluar") THEN sisa_bayar ELSE 0 END), 0) as cair_luar,
                COALESCE(SUM(CASE WHEN cara_bayar = "belum dibayar" THEN sisa_bayar ELSE 0 END), 0) as belum_bayar
            ')
            ->first();

        $pemasukanOperasional = (float) ($operasional->pemasukan ?? 0);
        $pengeluaranOperasional = (float) ($operasional->pengeluaran ?? 0);
        $doByrHutang = (float) ($doStats->bayar_hutang ?? 0);
        $doTransfer = (float) ($doStats->transfer ?? 0);
        $doCairLuar = (float) ($doStats->cair_luar ?? 0);
        $doBelumBayar = (float) ($doStats->belum_bayar ?? 0);
        $doSubTotal = (float) ($doStats->sub_total ?? 0);

        $uangMasuk = $pemasukanOperasional + $doByrHutang + $doTransfer + $doCairLuar + $doBelumBayar;
        $uangKeluar = $doSubTotal + $pengeluaranOperasional;

        return $uangMasuk - $uangKeluar;
    }
}
