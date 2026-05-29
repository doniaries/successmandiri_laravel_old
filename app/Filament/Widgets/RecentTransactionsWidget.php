<?php

namespace App\Filament\Widgets;

use App\Models\TransaksiDo;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Filament\Notifications\Notification;
use Filament\Facades\Filament;
use Livewire\Attributes\On;
use Filament\Support\Colors\Color;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Carbon\Carbon;

class RecentTransactionsWidget extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        $selectedDate = $this->filters['tanggal'] ?? null;
        $date = $selectedDate ? Carbon::parse($selectedDate) : Carbon::today();
        $dateLabel = $date->isToday() ? 'Hari Ini' : $date->translatedFormat('d F Y');
        
        return "Log Transaksi DO Terbaru ({$dateLabel})";
    }

    #[On('refresh-widgets')]
    public function refresh(): void
    {
        // Method ini dipicu oleh tombol sinkron untuk merender ulang tabel
    }

    public function table(Table $table): Table
    {
        $tenantId = Filament::getTenant()?->id;
        $selectedDate = $this->filters['tanggal'] ?? null;
        $date = $selectedDate ? Carbon::parse($selectedDate) : Carbon::today();

        return $table
            ->query(
                TransaksiDo::query()
                    ->where('perusahaan_id', $tenantId)
                    ->whereDate('tanggal', $date)
                    ->latest('created_at')
                    ->limit(10)
            )
            ->columns([
                Tables\Columns\TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('nomor')
                    ->label('Nomor')
                    ->badge()
                    ->color(Color::Blue),

                Tables\Columns\TextColumn::make('penjual.nama')
                    ->label('Penjual')
                    ->formatStateUsing(fn(string $state): string => mb_strtoupper($state))
                    ->wrap(),

                Tables\Columns\TextColumn::make('supir.nama')
                    ->label('Supir')
                    ->formatStateUsing(fn(string $state): string => mb_strtoupper($state))
                    ->wrap(),

                Tables\Columns\TextColumn::make('tonase')
                    ->label('Tonase')
                    ->suffix(' Kg')
                    ->numeric()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('harga_satuan')
                    ->label('Harga')
                    ->money('IDR')
                    ->color(Color::Blue),

                Tables\Columns\TextColumn::make('sub_total')
                    ->label('Sub Total')
                    ->money('IDR')
                    ->color(Color::Amber)
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('sisa_bayar')
                    ->label('Sisa Bayar')
                    ->money('IDR')
                    ->color(Color::Green)
                    ->weight('bold'),
            ])
            ->headerActions([
                \Filament\Actions\Action::make('sync')
                    ->label('Sinkron Sekarang')
                    ->tooltip('Menarik data terbaru dari server (Hasil input Flutter)')
                    ->icon('heroicon-m-arrow-path')
                    ->color('success')
                    ->action(function () {
                        $this->dispatch('refresh-widgets');
                        
                        Notification::make()
                            ->title('Sinkronisasi Dashboard')
                            ->body('Data berhasil diperbarui sesuai transaksi terbaru.')
                            ->success()
                            ->send();
                    })
            ])
            ->paginated(false)
            ->emptyStateHeading('Belum ada transaksi DO hari ini')
            ->emptyStateDescription('Transaksi DO yang diinput melalui aplikasi Flutter akan muncul di sini.');
    }
}
