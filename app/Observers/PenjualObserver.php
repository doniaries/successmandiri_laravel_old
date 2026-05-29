<?php

namespace App\Observers;

use App\Models\{Penjual, User};
use App\Services\FcmService;
use Illuminate\Support\Facades\{Auth, DB};
use Filament\Notifications\Notification;
use Filament\Actions\Action;

class PenjualObserver
{
    /**
     * Handle the Penjual "created" event.
     */
    public function created(Penjual $penjual): void
    {
        $perusahaanId = $penjual->perusahaan_id;
        if (!$perusahaanId) return;

        $penjual->loadMissing('perusahaan');
        $companyName = $penjual->perusahaan?->name ?? 'CV SUCCESS MANDIRI';
        $title = "{$companyName} · 🏪 Pendaftaran Penjual";
        $body = "Penjual baru: {$penjual->nama} (" . ($penjual->telepon ?? 'No Telp -') . ")";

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
            ->title('Pendaftaran Penjual Baru')
            ->icon('heroicon-o-user-plus')
            ->body($body)
            ->success()
            ->data(['perusahaan_id' => $perusahaanId])
            ->actions([
                Action::make('lihat')
                    ->button()
                    ->url(\App\Filament\Resources\Penjuals\PenjualResource::getUrl('edit', ['record' => $penjual, 'tenant' => $penjual->perusahaan]))
            ])
            ->sendToDatabase($users);

        // 2. Kirim Push Notification Android (FCM)
        app(FcmService::class)->sendToEligibleUsers(
            perusahaanId: $perusahaanId,
            title: $title,
            body: $body,
            data: [
                'type' => 'penjual',
                'id' => (string) $penjual->id,
                'perusahaan_id' => (string) $perusahaanId,
            ],
            excludeUserId: Auth::id(),
        );
    }
}
