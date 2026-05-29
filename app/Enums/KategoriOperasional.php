<?php
// File: app/Enums/KategoriOperasional.php

namespace App\Enums;
use Filament\Support\Contracts\HasLabel;

enum KategoriOperasional: string implements HasLabel
{
    case PINJAMAN = 'pinjaman';
    case BAYAR_HUTANG = 'bayar_hutang';
    case PIJAK_GAS = 'pijakan_gas';
    case UANG_JALAN = 'uang_jalan';
    case BAHAN_BAKAR = 'bahan_bakar';
    case PERAWATAN = 'perawatan';
    case LAIN_LAIN = 'lain_lain';
    case PEMASUKAN_LAINNYA = 'pemasukan_lainnya';

    public function getLabel(): string
    {
        return match ($this) {
            self::PINJAMAN => 'Tambah Hutang',
            self::BAYAR_HUTANG => 'Bayar Hutang',
            self::PIJAK_GAS => 'Pijak Gas',
            self::UANG_JALAN => 'Uang Jalan',
            self::BAHAN_BAKAR => 'Bahan Bakar',
            self::PERAWATAN => 'Perawatan',
            self::LAIN_LAIN => 'Lain-lain',
            self::PEMASUKAN_LAINNYA => 'Pemasukan Lainnya',
        };
    }

    // Tambahkan method helper untuk cek jenis operasional
    public function getJenisOperasional(): string
    {
        return match ($this) {
            self::BAYAR_HUTANG,
            self::PEMASUKAN_LAINNYA => 'pemasukan',
            default => 'pengeluaran',
        };
    }

    // Helper untuk cek apakah kategori terkait hutang
    public function isHutangRelated(): bool
    {
        return in_array($this, [self::PINJAMAN, self::BAYAR_HUTANG]);
    }

    // Helper untuk mendapatkan semua kategori pemasukan
    public static function forPemasukan(): array
    {
        return [
            self::BAYAR_HUTANG->value => self::BAYAR_HUTANG->getLabel(),
            self::PEMASUKAN_LAINNYA->value => self::PEMASUKAN_LAINNYA->getLabel(),
        ];
    }

    // Helper untuk mendapatkan semua kategori pengeluaran
    public static function forPengeluaran(): array
    {
        return [
            self::PINJAMAN->value => self::PINJAMAN->getLabel(),
            self::UANG_JALAN->value => self::UANG_JALAN->getLabel(),
            self::PIJAK_GAS->value => self::PIJAK_GAS->getLabel(),
            self::BAHAN_BAKAR->value => self::BAHAN_BAKAR->getLabel(),
            self::PERAWATAN->value => self::PERAWATAN->getLabel(),
            self::LAIN_LAIN->value => self::LAIN_LAIN->getLabel(),
        ];
    }
}
