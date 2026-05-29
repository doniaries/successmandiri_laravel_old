<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\UserFcmToken;
use App\Models\TransaksiDo;
use App\Services\FcmService;

class TestFcmNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:fcm-notification';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim tes push notifikasi FCM ke semua perangkat Android terdaftar';

    /**
     * Execute the console command.
     */
    public function handle(FcmService $fcmService)
    {
        $this->info('Memulai tes push notifikasi FCM...');

        $tokens = UserFcmToken::with('user')->get();

        if ($tokens->isEmpty()) {
            $this->warn('Tidak ada FCM token yang terdaftar di database.');
            $this->info('Silakan login di aplikasi Android Success Mandiri terlebih dahulu agar token tersimpan.');
            return self::FAILURE;
        }

        $this->info('Ditemukan ' . $tokens->count() . ' token terdaftar.');

        // Ambil data Transaksi DO riil dari Koperasi
        $do = TransaksiDo::whereHas('perusahaan', function($q) {
            $q->where('name', 'like', '%Koperasi%');
        })->with('perusahaan', 'penjual')->latest()->first();

        if (!$do) {
            $do = TransaksiDo::with('perusahaan', 'penjual')->latest()->first();
        }

        if ($do) {
            $this->info("Menggunakan data Transaksi DO Koperasi riil: #{$do->nomor} ({$do->penjual?->nama})");
            $companyName = $do->perusahaan?->name ?? 'Perusahaan';
            $title = "{$companyName} · 🚛 Transaksi DO Baru";
            $penjualNama = $do->penjual?->nama ?? 'Penjual';
            $nominal = 'Rp ' . number_format($do->sub_total, 0, ',', '.');
            $body = "DO #{$do->nomor} · {$penjualNama} · {$nominal}";
            $payloadData = [
                'type'         => 'transaksi_do',
                'id'           => (string) $do->id,
                'nomor'        => $do->nomor,
                'perusahaan_id'=> (string) $do->perusahaan_id,
            ];
        } else {
            $this->warn("Tidak ditemukan data Transaksi DO di database. Menggunakan data dummy fallback.");
            $title = 'Koperasi Sijunjung Success Mandiri · 🚛 Transaksi DO Baru';
            $body = 'DO #DO-P3-20260518-0026 · MAHFUT · Rp 29.234.450';
            $payloadData = [
                'type'         => 'transaksi_do',
                'id'           => '57',
                'nomor'        => 'DO-P3-20260518-0026',
                'perusahaan_id'=> '3',
            ];
        }

        foreach ($tokens as $token) {
            $username = $token->user ? $token->user->name : 'Unknown User';
            $this->info("Mengirim notifikasi ke user: {$username} ({$token->platform})");

            $success = $fcmService->sendToToken(
                $token->token,
                $title,
                $body,
                $payloadData
            );

            if ($success) {
                $this->info("✅ Berhasil dikirim ke {$username}");
            } else {
                $this->error("❌ Gagal mengirim ke {$username}");
            }
        }

        $this->info('Tes selesai.');
        return self::SUCCESS;
    }
}
