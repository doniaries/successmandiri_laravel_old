<?php

namespace App\Filament\Resources\TransaksiDos\Pages;

use App\Filament\Resources\TransaksiDos\TransaksiDoResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Filament\Facades\Filament;

use Filament\Pages\Concerns\ExposesTableToWidgets;

class ListTransaksiDos extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = TransaksiDoResource::class;
    public ?string $activeTab = 'hari_ini';

    public function render(): \Illuminate\Contracts\View\View
    {
        return parent::render();
    }

    public function mount(): void
    {
        parent::mount();

        // Inject CSS untuk menyembunyikan baris "Halaman ini" di footer tabel
        \Filament\Support\Facades\FilamentView::registerRenderHook(
            'panels::content.start',
            fn(): string => '<style>.fi-ta-summary-row:first-child { display: none !important; }</style>',
        );
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Resources\TransaksiDos\Widgets\TransaksiDoStatWidget::class,
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            //
        ];
    }

}
