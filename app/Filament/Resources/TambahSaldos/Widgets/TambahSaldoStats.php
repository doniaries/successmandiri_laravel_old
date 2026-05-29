<?php

namespace App\Filament\Resources\TambahSaldos\Widgets;

use App\Models\TambahSaldo as PengajuanDana;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TambahSaldoStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '10s'; // Update setiap 10 detik

    protected function getStats(): array
    {
        $tenant = \Filament\Facades\Filament::getTenant();
        $perusahaanId = $tenant->id;
        $currentSaldo = (float) $tenant->saldo;

        $todayNominal = PengajuanDana::where('perusahaan_id', $perusahaanId)
            ->whereBetween('tanggal', [today()->startOfDay(), today()->endOfDay()])
            ->sum('nominal');

        return [
            Stat::make('Saldo Perusahaan', money($currentSaldo, 'IDR'))
                ->description($currentSaldo < 0 ? 'Peringatan: Saldo Kas Minus!' : 'Total Saldo Saat Ini')
                ->descriptionIcon('heroicon-m-wallet')
                ->color($currentSaldo >= 0 ? 'success' : 'danger'),
            Stat::make('Tambah Saldo Hari Ini', money($todayNominal, 'IDR'))
                ->description('Total saldo masuk hari ini')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
        ];
    }
}

