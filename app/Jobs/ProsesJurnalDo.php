<?php

namespace App\Jobs;

use App\Models\TransaksiDo;
use App\Models\JurnalKeuangan;
use App\Models\Perusahaan;
use App\Actions\Finance\RecordFinanceTransactionAction;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProsesJurnalDo
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected TransaksiDo $transaksiDo;

    /**
     * Create a new job instance.
     */
    public function __construct(TransaksiDo $transaksiDo)
    {
        $this->transaksiDo = $transaksiDo;
    }

    /**
     * Execute the job.
     */
    public function handle(RecordFinanceTransactionAction $financeAction): void
    {
        try {
            DB::beginTransaction();

            // 1. REVERSE balance and DELETE existing journals
            $existingJournals = JurnalKeuangan::where('sumber_transaksi', '=', 'DO', 'and')
                ->where('referensi_id', '=', $this->transaksiDo->id, 'and')
                ->get();

            foreach ($existingJournals as $journal) {
                if ($journal->mempengaruhi_kas) {
                    $perusahaan = Perusahaan::lockForUpdate()->find($journal->perusahaan_id);
                    if ($perusahaan) {
                        // Jika pengeluaran dihapus, saldo bertambah kembali
                        // Jika pemasukan dihapus, saldo berkurang kembali
                        if ($journal->jenis_transaksi === 'Pengeluaran') {
                            $perusahaan->increment('saldo', $journal->nominal);
                        } else {
                            $perusahaan->decrement('saldo', $journal->nominal);
                        }
                    }
                }
                $journal->delete();
            }

            // Jika transaksi dihapus (deleted), kita berhenti di sini setelah reversal
            if ($this->transaksiDo->exists === false || $this->transaksiDo->deleted_at !== null) {
                DB::commit();
                return;
            }

            $perusahaan = Perusahaan::query()->find($this->transaksiDo->perusahaan_id);
            if (!$perusahaan) {
                throw new \Exception("Perusahaan tidak ditemukan.");
            }

            // 1. Jurnal Utama: Nilai Pembelian Buah (BRUTO)
            // Hanya untuk record laporan, TIDAK mempengaruhi saldo kas langsung
            // karena rincian pembayarannya (tunai/transfer/hutang) dicatat terpisah di bawah.
            $subtotalBruto = (float)$this->transaksiDo->sub_total;
            $upahBongkar = (float)$this->transaksiDo->upah_bongkar;
            $biayaLain = (float)$this->transaksiDo->biaya_lain;
            $pembayaranHutang = (float)$this->transaksiDo->pembayaran_hutang;
            $caraBayar = $this->transaksiDo->cara_bayar;
            $sisaBayar = (float)$this->transaksiDo->sisa_bayar;

            if ($subtotalBruto > 0) {
                JurnalKeuangan::create([
                    'perusahaan_id' => $this->transaksiDo->perusahaan_id,
                    'tanggal' => $this->transaksiDo->tanggal,
                    'jenis_transaksi' => 'Pengeluaran',
                    'kategori' => 'DO',
                    'sub_kategori' => 'Pembelian Buah',
                    'nominal' => $subtotalBruto,
                    'mempengaruhi_kas' => false, // Record saja
                    'cara_pembayaran' => $caraBayar,
                    'nomor_referensi' => $this->transaksiDo->nomor,
                    'sumber_transaksi' => 'DO',
                    'referensi_id' => $this->transaksiDo->id,
                    'pihak_terkait' => $this->transaksiDo->penjual?->nama ?? '-',
                    'tipe_pihak' => 'penjual',
                    'keterangan' => "Total Pembelian DO #{$this->transaksiDo->nomor} (Bruto)",
                ]);
            }

            // 2. Jurnal Pembayaran Tunai / Transfer
            $cashToSeller = 0;
            $transferToSeller = 0;

            $caraBayarNormal = str_replace('_', ' ', strtolower(trim((string) $caraBayar)));
            if ($caraBayarNormal === 'cair diluar') {
                $caraBayarNormal = 'cair di luar';
            }

            if ($caraBayarNormal === 'tunai') {
                $cashToSeller = $sisaBayar;
            } elseif (in_array($caraBayarNormal, ['transfer', 'cair di luar', 'belum dibayar'], true)) {
                $transferToSeller = $sisaBayar;
            }

            // A. Handle BAGIAN TUNAI (Langsung memotong saldo laci)
            if ($cashToSeller > 0 || $pembayaranHutang > 0) {
                // KASIR LOGIC: Pengeluaran tunai dicatat lebih besar (mencakup potongan hutang), 
                // lalu potongan hutang dicatat sebagai pemasukan.
                $pengeluaranTunaiKotor = $cashToSeller + $pembayaranHutang;
                
                JurnalKeuangan::create([
                    'perusahaan_id' => $this->transaksiDo->perusahaan_id,
                    'tanggal' => $this->transaksiDo->tanggal,
                    'jenis_transaksi' => 'Pengeluaran',
                    'kategori' => 'DO',
                    'sub_kategori' => 'Bayar Tunai ke Penjual',
                    'nominal' => $pengeluaranTunaiKotor,
                    'mempengaruhi_kas' => true,
                    'cara_pembayaran' => 'tunai',
                    'nomor_referensi' => $this->transaksiDo->nomor,
                    'sumber_transaksi' => 'DO',
                    'referensi_id' => $this->transaksiDo->id,
                    'pihak_terkait' => $this->transaksiDo->penjual?->nama ?? '-',
                    'tipe_pihak' => 'penjual',
                    'keterangan' => "Pembayaran Tunai DO #{$this->transaksiDo->nomor} (Termasuk Potongan)",
                ]);
                $perusahaan->decrement('saldo', $pengeluaranTunaiKotor, []);
            }

            // B. Handle BAGIAN TRANSFER (Inflow Pimpinan -> Outflow Petani)
            if ($transferToSeller > 0) {
                $labelPembayaran = ucwords($caraBayarNormal);
                $subKategoriInflow = 'Tambah Saldo';
                if ($caraBayarNormal === 'transfer') {
                    $subKategoriInflow = 'Dana Transfer Bank (DO)';
                } elseif ($caraBayarNormal === 'cair di luar') {
                    $subKategoriInflow = 'Penyelesaian DO (Cair di Luar)';
                } elseif ($caraBayarNormal === 'belum dibayar') {
                    $subKategoriInflow = 'Penangguhan Bayar DO (Hutang)';
                }

                // 1. Inflow dari Pimpinan (Virtual/Temporary)
                JurnalKeuangan::create([
                    'perusahaan_id' => $this->transaksiDo->perusahaan_id,
                    'tanggal' => $this->transaksiDo->tanggal,
                    'jenis_transaksi' => 'Pemasukan',
                    'kategori' => 'Saldo',
                    'sub_kategori' => $subKategoriInflow,
                    'nominal' => $transferToSeller,
                    'mempengaruhi_kas' => true,
                    'cara_pembayaran' => $caraBayarNormal,
                    'nomor_referensi' => $this->transaksiDo->nomor,
                    'sumber_transaksi' => 'DO',
                    'referensi_id' => $this->transaksiDo->id,
                    'pihak_terkait' => 'Pimpinan/Kantor',
                    'keterangan' => "Pendanaan {$labelPembayaran} Pimpinan untuk DO #{$this->transaksiDo->nomor}",
                ]);
                $perusahaan->increment('saldo', $transferToSeller, []);

                // 2. Outflow ke Petani via Transfer/Lainnya
                JurnalKeuangan::create([
                    'perusahaan_id' => $this->transaksiDo->perusahaan_id,
                    'tanggal' => $this->transaksiDo->tanggal,
                    'jenis_transaksi' => 'Pengeluaran',
                    'kategori' => 'DO',
                    'sub_kategori' => "Bayar {$labelPembayaran} ke Penjual",
                    'nominal' => $transferToSeller,
                    'mempengaruhi_kas' => true,
                    'cara_pembayaran' => $caraBayarNormal,
                    'nomor_referensi' => $this->transaksiDo->nomor,
                    'sumber_transaksi' => 'DO',
                    'referensi_id' => $this->transaksiDo->id,
                    'pihak_terkait' => $this->transaksiDo->penjual?->nama ?? '-',
                    'tipe_pihak' => 'penjual',
                    'keterangan' => "Pembayaran {$labelPembayaran} DO #{$this->transaksiDo->nomor}",
                ]);
                $perusahaan->decrement('saldo', $transferToSeller, []);
            }

            // 3. Jurnal Potongan Hutang (Record saja, TIDAK menambah saldo kas laci secara fisik)
            if ($pembayaranHutang > 0) {
                JurnalKeuangan::create([
                    'perusahaan_id' => $this->transaksiDo->perusahaan_id,
                    'tanggal' => $this->transaksiDo->tanggal,
                    'jenis_transaksi' => 'Pemasukan',
                    'kategori' => 'DO',
                    'sub_kategori' => 'Potongan Hutang',
                    'nominal' => $pembayaranHutang,
                    'mempengaruhi_kas' => true, // Diubah menjadi true agar tampil di kasir dan menambah saldo
                    'cara_pembayaran' => 'tunai',
                    'nomor_referensi' => $this->transaksiDo->nomor,
                    'sumber_transaksi' => 'DO',
                    'referensi_id' => $this->transaksiDo->id,
                    'pihak_terkait' => $this->transaksiDo->penjual?->nama ?? '-',
                    'tipe_pihak' => 'penjual',
                    'keterangan' => "Pemasukan dari Potongan Hutang DO #{$this->transaksiDo->nomor}",
                ]);
                
                // Tambahkan ke saldo perusahaan (diimbangi oleh pengeluaran kotor di atas)
                $perusahaan->increment('saldo', $pembayaranHutang, []);
            }

            // 4. Jurnal Biaya Operasional (Pengeluaran): Memotong saldo kas laci
            if ($upahBongkar > 0) {
                JurnalKeuangan::create([
                    'perusahaan_id' => $this->transaksiDo->perusahaan_id,
                    'tanggal' => $this->transaksiDo->tanggal,
                    'jenis_transaksi' => 'Pengeluaran',
                    'kategori' => 'DO',
                    'sub_kategori' => 'Upah Bongkar',
                    'nominal' => $upahBongkar,
                    'mempengaruhi_kas' => true,
                    'cara_pembayaran' => 'tunai',
                    'nomor_referensi' => $this->transaksiDo->nomor,
                    'sumber_transaksi' => 'DO',
                    'referensi_id' => $this->transaksiDo->id,
                    'pihak_terkait' => $this->transaksiDo->penjual?->nama ?? '-',
                    'tipe_pihak' => 'penjual',
                    'keterangan' => "Biaya Bongkar DO #{$this->transaksiDo->nomor}",
                ]);
                $perusahaan->decrement('saldo', $upahBongkar, []);
            }

            if ($biayaLain > 0) {
                JurnalKeuangan::create([
                    'perusahaan_id' => $this->transaksiDo->perusahaan_id,
                    'tanggal' => $this->transaksiDo->tanggal,
                    'jenis_transaksi' => 'Pengeluaran',
                    'kategori' => 'DO',
                    'sub_kategori' => 'Biaya Lain',
                    'nominal' => $biayaLain,
                    'mempengaruhi_kas' => true,
                    'cara_pembayaran' => 'tunai',
                    'nomor_referensi' => $this->transaksiDo->nomor,
                    'sumber_transaksi' => 'DO',
                    'referensi_id' => $this->transaksiDo->id,
                    'pihak_terkait' => $this->transaksiDo->penjual?->nama ?? '-',
                    'tipe_pihak' => 'penjual',
                    'keterangan' => "Biaya Lain DO #{$this->transaksiDo->nomor}",
                ]);
                $perusahaan->decrement('saldo', $biayaLain, []);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Job ProsesJurnalDo Error:', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    protected function createLaporan(RecordFinanceTransactionAction $action, array $data): void
    {
        $action->execute($data);
    }
}
