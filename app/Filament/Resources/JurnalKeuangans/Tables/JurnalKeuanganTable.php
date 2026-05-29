<?php

namespace App\Filament\Resources\JurnalKeuangans\Tables;



use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;

use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Section as FormSection;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid as FormGrid;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Actions\ViewAction;
use Filament\Actions\Action;
use Illuminate\Support\HtmlString;
use Illuminate\Database\Eloquent\Builder;

class JurnalKeuanganTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->deferFilters(false)
            ->columns([
                TextColumn::make('tanggal')
                    ->dateTime('d F Y H:i')
                    ->label('Tanggal Transaksi')
                    ->sortable(),
                TextColumn::make('jenis_transaksi')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Pemasukan' => 'success',
                        'Pengeluaran' => 'danger',
                        default => 'primary',
                    })
                    ->searchable(),

                TextColumn::make('sub_kategori')
                    ->searchable(),
                TextColumn::make('nominal')
                    ->numeric(0, ',', '.')
                    ->prefix('Rp ')
                    ->sortable(),
                TextColumn::make('pihak_terkait')
                    ->label('Nama')
                    ->formatStateUsing(function ($record) {
                        return match ($record->tipe_pihak?->value) {
                            'supir' => $record->supir?->nama ?? $record->pihak_terkait,
                            'pekerja' => $record->pekerja?->nama ?? $record->pihak_terkait,
                            'penjual' => $record->penjual?->nama ?? $record->pihak_terkait,
                            'user' => $record->user?->name ?? $record->pihak_terkait,
                            default => $record->pihak_terkait
                        };
                    })
                    ->searchable([
                        'pihak_terkait',
                    ])
                    ->badge(),
                TextColumn::make('tipe_pihak')
                    ->label('Tipe')
                    ->formatStateUsing(fn($state) => $state?->getLabel())
                    ->badge()
                    ->searchable(),

                TextColumn::make('cara_pembayaran')
                    ->searchable(),
            ])
            ->headerActions([
                Action::make('cetakLaporan')
                    ->label('Cetak Laporan')
                    ->icon('heroicon-o-printer')
                    ->color('primary')
                    ->modalHeading('Cetak Laporan Keuangan')
                    ->modalDescription('Silakan pilih rentang tanggal laporan yang ingin dicetak.')
                    ->modalSubmitActionLabel('Cetak / Download PDF')
                    ->modalWidth('6xl')
                    ->mountUsing(function ($form, $livewire) {
                        $filteredDate = null;
                        if (method_exists($livewire, 'getTableFilterState')) {
                            $filteredDate = $livewire->getTableFilterState('tanggal')['tanggal'] ?? null;
                        } else {
                            $filteredDate = $livewire->tableFilters['tanggal']['tanggal'] ?? null;
                        }
                        $defaultDate = $filteredDate ? \Carbon\Carbon::parse($filteredDate)->format('Y-m-d') : now()->format('Y-m-d');
                        $form->fill([
                            'tanggal' => $defaultDate,
                        ]);
                    })
                    ->form([
                        FormGrid::make(1)
                            ->schema([
                                DatePicker::make('tanggal')
                                    ->label('Pilih Tanggal')
                                    ->default(function ($livewire) {
                                        $filteredDate = $livewire->tableFilters['tanggal']['tanggal'] ?? null;
                                        return $filteredDate ? \Carbon\Carbon::parse($filteredDate) : now();
                                    })
                                    ->displayFormat('d/m/Y')
                                    ->format('Y-m-d')
                                    ->native(false)
                                    ->live()
                                    ->required(),
                            ]),

                        FormSection::make('Pratinjau Laporan')
                            ->description('Hasil cetak akan terlihat seperti di bawah ini')
                            ->schema([
                                Placeholder::make('pdf_preview')
                                    ->hiddenLabel()
                                    ->content(function (Get $get) {
                                        $tanggal = $get('tanggal') ?? date('Y-m-d');
                                        $reportType = 'semua';

                                        $url = route('jurnal-keuangan.rekap', [
                                            'start_date' => $tanggal,
                                            'end_date' => $tanggal,
                                            'rentang' => 'custom',
                                            'report_type' => $reportType,
                                            'perusahaan_id' => \Filament\Facades\Filament::getTenant()?->id,
                                            't' => time()
                                        ]);

                                        return new HtmlString("
                                            <div class='w-full border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-xl overflow-hidden bg-white dark:bg-gray-900 shadow-inner' style='height: 750px;'>
                                                <embed src='{$url}#toolbar=1&navpanes=0&scrollbar=1' type='application/pdf' width='100%' height='100%' />
                                            </div>
                                            <div class='mt-2 text-center text-xs text-gray-500'>
                                                Tips: Gunakan tombol print di pojok kanan atas pratinjau untuk mencetak langsung.
                                            </div>
                                        ");
                                    }),
                            ])
                            ->collapsible(),
                    ])
                    ->action(function (array $data) {
                        return redirect()->to(route('jurnal-keuangan.rekap', [
                            'start_date' => $data['tanggal'],
                            'end_date' => $data['tanggal'],
                            'rentang' => 'custom',
                            'report_type' => 'semua',
                            'perusahaan_id' => \Filament\Facades\Filament::getTenant()?->id,
                            'download' => 1
                        ]));
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Filter::make('tanggal')
                    ->form([
                        DatePicker::make('tanggal')
                            ->label('Pilih Tanggal')
                            ->displayFormat('d/m/Y')
                            ->format('Y-m-d')
                            ->native(false)
                            ->closeOnDateSelection(true)
                            ->default(today())
                            ->live()
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (!empty($data['tanggal'])) {
                            $query->whereDate('tanggal', \Carbon\Carbon::parse($data['tanggal']));
                        }
                        return $query;
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if (! empty($data['tanggal'])) {
                            $indicators[] = \Filament\Tables\Filters\Indicator::make('Tanggal: ' . \Carbon\Carbon::parse($data['tanggal'])->format('d/m/Y'))
                                ->removeField('tanggal');
                        }
                        return $indicators;
                    }),
            ])
            ->filtersTriggerAction(
                fn ($action) => $action
                    ->button()
                    ->label('Filter Tanggal')
            )
            ->recordAction(ViewAction::class)
            ->actions([
                ViewAction::make(),
                Action::make('previewKwitansi')
                    ->label('Pratinjau')
                    ->icon('heroicon-o-document-magnifying-glass')
                    ->color('warning')
                    ->modalHeading('Pratinjau Kwitansi DO')
                    ->modalWidth('5xl')
                    ->visible(fn($record) => $record->kategori === 'DO' && $record->referensi_id)
                    ->modalSubmitActionLabel('Download PDF')
                    ->schema([
                        Placeholder::make('pdf_kwitansi')
                            ->label('Kwitansi DO')
                            ->content(function ($record) {
                                $url = route('transaksi-do.pdf', ['id' => $record->referensi_id]);
                                return new HtmlString("
                                    <div style='width: 100%; border: 1px solid #444; border-radius: 8px; overflow: hidden;'>
                                        <iframe src='{$url}' style='width: 100%; height: 60vh; border: none;'></iframe>
                                    </div>
                                ");
                            }),
                    ])
                    ->action(function ($record) {
                        return redirect()->to(route('transaksi-do.pdf', ['id' => $record->referensi_id, 'download' => 1]));
                    }),
            ])
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }
}
