<?php

namespace App\Filament\Resources\TransaksiDos;

use App\Filament\Resources\TransaksiDos\Pages;
use App\Filament\Resources\TransaksiDos\Schemas\TransaksiDoForm;
use App\Filament\Resources\TransaksiDos\Tables\TransaksiDoTable;
use App\Filament\Resources\TransaksiDos\Widgets\TransaksiDoStatWidget;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TransaksiDoResource extends Resource
{
    protected static ?string $model = \App\Models\TransaksiDo::class;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';
    protected static string | \UnitEnum | null $navigationGroup = 'Transaksi';
    protected static ?string $navigationLabel = 'Transaksi DO';
    protected static ?string $modelLabel = 'Transaksi DO';
    protected static ?string $pluralModelLabel = 'Transaksi DO';
    protected static ?string $recordTitleAttribute = 'nomor';
    protected static int $globalSearchResultsLimit = 10;
    protected static ?int $navigationSort = 2;

    public static function getGloballySearchableAttributes(): array
    {
        return ['nomor', 'penjual.nama', 'supir.nama'];
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        /** @var \App\Models\TransaksiDo $record */
        return [
            'Penjual' => $record->penjual?->nama,
            'Supir' => $record->supir?->nama,
            'Tanggal' => $record->tanggal->translatedFormat('d F Y'),
        ];
    }


    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['penjual', 'supir']);
    }

    public static function getWidgets(): array
    {
        return [
            TransaksiDoStatWidget::class,
        ];
    }

    public static function form(Schema $form): Schema
    {
        return TransaksiDoForm::configure($form);
    }

    public static function table(Table $table): Table
    {
        return TransaksiDoTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\RelationManagers\Shared\TransaksiPenjualRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransaksiDos::route('/'),
            'create' => Pages\CreateTransaksiDo::route('/create'),
            // 'view' => Pages\ViewTransaksiDo::route('/{record}'),
            'edit' => Pages\EditTransaksiDo::route('/{record}/edit'),
        ];
    }
}
