<?php
require __DIR__."/vendor/autoload.php";
$app = require_once __DIR__."/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$transaksi = DB::table("transaksi_do")
    ->join("penjual", "transaksi_do.penjual_id", "=", "penjual.id")
    ->where("penjual.nama", "LIKE", "%MARKONI%")
    ->where("transaksi_do.tanggal", "LIKE", "2026-05-24%")
    ->where("transaksi_do.sub_total", 25545870)
    ->select("transaksi_do.*")
    ->first();

if ($transaksi) {
    DB::table("transaksi_do")->where("id", $transaksi->id)->update([
        "upah_bongkar" => 113000,
        "sisa_bayar" => 25545870 - 113000 // 25432870
    ]);
    echo "Markoni transaction fixed.\n";
} else {
    echo "Transaction not found.\n";
}

