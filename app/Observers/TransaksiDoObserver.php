<?php

namespace App\Observers;

use App\Models\{TransaksiDo, Penjual, Perusahaan, User};
use App\Services\DebtService;
use App\Services\FcmService;
use Illuminate\Support\Facades\{DB, Auth};
use Filament\Notifications\Notification;
use Filament\Actions\Action;

class TransaksiDoObserver
{
    public function __construct() {}

    public function creating(TransaksiDo $transaksiDo)
    {
        $this->validateRequiredFields($transaksiDo);
        $this->prepareForSave($transaksiDo);
        
        if ($transaksiDo->cara_bayar === 'tunai') {
            $this->validateCompanyBalance($transaksiDo);
        }
        
        if ($transaksiDo->pembayaran_hutang > 0) {
            $this->handleHutangPenjual($transaksiDo);
        }
    }

    public function created(TransaksiDo $transaksiDo)
    {
        if ($transaksiDo->cara_bayar === 'belum dibayar' && $transaksiDo->sisa_bayar > 0) {
            $penjual = Penjual::find($transaksiDo->penjual_id);
            if ($penjual) {
                DebtService::increaseDebt(
                    $penjual,
                    $transaksiDo->sisa_bayar,
                    $transaksiDo,
                    "Hutang dari DO #{$transaksiDo->nomor}"
                );
            }
        }

        \App\Jobs\ProsesJurnalDo::dispatch($transaksiDo);

        // Kirim notifikasi Filament (in-app bell) hanya ke admin/pimpinan perusahaan yang sama
        // Kasir tidak mendapat in-app bell agar tidak menerima notif dari perusahaan lain
        $adminUsers = User::withoutGlobalScopes()
            ->active()
            ->where(function ($query) use ($transaksiDo) {
                // Hanya user dengan perusahaan_id yang sama (bukan pivot, karena pivot bisa lintas perusahaan)
                $query->where('perusahaan_id', $transaksiDo->perusahaan_id)
                    ->orWhereIn('email', ['superadmin@gmail.com', 'yondra@gmail.com']);
            })
            // Hanya admin/super_admin/pimpinan yang mendapat notifikasi in-app
            ->where(function ($q) {
                $q->whereHas('roles', function ($r) {
                    $r->whereIn('name', ['super_admin', 'admin', 'pimpinan']);
                })->orWhereIn('email', ['superadmin@gmail.com', 'yondra@gmail.com']);
            })
            ->get();

        Notification::make()
            ->title('Transaksi DO Baru')
            ->icon('heroicon-o-shopping-cart')
            ->body("DO #{$transaksiDo->nomor} oleh " . ($transaksiDo->penjual->nama ?? 'Penjual') . " senilai " . money($transaksiDo->sub_total, 'IDR'))
            ->color('success')
            ->data(['perusahaan_id' => $transaksiDo->perusahaan_id])
            ->actions([
                Action::make('lihat')
                    ->button()
                    ->url(\App\Filament\Resources\TransaksiDos\TransaksiDoResource::getUrl('edit', ['record' => $transaksiDo, 'tenant' => $transaksiDo->perusahaan]))
            ])
            ->sendToDatabase($adminUsers);

        // Kirim Push Notification Android (FCM)
        // Hanya dikirim ke admin/super_admin/pimpinan dari perusahaan yang sama.
        // Kasir tidak mendapat FCM push agar tidak menerima notif dari perusahaan lain.
        $inputUserId = Auth::id(); // Exclude kasir yang input
        $transaksiDo->loadMissing('perusahaan');
        $companyName = $transaksiDo->perusahaan?->name ?? 'Perusahaan';
        $title = "{$companyName} · 🚛 Transaksi DO Baru";
        $penjualNama = $transaksiDo->penjual?->nama ?? 'Penjual';
        $nominal = 'Rp ' . number_format($transaksiDo->sub_total, 0, ',', '.');
        $body = "DO #{$transaksiDo->nomor} · {$penjualNama} · {$nominal}";

        app(FcmService::class)->sendToEligibleUsers(
            perusahaanId: $transaksiDo->perusahaan_id,
            title: $title,
            body: $body,
            data: [
                'type'         => 'transaksi_do',
                'id'           => (string) $transaksiDo->id,
                'nomor'        => $transaksiDo->nomor,
                'perusahaan_id'=> (string) $transaksiDo->perusahaan_id,
            ],
            excludeUserId: $inputUserId,
        );
    }

    public function updating(TransaksiDo $transaksiDo)
    {
        // Kalkulasi ulang nilai sebelum update
        $this->prepareForSave($transaksiDo);

        // Reversal PembayaranHutang sebelumnya jika ada perubahan nominal
        $oldPembayaranHutang = $transaksiDo->getOriginal('pembayaran_hutang', 0);
        if ($oldPembayaranHutang != $transaksiDo->pembayaran_hutang) {
            \App\Models\PembayaranHutang::query()
                ->where('referensi_id', $transaksiDo->id)
                ->where('referensi_type', get_class($transaksiDo))
                ->delete();

            if ($transaksiDo->pembayaran_hutang > 0) {
                $this->handleHutangPenjual($transaksiDo);
            }
        }

        if ($transaksiDo->cara_bayar === 'tunai') {
            $this->validateCompanyBalance($transaksiDo);
        }
    }

    public function updated(TransaksiDo $transaksiDo)
    {
        \App\Jobs\ProsesJurnalDo::dispatch($transaksiDo);
    }

    public function deleted(TransaksiDo $transaksiDo)
    {
        // Hapus record pembayaran hutang yang terkait
        \App\Models\PembayaranHutang::query()
            ->where('referensi_id', $transaksiDo->id)
            ->where('referensi_type', get_class($transaksiDo))
            ->delete();

        if ($transaksiDo->pembayaran_hutang > 0) {
            // Ledger mutation for cancellation of payment
            DebtService::recordPayment(
                $transaksiDo->penjual,
                -$transaksiDo->pembayaran_hutang, // Negative nominal for reversal in ledger
                $transaksiDo,
                "Pembatalan bayar hutang DO #{$transaksiDo->nomor}"
            );
        }

        if ($transaksiDo->cara_bayar === 'belum dibayar' && $transaksiDo->sisa_bayar > 0) {
            // Ledger mutation for cancellation of debt
            DebtService::increaseDebt(
                $transaksiDo->penjual,
                -$transaksiDo->sisa_bayar,
                $transaksiDo,
                "Pembatalan DO belum dibayar #{$transaksiDo->nomor}"
            );
        }

        \App\Jobs\ProsesJurnalDo::dispatch($transaksiDo);
    }

    protected function validateRequiredFields(TransaksiDo $transaksiDo)
    {
        $required = ['penjual_id', 'tanggal', 'tonase', 'harga_satuan'];
        foreach ($required as $field) {
            if (!$transaksiDo->$field) {
                throw new \Exception("Field {$field} wajib diisi");
            }
        }
    }

    protected function handleHutangPenjual(TransaksiDo $transaksiDo)
    {
        $penjual = Penjual::lockForUpdate()->find($transaksiDo->penjual_id);
        if (!$penjual) throw new \Exception('Data penjual tidak ditemukan');

        if ($transaksiDo->pembayaran_hutang > $penjual->sisa_hutang) {
            throw new \Exception("Pembayaran hutang " . money($transaksiDo->pembayaran_hutang, 'IDR') . " melebihi sisa hutang " . money($penjual->sisa_hutang, 'IDR'));
        }

        // 1. Create PembayaranHutang record for the trait calculation
        \App\Models\PembayaranHutang::create([
            'tanggal' => $transaksiDo->tanggal,
            'nominal' => $transaksiDo->pembayaran_hutang,
            'tipe_nama' => 'penjual',
            'penjual_id' => $transaksiDo->penjual_id,
            'keterangan' => "Potong DO #{$transaksiDo->nomor}",
            'perusahaan_id' => $transaksiDo->perusahaan_id,
            'referensi_id' => $transaksiDo->id,
            'referensi_type' => get_class($transaksiDo),
        ]);

        // 2. Record mutation in ledger (no decrement on model anymore)
        DebtService::recordPayment(
            $penjual,
            $transaksiDo->pembayaran_hutang,
            $transaksiDo,
            "Pembayaran hutang via DO #{$transaksiDo->nomor}"
        );
        $transaksiDo->sisa_hutang_penjual = $penjual->fresh()->sisa_hutang;
    }

    protected function validateCompanyBalance(TransaksiDo $transaksiDo)
    {
        if (app()->runningInConsole()) return;
        
        // Cek apakah sisa_bayar > 0 sebelum validasi saldo
        if ($transaksiDo->sisa_bayar <= 0) return;

        $user = \Illuminate\Support\Facades\Auth::user();
        // Jika user adalah Admin/SuperAdmin, abaikan validasi saldo (boleh minus)
        if ($user && method_exists($user, 'isAdminOrSuperAdmin') && $user->isAdminOrSuperAdmin()) {
            return;
        }

        $perusahaan = Perusahaan::lockForUpdate()->find($transaksiDo->perusahaan_id);
        if ($perusahaan && $perusahaan->saldo < $transaksiDo->sisa_bayar) {
            throw new \Exception("Saldo perusahaan tidak mencukupi untuk pembayaran tunai (Saldo: " . money($perusahaan->saldo, 'IDR') . "). Transaksi hanya bisa dilanjutkan oleh Admin.");
        }
    }

    protected function prepareForSave(TransaksiDo $transaksiDo)
    {
        if (!$transaksiDo->nomor) {
            $transaksiDo->nomor = TransaksiDo::generateMonthlyNumber($transaksiDo->tanggal, $transaksiDo->perusahaan_id);
        }

        // Pastikan tidak ada nilai null untuk field database yang non-nullable
        $transaksiDo->upah_bongkar = $transaksiDo->upah_bongkar ?? 0;
        $transaksiDo->biaya_lain = $transaksiDo->biaya_lain ?? 0;
        $transaksiDo->pembayaran_hutang = $transaksiDo->pembayaran_hutang ?? 0;

        $transaksiDo->sub_total = (float)$transaksiDo->tonase * (float)$transaksiDo->harga_satuan;
        $komponenPengurangan = (float)$transaksiDo->upah_bongkar + (float)$transaksiDo->biaya_lain + (float)$transaksiDo->pembayaran_hutang;
        $transaksiDo->sisa_bayar = max(0, $transaksiDo->sub_total - $komponenPengurangan);

        // Record penambahan hutang jika cara_bayar = belum dibayar
        $penjual = Penjual::find($transaksiDo->penjual_id);
        
        if ($transaksiDo->cara_bayar === 'belum dibayar' && $transaksiDo->sisa_bayar > 0 && !$transaksiDo->exists) {
            // Kita catat saat create, sehingga hutang awal bertambah.
            // Tapi karena Observer memanggil ini sebelum create (creating),
            // kita harus update nanti di created() atau di layanan tersendiri.
        }

        // Pastikan sisa_hutang_penjual terisi (snapshot saat transaksi terjadi)
        if (!$transaksiDo->sisa_hutang_penjual) {
            $transaksiDo->sisa_hutang_penjual = ($penjual?->sisa_hutang ?? 0) - (float)$transaksiDo->pembayaran_hutang;
            if ($transaksiDo->cara_bayar === 'belum dibayar') {
                $transaksiDo->sisa_hutang_penjual += $transaksiDo->sisa_bayar;
            }
        }
    }
}
