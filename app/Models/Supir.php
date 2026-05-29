<?php

namespace App\Models;

use App\Models\Operasional;
use App\Enums\KategoriOperasional;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Traits\BelongsToTenant;

class Supir extends Model
{
    use HasFactory, BelongsToTenant, \App\Traits\HasHutangTrait;

    protected $table = 'supir';

    protected $fillable = [
        'perusahaan_id',
        'nama',
        'slug',
        'alamat',
        'telepon',
        'hutang',
        'is_maintenance',
        'status_supir',
        'is_active',
    ];

    protected $casts = [
        'hutang' => 'decimal:0',
        'is_maintenance' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected $appends = [
        'sisa_hutang',
    ];

    // Relations
    public function transaksiDo(): HasMany
    {
        return $this->hasMany(TransaksiDo::class);
    }

    public function operasional(): HasMany
    {
        return $this->hasMany(TransaksiOperasional::class, 'pihak_id')
            ->where('pihak_type', self::class);
    }

    public function scopePinjaman(\Illuminate\Database\Eloquent\Builder $query)
    {
        return $query->whereHas('operasional', function ($q) {
            $q->where('kategori', \App\Enums\KategoriOperasional::PINJAMAN);
        });
    }

    public function jurnalKeuangan(): HasMany
    {
        return $this->hasMany(JurnalKeuangan::class, 'pihak_terkait', 'nama')
            ->orderBy('tanggal', 'desc');
    }

    // Scopes
    public function scopeIsNotMaintenance(\Illuminate\Database\Eloquent\Builder $query)
    {
        return $query->where('is_maintenance', false);
    }

    // Scopes
    public function scopeActive(\Illuminate\Database\Eloquent\Builder $query)
    {
        return $query->where('is_active', true);
    }

    public function scopeHasHutang(\Illuminate\Database\Eloquent\Builder $query)
    {
        return $query->where('hutang', '>', 0);
    }

    public function scopeWithTransaksiStats(\Illuminate\Database\Eloquent\Builder $query)
    {
        return $query->withCount('transaksiDo')
            ->withSum('transaksiDo', 'total');
    }
}
