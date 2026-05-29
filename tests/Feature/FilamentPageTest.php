<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Perusahaan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Filament\Facades\Filament;

class FilamentPageTest extends TestCase
{
    /** @test */
    public function can_access_all_admin_menus()
    {
        $user = User::where('email', '=', 'superadmin@gmail.com', 'and')->first();
        if (!$user) {
            $user = User::factory()->create(['email' => 'superadmin@gmail.com', 'is_active' => true]);
            $user->assignRole('super_admin');
        }

        $tenant = Perusahaan::find(1, ['*']);
        if (!$tenant) {
            $tenant = Perusahaan::create([
                'id' => 1,
                'name' => 'CV. Success Mandiri',
                'is_active' => true,
            ]);
        } else {
            $tenant->update(['name' => 'CV. Success Mandiri']);
        }

        $this->actingAs($user);
        Filament::setTenant($tenant);

        $resources = [
            'supirs',
            'penjuals',
            'pekerjas',
            'transaksi-dos',
            'transaksi-operasionals',
            'users',
            'tambah-saldo',
            'lansirs',
            'tutup-haris',
        ];

        foreach ($resources as $resource) {
            $url = "/admin/{$tenant->slug}/{$resource}";
            fwrite(STDERR, "Testing URL: {$url}\n");
            $response = $this->get($url);
            
            if ($response->status() !== 200) {
                fwrite(STDERR, "FAILED: {$url} returned status " . $response->status() . "\n");
                if ($response->status() === 500) {
                    $this->fail("Page {$url} crashed with 500 error.");
                }
            }
            
            $response->assertStatus(200);
        }
    }
}
