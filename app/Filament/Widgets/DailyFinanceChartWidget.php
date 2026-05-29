<?php

namespace App\Filament\Widgets;

use App\Models\{TransaksiDo, TransaksiOperasional, JurnalKeuangan};
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Livewire\Attributes\On;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class DailyFinanceChartWidget extends ChartWidget
{
    use InteractsWithPageFilters;

    public static function shouldRegister(): bool
    {
        return false;
    }

    protected static ?int $sort = 3;
    protected int | string | array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        $selectedDate = $this->filters['tanggal'] ?? null;
        $date = $selectedDate ? Carbon::parse($selectedDate) : Carbon::today();
        $dateLabel = $date->isToday() ? 'Hari Ini' : $date->translatedFormat('d F Y');
        
        return "Grafik Keuangan ({$dateLabel})";
    }

    #[On('refresh-widgets')]
    public function refresh(): void
    {
        // Memaksa Livewire untuk merender ulang widget ini
    }

    protected function getData(): array
    {
        $tenantId = Filament::getTenant()->id;
        $selectedDate = $this->filters['tanggal'] ?? null;
        $date = $selectedDate ? Carbon::parse($selectedDate) : Carbon::today();

        // Single query to get all hourly data for the selected date
        $stats = JurnalKeuangan::query()
            ->where('perusahaan_id', $tenantId)
            ->whereDate('tanggal', $date)
            ->select([
                DB::raw('HOUR(tanggal) as hour'),
                'jenis_transaksi',
                DB::raw('SUM(nominal) as total')
            ])
            ->groupBy('hour', 'jenis_transaksi')
            ->get();

        $hourlyData = collect(range(0, 23))->map(function ($hour) use ($stats) {
            $hourStats = $stats->where('hour', $hour);
            
            $income = (float) $hourStats->where('jenis_transaksi', 'Pemasukan')->first()?->total ?? 0;
            $expense = (float) $hourStats->where('jenis_transaksi', 'Pengeluaran')->first()?->total ?? 0;
            $profit = $income - $expense;

            return [
                'hour' => str_pad((string)$hour, 2, '0', STR_PAD_LEFT) . ':00',
                'income' => $income,
                'expense' => $expense,
                'profit' => $profit,
            ];
        });

        // Log data untuk pemantauan realtime via Pail atau Laravel Log
        \Illuminate\Support\Facades\Log::info("Chart Update [{$tenantId}]: " . now()->format('H:i:s'), [
            'pemasukan_hari_ini' => number_format($hourlyData->sum('income'), 0, ',', '.'),
            'pengeluaran_hari_ini' => number_format($hourlyData->sum('expense'), 0, ',', '.'),
            'profit_hari_ini' => number_format($hourlyData->sum('profit'), 0, ',', '.'),
        ]);

        return [
            'datasets' => [
                [
                    'label' => 'Pemasukan',
                    'data' => $hourlyData->pluck('income')->toArray(),
                    'borderColor' => '#10B981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
                [
                    'label' => 'Pengeluaran',
                    'data' => $hourlyData->pluck('expense')->toArray(),
                    'borderColor' => '#EF4444',
                    'backgroundColor' => 'rgba(239, 68, 68, 0.1)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
                [
                    'label' => 'Keuntungan',
                    'data' => $hourlyData->pluck('profit')->toArray(),
                    'borderColor' => '#3B82F6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
            ],
            'labels' => $hourlyData->pluck('hour')->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                ],
                'tooltip' => [
                    'enabled' => true,
                    'mode' => 'index',
                    'intersect' => false,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'callback' => '(value) => "Rp " + new Intl.NumberFormat("id-ID", { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(value)',
                    ],
                ],
            ],
            'elements' => [
                'line' => [
                    'fill' => true,
                ],
                'point' => [
                    'radius' => 4,
                    'hoverRadius' => 6,
                ],
            ],
            'interaction' => [
                'intersect' => false,
                'mode' => 'index',
            ],
            'responsive' => true,
            'maintainAspectRatio' => false,
        ];
    }
}
