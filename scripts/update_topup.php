<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

\App\Models\JurnalKeuangan::where('keterangan', 'like', '%Top up saldo%')->update(['keterangan' => DB::raw('REPLACE(keterangan, "Top up saldo", "Tambah Saldo")')]);
\App\Models\JurnalKeuangan::where('keterangan', 'like', '%TOP UP SALDO%')->update(['keterangan' => DB::raw('REPLACE(keterangan, "TOP UP SALDO", "TAMBAH SALDO")')]);
\App\Models\JurnalKeuangan::where('keterangan', 'like', '%Top Up Saldo%')->update(['keterangan' => DB::raw('REPLACE(keterangan, "Top Up Saldo", "Tambah Saldo")')]);

\App\Models\TambahSaldo::where('keterangan', 'like', '%Top up saldo%')->update(['keterangan' => DB::raw('REPLACE(keterangan, "Top up saldo", "Tambah Saldo")')]);
\App\Models\TambahSaldo::where('keterangan', 'like', '%TOP UP SALDO%')->update(['keterangan' => DB::raw('REPLACE(keterangan, "TOP UP SALDO", "TAMBAH SALDO")')]);

echo "Update complete.\n";
