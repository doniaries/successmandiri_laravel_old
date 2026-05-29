<?php

namespace App\Filament\Resources\TutupHaris\Tables;

use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Support\Colors\Color;
use Filament\Schemas\Schema;
use App\Models\TutupHari;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TutupHariTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(function () {
                $perusahaanId = Filament::getTenant()->id;

                // Subquery untuk mendapatkan semua tanggal yang ada transaksinya
                $datesQuery = DB::table('transaksi_do')
                    ->selectRaw('DATE(tanggal) as tanggal')
                    ->where('perusahaan_id', '=', $perusahaanId, 'and')
                    ->union(
                        DB::table('jurnal_keuangan')
                            ->selectRaw('DATE(tanggal) as tanggal')
                            ->where('perusahaan_id', '=', $perusahaanId, 'and')
                    )
                    ->union(
                        DB::table('tambah_saldo')
                            ->selectRaw('DATE(tanggal) as tanggal')
                            ->where('perusahaan_id', '=', $perusahaanId, 'and')
                    )
                    ->union(
                        DB::table('transaksi_operasional')
                            ->selectRaw('DATE(tanggal) as tanggal')
                            ->where('perusahaan_id', '=', $perusahaanId, 'and')
                    )
                    ->union(
                        DB::table('tutup_hari')
                            ->selectRaw('DATE(tanggal) as tanggal')
                            ->where('perusahaan_id', '=', $perusahaanId, 'and')
                    );

                // Main query: Ambil dari subquery tanggal, LEFT JOIN ke tutup_hari
                return TutupHari::query()
                    ->with(['user'])
                    ->select([
                        'th_combined.tanggal',
                        'tutup_hari.id',
                        'tutup_hari.perusahaan_id',
                        'tutup_hari.total_do_tonase',
                        'tutup_hari.total_do_rupiah',
                        'tutup_hari.saldo_akhir_sistem',
                        'tutup_hari.saldo_akhir_fisik',
                        'tutup_hari.selisih',
                        'tutup_hari.user_id',
                        'tutup_hari.created_at',
                        DB::raw("COALESCE(tutup_hari.status, 'open') as status"),
                    ])
                    ->fromSub($datesQuery, 'th_combined')
                    ->leftJoin('tutup_hari', function ($join) use ($perusahaanId) {
                        $join->on('th_combined.tanggal', '=', 'tutup_hari.tanggal')
                            ->where('tutup_hari.perusahaan_id', '=', $perusahaanId);
                    });
            })
            ->columns([
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d F Y')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'open' => 'warning',
                        'closed' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn(string $state): string => $state === 'open' ? 'BELUM TUTUP' : 'SUDAH TUTUP'),

                TextColumn::make('total_do_tonase')
                    ->label('Total DO (Kg)')
                    ->numeric(0, ',', '.')
                    ->suffix(' Kg')
                    ->toggleable()
                    ->placeholder('-'),

                TextColumn::make('total_do_rupiah')
                    ->label('Total DO (Rp)')
                    ->numeric(0, ',', '.')
                    ->prefix('Rp ')
                    ->toggleable()
                    ->placeholder('-'),

                TextColumn::make('saldo_akhir_sistem')
                    ->label('Saldo Akhir')
                    ->numeric(0, ',', '.')
                    ->prefix('Rp ')
                    ->color(Color::Blue)
                    ->weight('bold')
                    ->placeholder('-'),

                TextColumn::make('user.nama')
                    ->label('Oleh')
                    ->toggleable()
                    ->placeholder('-'),

                TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Action::make('tutup_hari')
                    ->label('Tutup Hari')
                    ->icon('heroicon-o-lock-closed')
                    ->color('success')
                    ->visible(fn($record) => $record->status === 'open')
                    ->modalWidth('7xl')
                    ->modalHeading(fn($record) => 'Tutup Hari Tanggal: ' . Carbon::parse($record->tanggal)->format('d F Y'))
                    ->form(\App\Filament\Resources\TutupHaris\Schemas\TutupHariForm::configure(new Schema())->getComponents())
                    ->action(function ($record, array $data) {
                        TutupHari::performClosing(
                            array_merge($data, ['tanggal' => $record->tanggal]),
                            Filament::getTenant()->id
                        );
                    }),
                Action::make('buka_hari')
                    ->label('Buka Hari')
                    ->icon('heroicon-o-lock-open')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Buka Kembali Hari?')
                    ->modalDescription('Tindakan ini akan membatalkan penutupan hari dan mengizinkan kasir untuk menambah/mengubah data kembali.')
                    ->visible(function($record) {
                        /** @var \App\Models\User $user */
                        $user = \Illuminate\Support\Facades\Auth::user();
                        return $record->status === 'closed' && $user?->isSuperAdmin();
                    })
                    ->action(function ($record) {
                        \App\Models\TutupHari::query()
                            ->where('tanggal', '=', $record->tanggal, 'and')
                            ->where('perusahaan_id', '=', \Filament\Facades\Filament::getTenant()?->id, 'and')
                            ->delete();
                    }),
                EditAction::make()
                    ->visible(function($record) {
                        /** @var \App\Models\User $user */
                        $user = \Illuminate\Support\Facades\Auth::user();
                        return $record->status === 'closed' && $user?->isSuperAdmin();
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('tanggal', 'desc');
    }
}
