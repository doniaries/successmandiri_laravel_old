<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Cari user dengan email taufik@gmail.com
        $taufik = DB::table('users')->where('email', 'taufik@gmail.com')->first();
        if (!$taufik) {
            return;
        }

        // 2. Ambil perusahaan di mana Taufik diset sebagai kasir utama di tabel perusahaan
        $perusahaan = DB::table('perusahaan')->where('kasir_id', $taufik->id)->first();
        
        // Jika tidak ada perusahaan yang menunjuk Taufik secara eksplisit, cari perusahaan Koperasi (ID: 3 atau nama Koperasi)
        if (!$perusahaan) {
            $perusahaan = DB::table('perusahaan')->where('id', 3)->first() 
                ?? DB::table('perusahaan')->where('name', 'like', '%Koperasi%')->first();
        }

        if ($perusahaan) {
            // A. Bersihkan perusahaan_user untuk Taufik agar HANYA memiliki akses ke perusahaan ini
            DB::table('perusahaan_user')
                ->where('user_id', $taufik->id)
                ->where('perusahaan_id', '!=', $perusahaan->id)
                ->delete();

            $existsPivot = DB::table('perusahaan_user')
                ->where('user_id', $taufik->id)
                ->where('perusahaan_id', $perusahaan->id)
                ->exists();
                
            if (!$existsPivot) {
                DB::table('perusahaan_user')->insert([
                    'user_id' => $taufik->id,
                    'perusahaan_id' => $perusahaan->id,
                ]);
            }

            // B. Set perusahaan_id di tabel users
            DB::table('users')
                ->where('id', $taufik->id)
                ->update(['perusahaan_id' => $perusahaan->id]);

            // C. Sinkronisasi tabel model_has_roles
            $roleKasir = DB::table('roles')->where('name', 'kasir')->first();
            if ($roleKasir) {
                DB::table('model_has_roles')
                    ->where('model_id', $taufik->id)
                    ->where('model_type', 'App\Models\User')
                    ->delete();

                DB::table('model_has_roles')->insert([
                    'role_id' => $roleKasir->id,
                    'model_type' => 'App\Models\User',
                    'model_id' => $taufik->id,
                    'perusahaan_id' => $perusahaan->id,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
