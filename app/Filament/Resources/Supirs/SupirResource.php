<?php

namespace App\Filament\Resources\Supirs;

use App\Filament\Resources\Supirs\Pages;
use App\Filament\Resources\Supirs\Schemas\SupirForm;
use App\Filament\Resources\Supirs\Tables\SupirTable;
use App\Models\Supir;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;


class SupirResource extends Resource
{
    protected static ?string $model = \App\Models\Supir::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-user-group';
    protected static string | \UnitEnum | null $navigationGroup = 'Data Master';
    protected static ?string $navigationLabel = 'Supir';
    protected static ?string $modelLabel = 'Supir';
    protected static ?string $pluralModelLabel = 'Daftar Supir';
    protected static ?string $recordTitleAttribute = 'nama';
    protected static int $globalSearchResultsLimit = 10;
    protected static ?int $navigationSort = 3;

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        return [
            'Telepon' => $record->telepon ?? '-',
            'Alamat' => $record->alamat ?? '-',
        ];
    }

    public static function form(Schema $form): Schema
    {
        return SupirForm::configure($form);
    }

    public static function table(Table $table): Table
    {
        return SupirTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\RelationManagers\Shared\RiwayatMutasiHutangRelationManager::class,
            \App\Filament\RelationManagers\Shared\RiwayatPembayaranHutangRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSupirs::route('/'),
            'create' => Pages\CreateSupir::route('/create'),
            'view' => Pages\ViewSupir::route('/{record}'),
            'edit' => Pages\EditSupir::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withSisaHutang()
;
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getEloquentQuery()->count();
    }
}
