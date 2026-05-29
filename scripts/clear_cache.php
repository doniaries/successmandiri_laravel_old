<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

foreach (\App\Models\Perusahaan::all() as $p) {
    \Illuminate\Support\Facades\Cache::put("fin_last_updated_{$p->id}", time());
}
echo "Cache invalidated.\n";
