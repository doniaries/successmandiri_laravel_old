<?php

namespace App\Filament\Resources\JurnalKeuangans\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Carbon\Carbon;
use App\Models\JurnalKeuangan;
use Illuminate\Support\Facades\{DB, Log, Cache};
use Livewire\Attributes\On;
use Filament\Widgets\Concerns\InteractsWithPageTable;

class JurnalKeuanganDoStatsWidget extends BaseWidget
{
    use InteractsWithPageTable;

    // Widget configuration
    protected static ?int $sort = 1;
    protected ?string $pollingInterval = '60s';
    protected int | string | array $columnSpan = 'full';

    protected function getTablePage(): string
    {
        return \App\Filament\Resources\JurnalKeuangans\Pages\ListJurnalKeuangans::class;
    }

    public function mount(): void
    {
        $this->startDate = today();
        $this->endDate = today();
    }

    #[On(['refresh-widgets', 'saldo-updated', 'transaksi-created', 'transaksi-deleted'])]
    public function refresh(): void
    {
        // No cache to forget
    }

    public function getHeading(): ?string
    {
        return 'Ringkasan Laporan Keuangan';
    }

    protected function getStats(): array
    {
        try {
            $tenant = \Filament\Facades\Filament::getTenant();
            if (!$tenant) return [];
            $tenantId = $tenant->id;

            // Ambil tanggal dari filter tabel aktif
            $filter = $this->tableFilters['tanggal'] ?? [];
            $filterDate = $filter['tanggal'] ?? null;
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
                ->color($currentSaldo >= 0 ? 'success' : 'danger');

            $stats[] = Stat::make("Total Tonase DO ({$dateLabel})", $formatNumber($doStats->total_tonase) . ' Kg')
                ->description("Transaksi: {$doStats->count}")
                ->icon('heroicon-m-document-text')
                ->color('info');

            $stats[] = Stat::make("Uang Masuk ({$dateLabel})", new \Illuminate\Support\HtmlString('<div class="' . $blueTextStyle . '">' . $formatMoney($totalIncoming) . '</div>'))
                ->description("Saldo Kemarin, Ops, Tambahan, & DO Non-Tunai")
                ->icon('heroicon-m-arrow-down-circle')
                ->color('success');

            $stats[] = Stat::make("Pengeluaran ({$dateLabel})", new \Illuminate\Support\HtmlString('<div class="' . $blueTextStyle . '">' . $formatMoney($totalExpenditure) . '</div>'))
                ->description("Total Sub-Total DO & Pengeluaran Ops")
                ->icon('heroicon-m-arrow-up-circle')
                ->color('danger');

            return $stats;
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Widget Error:', ['error' => $e->getMessage()]);
            return [Stat::make('Error', 'Gagal memuat statistik')];
        }
    }

    private function getFilteredStats(): array
    {
        $query = $this->getPageTableQuery()->clone();
        $query->reorder(); // Hapus sorting bawaan tabel agar query aggregate tidak error pada SQL Strict Mode

        $stats = $query->select([
            DB::raw('COUNT(*) as total_transaksi'),
            DB::raw('COALESCE(SUM(CASE WHEN jenis_transaksi = "Pemasukan" AND mempengaruhi_kas = 1 THEN nominal ELSE 0 END), 0) as total_masuk'),
            DB::raw('COALESCE(SUM(CASE WHEN jenis_transaksi = "Pengeluaran" AND mempengaruhi_kas = 1 THEN nominal ELSE 0 END), 0) as total_keluar'),
            // Use DO bruto (Pembelian Buah) records for DO total to avoid double-counting payment entries
            DB::raw('COALESCE(SUM(CASE WHEN sumber_transaksi = "DO" AND kategori = "DO" AND sub_kategori = "Pembelian Buah" THEN nominal ELSE 0 END), 0) as total_do'),
            DB::raw('COALESCE(SUM(CASE WHEN sumber_transaksi = "Operasional" AND jenis_transaksi = "Pengeluaran" AND mempengaruhi_kas = 1 THEN nominal ELSE 0 END), 0) as total_op'),
            DB::raw('COUNT(DISTINCT CASE WHEN sumber_transaksi = "DO" THEN referensi_id END) as count_do'),
        ])->first();

        return [
            'total_transaksi' => (int) $stats->total_transaksi,
            'total_pemasukan' => (float) $stats->total_masuk,
            'total_pengeluaran' => (float) $stats->total_keluar,
            'total_pengeluaran_do' => (float) $stats->total_do,
            'total_pengeluaran_op' => (float) $stats->total_op,
            'count_do_unique' => (int) $stats->count_do,
        ];
    }


    // Determine saldo color based on value
    private function getSaldoColor($saldo): string
    {
        return match (true) {
            $saldo > 1000000000 => 'success',
            $saldo > 100000000 => 'info',
            $saldo > 0 => 'warning',
            default => 'danger'
        };
    }

    // Create DO transaction stat
    private function createDOStat($data): Stat
    {
        return Stat::make('Transaksi DO', function () use ($data) {
            return sprintf(
                "Masuk: Rp %s | Keluar: Rp %s",
                number_format($data['do_in'], 0, ',', '.'),
                number_format($data['do_out'], 0, ',', '.')
            );
        })
            ->description(sprintf(
                "Upah: Rp %s\nBiaya: Rp %s\nHutang: Rp %s",
                number_format($data['upah_bongkar'], 0, ',', '.'),
                number_format($data['biaya_lain'], 0, ',', '.'),
                number_format($data['bayar_hutang'], 0, ',', '.')
            ))
            ->descriptionIcon('heroicon-m-document-text')
            ->color('primary');
    }

    // Create operational transaction stat
    private function createOperasionalStat($data): Stat
    {
        return Stat::make('Transaksi Operasional', function () use ($data) {
            return sprintf(
                "Masuk: Rp %s | Keluar: Rp %s",
                number_format($data['op_in'], 0, ',', '.'),
                number_format($data['op_out'], 0, ',', '.')
            );
        })
            ->description(sprintf(
                "tunai: Rp %s\ntransfer: Rp %s",
                number_format($data['tunai'], 0, ',', '.'),
                number_format($data['transfer'], 0, ',', '.')
            ))
            ->descriptionIcon('heroicon-m-banknotes')
            ->color($data['op_in'] > $data['op_out'] ? 'success' : 'danger');
    }

    // Create mutation summary stat
    private function createMutasiStat(array $data): Stat
    {
        $selisih = $data['total_in'] - $data['total_out'];

        return Stat::make('Total Mutasi', sprintf("Rp %s", number_format(abs($selisih), 0, ',', '.')))
            ->description(sprintf(
                "Total Masuk: Rp %s\nTotal Keluar: Rp %s",
                number_format($data['total_in'], 0, ',', '.'),
                number_format($data['total_out'], 0, ',', '.')
            ))
            ->descriptionIcon($selisih >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
            ->color($selisih >= 0 ? 'success' : 'danger');
    }




    private function getTransactionDescription(array $data): string
    {
        return sprintf(
            "Total Transaksi: %d\nFilter: %s",
            $data['total_transaksi'],
            ucfirst($this->activeTab)
        );
    }

    private function getPaymentDescription(array $data): string
    {
        return sprintf(
            "tunai: Rp %s\ntransfer: Rp %s\nCair Luar: Rp %s",
            number_format($data['total_tunai'], 0, ',', '.'),
            number_format($data['total_transfer'], 0, ',', '.'),
            number_format($data['total_cair_luar'], 0, ',', '.')
        );
    }
    private function getFilterDescription(): string
    {
        return sprintf(
            "Filter: %s s/d %s",
            $this->startDate->format('d/m/Y'),
            $this->endDate->format('d/m/Y')
        );
    }

    // Listen for date filter updates
    #[On('filterDate')]
    public function updateDateFilter($startDate, $endDate): void
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }
}
