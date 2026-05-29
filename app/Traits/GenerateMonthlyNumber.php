<?php

namespace App\Traits;

use Carbon\Carbon;

trait GenerateMonthlyNumber
{
    public static function generateMonthlyNumber($date = null, $perusahaanId = null)
    {
        $date = $date ? Carbon::parse($date) : now();
        $dateString = $date->toDateString();
        $day = $date->format('d');
        $month = $date->format('m');
        $year = $date->format('Y');

        // Gunakan perusahaanId dari parameter atau dari user yang login
        $targetPerusahaanId = $perusahaanId ?? auth()->user()?->perusahaan_id ?? request()->user()?->perusahaan_id;

        // Ambil nomor terakhir untuk tanggal tersebut dan perusahaan yang sama
        $query = static::whereDate('tanggal', $dateString);
        
        if ($targetPerusahaanId) {
            $query->where('perusahaan_id', $targetPerusahaanId);
        }

        $lastNumber = $query->max('nomor');

        if (!$lastNumber) {
            $newNumber = 1;
        } else {
            // Ekstrak nomor dari format DO-YYYYMMDD-XXXX atau DO-P1-YYYYMMDD-XXXX
            preg_match('/DO-(?:P\d+-)?\d{8}-(\d+)/', $lastNumber, $matches);
            $newNumber = isset($matches[1]) ? ((int)$matches[1] + 1) : 1;
        }

        // Format: DO-P{perusahaan_id}-YYYYMMDD-XXXX
        $companyPrefix = $targetPerusahaanId ? "P{$targetPerusahaanId}-" : "";

        return sprintf(
            'DO-%s%s%s%s-%s',
            $companyPrefix,
            $year,
            $month,
            $day,
            str_pad($newNumber, 4, '0', STR_PAD_LEFT)
        );
    }
}
