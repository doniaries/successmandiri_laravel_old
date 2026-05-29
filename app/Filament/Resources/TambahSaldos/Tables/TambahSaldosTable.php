<?php

namespace App\Filament\Resources\TambahSaldos\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;

use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;


class TambahSaldosTable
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
                TextColumn::make('user.name')
                    ->label('Diinput Oleh')
                    ->placeholder('-')
                    ->searchable(query: function ($query, string $search) {
                        $query->whereHas('user', fn($q) => $q->where('name', 'like', "%{$search}%"));
                    }),
                TextColumn::make('nominal')
                    ->numeric(0, ',', '.')
                    ->prefix('Rp ')
                    ->sortable(),
                TextColumn::make('keterangan')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('tanggal', 'desc')
            ->filters([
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
                fn ($action) => $action
                    ->button()
                    ->label('Filter Tanggal')
            )
            ->actions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
