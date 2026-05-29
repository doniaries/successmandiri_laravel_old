<?php

namespace App\Filament\Resources\Lansirs\Pages;

use App\Filament\Resources\Lansirs\LansirResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLansir extends CreateRecord
{
    protected static string $resource = LansirResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
