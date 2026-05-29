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
            $table->index(['pihak_type', 'pihak_id'], 'idx_ops_pihak');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaksi_operasional', function (Blueprint $table) {
            $table->dropIndex('idx_ops_pihak');
        });
    }
};
