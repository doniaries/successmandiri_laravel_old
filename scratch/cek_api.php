<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Http\Request;

$user = User::where('email', 'kasir@gmail.com')->first() ?? User::first();
echo "User: {$user->email}, Perusahaan ID: {$user->perusahaan_id}\n";

$request = Request::create('/api/transaksi-do', 'GET', ['tanggal' => '2026-05-24']);
$request->setUserResolver(function () use ($user) {
    return $user;
});

$controller = app(\App\Http\Controllers\Api\TransaksiDoController::class);
$response = $controller->index($request);

echo "Status: " . $response->getStatusCode() . "\n";
echo substr($response->getContent(), 0, 500) . "\n";
