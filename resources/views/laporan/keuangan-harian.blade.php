<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapan Harian Kasir</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            padding: 20px;
            font-size: 10px;
        }

        /* Top Saldo Table */
        .saldo-table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid black;
            margin-bottom: 10px;
        }

        .saldo-table th,
        .saldo-table td {
            border: 1px solid black;
            text-align: center;
            padding: 8px;
        }

        .saldo-table th {
            font-size: 11px;
            font-weight: bold;
        }

        .saldo-table td {
            font-size: 16px;
            font-weight: bold;
        }

        .saldo-val {
            text-align: center;
            padding: 0 5px;
        }

        /* Header Info */
        .header-info {
            width: 100%;
            margin-bottom: 5px;
            font-size: 11px;
            font-weight: bold;
        }

        .header-info td {
            padding: 2px 5px;
        }

        .highlight-green {
            background-color: transparent;
        }

        .highlight-blue {
            background-color: transparent;
        }

        .total-number {
            font-size: 13px;
            font-weight: bold;
        }

        /* Main Data Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid black;
            margin-bottom: 20px;
        }

        .data-table th,
        .data-table td {
            border: 1px solid black;
            padding: 4px;
            font-size: 10px;
        }

        .data-table th {
            font-weight: bold;
            text-align: center;
        }

        .text-right {
            text-align: right;
            white-space: nowrap;
        }

        .text-center {
            text-align: center;
        }

        .text-left {
            text-align: left;
        }

        .total-row {
            font-weight: bold;
        }

        /* Operasional Table */
        .ops-table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid black;
        }

        .ops-table th,
        .ops-table td {
            border: 1px solid black;
            padding: 4px;
            font-size: 10px;
        }

        .ops-title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            padding: 5px;
            border: 1px solid black;
        }

        .ops-header {
            text-align: center;
            font-weight: bold;
            color: black;
        }

        .ops-header.pengeluaran {
            color: black;
        }

        .ops-row td {
            border-bottom: none;
            border-top: none;
        }

        .ops-total {
            font-weight: bold;
            border-top: 2px solid black;
        }

        .currency-cell {
            text-align: right;
            white-space: nowrap;
        }

        @page {
            margin: 15px;
            size: landscape;
        }
    </style>
</head>

<body>
    <!-- 0. Kop Laporan -->
    <div style="text-align: center; margin-bottom: 8px;">
        <div style="display: inline-block; border-bottom: 2px solid black; padding-bottom: 4px; margin-bottom: 4px;">
            <div style="font-size: 22px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">
                {{ strtoupper($perusahaan->name ?? 'KOPERASI SUKSES MANDIRI') }}
            </div>
            @if (!empty($perusahaan->alamat))
                <div style="font-size: 12px; margin-top: 2px;">{{ $perusahaan->alamat }}</div>
            @endif
            @if (!empty($perusahaan->telepon))
                <div style="font-size: 12px;">Telp: {{ $perusahaan->telepon }}</div>
            @endif
        </div>
        <div style="margin-top: 2px;">
            <span style="font-size: 16px; font-weight: bold; text-transform: uppercase;">REKAPAN HARIAN KASIR</span>
        </div>
        <div style="font-size: 14px; font-weight: bold;">
            {{ strtoupper(\Carbon\Carbon::parse($tanggal)->translatedFormat('l, d F Y')) }}
        </div>
        <div style="font-size: 14px; margin-top: 4px; font-weight: bold;">
            Nama Kasir: {{ strtoupper($perusahaan->nama_kasir ?? 'Sistem') }}
        </div>
    </div>

    <!-- 1. Top Saldo Table -->
    <table class="saldo-table">
        <thead>
            <tr>
                <th style="width: 30%;">SISA SALDO</th>
                <th style="width: 40%;">TOTAL SALDO/UANG MASUK</th>
                <th style="width: 30%;">PENGELUARAN/UANG KELUAR</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <div class="saldo-val">
                        Rp {{ number_format($sisaSaldoKasir, 0, ',', '.') }}
                    </div>
                </td>
                <td>
                    <div class="saldo-val">
                        Rp {{ number_format($pemasukanKasir, 0, ',', '.') }}
                    </div>
                </td>
                <td>
                    <div class="saldo-val">
                        Rp {{ number_format($pengeluaranKasir, 0, ',', '.') }}
                    </div>
                </td>
            </tr>
        </tbody>
    </table>


    <!-- 3. DO Table -->
    <table class="data-table">
        <thead>
            <tr>
                <th rowspan="2">NO</th>
                <th rowspan="2">PENJUAL</th>
                <th rowspan="2">SOPIR</th>
                <th rowspan="2">TONASE</th>
                <th rowspan="2">SUB<br>TOTAL</th>
                <th rowspan="2">UPAH<br>BONGKAR</th>
                <th rowspan="2">BIAYA /<br>PENGAMBILAN</th>
                <th rowspan="2">BYR HUTANG</th>
                <th colspan="4">SISA BAYAR</th>
            </tr>
            <tr>
                <th>TUNAI</th>
                <th>TRANSFER</th>
                <th>CAIR D LUAR</th>
                <th>BELUM BAYAR</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transaksiDo as $index => $do)
                @php
                    $caraBayar = str_replace('_', ' ', strtolower($do->cara_bayar ?? ''));
                    $caraBayar = $caraBayar === 'cair diluar' ? 'cair di luar' : $caraBayar;
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ strtoupper($do->penjual->nama ?? '-') }}</td>
                    <td>{{ strtoupper($do->supir->nama ?? '-') }}</td>
                    <td class="text-right">{{ number_format($do->tonase, 0, ',', '.') }}</td>
                    <td>
                        <div class="currency-cell">
                            Rp {{ number_format($do->sub_total, 0, ',', '.') }}
                        </div>
                    </td>
                    <td class="text-right">
                        {{ $do->upah_bongkar > 0 ? number_format($do->upah_bongkar, 0, ',', '.') : '' }}
                    </td>
                    <td class="text-right">
                        {{ $do->biaya_lain > 0 ? number_format($do->biaya_lain, 0, ',', '.') : '' }}
                    </td>
                    <td>
                        @if ($do->pembayaran_hutang > 0)
                            <div class="currency-cell">
                                Rp {{ number_format($do->pembayaran_hutang, 0, ',', '.') }}
                            </div>
                        @endif
                    </td>
                    <td>
                        @if ($caraBayar == 'tunai' && $do->sisa_bayar > 0)
                            <div class="currency-cell">
                                Rp {{ number_format($do->sisa_bayar, 0, ',', '.') }}
                            </div>
                        @endif
                    </td>
                    <td>
                        @if ($caraBayar == 'transfer' && $do->sisa_bayar > 0)
                            <div class="currency-cell">
                                Rp {{ number_format($do->sisa_bayar, 0, ',', '.') }}
                            </div>
                        @endif
                    </td>
                    <td>
                        @if ($caraBayar == 'cair di luar' && $do->sisa_bayar > 0)
                            <div class="currency-cell">
                                Rp {{ number_format($do->sisa_bayar, 0, ',', '.') }}
                            </div>
                        @endif
                    </td>
                    <td>
                        @if ($caraBayar == 'belum dibayar' && $do->sisa_bayar > 0)
                            <div class="currency-cell">
                                Rp {{ number_format($do->sisa_bayar, 0, ',', '.') }}
                            </div>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="3"></td>
                <td class="text-right total-number">{{ number_format($totalTonase, 0, ',', '.') }}</td>
                <td class="total-number">
                    <div class="currency-cell">
                        Rp {{ number_format($totalSubTotal, 0, ',', '.') }}
                    </div>
                </td>
                <td class="text-right total-number">{{ number_format($totalUpahBongkar, 0, ',', '.') }}</td>
                <td class="text-right total-number">{{ number_format($totalBiayaLain, 0, ',', '.') }}</td>
                <td class="total-number">
                    <div class="currency-cell">
                        Rp {{ number_format($doByrHutang, 0, ',', '.') }}
                    </div>
                </td>
                <td class="total-number">
                    <div class="currency-cell">
                        Rp {{ number_format($doTunai, 0, ',', '.') }}
                    </div>
                </td>
                <td class="total-number">
                    <div class="currency-cell">
                        Rp {{ number_format($doTransfer, 0, ',', '.') }}
                    </div>
                </td>
                <td class="total-number">
                    <div class="currency-cell">
                        Rp {{ number_format($doCairLuar, 0, ',', '.') }}
                    </div>
                </td>
                <td class="total-number">
                    <div class="currency-cell">
                        Rp {{ number_format($doBelumBayar, 0, ',', '.') }}
                    </div>
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- 4. Operasional Table -->
    @php
        $pemasukan = $operasional->where('jenis_transaksi', 'Pemasukan')->values();
        $pengeluaran = $operasional->where('jenis_transaksi', 'Pengeluaran')->values();

        $renderPemasukan = [];
        $renderPemasukan[] = [
            'keterangan' => 'SISA SALDO KEMAREN',
            'nominal' => $saldoKemarin,
        ];
        foreach ($pemasukan as $p) {
            $ket = $p->sub_kategori ?: $p->kategori;
            if (!empty($p->keterangan) && $p->keterangan !== '-') {
                $ket .= ' (' . $p->keterangan . ')';
            }
            if (!empty($p->pihak_terkait) && $p->pihak_terkait !== '-') {
                $ket .= ' - ' . $p->pihak_terkait;
            }
            $renderPemasukan[] = [
                'keterangan' => $ket,
                'nominal' => $p->nominal,
            ];
        }

        $renderPengeluaran = [];
        foreach ($pengeluaran as $p) {
            $ket = $p->sub_kategori ?: $p->kategori;
            if (!empty($p->keterangan) && $p->keterangan !== '-') {
                $ket .= ' (' . $p->keterangan . ')';
            }
            if (!empty($p->pihak_terkait) && $p->pihak_terkait !== '-') {
                $ket .= ' - ' . $p->pihak_terkait;
            }
            $renderPengeluaran[] = [
                'keterangan' => $ket,
                'nominal' => $p->nominal,
            ];
        }

        $maxRows = max(count($renderPemasukan), count($renderPengeluaran), 5); // Minimum 5 rows to look like Excel
    @endphp

    <table class="ops-table">
        <thead>
            <tr>
                <th colspan="4" class="ops-title">OPERASIONAL</th>
            </tr>
            <tr>
                <th colspan="2" class="ops-header">PENAMBAHAN SALDO/UANG MASUK</th>
                <th colspan="2" class="ops-header pengeluaran">PENGELUARAN</th>
            </tr>
        </thead>
        <tbody>
            @foreach (range(0, $maxRows - 1) as $i)
                <tr class="ops-row">
                    <!-- Pemasukan Amount -->
                    <td style="width: 15%;" class="text-right">
                        @if ($i < count($renderPemasukan))
                            Rp {{ number_format($renderPemasukan[$i]['nominal'], 0, ',', '.') }}
                        @else
                            -
                        @endif
                    </td>
                    <!-- Pemasukan Desc -->
                    <td style="width: 35%;">
                        @if ($i < count($renderPemasukan))
                            {{ strtoupper($renderPemasukan[$i]['keterangan']) }}
                        @endif
                    </td>

                    <!-- Pengeluaran Amount -->
                    <td style="width: 15%;" class="text-right">
                        @if ($i < count($renderPengeluaran))
                            Rp {{ number_format($renderPengeluaran[$i]['nominal'], 0, ',', '.') }}
                        @else
                            -
                        @endif
                    </td>
                    <!-- Pengeluaran Desc -->
                    <td style="width: 35%;">
                        @if ($i < count($renderPengeluaran))
                            {{ strtoupper($renderPengeluaran[$i]['keterangan']) }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="ops-total">
                <td colspan="2">
                    <span style="font-weight: bold; margin-right: 8px;">TOTAL</span>
                    <span class="total-number" style="font-weight: bold;">Rp {{ number_format($baseIncoming ?? $saldoKemarin + $pemasukanOperasional, 0, ',', '.') }}</span>
                </td>
                <td colspan="2">
                    <span style="font-weight: bold; margin-right: 8px;">TOTAL</span>
                    <span class="total-number" style="font-weight: bold;">Rp {{ number_format($pengeluaranOperasional, 0, ',', '.') }}</span>
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- 5. Footer Informasi Cetak -->
    <div style="margin-top: 15px; font-size: 9px; text-align: left; font-style: italic; color: #555;">
        Dicetak dari Web/Aplikasi pada: {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y H:i:s') }}
    </div>

</body>

</html>
