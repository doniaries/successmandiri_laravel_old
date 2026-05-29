<?php

namespace App\Filament\Resources\TransaksiOperasionals\Widgets;

use App\Models\TransaksiOperasional;
use App\Filament\Resources\TransaksiOperasionals\TransaksiOperasionalResource;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

use Filament\Widgets\Concerns\InteractsWithPageTable;

class TransaksiOperasionalStatsWidget extends BaseWidget
{
    use InteractsWithPageTable;

    protected function getTablePage(): string
    {
        return \App\Filament\Resources\TransaksiOperasionals\Pages\ListTransaksiOperasionals::class;
    }

    protected ?string $pollingInterval = '15s';
    protected static bool $isLazy = true;

    protected function getStats(): array
    {
        $tenantId = \Filament\Facades\Filament::getTenant()?->id;

        // Ambil tanggal dari filter tabel aktif
        $filters = $this->tableFilters ?? [];
        $filterDate = $filters['tanggal']['tanggal'] ?? null;
        $tanggal = $filterDate ?: today()->format('Y-m-d');

        $startOfDay = \Carbon\Carbon::parse($tanggal)->startOfDay();
        $endOfDay = \Carbon\Carbon::parse($tanggal)->endOfDay();

        // Pemasukan Today
        $pemasukan = \Illuminate\Support\Facades\DB::table('transaksi_operasional')
            ->where('perusahaan_id', $tenantId)
            ->where('operasional', 'pemasukan')
            ->where('tanggal', '>=', $startOfDay)
            ->where('tanggal', '<=', $endOfDay)
            ->selectRaw('COUNT(*) as count, SUM(nominal) as total')
            ->first();

        // Pengeluaran Today
        $pengeluaran = \Illuminate\Support\Facades\DB::table('transaksi_operasional')
            ->where('perusahaan_id', $tenantId)
            ->where('operasional', 'pengeluaran')
            ->where('tanggal', '>=', $startOfDay)
            ->where('tanggal', '<=', $endOfDay)
            ->selectRaw('COUNT(*) as count, SUM(nominal) as total')
            ->first();

        $pemasukanTotal = $pemasukan->total ?? 0;
        $pemasukanCount = $pemasukan->count ?? 0;

        $pengeluaranTotal = $pengeluaran->total ?? 0;
        $pengeluaranCount = $pengeluaran->count ?? 0;

        $formatMoney = fn($val) => 'Rp ' . number_format($val, 0, ',', '.');
        $dateLabel = \Carbon\Carbon::parse($tanggal)->translatedFormat('d M Y');

        return [
            Stat::make("Pemasukan ({$dateLabel})", $formatMoney($pemasukanTotal))
                ->description($pemasukanCount . ' transaksi pemasukan')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->icon('heroicon-o-arrow-up-circle'),

            Stat::make("Pengeluaran ({$dateLabel})", $formatMoney($pengeluaranTotal))
                ->description($pengeluaranCount . ' transaksi pengeluaran')
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('danger')
                ->icon('heroicon-o-arrow-down-circle'),
        ];
    }
}
