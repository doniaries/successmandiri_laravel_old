<?php

namespace App\Filament\RelationManagers\Shared;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Support\Colors\Color;
use Filament\Actions\ViewAction;

class TransaksiDoRelationManager extends RelationManager
{
    protected static string $relationship = 'transaksiDo';
    protected static ?string $title = 'Riwayat Transaksi DO';

    public function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->recordTitleAttribute('nomor')
            ->columns([
                Tables\Columns\TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('nomor')
                    ->label('Nomor')
                    ->badge()
                    ->color(Color::Blue)
                    ->searchable(),
                Tables\Columns\TextColumn::make('tonase')
                    ->label('Tonase')
                    ->suffix(' Kg')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('harga_satuan')
                    ->label('Harga')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('sub_total')
                    ->label('Sub Total')
                    ->money('IDR')
                    ->color(Color::Amber)
                    ->weight('bold')
                    ->sortable(),
                Tables\Columns\TextColumn::make('sisa_bayar')
                    ->label('Sisa Bayar')
                    ->money('IDR')
                    ->color(Color::Green)
                    ->weight('bold')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                //
            ])
            ->actions([
                ViewAction::make(),
            ])
            ->bulkActions([
                //
            ])
            ->defaultSort('tanggal', 'desc');
    }
}
