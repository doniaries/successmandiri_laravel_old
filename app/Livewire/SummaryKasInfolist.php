<?php

namespace App\Livewire;

use App\Models\Perusahaan;
use App\Models\TransaksiDo;
use App\Models\TutupHari;
use App\Models\TransaksiOperasional;
use App\Models\JurnalKeuangan;
use Filament\Facades\Filament;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Enums\TextSize;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class SummaryKasInfolist extends Component implements HasForms, HasSchemas
{
    use InteractsWithForms, InteractsWithSchemas {
        InteractsWithSchemas::getCachedSchemas insteadof InteractsWithForms;
    }

    /** @var string|null */
    public $tanggal;

    public function mount($tanggal = null)
    {
        if (is_callable($tanggal)) {
            try {
                $this->tanggal = $tanggal();
            } catch (\TypeError $e) {
                $this->tanggal = today()->toDateString();
            }
        } else {
            $this->tanggal = $tanggal ?: today()->toDateString();
        }
    }

    public function getData(): array
    {
        $perusahaan = Filament::getTenant();
        $perusahaanId = $perusahaan->id;
        $tanggal = $this->tanggal;

        $startOfDay = \Carbon\Carbon::parse($tanggal)->startOfDay()->toDateTimeString();
        $endOfDay = \Carbon\Carbon::parse($tanggal)->endOfDay()->toDateTimeString();

        // 1. Data DO (Combined Count and Sum)
        $doStats = DB::table('transaksi_do')
            ->where('perusahaan_id', '=', $perusahaanId, 'and')
            ->where('tanggal', '>=', $startOfDay)
            ->where('tanggal', '<=', $endOfDay)
            ->selectRaw('COUNT(*) as count, SUM(sub_total) as total')
            ->first();

        // 2. Data Operasional (Combined Count and Sum)
        $opStats = DB::table('transaksi_operasional')
            ->where('perusahaan_id', '=', $perusahaanId, 'and')
            ->where('tanggal', '>=', $startOfDay)
            ->where('tanggal', '<=', $endOfDay)
            ->selectRaw('COUNT(*) as count, SUM(nominal) as total')
            ->first();

        // 3. Rekonsiliasi Kas (Combined Pemasukan and Pengeluaran)
        $jurnalStats = DB::table('jurnal_keuangan')
            ->where('perusahaan_id', '=', $perusahaanId, 'and')
            ->where('tanggal', '>=', $startOfDay)
            ->where('tanggal', '<=', $endOfDay)
            ->where('mempengaruhi_kas', '=', true, 'and')
            ->selectRaw("
                SUM(CASE WHEN jenis_transaksi = 'Pemasukan' THEN nominal ELSE 0 END) as masuk,
                SUM(CASE WHEN jenis_transaksi = 'Pengeluaran' THEN nominal ELSE 0 END) as keluar
            ")
            ->first();

        $masuk = (float) ($jurnalStats->masuk ?? 0);
        $keluar = (float) ($jurnalStats->keluar ?? 0);

        // Saldo Awal: Ambil dari saldo_akhir_fisik TutupHari sebelumnya
        $lastClosing = TutupHari::query()
            ->where('perusahaan_id', $perusahaanId)
            ->where('tanggal', '<', $tanggal)
            ->latest('tanggal')
            ->first();

        if ($lastClosing) {
            $saldoAwal = (float) $lastClosing->saldo_akhir_fisik;
        } else {
            // Jika belum pernah tutup hari, ambil saldo perusahaan saat ini - net hari ini
            $perusahaanModel = Perusahaan::query()->find($perusahaanId);
            $saldoAwal = ($perusahaanModel?->saldo ?? 0) - ($masuk - $keluar);
        }

        return [
            'nama_perusahaan' => $perusahaan->name,
            'nama_kasir' => $perusahaan->kasir?->name ?? $perusahaan->nama_kasir ?? \Filament\Facades\Filament::auth()->user()->name,
            'tanggal_display' => \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y'),
            'do_count' => $doStats->count ?? 0,
            'do_total' => $doStats->total ?? 0,
            'op_count' => $opStats->count ?? 0,
            'op_total' => $opStats->total ?? 0,
            'total_masuk' => $masuk,
            'total_keluar' => $keluar,
            'saldo_awal' => $saldoAwal,
            'saldo_sistem' => $saldoAwal + $masuk - $keluar,
        ];
    }

    public function schema(Schema $schema): Schema
    {
        return $schema
            ->state($this->getData())
            ->schema([
                Section::make('Informasi Penutupan')
                    ->icon('heroicon-o-information-circle')
                    ->compact()
                    ->schema([
                        TextEntry::make('nama_perusahaan')
                            ->label('Perusahaan')
                            ->weight('bold')
                            ->color('primary'),
                        TextEntry::make('tanggal_display')
                            ->label('Tanggal Tutup')
                            ->weight('bold'),
                        TextEntry::make('nama_kasir')
                            ->label('Kasir')
                            ->weight('bold'),
                    ])->columns(3),

                Section::make('Ringkasan Transaksi')
                    ->description('Rekapitulasi operasional harian.')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->schema([
                        TextEntry::make('do_count')
                            ->label('Total DO')
                            ->suffix(' Transaksi'),
                        TextEntry::make('do_total')
                            ->label('Nilai DO')
                            ->numeric(0, ',', '.')
                            ->prefix('Rp ')
                            ->weight('bold'),
                        TextEntry::make('op_count')
                            ->label('Total Operasional')
                            ->suffix(' Transaksi'),
                        TextEntry::make('op_total')
                            ->label('Nilai Operasional')
                            ->numeric(0, ',', '.')
                            ->prefix('Rp ')
                            ->weight('bold'),
                    ])->columns(2),

                Section::make('Rekonsiliasi Kas Tunai')
                    ->description('Perhitungan arus kas masuk dan keluar sistem.')
                    ->icon('heroicon-o-calculator')
                    ->schema([
                        TextEntry::make('saldo_awal')
                            ->label('Saldo Awal')
                            ->numeric(0, ',', '.')
                            ->prefix('Rp '),
                        TextEntry::make('total_masuk')
                            ->label('Total Pemasukan')
                            ->color('success')
                            ->numeric(0, ',', '.')
                            ->prefix('Rp '),
                        TextEntry::make('total_keluar')
                            ->label('Total Pengeluaran')
                            ->color('danger')
                            ->numeric(0, ',', '.')
                            ->prefix('Rp '),
                        TextEntry::make('saldo_sistem')
                            ->label('SALDO AKHIR')
                            ->numeric(0, ',', '.')
                            ->prefix('Rp ')
                            ->size(TextSize::Large)
                            ->weight('black')
                            ->color('primary'),
                    ])->columns(2),
            ]);
    }

    public function render()
    {
        return view('livewire.summary-kas-infolist');
    }
}
