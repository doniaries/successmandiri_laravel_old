<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TutupHari extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'tutup_hari';

    protected $fillable = [
        'perusahaan_id',
        'tanggal',
        'total_do_tonase',
        'total_do_rupiah',
        'total_pemasukan',
        'total_pengeluaran',
        'saldo_akhir_sistem',
        'saldo_akhir_fisik',
        'selisih',
        'catatan',
        'user_id',
        'status',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'total_do_tonase' => 'decimal:2',
        'total_do_rupiah' => 'decimal:2',
        'total_pemasukan' => 'decimal:2',
        'total_pengeluaran' => 'decimal:2',
        'saldo_akhir_sistem' => 'decimal:2',
        'saldo_akhir_fisik' => 'decimal:2',
        'selisih' => 'decimal:2',
    ];

    public function perusahaan(): BelongsTo
    {
        return $this->belongsTo(Perusahaan::class);
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    protected static array $isClosedCache = [];

    /**
     * Cek apakah sebuah tanggal sudah ditutup.
     */
    public static function isClosed(\DateTimeInterface|string|null $date, string $perusahaanId): bool
    {
        if (!$date) return false;

        if ($date instanceof \DateTimeInterface) {
            $date = $date->format('Y-m-d');
        }

        $cacheKey = "{$perusahaanId}_{$date}";

        if (isset(self::$isClosedCache[$cacheKey])) {
            return self::$isClosedCache[$cacheKey];
        }
        
        $isClosed = self::query()
            ->where('perusahaan_id', $perusahaanId)
            ->whereDate('tanggal', $date)
            ->where('status', 'closed')
            ->exists();

        return self::$isClosedCache[$cacheKey] = $isClosed;
    }

    /**
     * Cek apakah user boleh memodifikasi data pada tanggal tertentu.
     */
    public static function canModify(\DateTimeInterface|string|null $date, string $perusahaanId, $user = null): bool
    {
        // By user request, allow anyone to modify data even if the day is closed
        return true;
    }

    /**
     * Melakukan proses penutupan hari
     */
    public static function performClosing(array $data, int|string $perusahaanId): self
    {
        $tanggal = $data['tanggal'];

        if ($tanggal instanceof \Carbon\Carbon) {
            $tanggal = $tanggal->toDateString();
        } elseif (is_callable($tanggal)) {
            $tanggal = $tanggal();
        }
        
        $totalTonase = TransaksiDo::query()->whereRaw("DATE(tanggal) = ?", [$tanggal], 'and')->sum('tonase');
        $totalRupiah = TransaksiDo::query()->whereRaw("DATE(tanggal) = ?", [$tanggal], 'and')->sum('sub_total');

        $totalMasuk = JurnalKeuangan::query()
            ->whereRaw("DATE(tanggal) = ?", [$tanggal], 'and')
            ->where('jenis_transaksi', 'Pemasukan')
            ->where('mempengaruhi_kas', true)
            ->sum('nominal');

        $totalKeluar = JurnalKeuangan::query()
            ->whereRaw("DATE(tanggal) = ?", [$tanggal], 'and')
            ->where('jenis_transaksi', 'Pengeluaran')
            ->where('mempengaruhi_kas', true)
            ->sum('nominal');
        
        $perusahaan = Perusahaan::query()->find($perusahaanId);
        $saldoAwal = $perusahaan?->saldo ?? 0;
        
        $saldoSistem = $saldoAwal + $totalMasuk - $totalKeluar;
        
        // Jika saldo fisik tidak diisi (misal: auto closing), samakan dengan saldo sistem agar tidak ada selisih
        $saldoFisik = isset($data['saldo_akhir_fisik']) && $data['saldo_akhir_fisik'] !== null
            ? (float) $data['saldo_akhir_fisik'] 
            : $saldoSistem;

        $closing = self::query()->create([
            'perusahaan_id' => $perusahaanId,
            'tanggal' => $tanggal,
            'total_do_tonase' => $totalTonase,
            'total_do_rupiah' => $totalRupiah,
            'total_pemasukan' => $totalMasuk,
            'total_pengeluaran' => $totalKeluar,
            'saldo_akhir_sistem' => $saldoSistem,
            'saldo_akhir_fisik' => $saldoFisik,
            'selisih' => $saldoFisik - $saldoSistem,
            'catatan' => $data['catatan'] ?? null,
            'user_id' => \Illuminate\Support\Facades\Auth::id(),
            'status' => 'closed',
        ]);

        // Update Saldo Perusahaan sesuai uang fisik yang ada
        $closing->perusahaan->update(['saldo' => $saldoFisik]);

        return $closing;
    }
}
