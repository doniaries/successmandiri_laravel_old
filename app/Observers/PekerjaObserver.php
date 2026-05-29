<?php

namespace App\Observers;

use App\Models\{Pekerja, User};
use App\Services\FcmService;
use Illuminate\Support\Facades\{Auth, DB};
use Filament\Notifications\Notification;
use Filament\Actions\Action;

class PekerjaObserver
{
    /**
     * Handle the Pekerja "created" event.
     */
    public function created(Pekerja $pekerja): void
    {
        $perusahaanId = $pekerja->perusahaan_id;
        if (!$perusahaanId) return;

        $pekerja->loadMissing('perusahaan');
        $companyName = $pekerja->perusahaan?->name ?? 'CV SUCCESS MANDIRI';
        $title = "{$companyName} · 👷 Pendaftaran Pekerja";
        $body = "Pekerja baru: {$pekerja->nama} (" . ($pekerja->posisi ?? 'Staff') . ")";

        // 1. Kirim notifikasi Filament (in-app bell) ke database
        $users = User::withoutGlobalScopes()
            ->active()
            ->where(function ($query) use ($perusahaanId) {
                $query->where('perusahaan_id', $perusahaanId)
                    ->orWhereHas('perusahaans', function ($q) use ($perusahaanId) {
                        $q->where('perusahaan.id', $perusahaanId);
                    })
                    ->orWhereIn('email', ['superadmin@gmail.com', 'yondra@gmail.com']);
            })
            ->get();

        Notification::make()
            ->title('Pendaftaran Pekerja Baru')
            ->icon('heroicon-o-user-plus')
            ->body($body)
            ->success()
            ->data(['perusahaan_id' => $perusahaanId])
            ->actions([
                Action::make('lihat')
                    ->button()
                    ->url(\App\Filament\Resources\Pekerjas\PekerjaResource::getUrl('edit', ['record' => $pekerja, 'tenant' => $pekerja->perusahaan]))
            ])
            ->sendToDatabase($users);

        // 2. Kirim Push Notification Android (FCM)
        app(FcmService::class)->sendToEligibleUsers(
            perusahaanId: $perusahaanId,
            title: $title,
            body: $body,
            data: [
                'type' => 'pekerja',
                'id' => (string) $pekerja->id,
                'perusahaan_id' => (string) $perusahaanId,
            ],
            excludeUserId: Auth::id(),
        );
    }
}
