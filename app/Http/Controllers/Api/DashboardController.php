<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JurnalKeuangan;
use App\Models\Kendaraan;
use App\Models\Pekerja;
use App\Models\Penjual;
use App\Models\Perusahaan;
use App\Models\Supir;
use App\Models\TambahSaldo;
use App\Models\TransaksiDo;
use App\Models\TransaksiOperasional;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function summary(Request $request)
    {
        $user = $request->user();
        $perusahaanId = $user->perusahaan_id;

        // Fail-safe untuk Admin/Superadmin tanpa perusahaan_id default
        if (is_null($perusahaanId) && $user->isAdminOrSuperAdmin()) {
            $firstPerusahaan = Perusahaan::query()->first();
            $perusahaanId = $firstPerusahaan?->id;
            
            // Opsional: Update user agar permanen
            if ($perusahaanId) {
                $user->update(['perusahaan_id' => $perusahaanId]);
            }
        }

        // Sesuai permintaan, Tutup Hari hanya untuk kasir dan tidak mendikte aplikasi
        // Aplikasi selalu menggunakan tanggal hari ini (real-time) dengan zona waktu Jakarta
        $systemActiveDate = now()->timezone('Asia/Jakarta')->format('Y-m-d');

        $dateParam = $request->query('date');
        if ($dateParam) {
            try {
                $today = Carbon::parse($dateParam);
            } catch (\Exception $e) {
                $today = Carbon::parse($systemActiveDate);
            }
        } else {
            $today = Carbon::parse($systemActiveDate);
        }
        $month = $today->month;
        $year = $today->year;

        $perusahaan = Perusahaan::query()->with('kasir')->find($perusahaanId);

        // Eloquent Counts
        $totalPenjual = Penjual::query()->where('perusahaan_id', $perusahaanId)->count();
        $totalSupir = Supir::query()->where('perusahaan_id', $perusahaanId)->count();
        $totalPekerja = Pekerja::query()->where('perusahaan_id', $perusahaanId)->count();
        $totalKendaraan = Kendaraan::query()->where('perusahaan_id', $perusahaanId)->count();
        $totalJurnal = JurnalKeuangan::query()->where('perusahaan_id', $perusahaanId)->where('mempengaruhi_kas', true)->count();
        $totalOperasional = TransaksiOperasional::query()->where('perusahaan_id', $perusahaanId)->count();
        $totalUser = User::query()->where('perusahaan_id', $perusahaanId)->count();

        // Count harian untuk badge menu Flutter
        $operasionalTodayCount = TransaksiOperasional::query()
            ->where('perusahaan_id', $perusahaanId)
            ->whereDate('tanggal', $today)
            ->count();
        $jurnalTodayCount = JurnalKeuangan::query()
            ->where('perusahaan_id', $perusahaanId)
            ->whereDate('tanggal', $today)
            ->count();
        
        $saldoQuery = TambahSaldo::query()->where('perusahaan_id', $perusahaanId);
        $totalPengajuanDana = (float) $saldoQuery->sum('nominal');
        $totalPengajuanCount = $saldoQuery->count();
        $tambahSaldoTodayCount = TambahSaldo::query()
            ->where('perusahaan_id', $perusahaanId)
            ->whereDate('tanggal', $today)
            ->count();

        // 1. Ambil Statistik Transaksi DO
        $doStats = DB::table('transaksi_do')
            ->where('perusahaan_id', '=', $perusahaanId)
            ->whereDate('tanggal', $today)
            ->selectRaw('
                COUNT(*) as count,
                COALESCE(SUM(tonase), 0) as total_tonase,
                COALESCE(SUM(sub_total), 0) as total_bruto,
                COALESCE(SUM(pembayaran_hutang), 0) as total_potong_hutang,
                COALESCE(SUM(upah_bongkar), 0) as total_bongkar,
                COALESCE(SUM(biaya_lain), 0) as total_lain,
                COALESCE(SUM(CASE WHEN cara_bayar = "tunai" THEN sisa_bayar ELSE 0 END), 0) as total_bayar_tunai,
                COALESCE(SUM(CASE WHEN cara_bayar = "transfer" THEN sisa_bayar ELSE 0 END), 0) as total_bayar_transfer,
                COALESCE(SUM(CASE WHEN cara_bayar = "cair di luar" THEN sisa_bayar ELSE 0 END), 0) as total_bayar_cair,
                COALESCE(SUM(CASE WHEN cara_bayar = "belum dibayar" THEN sisa_bayar ELSE 0 END), 0) as total_bayar_belum
            ')->first();

        // 2. Ambil Statistik Operasional
        $opStats = DB::table('transaksi_operasional')
            ->where('perusahaan_id', '=', $perusahaanId)
            ->whereDate('tanggal', $today)
            ->selectRaw('
                COALESCE(SUM(CASE WHEN operasional = "pemasukan" THEN nominal ELSE 0 END), 0) as total_pemasukan,
                COALESCE(SUM(CASE WHEN operasional = "pengeluaran" THEN nominal ELSE 0 END), 0) as total_pengeluaran
            ')->first();

        // 3. Ambil Tambah Saldo
        $saldoStats = DB::table('tambah_saldo')
            ->where('perusahaan_id', '=', $perusahaanId)
            ->whereDate('tanggal', $today)
            ->selectRaw('
                COALESCE(SUM(nominal), 0) as total_tambah_saldo
            ')->first();

        // Hitung Saldo Kemarin
        $perRow = DB::table('perusahaan')->where('id', $perusahaanId)->first();
        if ($perRow && isset($perRow->sisa_saldo_kemarin) && $perRow->sisa_saldo_kemarin != 0) {
            $saldoKemarin = (float)$perRow->sisa_saldo_kemarin;
        } else {
            $saldoKemarinObj = DB::table('jurnal_keuangan')
                ->where('perusahaan_id', '=', $perusahaanId)
                ->where('tanggal', '<', $today->copy()->startOfDay())
                ->selectRaw('COALESCE(SUM(CASE WHEN jenis_transaksi = "Pemasukan" AND mempengaruhi_kas = 1 THEN nominal ELSE 0 END), 0) - COALESCE(SUM(CASE WHEN jenis_transaksi = "Pengeluaran" AND mempengaruhi_kas = 1 THEN nominal ELSE 0 END), 0) as saldo_kemarin')
                ->first();
            $saldoKemarin = (float)($saldoKemarinObj->saldo_kemarin ?? 0);
        }
        
        // Kalkulasi Uang Masuk & Keluar (Logika Kasir Rekapan Manual)
        $totalIncoming = $saldoKemarin
            + (float)$opStats->total_pemasukan
            + (float)$saldoStats->total_tambah_saldo
            + (float)$doStats->total_bayar_transfer
            + (float)$doStats->total_bayar_cair
            + (float)$doStats->total_bayar_belum
            + (float)$doStats->total_potong_hutang;

        $totalExpenditure = (float)$doStats->total_bruto + (float)$opStats->total_pengeluaran;

        $pemasukanTodayTotal = $totalIncoming;
        $pengeluaranTodayTotal = $totalExpenditure;

        // Counts (dummy counts for response schema consistency, since Filament uses manual rekapan)
        $pemasukanTodayCount = 0; 
        $pengeluaranTodayCount = 0;

        $jurnalQuery = JurnalKeuangan::query()->where('perusahaan_id', $perusahaanId)->where('mempengaruhi_kas', true);
        $pemasukanMonthTotal = (float) $jurnalQuery->clone()->where('jenis_transaksi', 'Pemasukan')->whereMonth('tanggal', $month)->whereYear('tanggal', $year)->sum('nominal');
        $pemasukanMonthCount = $jurnalQuery->clone()->where('jenis_transaksi', 'Pemasukan')->whereMonth('tanggal', $month)->whereYear('tanggal', $year)->count();
        $pengeluaranMonthTotal = (float) $jurnalQuery->clone()->where('jenis_transaksi', 'Pengeluaran')->whereMonth('tanggal', $month)->whereYear('tanggal', $year)->sum('nominal');
        $pengeluaranMonthCount = $jurnalQuery->clone()->where('jenis_transaksi', 'Pengeluaran')->whereMonth('tanggal', $month)->whereYear('tanggal', $year)->count();


        // Stats DO Counts & Amounts
        $doQuery = TransaksiDo::query()->where('perusahaan_id', $perusahaanId);
        $doTodayCount = $doQuery->clone()->whereDate('tanggal', $today)->count();
        $doTodayAmount = (float) $doQuery->clone()->whereDate('tanggal', $today)->sum('sub_total');
        $doTodayTonase = (float) $doQuery->clone()->whereDate('tanggal', $today)->sum('tonase');
        
        $yesterday = $today->copy()->subDay();
        $doYesterdayCount = $doQuery->clone()->whereDate('tanggal', $yesterday)->count();
        
        $doMonthCount = $doQuery->clone()->whereMonth('tanggal', $month)->whereYear('tanggal', $year)->count();
        $doMonthAmount = (float) $doQuery->clone()->whereMonth('tanggal', $month)->whereYear('tanggal', $year)->sum('sub_total');
        $doMonthTonase = (float) $doQuery->clone()->whereMonth('tanggal', $month)->whereYear('tanggal', $year)->sum('tonase');

        // Latest transactions
        $transactions = TransaksiDo::query()->where('perusahaan_id', $perusahaanId)
            ->with(['penjual:id,nama', 'supir:id,nama'])
            ->latest()->limit(5)->get()->map(fn($tx) => [
                'id' => $tx->id,
                'nomor' => $tx->nomor,
                'tanggal' => $tx->tanggal,
                'tonase' => $tx->tonase,
                'harga_satuan' => $tx->harga_satuan,
                'sub_total' => $tx->sub_total,
                'upah_bongkar' => $tx->upah_bongkar,
                'biaya_lain' => $tx->biaya_lain,
                'keterangan_biaya_lain' => $tx->keterangan_biaya_lain,
                'hutang_awal' => $tx->hutang_awal,
                'pembayaran_hutang' => $tx->pembayaran_hutang,
                'sisa_bayar' => $tx->sisa_bayar,
                'cara_bayar' => $tx->cara_bayar,
                'sisa_hutang_penjual' => $tx->sisa_hutang_penjual,
                'penjual_nama' => $tx->penjual?->nama,
                'supir_nama' => $tx->supir?->nama,
                'no_polisi' => $tx->no_polisi,
            ]);

        $latestOperasional = TransaksiOperasional::query()->where('perusahaan_id', $perusahaanId)
            ->with(['user:id,name', 'pihak'])
            ->latest()->limit(5)->get();

        // Hitung Saldo Kas menggunakan rumus rekapan yang sama dengan widget Filament
        $saldoKasSaatIni = $totalIncoming - $totalExpenditure;

        return response()->json([
            'saldo' => $saldoKasSaatIni,
            'system_active_date' => $systemActiveDate,
            'total_penjual' => $totalPenjual,
            'total_supir' => $totalSupir,
            'total_pekerja' => $totalPekerja,
            'total_kendaraan' => $totalKendaraan,
            'total_jurnal_keuangan' => $totalJurnal,
            'total_operasional' => $totalOperasional,
            'operasional_today_count' => $operasionalTodayCount,
            'jurnal_today_count' => $jurnalTodayCount,
            'total_pengajuan_dana' => $totalPengajuanDana,
            'total_pengajuan_count' => $totalPengajuanCount,
            'tambah_saldo_today_count' => $tambahSaldoTodayCount,
            'total_user' => $totalUser,
            'transactions' => $transactions,
            'perusahaan_name' => $perusahaan?->name ?? '-',
            'nama_kasir' => $perusahaan?->kasir?->name ?? $perusahaan?->nama_kasir ?? 'Kasir Utama',
            'latest_operasional' => $latestOperasional,
            'saldo_kemarin' => (float) $saldoKemarin, // Kirimkan juga info saldo kemarin jika dibutuhkan app
            'stats' => [
                'pemasukan' => [
                    'today' => [
                        'total' => $pemasukanTodayTotal,
                        'count' => $pemasukanTodayCount,
                    ],
                    'month' => [
                        'total' => $pemasukanMonthTotal,
                        'count' => $pemasukanMonthCount,
                    ],
                ],
                'pengeluaran' => [
                    'today' => [
                        'total' => $pengeluaranTodayTotal,
                        'count' => $pengeluaranTodayCount,
                    ],
                    'month' => [
                        'total' => $pengeluaranMonthTotal,
                        'count' => $pengeluaranMonthCount,
                    ],
                ],
                'transaksi' => [
                    'today' => [
                        'count' => $doTodayCount,
                        'total' => $doTodayAmount,
                        'tonase' => $doTodayTonase,
                    ],
                    'yesterday' => [
                        'count' => $doYesterdayCount,
                    ],
                    'month' => [
                        'count' => $doMonthCount,
                        'total' => $doMonthAmount,
                        'tonase' => $doMonthTonase,
                    ],
                    'periode_awal' => $today->startOfMonth()->format('Y-m-d'),
                    'periode_akhir' => $today->copy()->endOfMonth()->format('Y-m-d'),
                ]
            ]
        ]);
    }
}
