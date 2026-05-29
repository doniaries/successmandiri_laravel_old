<?php

namespace App\Filament\Resources\Pekerjas\Pages;

use App\Filament\Resources\Pekerjas\PekerjaResource;
use Filament\Resources\Pages\ViewRecord;

class ViewPekerja extends ViewRecord
{
    protected static string $resource = PekerjaResource::class;

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }
}
