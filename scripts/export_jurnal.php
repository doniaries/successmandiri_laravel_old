ok<?php
    require __DIR__ . '/../vendor/autoload.php';
    $app = require_once __DIR__ . '/../bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();

    use Illuminate\Support\Facades\DB;

    $start = $argv[1] ?? '2026-05-24';
    $end = $argv[2] ?? $start;
    $startDate = \Carbon\Carbon::parse($start)->startOfDay()->toDateTimeString();
    $endDate = \Carbon\Carbon::parse($end)->endOfDay()->toDateTimeString();

    $rows = DB::table('jurnal_keuangan')
        ->whereBetween('tanggal', [$startDate, $endDate])
        ->orderBy('tanggal')
        ->get();

    $out = fopen(__DIR__ . "/jurnal_export_{$start}.csv", 'w');
    if (!$out) {
        echo "Failed to open output file\n";
        exit(1);
    }

    // headers
    fputcsv($out, ['id', 'tanggal', 'jenis_transaksi', 'sumber_transaksi', 'sub_kategori', 'nominal', 'mempengaruhi_kas', 'cara_pembayaran', 'penjelasan']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r->id,
            $r->tanggal,
            $r->jenis_transaksi,
            $r->sumber_transaksi,
            $r->sub_kategori,
            $r->nominal,
            $r->mempengaruhi_kas,
            $r->cara_pembayaran,
            $r->keterangan ?? ''
        ]);
    }

    fclose($out);
    echo "Exported " . count($rows) . " rows to scripts/jurnal_export_{$start}.csv\n";
