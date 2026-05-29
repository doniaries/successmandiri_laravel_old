<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;

use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;

use Filament\Tables\Table;
use STS\FilamentImpersonate\Actions\Impersonate;

class UserTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->columns([
                TextColumn::make('perusahaans.name')
                    ->label('Perusahaan')
                    ->badge()
                    ->wrap()
                    ->placeholder('Semua Perusahaan')
                    ->searchable(),
                ImageColumn::make('photo')
                    ->label('Avatar')
                    ->disk('public')
                    ->circular(),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('Email disalin')
                    ->copyMessageDuration(1500),

                SelectColumn::make('roles')
                    ->label('Hak Akses')
                    ->options(function () {
                        return \Spatie\Permission\Models\Role::pluck('name', 'id')
                            ->toArray();
                    })
                    ->selectablePlaceholder(false)
                    ->disabled(fn($record) => $record->isSuperAdmin())
                    // State di-get dari ID role pertama user (sudah terscope ke tenant oleh Spatie)
                    ->state(function ($record) {
                        $tenantId = \Filament\Facades\Filament::getTenant()?->id;
                        if ($tenantId) {
                            setPermissionsTeamId($tenantId);
                        }
                        return $record->roles()->first()?->id;
                    })
                    // Update role menggunakan ID
                    ->updateStateUsing(function ($record, $state) {
                        $role = \Spatie\Permission\Models\Role::find($state);
                        if ($role) {
                            $tenantId = \Filament\Facades\Filament::getTenant()?->id;

                            // Role assignment for current tenant
                            if ($tenantId) {
                                setPermissionsTeamId($tenantId);
                            }
                            $record->syncRoles([$role->name]);

                            // Global Access for Admin
                            if ($role->name === 'admin') {
                                $allPerusahaanIds = \App\Models\Perusahaan::pluck('id')->toArray();
                                $record->perusahaans()->syncWithoutDetaching($allPerusahaanIds);

                                foreach ($allPerusahaanIds as $pId) {
                                    setPermissionsTeamId($pId);
                                    $record->assignRole('admin');
                                }

                                if ($tenantId) {
                                    setPermissionsTeamId($tenantId);
                                }
                            }
                        }
                        return $state;
                    }),

                ToggleColumn::make('is_active')
                    ->label('Status')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('perusahaan')
                    ->relationship('perusahaan', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Filter Perusahaan'),

                SelectFilter::make('roles')
                    ->label('Filter Hak Akses')
                    ->relationship('roles', 'name')
                    ->preload(),

                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        '1' => 'Aktif',
                        '0' => 'Tidak Aktif'
                    ]),


            ])
            ->headerActions([
                CreateAction::make()
                    ->icon('heroicon-o-plus')
                    ->label('Tambah User'),
            ])
            ->recordActions([
                Impersonate::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->before(function ($record, DeleteAction $action) {
                        $hasActivity = \App\Models\TransaksiDo::where('user_id', $record->id)->exists() ||
                                       \App\Models\TransaksiOperasional::where('user_id', $record->id)->exists() ||
                                       \App\Models\TambahSaldo::where('user_id', $record->id)->exists();

                        if ($hasActivity) {
                            Notification::make()
                                ->title('Hapus Dibatalkan')
                                ->body("User ({$record->name}) tidak bisa dihapus karena sudah memiliki riwayat aktivitas transaksi.")
                                ->danger()
                                ->send();

                            $action->halt();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function (DeleteBulkAction $action, \Illuminate\Support\Collection $records) {
                            foreach ($records as $record) {
                                $hasActivity = \App\Models\TransaksiDo::where('user_id', $record->id)->exists() ||
                                               \App\Models\TransaksiOperasional::where('user_id', $record->id)->exists() ||
                                               \App\Models\TambahSaldo::where('user_id', $record->id)->exists();

                                if ($hasActivity) {
                                    Notification::make()
                                        ->title('Hapus Bulk Dibatalkan')
                                        ->body("Beberapa User yang Anda pilih memiliki riwayat aktivitas dan tidak dapat dihapus.")
                                        ->danger()
                                        ->send();

                                    $action->halt();
                                }
                            }
                        })
                        ->requiresConfirmation(),

                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->paginated([10, 25, 50, 100])
            ->poll('30s');
    }
}
