<?php

namespace App\Jobs;

use App\Models\TransaksiOperasional;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Filament\Notifications\Notification;
use Filament\Actions\Action;

class SendOperasionalNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected TransaksiOperasional $operasional;

    /**
     * Create a new job instance.
     */
    public function __construct(TransaksiOperasional $operasional)
    {
        $this->operasional = $operasional;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // 1. Ambil semua user aktif untuk dikirimi notifikasi sesuai perusahaan transaksi atau superadmin
        $users = User::withoutGlobalScopes()
            ->active()
            ->where(function ($query) {
                $query->where('perusahaan_id', $this->operasional->perusahaan_id)
                    ->orWhereHas('perusahaans', function ($q) {
                        $q->where('perusahaan.id', $this->operasional->perusahaan_id);
                    })
                    ->orWhereIn('email', ['superadmin@gmail.com', 'yondra@gmail.com']);
            })
            ->get();

        if ($users->isEmpty()) {
            return;
        }

        // 2. Kirim notifikasi database Filament
        Notification::make()
            ->title('Transaksi Operasional Baru')
            ->icon('heroicon-o-banknotes')
            ->body(($this->operasional->operasional === 'pemasukan' ? 'Pemasukan' : 'Pengeluaran') . " sebesar " . money($this->operasional->nominal, 'IDR'))
            ->color($this->operasional->operasional === 'pemasukan' ? 'success' : 'danger')
            ->data(['perusahaan_id' => $this->operasional->perusahaan_id])
            ->actions([
                Action::make('lihat')
                    ->button()
                    ->url(\App\Filament\Resources\TransaksiOperasionals\TransaksiOperasionalResource::getUrl('edit', [
                        'record' => $this->operasional, 
                        'tenant' => $this->operasional->perusahaan
                    ]))
            ])
            ->sendToDatabase($users);
    }
}
