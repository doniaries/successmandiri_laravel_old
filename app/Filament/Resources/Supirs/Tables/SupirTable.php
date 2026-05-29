<?php

namespace App\Filament\Resources\Supirs\Tables;

use Filament\Tables\Table;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\CreateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;

use Filament\Tables\Filters\Filter;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use App\Actions\Finance\ProcessDebtPayment;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class SupirTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->recordAction(ViewAction::class)
            ->columns([
                TextColumn::make('nama')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('alamat')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('telepon')
                    ->searchable(),

                TextColumn::make('sisa_hutang_sum')
                    ->label('Sisa Hutang')
                    ->numeric(0, ',', '.')
                    ->prefix('Rp ')
                    ->sortable()
                    ->color(fn($state) => $state > 0 ? 'danger' : 'success')
                    ->weight('bold'),

                ToggleColumn::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([

                Filter::make('has_hutang')
                    ->query(fn(Builder $query): Builder => $query->onlyHasHutang()->orderBy('sisa_hutang_sum', 'desc'))
                    ->label('Ada Hutang')
                    ->toggle()
            ])
            ->headerActions([
                CreateAction::make()
                    ->icon('heroicon-o-plus')
                    ->label('Tambah Supir'),
            ])
            ->actions([
                Action::make('bayar_hutang')
                    ->label('Bayar Hutang')
                    ->button()
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn($record) => $record->sisa_hutang > 0)
                    ->form([
                        TextInput::make('sisa_hutang_info')
                            ->label('Sisa Hutang Saat Ini')
                            ->disabled()
                            ->dehydrated(false)
                            ->prefix('Rp')
                            ->default(fn($record) => number_format($record->sisa_hutang, 0, ',', '.')),
                        TextInput::make('nominal')
                            ->label('Nominal Pembayaran')
                            ->currencyMask(thousandSeparator: '.', decimalSeparator: ',', precision: 0)
                            ->required()
                            ->prefix('Rp')
                            ->default(null)
                            ->placeholder('Masukkan nominal pembayaran')
                            ->debounce(500),
                        DatePicker::make('tanggal')
                            ->label('Tanggal Pembayaran')
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->default(now())
                            ->required(),
                        Select::make('cara_pembayaran')
                            ->label('Cara Pembayaran')
                            ->options([
                                'tunai' => 'Tunai',
                                'transfer' => 'Transfer Bank',
                            ])
                            ->default('tunai')
                            ->required(),
                        TextInput::make('keterangan')
                            ->label('Keterangan')
                            ->placeholder('Opsional')
                            ->debounce(500),
                    ])
                    ->action(function ($record, array $data) {
                        try {
                            app(ProcessDebtPayment::class)->execute(
                                $record,
                                (float) $data['nominal'],
                                $data['tanggal'],
                                $data['cara_pembayaran'],
                                $data['keterangan']
                            );

                            Notification::make()
                                ->title('Pembayaran Berhasil')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Error')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('tambah_hutang')
                    ->label('Tambah Hutang')
                    ->icon('heroicon-o-plus-circle')
                    ->color('warning')
                    ->schema([
                        TextInput::make('sisa_hutang_info')
                            ->label('Hutang Saat Ini')
                            ->disabled()
                            ->dehydrated(false)
                            ->prefix('Rp')
                            ->default(fn($record) => number_format($record->sisa_hutang, 0, ',', '.')),
                        TextInput::make('nominal')
                            ->label('Nominal Tambahan Hutang')
                            ->currencyMask(thousandSeparator: '.', decimalSeparator: ',', precision: 0)
                            ->required()
                            ->prefix('Rp')
                            ->default(null)
                            ->placeholder('Masukkan nominal penambahan')
                            ->debounce(500),
                        TextInput::make('keterangan')
                            ->label('Keterangan')
                            ->required()
                            ->placeholder('Alasan penambahan hutang')
                            ->debounce(500),
                    ])
                    ->action(function ($record, array $data) {
                        try {
                            \App\Services\DebtService::increaseDebt(
                                $record,
                                (float) $data['nominal'],
                                null,
                                $data['keterangan']
                            );

                            Notification::make()
                                ->title('Berhasil Menambah Hutang')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Error')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->before(function ($record, DeleteAction $action) {
                        if (Auth::user()?->isSuperAdmin()) {
                            return;
                        }
                        if ($record->sisa_hutang > 0) {
                            Notification::make()
                                ->title('Hapus Dibatalkan')
                                ->body("Data " . class_basename($record) . " ({$record->nama}) tidak bisa dihapus karena masih memiliki sisa hutang sebesar " . money($record->sisa_hutang, 'IDR'))
                                ->danger()
                                ->send();

                            $action->halt();
                        }

                        if ($record->transaksiDo()->exists() || $record->pinjaman()->exists()) {
                            Notification::make()
                                ->title('Hapus Dibatalkan')
                                ->body("Data Supir ({$record->nama}) tidak bisa dihapus karena sudah memiliki riwayat transaksi. Silakan non-aktifkan saja statusnya.")
                                ->danger()
                                ->send();

                            $action->halt();
                        }
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function (DeleteBulkAction $action, \Illuminate\Support\Collection $records) {
                            if (Auth::user()?->isSuperAdmin()) {
                                return;
                            }
                            foreach ($records as $record) {
                                if ($record->sisa_hutang > 0 || $record->transaksiDo()->exists() || $record->pinjaman()->exists()) {
                                    Notification::make()
                                        ->title('Hapus Bulk Dibatalkan')
                                        ->body("Beberapa data yang Anda pilih tidak dapat dihapus karena masih memiliki hutang atau riwayat transaksi.")
                                        ->danger()
                                        ->send();

                                    $action->halt();
                                }
                            }
                        })
                        ->requiresConfirmation(),

                ]),
            ])
            ->striped()
            ->paginated([10, 25, 50, 100])
            ->poll(null);
    }
}
