<?php

namespace App\Filament\Pages;

// use App\Filament\Resources\TransaksiDoResource\Widgets\TransaksiDoStatWidget;
use App\Filament\Widgets\DashboardStatsWidget;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Illuminate\Support\HtmlString;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function filtersForm(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema
    {
        return $schema
            ->components([
                DatePicker::make('tanggal')
                    ->label('Pilih Tanggal untuk cek data')
                    ->default(now()->format('Y-m-d'))
                    ->native(false)
                    ->displayFormat('d F Y')
                    ->closeOnDateSelection()
                    ->placeholder('Pilih tanggal analisis data...')
                    ->columnSpan(1),

                \Filament\Forms\Components\Placeholder::make('waktu_sekarang')
                    ->hiddenLabel()
                    ->content(view('filament.forms.components.time-card'))
                    ->columnSpan(2),
            ])
            ->columns(3);
    }

    /**
     * Mendaftarkan widget yang akan ditampilkan di dashboard
     */
    public function getWidgets(): array
    {
        return [
            DashboardStatsWidget::class,
            \Filament\Widgets\AccountWidget::class,
        ];
    }

    /**
     * Mengatur jumlah kolom untuk layout widget
     */
    public function getColumns(): int | array
    {
        return [
            'default' => 1,
            'sm' => 2,
        ];
    }

    /**
     * Mengatur polling interval untuk auto-refresh dashboard
     */
    public function getPollingInterval(): ?string
    {
        return '15s';
    }
}
