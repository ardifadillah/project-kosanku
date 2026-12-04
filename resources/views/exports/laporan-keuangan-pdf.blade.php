<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan {{ $labelBulan }}</title>

    <style nonce="{{ $cspNonce ?? '' }}">
        @page { margin: 28px 30px; }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            color: #1F2937;
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 10px;
            line-height: 1.45;
        }

        .header {
            width: 100%;
            border-bottom: 2px solid #2563EB;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }

        .header td { vertical-align: top; }

        .brand {
            margin: 0;
            color: #1E3A8A;
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .brand-sub {
            margin: 2px 0 0;
            color: #64748B;
            font-size: 9px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .doc-title {
            margin: 0 0 4px;
            color: #0F172A;
            font-size: 15px;
            font-weight: bold;
        }

        .doc-meta {
            margin: 0;
            color: #64748B;
            font-size: 9.5px;
        }

        .summary {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 16px;
        }

        .summary td {
            width: 33.33%;
            padding: 10px 12px;
            border: 1px solid #DBEAFE;
            border-radius: 8px;
            background: #F8FAFC;
        }

        .summary .label {
            margin: 0;
            color: #64748B;
            font-size: 8.5px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .summary .value {
            margin: 4px 0 0;
            font-size: 14px;
            font-weight: bold;
        }

        .value-success { color: #15803D; }
        .value-danger { color: #B91C1C; }
        .value-primary { color: #1D4ED8; }

        h2 {
            margin: 18px 0 8px;
            color: #0F172A;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
        }

        table.data th {
            padding: 7px 8px;
            border: 1px solid #E2E8F0;
            background: #EFF6FF;
            color: #1E3A8A;
            font-size: 9px;
            text-align: left;
        }

        table.data td {
            padding: 6px 8px;
            border: 1px solid #E2E8F0;
            vertical-align: top;
        }

        table.data tr:nth-child(even) td { background: #F8FAFC; }

        .center { text-align: center; }
        .right { text-align: right; }
        .muted { color: #64748B; }

        .footer {
            margin-top: 22px;
            padding-top: 8px;
            border-top: 1px solid #E2E8F0;
            color: #64748B;
            font-size: 8.5px;
        }
    </style>
</head>
<body>

    <table class="header">
        <tr>
            <td>
                <p class="brand">KOSANKU</p>
                <p class="brand-sub">Manajemen Kos</p>
            </td>

            <td class="right">
                <p class="doc-title">Laporan Keuangan</p>
                <p class="doc-meta">Periode: {{ $labelPeriode ?? $labelBulan }}</p>
                <p class="doc-meta">Dicetak: {{ now()->translatedFormat('d F Y H:i') }}</p>
            </td>
        </tr>
    </table>

    <table class="summary">
        <tr>
            <td>
                <p class="label">Pemasukan</p>
                <p class="value value-success">
                    Rp {{ number_format($pemasukan, 0, ',', '.') }}
                </p>
            </td>

            <td>
                <p class="label">Pengeluaran</p>
                <p class="value value-danger">
                    Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}
                </p>
            </td>

            <td>
                <p class="label">Laba Bersih</p>
                <p class="value {{ $labaBersih >= 0 ? 'value-primary' : 'value-danger' }}">
                    Rp {{ number_format($labaBersih, 0, ',', '.') }}
                </p>
            </td>
        </tr>
    </table>

    @if(! empty($ringkasanBulanan))
        <h2>Rekap Pemasukan &amp; Pengeluaran per Bulan</h2>

        <table class="data">
            <thead>
                <tr>
                    <th style="width: 25%;">Bulan</th>
                    <th class="right" style="width: 25%;">Pemasukan</th>
                    <th class="right" style="width: 25%;">Pengeluaran</th>
                    <th class="right" style="width: 25%;">Laba Bersih</th>
                </tr>
            </thead>

            <tbody>
                @foreach($ringkasanBulanan as $item)
                    <tr>
                        <td>{{ $item['label'] }}</td>
                        <td class="right">Rp {{ number_format($item['pemasukan'], 0, ',', '.') }}</td>
                        <td class="right">Rp {{ number_format($item['pengeluaran'], 0, ',', '.') }}</td>
                        <td class="right">{{ $item['laba_bersih'] >= 0 ? '' : '-' }}Rp {{ number_format(abs($item['laba_bersih']), 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Rincian Pengeluaran per Kategori</h2>

    @if($rincianKategori->isEmpty())
        <p class="muted">Belum ada pengeluaran pada periode ini.</p>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th style="width: 55%;">Kategori</th>
                    <th class="right" style="width: 25%;">Jumlah</th>
                    <th class="right" style="width: 20%;">Porsi</th>
                </tr>
            </thead>

            <tbody>
                @foreach($rincianKategori as $namaKategori => $nominal)
                    <tr>
                        <td>{{ $kategori[$namaKategori] ?? ucfirst($namaKategori) }}</td>
                        <td class="right">Rp {{ number_format($nominal, 0, ',', '.') }}</td>
                        <td class="right">
                            {{ $totalPengeluaran > 0 ? number_format(($nominal / $totalPengeluaran) * 100, 1, ',', '.') : '0' }}%
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Detail Pengeluaran</h2>

    @if($pengeluaran->isEmpty())
        <p class="muted">Tidak ada transaksi pengeluaran pada periode ini.</p>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th class="center" style="width: 5%;">No.</th>
                    <th style="width: 14%;">Tanggal</th>
                    <th style="width: 22%;">Kategori</th>
                    <th style="width: 37%;">Keterangan</th>
                    <th class="right" style="width: 22%;">Jumlah</th>
                </tr>
            </thead>

            <tbody>
                @foreach($pengeluaran as $index => $item)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        <td>{{ $item->tanggal?->format('d-m-Y') ?? '-' }}</td>
                        <td>{{ $item->kategori_label }}</td>
                        <td>{{ $item->keterangan }}</td>
                        <td class="right">Rp {{ number_format($item->jumlah, 0, ',', '.') }}</td>
                    </tr>
                @endforeach

                <tr>
                    <td colspan="4" class="right"><strong>Total Pengeluaran</strong></td>
                    <td class="right">
                        <strong>Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</strong>
                    </td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="footer">
        Laporan ini dibuat otomatis oleh Kosanku. Pemasukan dihitung dari
        pembayaran berstatus lunas pada periode {{ $labelBulan }}.
    </div>

</body>
</html>
