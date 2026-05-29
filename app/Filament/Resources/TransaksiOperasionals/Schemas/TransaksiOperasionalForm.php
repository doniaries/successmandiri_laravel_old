<?php

namespace App\Filament\Resources\TransaksiOperasionals\Schemas;

use App\Enums\KategoriOperasional;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Auth;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Group;

class TransaksiOperasionalForm
{

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Hidden::make('client_uuid')
                    ->default(fn() => (string) \Illuminate\Support\Str::uuid()),
                Hidden::make('client_created_at')
                    ->default(fn() => now()),
                Hidden::make('perusahaan_id')
                    ->default(fn() => Auth::user()?->perusahaan_id),
                Hidden::make('user_id')
                    ->default(fn() => Auth::id()),

                Group::make()
                    ->columnSpan(['default' => 3, 'md' => 2])
                    ->components([
                        Section::make('Informasi Operasional')
                            ->description('Detail transaksi pemasukan atau pengeluaran')
                            ->components([
                                Select::make('kategori')
                                    ->label('Kategori')
                                    ->options(array_merge(
                                        KategoriOperasional::forPemasukan(),
                                        KategoriOperasional::forPengeluaran()
                                    ))
                                    ->required()
                                    ->searchable()
                                    ->searchDebounce(500)
                                    ->live()
                                    ->noOptionsMessage('Kategori tidak ditemukan')
                                    ->searchingMessage('Mencari kategori...')
                                    ->placeholder('Pilih Kategori')
                                    ->afterStateUpdated(function ($state, Set $set) {
                                        if ($state) {
                                            $kat = KategoriOperasional::tryFrom($state);
                                            if ($kat) {
                                                $set('operasional', $kat->getJenisOperasional());
                                            }
                                        }
                                    }),
                                Select::make('pihak_type')
                                    ->label('Jenis Pihak')
                                    ->options([
                                        'App\Models\Penjual' => 'Penjual',
                                        'App\Models\Supir' => 'Supir',
                                        'App\Models\Pekerja' => 'Pekerja',
                                        'App\Models\User' => 'Karyawan'
                                    ])
                                    ->nullable()
                                    ->live()
                                    ->required(fn(Get $get) => KategoriOperasional::tryFrom($get('kategori'))?->isHutangRelated() === true)
                                    ->afterStateUpdated(fn(Set $set) => $set('pihak_id', null)),
                                Select::make('pihak_id')
                                    ->label('Nama')
                                    ->options(function (Get $get) {
                                        $type = $get('pihak_type');
                                        if (!$type) return [];

                                        // Gunakan query builder untuk efisiensi dan auto-scoping via Trait
                                        return $type::query()
                                            ->when(
                                                $type === 'App\Models\User',
                                                fn($q) => $q->pluck('name', 'id'),
                                                fn($q) => $q->active()->pluck('nama', 'id')
                                            );
                                    })
                                    ->searchable()
                                    ->searchDebounce(500)
                                    ->required(fn(Get $get) => !!$get('pihak_type') || KategoriOperasional::tryFrom($get('kategori'))?->isHutangRelated() === true)
                                    ->visible(fn(Get $get) => !!$get('pihak_type'))
                                    ->noOptionsMessage('Data tidak ditemukan')
                                    ->searchingMessage('Mencari nama...')
                                    ->loadingMessage('Memuat data...')
                                    ->placeholder('Pilih Nama')
,
                                TextInput::make('nominal')
                                    ->currencyMask(thousandSeparator: '.', decimalSeparator: ',', precision: 0)
                                    ->prefix('Rp')
                                    ->debounce(500)
                                    ->label('Nominal')
                                    ->required()
                                    ->rules([
                                        function (Get $get, ?\Illuminate\Database\Eloquent\Model $record) {
                                            return function (string $attribute, $value, \Closure $fail) use ($get, $record) {
                                                // 1. Cek Duplikat
                                                $nominal = (float) $value;
                                                $tanggal = $get('tanggal') ? \Carbon\Carbon::parse($get('tanggal'))->toDateString() : null;
                                                $kategori = $get('kategori');
                                                $pihakId = $get('pihak_id');
                                                $pihakType = $get('pihak_type');

                                                if ($tanggal && $kategori) {
                                                    $query = \App\Models\TransaksiOperasional::where('nominal', $nominal)
                                                        ->whereDate('tanggal', $tanggal)
                                                        ->where('kategori', $kategori);

                                                    if ($pihakId && $pihakType) {
                                                        $query->where('pihak_id', $pihakId)->where('pihak_type', $pihakType);
                                                    }

                                                    if ($record) {
                                                        $query->where('id', '!=', $record->id);
                                                    }

                                                    if ($query->exists()) {
                                                        $fail('Data operasional dengan jumlah, tanggal, dan kategori yang sama sudah ada. Harap periksa kembali.');
                                                    }
                                                }

                                                // 2. Cek Saldo untuk Pengeluaran (Non-Admin)
                                                $user = Auth::user();
                                                if ($user && method_exists($user, 'isAdminOrSuperAdmin') && $user->isAdminOrSuperAdmin()) {
                                                    return;
                                                }

                                                if ($get('operasional') === 'pengeluaran') {
                                                    $perusahaan = \Filament\Facades\Filament::getTenant();
                                                    if ($perusahaan && $nominal > $perusahaan->saldo) {
                                                        $fail("Saldo perusahaan tidak mencukupi (Saldo: " . money($perusahaan->saldo, 'IDR') . "). Hanya Admin yang dapat melanjutkan transaksi ini.");
                                                    }
                                                }
                                            };
                                        },
                                    ]),
                                TextInput::make('keterangan')
                                    ->label('Keterangan')
                                    ->debounce(500)
                                    ->columnSpanFull(),
                            ])->columns(2),
                    ]),

                Group::make()
                    ->columnSpan(['default' => 3, 'md' => 1])
                    ->components([
                        Section::make('Waktu & Catatan')
                            ->description('Konteks operasional')
                            ->compact()
                            ->components([
                                Group::make()
                                    ->components([
                                        Select::make('operasional')
                                            ->label('Jenis')
                                            ->options([
                                                'pemasukan' => 'Pemasukan',
                                                'pengeluaran' => 'Pengeluaran',
                                            ])
                                            ->required()
                                            ->disabled()
                                            ->dehydrated(),

                                        DateTimePicker::make('tanggal')
                                            ->label('Waktu')
                                            ->native(false)
                                            ->displayFormat('d/m/Y H:i')
                                            ->default(now())
                                            ->required()
                                            ->readOnly(fn($record) => $record && !Auth::user()->isSuperAdmin())
                                            ->rules([
                                                fn() => function (string $attribute, $value, \Closure $fail) {
                                                    if (\Illuminate\Support\Facades\Auth::user()?->isSuperAdmin()) return;
                                                    
                                                    $perusahaanId = \Filament\Facades\Filament::getTenant()->id;
                                                    if (\App\Models\TutupHari::isClosed(\Carbon\Carbon::parse($value)->toDateString(), $perusahaanId)) {
                                                        $fail('Tanggal ini sudah ditutup. Hanya Superadmin yang dapat menambah atau mengubah data pada tanggal ini.');
                                                    }
                                                },
                                            ]),
                                    ])->columns(2),
                            ]),
                    ]),
            ]);
    }
}
