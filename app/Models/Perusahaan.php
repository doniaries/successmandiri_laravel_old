<?php

namespace App\Models;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @mixin \Illuminate\Database\Eloquent\Builder
 * @mixin \Illuminate\Database\Eloquent\Model
 */
class Perusahaan extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected static function booted()
    {
        static::creating(fn($perusahaan) => $perusahaan->slug = Str::slug($perusahaan->name));
        static::updating(fn($perusahaan) => $perusahaan->slug = Str::slug($perusahaan->name));
        static::saved(function ($perusahaan) {
            if ($perusahaan->kasir_id) {
                // Pastikan kasir terhubung ke pivot perusahaan_user
                $kasir = \App\Models\User::find($perusahaan->kasir_id);
                if ($kasir) {
                    // Hapus akses pivot ke perusahaan lain untuk kasir ini (kasir hanya boleh akses 1 perusahaan)
                    DB::table('perusahaan_user')
                        ->where('user_id', $kasir->id)
                        ->where('perusahaan_id', '!=', $perusahaan->id)
                        ->delete();

                    $exists = DB::table('perusahaan_user')
                        ->where('user_id', $kasir->id)
                        ->where('perusahaan_id', $perusahaan->id)
                        ->exists();
                    if (!$exists) {
                        DB::table('perusahaan_user')->insert([
                            'user_id' => $kasir->id,
                            'perusahaan_id' => $perusahaan->id,
                        ]);
                    }
                    
                    // Hapus semua role lain untuk kasir ini dan daftarkan khusus sebagai 'kasir' (role_id = 4) under perusahaan ini
                    DB::table('model_has_roles')
                        ->where('model_id', $kasir->id)
                        ->where('model_type', 'App\Models\User')
                        ->delete();

                    DB::table('model_has_roles')->insert([
                        'role_id' => 4, // 'kasir'
                        'model_type' => 'App\Models\User',
                        'model_id' => $kasir->id,
                        'perusahaan_id' => $perusahaan->id,
                    ]);

                    // Pastikan perusahaan_id pada tabel users diupdate ke perusahaan ini
                    if (is_null($kasir->perusahaan_id) || $kasir->perusahaan_id !== $perusahaan->id) {
                        $kasir->update(['perusahaan_id' => $perusahaan->id]);
                    }
                }
            }
        });
    }

    protected $table = 'perusahaan';

    protected $fillable = [
        'name',
        'alamat',
        'email',
        'telepon',
        'pimpinan',
        'is_active',
        'saldo',
        'npwp',
        'no_izin_usaha',
        'logo',
        'slug',
        'nama_kasir',
        'kasir_id',
    ];

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function transaksiDo(): HasMany
    {
        return $this->hasMany(TransaksiDo::class, 'perusahaan_id');
    }

    protected $casts = [
        'is_active' => 'boolean',
        'saldo' => 'decimal:0',
        'setting' => 'json',
    ];

    public function getCurrentTenantLabel(): string
    {
        return 'Active team';
    }

    protected $appends = [
        'formatted_saldo',
        'logo_url',
        'nama_kasir',
    ];

    protected function logoUrl(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: function ($value, $attributes) {
                $logo = $attributes['logo'] ?? null;
                if (empty($logo)) {
                    return url('/images/default-logo.png');
                }

                /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
                $disk = Storage::disk('public');
                return $disk->url($logo);
            },
        );
    }


    public function rollbackSaldo(float $amount): void
    {
        DB::transaction(function () use ($amount) {
            $this->decrement('saldo', $amount, []);
        });
    }

    // Helper method untuk format saldo
    public function getFormattedSaldoAttribute()
    {
        return (string) money($this->saldo ?: 0, 'IDR');
    }

    public function getNamaKasirAttribute($value)
    {
        return $this->kasir?->name ?? $value ?? 'Kasir Utama';
    }

    public function riwayatSaldo()
    {
        return $this->hasMany(JurnalKeuangan::class, 'referensi_id')
            ->where('kategori', '=', 'Saldo', 'and')
            ->where('sub_kategori', '=', 'Tambah Saldo', 'and')
            ->orderBy('tanggal', 'desc');
    }
}
