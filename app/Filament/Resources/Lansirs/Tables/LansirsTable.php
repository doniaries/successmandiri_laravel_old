<?php

namespace App\Filament\Resources\Lansirs\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;

use Filament\Tables\Columns\TextColumn;

use Filament\Tables\Table;
use Filament\Forms\Components\DatePicker;

class LansirsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->recordAction(ViewAction::class)
            ->striped()
            ->columns([
                TextColumn::make('tanggal_lansir')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('nama_supir')
                    ->label('Supir')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nama_penjual')
                    ->label('Penjual')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tonase')
                    ->label('Tonase')
                    ->numeric(0, ',', '.')
                    ->suffix(' Kg')
                    ->alignment('right')
                    ->sortable(),
                TextColumn::make('harga_satuan')
                    ->label('Harga')
                    ->numeric(0, ',', '.')
                    ->prefix('Rp ')
                    ->sortable(),
                TextColumn::make('total')
                    ->label('Total')
                    ->numeric(0, ',', '.')
                    ->prefix('Rp ')
                    ->weight('bold')
                    ->color('primary')
                    ->sortable(),
                TextColumn::make('upah')
                    ->label('Upah Supir')
                    ->numeric(0, ',', '.')
                    ->prefix('Rp ')
                    ->color('success')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([

                \Filament\Tables\Filters\Filter::make('tanggal_lansir')
                    ->form([
                        DatePicker::make('tanggal')
                            ->label('Pilih Tanggal')
                            ->displayFormat('d/m/Y')
                            ->native(false)
                            ->default(now()),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['tanggal'], fn($query) => $query->whereDate('tanggal_lansir', \Carbon\Carbon::parse($data['tanggal'])));
                    })
                    ->label('Filter Tanggal')
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make()->label('Edit'),
                DeleteAction::make()->label('Hapus'),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('Hapus Terpilih'),
                ]),
            ]);
    }
}
