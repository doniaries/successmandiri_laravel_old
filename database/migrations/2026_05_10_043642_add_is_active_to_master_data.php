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
        Schema::table('penjual', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('perusahaan_id');
        });

        Schema::table('supir', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('status_supir');
        });

        Schema::table('pekerja', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('perusahaan_id');
        });
        
        Schema::table('kendaraan', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('perusahaan_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penjual', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('supir', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('pekerja', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
        
        Schema::table('kendaraan', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
