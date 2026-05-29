<?php

namespace App\Filament\Resources\Supirs\Pages;

use App\Filament\Resources\Supirs\SupirResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;

class CreateSupir extends CreateRecord
{
    protected static string $resource = SupirResource::class;
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    // Notifikasi sukses
    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->duration(3000) // Set durasi 3 detik
            ->title('Supir berhasil ditambahkan')
            ->body('Data supir baru telah berhasil disimpan');
    }
}
