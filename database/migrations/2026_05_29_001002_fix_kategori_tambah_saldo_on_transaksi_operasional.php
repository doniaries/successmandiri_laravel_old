<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('transaksi_operasional')
            ->where('kategori', 'tambah_saldo')
            ->update(['kategori' => 'lain_lain']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
