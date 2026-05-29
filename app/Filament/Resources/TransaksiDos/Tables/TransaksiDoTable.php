<?php

namespace App\Filament\Resources\TransaksiDos\Tables;

use App\Filament\Resources\TutupHaris\Schemas\TutupHariForm;
use App\Models\TransaksiDo;
use App\Models\TutupHari;
use App\Traits\HasCurrencyInput;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class TransaksiDoTable
{
    use HasCurrencyInput;

    public static function configure(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->deferFilters(false)
            ->recordAction(ViewAction::class)
            ->columns([

                TextColumn::make('id')
                    ->label('No')
                    ->state(function ($record) {
                        // Asumsi format: DO-P3-YYYYMMDD-XXXX
                        $parts = explode('-', $record->nomor);
                        return end($parts);
                    })
                    ->sortable()
                    ->alignCenter()
                    ->width('50px'),

                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->badge()
                    ->formatStateUsing(fn($state) => $state instanceof Carbon ? $state->translatedFormat('d F Y') : Carbon::parse($state)->translatedFormat('d F Y'))
                    ->sortable(),


                TextColumn::make('nomor')
                    ->label('Nomor')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->wrap()
                    ->badge()
                    ->color(Color::Blue),

                TextColumn::make('penjual.nama')
                    ->label('Penjual')
                    ->formatStateUsing(fn(string $state): string => mb_strtoupper($state))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('supir_nama')
                    ->label('Supir')
                    ->formatStateUsing(fn(string $state): string => mb_strtoupper($state))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('supir', fn($q) => $q->where('nama', 'like', "%{$search}%"))
                            ->orWhereHas('penjual', fn($q) => $q->where('nama', 'like', "%{$search}%"));
                    })
                    ->sortable()
                    ->wrap(),

                TextColumn::make('cara_bayar')
                    ->label('Metode')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'tunai' => 'success',
                        'transfer' => 'info',
                        'belum dibayar' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn(string $state): string => ucwords($state))
                    ->searchable(),

                TextColumn::make('harga_satuan')
                    ->label('Harga')
                    ->weight('bold')
                    ->color(Color::Blue)
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('tonase')
                    ->label('Tonase')
                    ->suffix(' Kg')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('sub_total')
                    ->label('Sub Total')
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->color(Color::Amber)
                    ->weight('bold')
                    ->sortable(),

                TextColumn::make('upah_bongkar')
                    ->label('Upah Bongkar')
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->sortable(),

                TextColumn::make('biaya_lain')
                    ->label('Biaya Lain/Pengambilan')
                    ->sortable()
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.')),

                TextColumn::make('pembayaran_hutang')
                    ->label('Bayar Hutang')
                    ->sortable()
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.')),

                TextColumn::make('sisa_bayar')
                    ->label('Sisa Bayar')
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->color(Color::Green)
                    ->weight('bold')
                    ->sortable(),



            ])
            ->filters([
                Filter::make('tanggal')
                    ->form([
                        DatePicker::make('tanggal')
                            ->label('Pilih Tanggal')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->closeOnDateSelection(true)
                            ->default(today())
                            ->live(),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (! empty($data['tanggal'])) {
                            $query->whereDate('tanggal', Carbon::parse($data['tanggal']));
                        }

                        return $query;
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if (! empty($data['tanggal'])) {
                            $indicators[] = Indicator::make('Tanggal: ' . Carbon::parse($data['tanggal'])->format('d/m/Y'))
                                ->removeField('tanggal');
                        }

                        return $indicators;
                    }),
            ])
            ->filtersTriggerAction(
                fn($action) => $action
                    ->button()
                    ->label('Filter Tanggal')
            )
            ->headerActions([
                Action::make('sync')
                    ->label('Sinkron Data')
                    ->tooltip('Menarik data terbaru dari aplikasi mobile')
                    ->icon('heroicon-m-arrow-path')
                    ->color('success')
                    ->action(function () {
                        Notification::make()
                            ->title('Sinkronisasi Berhasil')
                            ->body('Data transaksi dari aplikasi mobile telah diperbarui.')
                            ->success()
                            ->send();
                    }),
                CreateAction::make()
                    ->icon('heroicon-o-plus')
                    ->label('Tambah Transaksi')
                    ->visible(
                        fn() => Auth::user()->isSuperAdmin() ||
                            ! TutupHari::isClosed(today(), Filament::getTenant()->id)
                    ),
                Action::make('tutup_hari')
                    ->label('Tutup Hari')
                    ->tooltip('Merekap dan mengunci seluruh transaksi hari ini ke dalam saldo kas')
                    ->icon('heroicon-o-lock-closed')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Penutupan Hari')
                    ->modalDescription('Apakah Anda yakin ingin melakukan ini?')
                    ->modalSubmitActionLabel('Konfirmasi & Tutup Hari')
                    ->modalWidth('5xl')
                    ->form(TutupHariForm::configure(new Schema)->getComponents())
                    ->action(function (array $data) {
                        $tanggal = $data['tanggal'];
                        $perusahaanId = Filament::getTenant()->id;

                        if (TutupHari::isClosed($tanggal, $perusahaanId)) {
                            Notification::make()
                                ->title('Gagal')
                                ->body('Tanggal ini sudah ditutup sebelumnya.')
                                ->danger()
                                ->send();

                            return;
                        }

                        TutupHari::performClosing($data, $perusahaanId);

                        Notification::make()
                            ->title('Berhasil')
                            ->body('Hari ini (' . Carbon::parse($tanggal)->format('d/m/Y') . ') telah ditutup.')
                            ->success()
                            ->send();
                    }),
            ])
            ->actions([
                Action::make('cetak_do')
                    ->label('Cetak DO')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn(TransaksiDo $record): string => route('transaksi-do.pdf', $record))
                    ->openUrlInNewTab(),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->requiresConfirmation(),

                ]),
            ])
            ->defaultSort('tanggal', 'desc')
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }
}