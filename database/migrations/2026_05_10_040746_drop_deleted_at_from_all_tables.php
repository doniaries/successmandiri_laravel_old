<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = [
            'lansirs',
            'kendaraan',
            'tambah_saldo',
            'pembayaran_hutang',
            'pekerja',
            'jurnal_keuangan',
            'transaksi_operasional',
            'transaksi_do',
            'supir',
            'penjual',
            'users',
            'perusahaan',
        ];

        foreach ($tables as $table) {
            if (Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'lansirs',
            'kendaraan',
            'tambah_saldo',
            'pembayaran_hutang',
            'pekerja',
            'jurnal_keuangan',
            'transaksi_operasional',
            'transaksi_do',
            'supir',
            'penjual',
            'users',
            'perusahaan',
        ];

        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }
};
