<?php

namespace App\Filament\Resources\TransaksiOperasionals\Tables;

use Filament\Tables\Table;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\CreateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;


class TransaksiOperasionalTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->deferFilters(false)
            ->recordAction(ViewAction::class)
            ->columns([
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->dateTime('d F Y H:i')
                    ->sortable(),

                TextColumn::make('operasional')
                    ->label('Jenis')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'pemasukan' => 'success',
                        'pengeluaran' => 'danger',
                        default => 'gray'
                    }),

                TextColumn::make('kategori')
                    ->label('Kategori')
                    ->formatStateUsing(fn($record) => $record->kategoriLabel)
                    ->searchable(),

                TextColumn::make('nama')
                    ->label('Pihak Terkait')
                    ->formatStateUsing(fn($state) => $state ? mb_strtoupper($state) : '-')
                    ->placeholder('-')
                    ->searchable(['pihak_id', 'pihak_type']),

                // TextColumn::make('user.name')
                //     ->label('Pencatat')
                //     ->placeholder('-')
                //     ->searchable()
                //     ->sortable(),

                TextColumn::make('nominal')
                    ->label('Nominal')
                    ->numeric(0, ',', '.')
                    ->prefix('Rp ')
                    ->alignRight()
                    ->sortable()
                    ->sortable(),
                TextColumn::make('keterangan')
                    ->label('Keterangan'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('operasional')
                    ->options([
                        'pemasukan' => 'Pemasukan',
                        'pengeluaran' => 'Pengeluaran',
                    ]),

                \Filament\Tables\Filters\Filter::make('tanggal')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('tanggal')
                            ->label('Pilih Tanggal')
                            ->displayFormat('d/m/Y')
                            ->format('Y-m-d')
                            ->native(false)
                            ->closeOnDateSelection(true)
                            ->default(today())
                            ->live(),
                    ])
                    ->query(function (\Illuminate\Database\Eloquent\Builder $query, array $data): \Illuminate\Database\Eloquent\Builder {
                        if (!empty($data['tanggal'])) {
                            $query->whereDate('tanggal', \Carbon\Carbon::parse($data['tanggal']));
                        }
                        return $query;
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if (!empty($data['tanggal'])) {
                            $indicators[] = \Filament\Tables\Filters\Indicator::make('Tanggal: ' . \Carbon\Carbon::parse($data['tanggal'])->translatedFormat('d F Y'))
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
                \Filament\Actions\Action::make('sync')
                    ->label('Sinkron Data')
                    ->tooltip('Menarik data terbaru dari aplikasi mobile')
                    ->icon('heroicon-m-arrow-path')
                    ->color('success')
                    ->action(function () {
                        \Filament\Notifications\Notification::make()
                            ->title('Sinkronisasi Berhasil')
                            ->body('Data operasional dari aplikasi mobile telah diperbarui.')
                            ->success()
                            ->send();
                    }),
                CreateAction::make()
                    ->icon('heroicon-o-plus')
                    ->label('Tambah Operasional'),
            ])
            ->actions([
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
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }
}