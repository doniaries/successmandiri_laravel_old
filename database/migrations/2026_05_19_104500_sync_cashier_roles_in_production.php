<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Models\Perusahaan;
use App\Models\User;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Ambil semua perusahaan yang memiliki kasir_id
        $perusahaans = DB::table('perusahaan')->whereNotNull('kasir_id')->get();
        $roleKasir = DB::table('roles')->where('name', 'kasir')->first();
        
        if (!$roleKasir) {
            return;
        }

        foreach ($perusahaans as $perusahaan) {
            $kasirId = $perusahaan->kasir_id;
            
            // A. Pastikan relasi di perusahaan_user pivot terdaftar
            DB::table('perusahaan_user')
                ->where('user_id', $kasirId)
                ->where('perusahaan_id', '!=', $perusahaan->id)
                ->delete();

            $existsPivot = DB::table('perusahaan_user')
                ->where('user_id', $kasirId)
                ->where('perusahaan_id', $perusahaan->id)
                ->exists();
                
            if (!$existsPivot) {
                DB::table('perusahaan_user')->insert([
                    'user_id' => $kasirId,
                    'perusahaan_id' => $perusahaan->id,
                ]);
            }

            // B. Sinkronisasi tabel users (perusahaan_id)
            DB::table('users')
                ->where('id', $kasirId)
                ->update(['perusahaan_id' => $perusahaan->id]);

            // C. Sinkronisasi tabel model_has_roles (Spatie multi-tenant)
            DB::table('model_has_roles')
                ->where('model_id', $kasirId)
                ->where('model_type', 'App\Models\User')
                ->delete();

            DB::table('model_has_roles')->insert([
                'role_id' => $roleKasir->id,
                'model_type' => 'App\Models\User',
                'model_id' => $kasirId,
                'perusahaan_id' => $perusahaan->id,
            ]);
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
