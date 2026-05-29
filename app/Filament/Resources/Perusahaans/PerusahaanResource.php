<?php

namespace App\Filament\Resources\Perusahaans;

use App\Filament\Resources\Perusahaans\Pages;
use App\Filament\Resources\Perusahaans\RelationManagers;
use App\Filament\Resources\Perusahaans\Schemas\PerusahaanForm;
use App\Filament\Resources\Perusahaans\Tables\PerusahaanTable;
use App\Models\Perusahaan;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;


class PerusahaanResource extends Resource
{
    protected static ?string $model = \App\Models\Perusahaan::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Pengaturan';
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-office';
    protected static ?string $navigationLabel = 'Perusahaan';
    protected static ?string $modelLabel = 'Perusahaan';
    protected static ?string $pluralModelLabel = 'Perusahaan';
    protected static ?int $navigationSort = 3;
    protected static bool $isScopedToTenant = false;



    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Schema $form): Schema
    {
        return PerusahaanForm::configure($form);
    }

    public static function table(Table $table): Table
    {
        return PerusahaanTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\RiwayatSaldoRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPerusahaans::route('/'),
            'create' => Pages\CreatePerusahaan::route('/create'),
            'edit' => Pages\EditPerusahaan::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
;
    }
}
