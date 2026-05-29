<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop dulu tabel yang lama
        Schema::dropIfExists('transaksi_operasional');

        // Buat ulang tabel dengan struktur yang benar
        Schema::create('transaksi_operasional', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perusahaan_id')->nullable()->constrained('perusahaan')->cascadeOnDelete();
            $table->dateTime('tanggal');
            $table->enum('operasional', ['pemasukan', 'pengeluaran']);
            $table->string('kategori');
            $table->enum('tipe_nama', ['penjual', 'user', 'supir', 'pekerja']);
            $table->foreignId('penjual_id')->nullable()->constrained('penjual')->nullOnDelete();
            $table->unsignedBigInteger('pekerja_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('supir_id')->nullable()->constrained('supir')->nullOnDelete();
            $table->decimal('nominal', 15, 0);
            $table->text('keterangan')->nullable();
            $table->string('file_bukti', 512)->nullable();
            $table->timestamps();


            // Indexes
            $table->index('tanggal');
            $table->index('operasional');
            $table->index('nominal');
            $table->index('tipe_nama');
            $table->index('pekerja_id');
            $table->index(['tanggal', 'operasional']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_operasional');
    }
};
