<?php

namespace App\Filament\Resources\TransaksiOperasionals\Pages;

use App\Filament\Resources\TransaksiOperasionals\TransaksiOperasionalResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
 
class CreateTransaksiOperasional extends CreateRecord
{
    protected static string $resource = TransaksiOperasionalResource::class;

    protected function afterCreate(): void
    {
        $record = $this->record;
        
        $users = \App\Models\User::where(function ($query) use ($record) {
            $query->where(function ($q) use ($record) {
                $q->where('perusahaan_id', $record->perusahaan_id)
                    ->orWhereHas('perusahaans', function ($sq) use ($record) {
                        $sq->where('perusahaan_id', $record->perusahaan_id);
                    });
            })
            ->whereHas('roles', fn($q) => $q->whereIn('name', ['super_admin', 'pimpinan']));
        })
        ->orWhere(function ($query) {
            $query->whereIn('email', ['superadmin@gmail.com', 'yondra@gmail.com']);
        })
        ->get();
        
        $notif = \Filament\Notifications\Notification::make()
            ->title('Transaksi Operasional Baru')
            ->body("Transaksi sebesar Rp " . number_format($record->nominal, 0, ',', '.') . " untuk " . ($record->kategori?->getLabel() ?? $record->kategori?->value ?? '-'))
            ->success()
            ->data(['perusahaan_id' => $record->perusahaan_id])
            ->actions([
                \Filament\Actions\Action::make('lihat')
                    ->button()
                    ->url(TransaksiOperasionalResource::getUrl('index', ['tenant' => $record->perusahaan->slug])),
            ]);

        foreach ($users as $user) {
            $notif->sendToDatabase($user);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
