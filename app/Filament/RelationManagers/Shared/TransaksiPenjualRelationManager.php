<?php

namespace App\Filament\RelationManagers\Shared;

class TransaksiPenjualRelationManager extends TransaksiDoRelationManager
{
    protected static string $relationship = 'transaksiPenjual';
    protected static ?string $title = 'Riwayat Transaksi Penjual Ini';
}
