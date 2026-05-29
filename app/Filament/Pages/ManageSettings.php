<?php

namespace App\Filament\Pages;

use App\Settings\GeneralSettings;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Pages\SettingsPage;

class ManageSettings extends SettingsPage
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string | \UnitEnum | null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Seting Aplikasi';

    protected static ?string $modelLabel = 'Seting Aplikasi';
    protected static ?string $pluralModelLabel = 'Seting Aplikasi';


    protected static ?int $navigationSort = 3;

    protected static string $settings = GeneralSettings::class;

    public static function canAccess(): bool
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        return $user instanceof \App\Models\User && $user->isSuperAdmin();
    }


    public static function isScopedToTenant(): bool
    {
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Aplikasi')
                    ->description('Kelola versi dan nama pembuat aplikasi.')
                    ->schema([
                        TextInput::make('app_name')
                            ->label('Nama Aplikasi')
                            ->required(),
                        TextInput::make('app_version')
                            ->label('Versi Aplikasi')
                            ->required(),
                        TextInput::make('app_creator')
                            ->label('Nama Pembuat')
                            ->required(),
                        \Filament\Forms\Components\FileUpload::make('app_logo')
                            ->label('Logo Aplikasi (Default)')
                            ->image()
                            ->disk('public')
                            ->visibility('public')
                            ->directory('settings')
                            ->maxSize(2048),
                        \Filament\Forms\Components\Textarea::make('changelog')
                            ->label('Riwayat Update / Changelog')
                            ->rows(4)
                            ->placeholder("Contoh:\n- Perbaikan bug push notification\n- Penambahan fitur Heads-up spanduk pop-up")
                            ->required(),
                    ]),
            ]);
    }

    public function getRedirectUrl(): ?string
    {
        return Dashboard::getUrl();
    }
}