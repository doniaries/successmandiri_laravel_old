<?php

namespace App\Jobs;

use App\Models\TransaksiOperasional;
use App\Models\JurnalKeuangan;
use App\Models\Perusahaan;
use App\Actions\Finance\RecordFinanceTransactionAction;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProsesJurnalOperasional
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
    public function handle(RecordFinanceTransactionAction $financeAction): void
    {
        try {
            DB::beginTransaction();

            // 1. REVERSE balance and DELETE existing journals
            $existingJournals = JurnalKeuangan::where('sumber_transaksi', 'Operasional')
                ->where('referensi_id', $this->operasional->id)
                ->get();

            foreach ($existingJournals as $journal) {
                if ($journal->mempengaruhi_kas) {
                    $perusahaan = Perusahaan::lockForUpdate()->find($journal->perusahaan_id);
                    if ($perusahaan) {
                        if ($journal->jenis_transaksi === 'Pemasukan') {
                            $perusahaan->decrement('saldo', $journal->nominal);
                        } else {
                            $perusahaan->increment('saldo', $journal->nominal);
                        }
                    }
                }
                $journal->delete();
            }

            // Jika transaksi dihapus, berhenti setelah reversal
            if ($this->operasional->exists === false || $this->operasional->deleted_at !== null) {
                DB::commit();
                return;
            }

            // 2. Resolve target type slug
            $tipePihak = match ($this->operasional->pihak_type) {
                \App\Models\Penjual::class => 'penjual',
                \App\Models\Supir::class => 'supir',
                \App\Models\Pekerja::class => 'pekerja',
                \App\Models\User::class => 'user',
                default => 'user',
            };

            // 3. Buat laporan via Action
            $financeAction->execute([
                'perusahaan_id' => $this->operasional->perusahaan_id,
                'tanggal' => $this->operasional->tanggal,
                'jenis_transaksi' => ucfirst($this->operasional->operasional), 
                'kategori' => 'Operasional',
                'sub_kategori' => $this->operasional->kategori?->getLabel() ?? '-',
                'nominal' => $this->operasional->nominal,
                'sumber_transaksi' => 'Operasional',
                'referensi_id' => $this->operasional->id,
                'nomor_referensi' => sprintf('OP-%s', str_pad($this->operasional->id, 5, '0', STR_PAD_LEFT)),
                'pihak_terkait' => $this->operasional->nama,
                'tipe_pihak' => $tipePihak,
                'cara_pembayaran' => $this->operasional->cara_pembayaran ?? 'tunai',
                'keterangan' => $this->operasional->keterangan ?: '-',
                'mempengaruhi_kas' => true,
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Job ProsesJurnalOperasional Error:', ['error' => $e->getMessage()]);
            throw $e;
        }
    }
}
