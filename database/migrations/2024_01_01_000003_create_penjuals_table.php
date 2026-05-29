<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penjual', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perusahaan_id')->nullable()->constrained('perusahaan')->cascadeOnDelete();
            $table->string('slug')->nullable()->index();
            $table->string('nama')->index();
            $table->string('alamat')->nullable();
            $table->string('telepon')->nullable()->index();
            $table->decimal('hutang', 15, 0)->nullable();
            $table->string('riwayat_bayar')->nullable();
            $table->timestamps();


            
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penjual');
    }
};
