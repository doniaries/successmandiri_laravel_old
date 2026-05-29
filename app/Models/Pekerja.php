<?php

namespace App\Models;

use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

use App\Traits\BelongsToTenant;

class Pekerja extends Model
{
    use BelongsToTenant, \App\Traits\HasHutangTrait;
    protected $table = 'pekerja';

    protected $fillable = [
        'id',
        'nama',
        'alamat',
        'telepon',
        'hutang',
        'perusahaan_id',
        'slug',
        'is_active',
    ];

    protected $casts = [
        'hutang' => 'decimal:0',
        'is_active' => 'boolean',
    ];

    protected $appends = [
        'sisa_hutang',
    ];

    public function operasional()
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

    public function jurnalKeuangan(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(JurnalKeuangan::class, 'pihak_terkait', 'nama')
            ->orderBy('tanggal', 'desc');
    }
    public function scopeActive(\Illuminate\Database\Eloquent\Builder $query)
    {
        return $query->where('is_active', true);
    }
}
