<?php

namespace App\Observers;

use App\Models\{TambahSaldo, JurnalKeuangan, Perusahaan, User};
use App\Services\FcmService;
use Illuminate\Support\Facades\{DB, Log, Auth};
use Filament\Notifications\Notification;
use Filament\Actions\Action;

class TambahSaldoObserver
{
    /**
     * Handle the TambahSaldo "created" event.
     */
    public function created(TambahSaldo $tambahSaldo): void
    {
        $this->prosesSaldoDanJurnal($tambahSaldo);

        // Kirim notifikasi ke semua user di perusahaan yang sama beserta superadmin/yondra
        $users = User::withoutGlobalScopes()
            ->active()
            ->where(function ($query) use ($tambahSaldo) {
                $query->where('perusahaan_id', $tambahSaldo->perusahaan_id)
                    ->orWhereHas('perusahaans', function ($q) use ($tambahSaldo) {
                        $q->where('perusahaan.id', $tambahSaldo->perusahaan_id);
                    })
                    ->orWhereIn('email', ['superadmin@gmail.com', 'yondra@gmail.com']);
            })
            ->get();

        Notification::make()
            ->title('Saldo Bertambah!')
            ->icon('heroicon-o-plus-circle')
            ->body("Penambahan saldo sebesar " . money($tambahSaldo->nominal, 'IDR') . " oleh " . ($tambahSaldo->user?->name ?? 'Admin'))
            ->success()
            ->data(['perusahaan_id' => $tambahSaldo->perusahaan_id])
            ->actions([
                Action::make('lihat')
                    ->button()
                    ->url(\App\Filament\Resources\TambahSaldos\TambahSaldoResource::getUrl('index', ['tenant' => $tambahSaldo->perusahaan]))
            ])
            ->sendToDatabase($users);

        // Kirim Push Notification Android (FCM)
        $nominal = 'Rp ' . number_format($tambahSaldo->nominal, 0, ',', '.');
        $namaUser = $tambahSaldo->user?->name ?? 'Admin';
        $tambahSaldo->loadMissing('perusahaan');
        $companyName = $tambahSaldo->perusahaan?->name ?? 'Perusahaan';
        $title = "{$companyName} · 💰 Tambah Saldo";

        app(FcmService::class)->sendToEligibleUsers(
            perusahaanId: $tambahSaldo->perusahaan_id,
            title: $title,
            body: "{$namaUser} menambahkan saldo {$nominal}",
            data: [
                'type'         => 'tambah_saldo',
                'id'           => (string) $tambahSaldo->id,
                'perusahaan_id'=> (string) $tambahSaldo->perusahaan_id,
            ],
            excludeUserId: Auth::id(),
        );
    }

    /**
     * Handle the TambahSaldo "updated" event.
     */
    public function updated(TambahSaldo $tambahSaldo): void
    {
        if ($tambahSaldo->isDirty('nominal')) {
            DB::transaction(function () use ($tambahSaldo) {
                $perusahaan = Perusahaan::lockForUpdate()->find($tambahSaldo->perusahaan_id);
                if (!$perusahaan) return;

                $selisih = $tambahSaldo->nominal - $tambahSaldo->getOriginal('nominal');
                
                // Update Saldo Perusahaan
                $perusahaan->increment('saldo', $selisih);

                // Update Jurnal Terkait
                $jurnal = JurnalKeuangan::where('referensi_id', '=', $tambahSaldo->id, 'and')
                    ->where('sumber_transaksi', '=', 'Tambah Saldo', 'and')
                    ->first();

                if ($jurnal) {
                    $jurnal->update([
                        'nominal' => $tambahSaldo->nominal,
                        'saldo_akhir' => $jurnal->saldo_awal + $tambahSaldo->nominal,
                        'keterangan' => 'Update Tambah saldo: ' . ($tambahSaldo->keterangan ?? '-'),
                    ]);
                }
                
                Log::info("TambahSaldoObserver: Saldo diperbarui karena perubahan nominal (ID: {$tambahSaldo->id}, Selisih: {$selisih})");
            });
        }
    }

    /**
     * Handle the TambahSaldo "deleted" event.
     */
    public function deleted(TambahSaldo $tambahSaldo): void
    {
        DB::transaction(function () use ($tambahSaldo) {
            $perusahaan = Perusahaan::lockForUpdate()->find($tambahSaldo->perusahaan_id);
            if ($perusahaan) {
                $perusahaan->decrement('saldo', $tambahSaldo->nominal);

                // Hapus jurnal terkait
                JurnalKeuangan::where('referensi_id', '=', $tambahSaldo->id, 'and')
                    ->where('sumber_transaksi', '=', 'Tambah Saldo', 'and')
                    ->delete();

                Log::info("TambahSaldoObserver: Saldo dikurangi karena data dihapus (ID: {$tambahSaldo->id})");
            }
        });
    }



    /**
     * Proses update saldo perusahaan dan pencatatan jurnal keuangan.
     */
    protected function prosesSaldoDanJurnal(TambahSaldo $tambahSaldo): void
    {
        DB::transaction(function () use ($tambahSaldo) {
            $perusahaan = Perusahaan::lockForUpdate()->find($tambahSaldo->perusahaan_id);
            if (!$perusahaan) {
                Log::error("TambahSaldoObserver: Perusahaan ID {$tambahSaldo->perusahaan_id} tidak ditemukan.");
                return;
            }

            $saldoAwal = $perusahaan->saldo;
            $perusahaan->increment('saldo', $tambahSaldo->nominal);
            $saldoAkhir = $perusahaan->saldo;

            // Catat di Jurnal Keuangan
            JurnalKeuangan::create([
                'perusahaan_id' => $tambahSaldo->perusahaan_id,
                'tanggal' => $tambahSaldo->tanggal ?? now(),
                'jenis_transaksi' => 'Pemasukan',
                'kategori' => JurnalKeuangan::KATEGORI_TRANSAKSI['SALDO'],
                'sub_kategori' => JurnalKeuangan::SUB_KATEGORI_SALDO['TAMBAH'],
                'nominal' => $tambahSaldo->nominal,
                'saldo_awal' => $saldoAwal,
                'saldo_akhir' => $saldoAkhir,
                'sumber_transaksi' => 'Tambah Saldo',
                'referensi_id' => $tambahSaldo->id,
                'nomor_referensi' => 'TS-' . $tambahSaldo->id,
                'pihak_terkait' => $tambahSaldo->user?->name ?? 'Admin',
                'cara_pembayaran' => 'transfer',
                'keterangan' => 'Tambah saldo: ' . ($tambahSaldo->keterangan ?? '-'),
                'mempengaruhi_kas' => true,
            ]);

            Log::info("TambahSaldoObserver: Saldo perusahaan {$perusahaan->name} berhasil diperbarui (ID: {$tambahSaldo->id})");
        });
    }
}
