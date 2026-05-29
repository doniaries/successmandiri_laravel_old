<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Services\JurnalKeuanganService;
use Carbon\Carbon;

$date = $argv[1] ?? '2026-05-24';
$start = Carbon::parse($date)->startOfDay()->toDateTimeString();
$end = Carbon::parse($date)->endOfDay()->toDateTimeString();

$service = new JurnalKeuanganService();
$data = $service->generatePdfReport($start, $end);

echo "Report Service Results for $date:\n";
echo "  pemasukanKasir: " . number_format($data['pemasukanKasir'] ?? 0) . "\n";
echo "  pengeluaranKasir: " . number_format($data['pengeluaranKasir'] ?? 0) . "\n";
echo "  sisaSaldoKasir: " . number_format($data['sisaSaldoKasir'] ?? 0) . "\n";
echo "  totalSubTotal: " . number_format($data['totalSubTotal'] ?? 0) . "\n";
echo "  pemasukanOperasional: " . number_format($data['pemasukanOperasional'] ?? 0) . "\n";
echo "  pengeluaranOperasional: " . number_format($data['pengeluaranOperasional'] ?? 0) . "\n";

// show DO payment components
echo "  doTunai: " . number_format($data['doTunai'] ?? 0) . "\n";
echo "  doTransfer: " . number_format($data['doTransfer'] ?? 0) . "\n";
echo "  doCairLuar: " . number_format($data['doCairLuar'] ?? 0) . "\n";
echo "  doBelumBayar: " . number_format($data['doBelumBayar'] ?? 0) . "\n";
echo "  doByrHutang: " . number_format($data['doByrHutang'] ?? 0) . "\n";

// totalDoPayments
$totalDoPayments = ($data['doTunai'] ?? 0) + ($data['doTransfer'] ?? 0) + ($data['doCairLuar'] ?? 0) + ($data['doBelumBayar'] ?? 0) + ($data['doByrHutang'] ?? 0);
echo "  totalDoPayments: " . number_format($totalDoPayments) . "\n";

return 0;
