<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetTransactionData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:reset-transaksi {--force : Memaksa reset tanpa konfirmasi}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mengosongkan semua data transaksi dan mereset saldo/hutang secara aman (Master data tetap ada)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $perusahaans = \App\Models\Perusahaan::all();
        if ($perusahaans->isEmpty()) {
            $this->error('Tidak ada perusahaan ditemukan.');
            return;
        }

        $choices = ['all' => 'Semua Perusahaan'];
        foreach ($perusahaans as $p) {
            $choices[$p->id] = "[ID: {$p->id}] {$p->name}";
        }

        $selection = $this->choice(
            'Perusahaan mana yang ingin Anda reset transaksi & saldonya?',
            $choices,
            'all'
        );

        $selectedPerusahaanId = null;
        if ($selection === 'all' || array_key_exists($selection, $choices)) {
            $selectedPerusahaanId = $selection;
        } else {
            $selectedPerusahaanId = array_search($selection, $choices);
        }

        if (!$this->option('force') && !$this->confirm("PERINGATAN: Perintah ini akan MENGHAPUS SEMUA TRANSAKSI dan mereset saldo/hutang untuk '{$selection}'. Lanjutkan?")) {
            $this->info('Operasi dibatalkan.');
            return;
        }

        $this->warn("Memulai proses reset data transaksi untuk: {$selection}...");

        // Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        try {
            // 1. Truncate / Delete Transaction Tables
            $tables = [
                'transaksi_do',
                'transaksi_operasional',
                'tambah_saldo',
                'jurnal_keuangan',
                'tutup_hari',
                'lansir',
                'lansirs', // menampung variasi penamaan plural
                'pembayaran_hutang',
                'mutasi_hutang',
            ];

            foreach ($tables as $table) {
                if (Schema::hasTable($table)) {
                    if ($selectedPerusahaanId === 'all') {
                        DB::table($table)->truncate();
                        $this->info("Tabel {$table} telah dikosongkan.");
                    } else {
                        DB::table($table)->where('perusahaan_id', $selectedPerusahaanId)->delete();
                        $this->info("Data transaksi perusahaan terpilih di tabel {$table} telah dihapus.");
                    }
                }
            }

            // 2. Reset Balances & Debts
            $perusahaanQuery = DB::table('perusahaan');
            if ($selectedPerusahaanId !== 'all') {
                $perusahaanQuery->where('id', $selectedPerusahaanId);
            }
            $perusahaanQuery->update([
                'saldo' => 0,
                'sisa_saldo_kemarin' => 0,
                'sudah_diproses' => false,
            ]);
            $this->info('Saldo perusahaan terpilih direset ke 0.');

            $supirQuery = DB::table('supir');
            if ($selectedPerusahaanId !== 'all') {
                $supirQuery->where('perusahaan_id', $selectedPerusahaanId);
            }
            $supirQuery->update(['hutang' => 0]);
            $this->info('Hutang supir direset ke 0.');

            $penjualQuery = DB::table('penjual');
            if ($selectedPerusahaanId !== 'all') {
                $penjualQuery->where('perusahaan_id', $selectedPerusahaanId);
            }
            $penjualQuery->update(['hutang' => 0]);
            $this->info('Hutang penjual direset ke 0.');

            $pekerjaQuery = DB::table('pekerja');
            if ($selectedPerusahaanId !== 'all') {
                $pekerjaQuery->where('perusahaan_id', $selectedPerusahaanId);
            }
            $pekerjaQuery->update(['hutang' => 0]);
            $this->info('Hutang pekerja direset ke 0.');

            // 3. Reset Notifications
            if (Schema::hasTable('notifications')) {
                if ($selectedPerusahaanId === 'all') {
                    DB::table('notifications')->truncate();
                    $this->info('Semua notifikasi dikosongkan.');
                } else {
                    DB::table('notifications')
                        ->where('data->perusahaan_id', $selectedPerusahaanId)
                        ->delete();
                    $this->info('Notifikasi perusahaan terpilih dihapus.');
                }
            }

            // 4. Flush Cache
            \Illuminate\Support\Facades\Cache::flush();
            $this->info('Cache aplikasi dibersihkan secara realtime.');

        } catch (\Exception $e) {
            $this->error('Terjadi kesalahan: ' . $e->getMessage());
        } finally {
            // Re-enable foreign key checks
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        $this->info("DATA TRANSAKSI UNTUK {$selection} BERHASIL DIRESET! Aplikasi siap digunakan dari awal.");
    }
}
