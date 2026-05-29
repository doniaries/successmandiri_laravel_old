<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\BelongsToTenant;

class Kendaraan extends Model
{
    use HasFactory, BelongsToTenant;

    protected static function booted()
    {
        static::creating(function ($kendaraan) {
            if ($kendaraan->no_polisi) {
                $kendaraan->no_polisi = mb_strtoupper($kendaraan->no_polisi);
            }
        });

        static::updating(function ($kendaraan) {
            if ($kendaraan->no_polisi) {
                $kendaraan->no_polisi = mb_strtoupper($kendaraan->no_polisi);
            }
        });

        static::deleting(function ($kendaraan) {
            $hasTransactions = \App\Models\TransaksiDo::where('no_polisi', '=', $kendaraan->no_polisi, 'and')->exists();

            if ($hasTransactions) {
                if (!app()->runningInConsole()) {
                    if (class_exists(\Filament\Notifications\Notification::class)) {
                        \Filament\Notifications\Notification::make()
                            ->title('Hapus Dibatalkan')
                            ->body("Kendaraan ({$kendaraan->no_polisi}) tidak bisa dihapus karena sudah memiliki riwayat transaksi.")
                            ->danger()
                            ->send();
                    }
                    return false;
                }
                throw new \Exception("Kendaraan tidak bisa dihapus karena memiliki riwayat transaksi.");
            }
        });
    }

    protected $table = 'kendaraan';

    protected $fillable = [
        'perusahaan_id',
        'nama',
        'no_polisi',
        'is_maintenance',
        'is_active',
    ];

    protected $casts = [
        'is_maintenance' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function scopeIsNotMaintenance(\Illuminate\Database\Eloquent\Builder $query)
    {
        return $query->where('is_maintenance', false);
    }
    public function scopeActive(\Illuminate\Database\Eloquent\Builder $query)
    {
        return $query->where('is_active', true);
    }
}
