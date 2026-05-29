<?php

namespace App\Observers;

use App\Models\{Supir, User};
use App\Services\FcmService;
use Illuminate\Support\Facades\{Auth, DB};
use Filament\Notifications\Notification;
use Filament\Actions\Action;

class SupirObserver
{
    /**
     * Handle the Supir "created" event.
     */
    public function created(Supir $supir): void
    {
        $perusahaanId = $supir->perusahaan_id;
        if (!$perusahaanId) return;

        $supir->loadMissing('perusahaan');
        $companyName = $supir->perusahaan?->name ?? 'CV SUCCESS MANDIRI';
        $title = "{$companyName} · 🚛 Pendaftaran Supir";
        $body = "Supir baru: {$supir->nama} (" . ($supir->telepon ?? 'No Telp -') . ")";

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
            ->title('Pendaftaran Supir Baru')
            ->icon('heroicon-o-user-plus')
            ->body($body)
            ->success()
            ->data(['perusahaan_id' => $perusahaanId])
            ->actions([
                Action::make('lihat')
                    ->button()
                    ->url(\App\Filament\Resources\Supirs\SupirResource::getUrl('edit', ['record' => $supir, 'tenant' => $supir->perusahaan]))
            ])
            ->sendToDatabase($users);

        // 2. Kirim Push Notification Android (FCM)
        app(FcmService::class)->sendToEligibleUsers(
            perusahaanId: $perusahaanId,
            title: $title,
            body: $body,
            data: [
                'type' => 'supir',
                'id' => (string) $supir->id,
                'perusahaan_id' => (string) $perusahaanId,
            ],
            excludeUserId: Auth::id(),
        );
    }
}
