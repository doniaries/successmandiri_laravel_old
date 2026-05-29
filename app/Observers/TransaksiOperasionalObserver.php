<?php

namespace App\Observers;

use App\Models\{TransaksiOperasional, User};
use App\Services\DebtService;
use App\Enums\KategoriOperasional;
use Illuminate\Support\Facades\{DB};
use Filament\Notifications\Notification;
use Filament\Actions\Action;

class TransaksiOperasionalObserver
{
    public function __construct() {}

    public function created(TransaksiOperasional $operasional): void
    {
        try {
            DB::beginTransaction();
            $this->processHutang($operasional);
            DB::commit();

            // Jalankan pencatatan jurnal dan notifikasi setelah transaksi database berhasil di-commit (Non-blocking)
            \App\Jobs\ProsesJurnalOperasional::dispatch($operasional);
            \App\Jobs\SendOperasionalNotification::dispatch($operasional);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function updated(TransaksiOperasional $operasional): void
    {
        try {
            DB::beginTransaction();
            if ($operasional->isDirty(['nominal', 'kategori'])) {
                // Gunakan data original untuk rollback
                $originalOperasional = clone $operasional;
                $originalOperasional->nominal = $operasional->getOriginal('nominal');
                
                $originalKategori = $operasional->getOriginal('kategori');
                $originalOperasional->kategori = $originalKategori instanceof KategoriOperasional 
                    ? $originalKategori 
                    : KategoriOperasional::tryFrom($originalKategori ?? '');

                $this->rollbackHutang($originalOperasional);
                $this->processHutang($operasional);
            }
            DB::commit();

            // Update jurnal keuangan setelah transaksi database berhasil di-commit (Non-blocking)
            \App\Jobs\ProsesJurnalOperasional::dispatch($operasional);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function deleted(TransaksiOperasional $operasional): void
    {
        try {
            DB::beginTransaction();
            $this->rollbackHutang($operasional);
            DB::commit();

            // Reversal jurnal keuangan setelah transaksi database berhasil di-commit (Non-blocking)
            \App\Jobs\ProsesJurnalOperasional::dispatch($operasional);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }



    private function processHutang(TransaksiOperasional $operasional): void
    {
        if ($operasional->kategori === KategoriOperasional::PINJAMAN && $operasional->pihak) {
            DebtService::increaseDebt(
                $operasional->pihak,
                $operasional->nominal,
                $operasional,
                "Tambah hutang via operasional: " . ($operasional->keterangan ?: '-')
            );
        } elseif ($operasional->kategori === KategoriOperasional::BAYAR_HUTANG && $operasional->pihak) {
            $tipePihak = match (get_class($operasional->pihak)) {
                \App\Models\Penjual::class => 'penjual',
                \App\Models\Supir::class => 'supir',
                \App\Models\Pekerja::class => 'pekerja',
                default => 'user',
            };

            \App\Models\PembayaranHutang::create([
                'tanggal' => $operasional->tanggal,
                'nominal' => $operasional->nominal,
                'tipe_nama' => $tipePihak,
                'penjual_id' => $tipePihak === 'penjual' ? $operasional->pihak->id : null,
                'supir_id' => $tipePihak === 'supir' ? $operasional->pihak->id : null,
                'pekerja_id' => $tipePihak === 'pekerja' ? $operasional->pihak->id : null,
                'keterangan' => "Penyelesaian hutang via operasional: " . ($operasional->keterangan ?: '-'),
                'perusahaan_id' => $operasional->perusahaan_id,
                'referensi_type' => get_class($operasional),
                'referensi_id' => $operasional->id,
            ]);

            DebtService::recordPayment(
                $operasional->pihak,
                $operasional->nominal,
                $operasional,
                "Bayar hutang via operasional: " . ($operasional->keterangan ?: '-')
            );
        }
    }

    private function rollbackHutang(TransaksiOperasional $operasional): void
    {
        $kategori = $operasional->kategori instanceof KategoriOperasional 
            ? $operasional->kategori 
            : KategoriOperasional::tryFrom($operasional->kategori ?? '');

        if ($kategori === KategoriOperasional::PINJAMAN && $operasional->pihak) {
            // Revert penambahan hutang pada data master dengan mengurangi/mendecement hutang
            $operasional->pihak->decrement('hutang', (float) $operasional->nominal, []);

            // Hapus mutasi hutang yang terkait transaksi ini
            \App\Models\MutasiHutang::query()
                ->where('referensi_id', $operasional->id)
                ->where('referensi_type', get_class($operasional))
                ->delete();
        } elseif ($kategori === KategoriOperasional::BAYAR_HUTANG && $operasional->pihak) {
            \App\Models\PembayaranHutang::query()
                ->where('referensi_id', $operasional->id)
                ->where('referensi_type', get_class($operasional))
                ->delete();

            \App\Models\MutasiHutang::query()
                ->where('referensi_id', $operasional->id)
                ->where('referensi_type', get_class($operasional))
                ->delete();
        }
    }
}
