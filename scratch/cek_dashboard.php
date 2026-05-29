<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Http\Request;
use App\Http\Controllers\Api\DashboardController;

$controller = new DashboardController();
$request = Request::create('/api/v1/dashboard/summary', 'GET', ['tanggal' => '2026-05-24']);
// Mock auth
$user = \App\Models\User::find(1);
$request->setUserResolver(function () use ($user) { return $user; });

$response = $controller->summary($request);
echo json_encode($response->getData(), JSON_PRETTY_PRINT);
