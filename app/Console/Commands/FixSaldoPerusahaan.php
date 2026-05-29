<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Perusahaan;
use App\Models\JurnalKeuangan;
use Illuminate\Support\Facades\Cache;

class FixSaldoPerusahaan extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fix:saldo';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menghitung ulang dan memperbaiki saldo perusahaan berdasarkan total transaksi Jurnal Keuangan yang valid';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Memulai sinkronisasi saldo perusahaan...');
        
        $perusahaans = Perusahaan::all();
        
        foreach ($perusahaans as $perusahaan) {
            $pemasukan = JurnalKeuangan::where('perusahaan_id', $perusahaan->id)
                ->where('mempengaruhi_kas', true)
                ->where('jenis_transaksi', 'Pemasukan')
                ->sum('nominal');

            $pengeluaran = JurnalKeuangan::where('perusahaan_id', $perusahaan->id)
                ->where('mempengaruhi_kas', true)
                ->where('jenis_transaksi', 'Pengeluaran')
                ->sum('nominal');

            $saldoSeharusnya = $pemasukan - $pengeluaran;
            $saldoLama = $perusahaan->saldo;
            
            if ($saldoLama != $saldoSeharusnya) {
                $perusahaan->update(['saldo' => $saldoSeharusnya]);
                $this->info("Perusahaan ID {$perusahaan->id} ({$perusahaan->name}): Saldo diperbaiki dari {$saldoLama} menjadi {$saldoSeharusnya}");
            } else {
                $this->line("Perusahaan ID {$perusahaan->id} ({$perusahaan->name}): Saldo sudah benar ({$saldoLama})");
            }
        }
        
        Cache::flush();
        $this->info('Semua saldo telah disinkronkan dan cache dibersihkan.');
    }
}
