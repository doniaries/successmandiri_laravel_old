<?php

namespace App\Filament\Resources\Penjuals\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use App\Filament\Resources\Penjuals\PenjualResource;

class ViewPenjual extends ViewRecord
{
    protected static string $resource = PenjualResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->label('Edit Data'),
        ];
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true; // Tampilkan info penjual + tab relasi dalam satu halaman terpadu
    }
}
