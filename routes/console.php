<?php

use Illuminate\Support\Facades\Artisan;
use App\Models\JurnalKeuangan;

Artisan::command('check19', function () {
    $jurnals = JurnalKeuangan::where('sumber_transaksi', '!=', 'DO')->where('jenis_transaksi', 'Pengeluaran')->whereDate('tanggal', '2026-05-24')->where('perusahaan_id', 3)->get();
    foreach($jurnals as $j) {
        $this->info("{$j->nominal} - {$j->keterangan}");
    }
});
