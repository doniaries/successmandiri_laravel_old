<?php

namespace Database\Seeders;

use App\Models\Penjual;
use App\Models\Perusahaan;
use Illuminate\Database\Seeder;
use Faker\Factory as Faker;

class PenjualSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create('id_ID');
        $perusahaans = Perusahaan::all();

        if ($perusahaans->isEmpty()) {
            return;
        }

        foreach ($perusahaans as $perusahaan) {
            // Tambahkan 100 data per perusahaan (total bisa banyak)
            for ($i = 1; $i <= 100; $i++) {
                Penjual::create([
                    'perusahaan_id' => $perusahaan->id,
                    'nama' => strtoupper($faker->name),
                    'alamat' => $faker->address,
                    'telepon' => $faker->phoneNumber,
                    'hutang' => $faker->randomElement([0, 0, $faker->numberBetween(1000000, 5000000)]),
                ]);
            }
        }
    }
}
