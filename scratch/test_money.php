<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "Testing money function: " . money(1000, 'IDR') . PHP_EOL;
} catch (\Throwable $e) {
    echo "money() not found: " . $e->getMessage() . PHP_EOL;
    echo "Using number_format instead: Rp " . number_format(1000, 0, ',', '.') . PHP_EOL;
}
