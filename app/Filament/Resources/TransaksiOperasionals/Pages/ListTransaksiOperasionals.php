<?php

namespace App\Filament\Resources\TransaksiOperasionals\Pages;

use App\Filament\Resources\TransaksiOperasionals\TransaksiOperasionalResource;
use App\Filament\Resources\TransaksiOperasionals\Widgets\TransaksiOperasionalStatsWidget;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

use Filament\Pages\Concerns\ExposesTableToWidgets;

class ListTransaksiOperasionals extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = TransaksiOperasionalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua'),
            'pemasukan' => Tab::make('Pemasukan')
                ->icon('heroicon-m-arrow-trending-up')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('operasional', 'pemasukan')),
            'pengeluaran' => Tab::make('Pengeluaran')
                ->icon('heroicon-m-arrow-trending-down')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('operasional', 'pengeluaran')),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            TransaksiOperasionalStatsWidget::class,
        ];
    }
}
