<?php

namespace App\Filament\Resources\Penjuals\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Resources\Penjuals\PenjualResource;
use App\Filament\RelationManagers\Shared\RiwayatMutasiHutangRelationManager;

class EditPenjual extends EditRecord
{
    protected static string $resource = PenjualResource::class;

    public function getRelationManagers(): array
    {
        return [
            RiwayatMutasiHutangRelationManager::class,
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
