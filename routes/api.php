<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AppSettingsController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FcmController;
use App\Http\Controllers\Api\LogistikController;
use App\Http\Controllers\Api\OperasionalController;
use App\Http\Controllers\Api\PenjualController;
use App\Http\Controllers\Api\TransaksiDoController;
use App\Http\Controllers\Api\TambahSaldoController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\JurnalKeuanganController;
use App\Http\Controllers\Api\PekerjaController;
use App\Http\Controllers\Api\TutupHariController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Public Routes
 */
Route::post('/login', [AuthController::class, 'login'])->name('api.login');
Route::get('/app-settings', [AppSettingsController::class, 'index']);
Route::get('/login', [AuthController::class, 'loginInfo'])->name('login.info');

/**
 * Protected Routes (Requires Sanctum Token)
 */
Route::middleware('auth:sanctum')->group(function () {
    
    Route::get('/user', [AuthController::class, 'user']);

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/user/photo', [AuthController::class, 'updatePhoto']);
    Route::post('/user/change-password', [UserController::class, 'changePassword']);
    Route::post('/user/{id}/reset-password', [UserController::class, 'resetPassword']);
    Route::get('/users', [UserController::class, 'index']);

    // Multi-Tenancy (Perusahaan)
    Route::get('/perusahaans', [AuthController::class, 'getPerusahaans']);
    Route::post('/switch-perusahaan', [AuthController::class, 'switchPerusahaan']);
    Route::post('/perusahaan/logo', [AuthController::class, 'updateCompanyLogo']);
    Route::post('/perusahaan/update', [AuthController::class, 'updateCompany']);

    // Transaksi DO
    Route::get('/transaksi-do', [TransaksiDoController::class, 'index']);
    Route::get('/transaksi-do/generate-number', [TransaksiDoController::class, 'generateNumber']);
    Route::get('/transaksi-do/{id}', [TransaksiDoController::class, 'show']);
    Route::post('/transaksi-do', [TransaksiDoController::class, 'store']);
    Route::put('/transaksi-do/{id}', [TransaksiDoController::class, 'update']);
    Route::delete('/transaksi-do/{id}', [TransaksiDoController::class, 'destroy']);

    // Tambah Saldo
    Route::get('/tambah-saldo', [TambahSaldoController::class, 'index']);
    Route::post('/tambah-saldo', [TambahSaldoController::class, 'store']);
    Route::get('/tambah-saldo/{id}', [TambahSaldoController::class, 'show']);
    Route::put('/tambah-saldo/{id}', [TambahSaldoController::class, 'update']);
    Route::delete('/tambah-saldo/{id}', [TambahSaldoController::class, 'destroy']);
    Route::post('/tambah-saldo/{id}/approve', [TambahSaldoController::class, 'approve']);
    Route::post('/tambah-saldo/{id}/reject', [TambahSaldoController::class, 'reject']);

    // Penjual
    Route::get('/penjual', [PenjualController::class, 'index']);
    Route::get('/penjual/{id}', [PenjualController::class, 'show']);
    Route::post('/penjual', [PenjualController::class, 'store']);
    Route::put('/penjual/{id}', [PenjualController::class, 'update']);
    Route::delete('/penjual/{id}', [PenjualController::class, 'destroy']);
    Route::post('/penjual/{id}/tambah-hutang', [PenjualController::class, 'tambahHutang']);

    // Pekerja
    Route::get('/pekerja', [PekerjaController::class, 'index']);
    Route::get('/pekerja/{id}', [PekerjaController::class, 'show']);
    Route::post('/pekerja', [PekerjaController::class, 'store']);
    Route::put('/pekerja/{id}', [PekerjaController::class, 'update']);
    Route::delete('/pekerja/{id}', [PekerjaController::class, 'destroy']);

    // Logistik
    Route::get('/supir', [LogistikController::class, 'supir']);
    Route::get('/supir/{id}', [LogistikController::class, 'showSupir']);
    Route::post('/supir', [LogistikController::class, 'storeSupir']);
    Route::put('/supir/{id}', [LogistikController::class, 'updateSupir']);
    Route::delete('/supir/{id}', [LogistikController::class, 'destroySupir']);
    Route::post('/supir/{id}/tambah-hutang', [LogistikController::class, 'tambahHutangSupir']);
    
    Route::get('/kendaraan', [LogistikController::class, 'kendaraan']);
    Route::get('/kendaraan/{id}', [LogistikController::class, 'showKendaraan']);
    Route::post('/kendaraan', [LogistikController::class, 'storeKendaraan']);

    // Dashboard
    Route::get('/dashboard/summary', [DashboardController::class, 'summary']);

    // Operasional
    Route::get('/operasional', [OperasionalController::class, 'index']);
    Route::get('/operasional/{id}', [OperasionalController::class, 'show']);
    Route::post('/operasional', [OperasionalController::class, 'store']);
    Route::put('/operasional/{id}', [OperasionalController::class, 'update']);
    Route::delete('/operasional/{id}', [OperasionalController::class, 'destroy']);

    // Jurnal Keuangan
    Route::get('/jurnal-keuangan', [JurnalKeuanganController::class, 'index']);

    // Tutup Hari
    Route::get('/tutup-hari', [TutupHariController::class, 'index']);
    Route::get('/tutup-hari/status', [TutupHariController::class, 'checkStatus']);
    Route::post('/tutup-hari', [TutupHariController::class, 'store']);

    // App Settings (Update)
    Route::post('/app-settings', [AppSettingsController::class, 'update']);

    // FCM Push Notification Token
    Route::post('/fcm/token', [FcmController::class, 'register']);
    Route::delete('/fcm/token', [FcmController::class, 'unregister']);
});
