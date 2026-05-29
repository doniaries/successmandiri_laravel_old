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
        Schema::table('transaksi_operasional', function (Blueprint $table) {
            $table->boolean('is_from_transaksi')->default(false)->after('keterangan');
            $table->index('is_from_transaksi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaksi_operasional', function (Blueprint $table) {
            $table->dropIndex(['is_from_transaksi']);
            $table->dropColumn('is_from_transaksi');
        });
    }
};
