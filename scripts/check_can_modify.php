<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$op = App\Models\TransaksiOperasional::find(26);
$u = App\Models\User::where('email', '!=', 'superadmin@example.com')->first();
$canModify = App\Models\TutupHari::canModify($op->tanggal, '1', $u);
echo "User role: " . $u->role . "\n";
echo "Can Modify ID 26? " . ($canModify ? "YES" : "NO") . "\n";
