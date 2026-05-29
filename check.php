<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

foreach (\DB::select('SHOW TABLES') as $t) {
    $table = array_values((array)$t)[0];
    if (\Schema::hasColumn($table, 'kategori')) {
        $count = \DB::table($table)->where('kategori', 'tambah_saldo')->count();
        if ($count > 0) {
            echo $table . ': ' . $count . "\n";
        }
    }
}
echo "Done\n";
