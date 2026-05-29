<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tambah_saldo', function (Blueprint $table) {
            if (!Schema::hasIndex('tambah_saldo', 'idx_tambah_saldo_perusahaan_tanggal')) {
                $table->index(['perusahaan_id', 'tanggal'], 'idx_tambah_saldo_perusahaan_tanggal');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tambah_saldo', function (Blueprint $table) {
            if (Schema::hasIndex('tambah_saldo', 'idx_tambah_saldo_perusahaan_tanggal')) {
                $table->dropIndex('idx_tambah_saldo_perusahaan_tanggal');
            }
        });
    }
};
