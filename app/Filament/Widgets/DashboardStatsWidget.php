<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Filament\Facades\Filament;
use Livewire\Attributes\On;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use App\Filament\Resources\JurnalKeuangans\JurnalKeuanganResource;

class DashboardStatsWidget extends BaseWidget
{
    use InteractsWithPageFilters;

    protected ?string $pollingInterval = '15s';
    protected static bool $isLazy = false;

    public static function shouldRegister(): bool
    {
        return \App\Providers\Filament\AdminPanelProvider::$dashboardWidgets['stats'] ?? true;
    }

    protected static ?int $sort = 1;
    protected int | string | array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 4;
    }

    #[On('refresh-widgets')]
    public function refresh(): void
    {
        // Memaksa Livewire untuk merender ulang widget ini
    }

    public function getStats(): array
    {
        try {
            $tenant = \Filament\Facades\Filament::getTenant();
            if (!$tenant) return [];
            $tenantId = $tenant->id;

            // Ambil tanggal dari filter tabel aktif
            $filterDate = $this->filters['tanggal'] ?? null;
            $tanggal = $filterDate ?: today()->format('Y-m-d');

            $startOfDay = \Carbon\Carbon::parse($tanggal)->startOfDay();
            $endOfDay = \Carbon\Carbon::parse($tanggal)->endOfDay();
            $dateLabel = \Carbon\Carbon::parse($tanggal)->translatedFormat('d M Y');

            // 1. Ambil Statistik Transaksi DO
            $doStats = DB::table('transaksi_do')
                ->where('perusahaan_id', '=', $tenantId, 'and')
                ->where('tanggal', '>=', $startOfDay, 'and')
                ->where('tanggal', '<=', $endOfDay, 'and')
                ->select([
                    DB::raw('COUNT(*) as count'),
                    DB::raw('COALESCE(SUM(tonase), 0) as total_tonase'),
                    DB::raw('COALESCE(SUM(sub_total), 0) as total_bruto'),
                    DB::raw('COALESCE(SUM(CASE WHEN cara_bayar = "tunai" THEN sisa_bayar ELSE 0 END), 0) as total_bayar_tunai'),
                    DB::raw('COALESCE(SUM(CASE WHEN cara_bayar = "transfer" THEN sisa_bayar ELSE 0 END), 0) as total_bayar_transfer'),
                    DB::raw('COALESCE(SUM(CASE WHEN cara_bayar = "cair di luar" THEN sisa_bayar ELSE 0 END), 0) as total_bayar_cair'),
                    DB::raw('COALESCE(SUM(CASE WHEN cara_bayar = "belum dibayar" THEN sisa_bayar ELSE 0 END), 0) as total_bayar_belum'),
                    DB::raw('COALESCE(SUM(pembayaran_hutang), 0) as total_potong_hutang'),
                ])->first();

            // 2. Ambil Statistik Operasional
            $opStats = DB::table('transaksi_operasional')
                ->where('perusahaan_id', '=', $tenantId, 'and')
                ->where('tanggal', '>=', $startOfDay, 'and')
                ->where('tanggal', '<=', $endOfDay, 'and')
                ->select([
                    DB::raw('COALESCE(SUM(CASE WHEN operasional = "pemasukan" THEN nominal ELSE 0 END), 0) as total_pemasukan'),
                    DB::raw('COALESCE(SUM(CASE WHEN operasional = "pengeluaran" THEN nominal ELSE 0 END), 0) as total_pengeluaran'),
                ])->first();

            // 3. Ambil Tambah Saldo
            $saldoStats = DB::table('tambah_saldo')
                ->where('perusahaan_id', '=', $tenantId, 'and')
                ->where('tanggal', '>=', $startOfDay, 'and')
                ->where('tanggal', '<=', $endOfDay, 'and')
                ->select([
                    DB::raw('COALESCE(SUM(nominal), 0) as total_tambah_saldo'),
                ])->first();

            // 5. Saldo Kemarin Fisik (dari JurnalKeuangan)
            // Use stored snapshot `sisa_saldo_kemarin` if present, otherwise compute from jurnal
            $perRow = DB::table('perusahaan')->where('id', $tenantId)->first();
            if ($perRow && isset($perRow->sisa_saldo_kemarin) && $perRow->sisa_saldo_kemarin != 0) {
                $saldoKemarin = (float)$perRow->sisa_saldo_kemarin;
            } else {
                $saldoKemarinObj = DB::table('jurnal_keuangan')
                    ->where('perusahaan_id', '=', $tenantId, 'and')
                    ->where('tanggal', '<', $startOfDay, 'and')
                    ->select([
                        DB::raw('COALESCE(SUM(CASE WHEN jenis_transaksi = "Pemasukan" AND mempengaruhi_kas = 1 THEN nominal ELSE 0 END), 0) - COALESCE(SUM(CASE WHEN jenis_transaksi = "Pengeluaran" AND mempengaruhi_kas = 1 THEN nominal ELSE 0 END), 0) as saldo_kemarin')
                    ])->first();
                $saldoKemarin = (float)($saldoKemarinObj->saldo_kemarin ?? 0);
            }

            // Kalkulasi Uang Masuk & Keluar (Logika Kasir Rekapan Manual)
            // Pemasukan = Saldo Kemarin + Ops + Tambah Saldo + DO (Transfer, Cair Luar, Belum Bayar, Potong Hutang) -> TUNAI TIDAK MASUK!
            $totalIncoming = $saldoKemarin
                + (float)$opStats->total_pemasukan
                + (float)$saldoStats->total_tambah_saldo
                + (float)$doStats->total_bayar_transfer
                + (float)$doStats->total_bayar_cair
                + (float)$doStats->total_bayar_belum
                + (float)$doStats->total_potong_hutang;

            // Pengeluaran = Sub Total DO (Kotor) + Pengeluaran Operasional
            $totalExpenditure = (float)$doStats->total_bruto + (float)$opStats->total_pengeluaran;

            // Sisa saldo untuk rekap adalah selisih pemasukan - pengeluaran di periode
            $currentSaldo = $totalIncoming - $totalExpenditure;

            // Styles for prominent display
            $saldoTextStyle = 'text-2xl font-black ' . ($currentSaldo >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400');
            $blueTextStyle = 'text-xl font-bold text-blue-600 dark:text-blue-400';

            $formatMoney = fn($val) => 'Rp ' . number_format($val, 0, ',', '.');
            $formatNumber = fn($val) => number_format((float)$val, 0, ',', '.');

            $stats = [];

            $stats[] = Stat::make('Saldo Kas Saat Ini', new \Illuminate\Support\HtmlString('<div class="' . $saldoTextStyle . '">' . $formatMoney($currentSaldo) . '</div>'))
                ->description($currentSaldo < 0 ? 'Peringatan: Saldo Kas Minus!' : "Total Saldo Perusahaan Saat Ini")
                ->icon('heroicon-m-wallet')
                ->color($currentSaldo >= 0 ? 'success' : 'danger')
                ->url(\App\Filament\Resources\JurnalKeuangans\JurnalKeuanganResource::getUrl('index'));

            $stats[] = Stat::make("Total Tonase DO ({$dateLabel})", $formatNumber($doStats->total_tonase) . ' Kg')
                ->description("Transaksi: {$doStats->count}")
                ->icon('heroicon-m-document-text')
                ->color('info')
                ->url(\App\Filament\Resources\TransaksiDos\TransaksiDoResource::getUrl('index'));

            $stats[] = Stat::make("Uang Masuk ({$dateLabel})", new \Illuminate\Support\HtmlString('<div class="' . $blueTextStyle . '">' . $formatMoney($totalIncoming) . '</div>'))
                ->description("Saldo Kemarin, Ops, Tambahan, & DO Non-Tunai")
                ->icon('heroicon-m-arrow-down-circle')
                ->color('success')
                ->url(\App\Filament\Resources\JurnalKeuangans\JurnalKeuanganResource::getUrl('index'));

            $stats[] = Stat::make("Pengeluaran ({$dateLabel})", new \Illuminate\Support\HtmlString('<div class="' . $blueTextStyle . '">' . $formatMoney($totalExpenditure) . '</div>'))
                ->description("Total Sub-Total DO & Pengeluaran Ops")
                ->icon('heroicon-m-arrow-up-circle')
                ->color('danger')
                ->url(\App\Filament\Resources\JurnalKeuangans\JurnalKeuanganResource::getUrl('index'));

            return $stats;
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Widget Error:', ['error' => $e->getMessage()]);
            return [Stat::make('Error', 'Gagal memuat statistik')];
        }
    }
}
