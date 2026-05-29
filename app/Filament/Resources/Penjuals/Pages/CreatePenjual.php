<?php

namespace App\Filament\Resources\Penjuals\Pages;

use App\Filament\Resources\Penjuals\PenjualResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;

class CreatePenjual extends CreateRecord
{
    protected static string $resource = PenjualResource::class;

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
            ->title('Penjual berhasil ditambahkan')
            ->body('Data penjual baru telah berhasil disimpan');
    }
}
