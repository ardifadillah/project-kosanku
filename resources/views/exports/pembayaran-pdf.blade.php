<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>

    <style nonce="{{ $cspNonce ?? '' }}">
        @page {
            margin: 26px 30px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #23352f;
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 10px;
            line-height: 1.45;
        }

        .header {
            width: 100%;
            border-bottom: 2px solid #0f8f82;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }

        .header td {
            vertical-align: top;
        }

        .brand {
            font-size: 20px;
            font-weight: bold;
            color: #064039;
            letter-spacing: 1px;
            margin: 0;
        }

        .brand-sub {
            margin: 2px 0 0;
            color: #55736c;
            font-size: 10px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .doc-title {
            margin: 0 0 4px;
            font-size: 15px;
            font-weight: bold;
            color: #0b2b26;
        }

        .doc-meta {
            margin: 0;
            color: #55736c;
            font-size: 9.5px;
        }

        .info-box {
            width: 100%;
            border: 1px solid #dce8e4;
            background: #f3fbf8;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 14px;
        }

        .info-box td {
            padding: 2px 6px;
            vertical-align: top;
            font-size: 10px;
        }

        .info-box .label {
            color: #55736c;
            width: 110px;
        }

        .info-box .value {
            color: #0b2b26;
            font-weight: bold;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        table.data thead th {
            background: #0f8f82;
            color: #ffffff;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            padding: 7px 6px;
            border: 1px solid #0b6f65;
            text-align: left;
        }

        table.data tbody td {
            padding: 6px;
            border: 1px solid #dce8e4;
            vertical-align: top;
            font-size: 9.5px;
        }

        table.data tbody tr:nth-child(even) td {
            background: #f7fcfa;
        }

        .amount {
            text-align: right;
            font-weight: bold;
            color: #064039;
            white-space: nowrap;
        }

        .center {
            text-align: center;
        }

        .summary {
            margin-top: 14px;
            width: 100%;
        }

        .summary td {
            padding: 4px 0;
        }

        .summary .summary-label {
            text-align: right;
            color: #55736c;
            font-size: 10px;
            padding-right: 10px;
        }

        .summary .summary-value {
            width: 170px;
            border-top: 2px solid #0f8f82;
            padding-top: 6px;
            font-size: 13px;
            font-weight: bold;
            color: #064039;
            text-align: right;
        }

        .footer {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #dce8e4;
            color: #7d968f;
            font-size: 8.5px;
        }

        .status {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 8px;
            background: #d6f2ec;
            color: #064039;
            font-weight: bold;
            font-size: 8.5px;
        }
    </style>
</head>

<body>

    <table class="header">
        <tr>
            <td style="width: 55%;">
                <p class="brand">KOSANKU</p>
                <p class="brand-sub">Sistem Manajemen Kos</p>
            </td>
            <td style="width: 45%; text-align: right;">
                <p class="doc-title">{{ $judul }}</p>
                <p class="doc-meta">
                    Dicetak: {{ now()->locale('id')->translatedFormat('d F Y, H:i') }} WIB
                </p>
                <p class="doc-meta">
                    Total transaksi: {{ $transaksi->count() }}
                </p>
            </td>
        </tr>
    </table>

    @if($mode === 'penghuni' && $penghuni)
        <table class="info-box">
            <tr>
                <td class="label">Nama Penghuni</td>
                <td class="value">{{ $penghuni->nama }}</td>
                <td class="label">Kamar</td>
                <td class="value">{{ $penghuni->room?->nomor_kamar ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">No. WhatsApp</td>
                <td class="value">{{ $penghuni->no_wa ?: '-' }}</td>
                <td class="label">Total Dibayar</td>
                <td class="value">
                    Rp {{ number_format((float) $transaksi->sum('total_dihitung'), 0, ',', '.') }}
                </td>
            </tr>
        </table>
    @endif

    <table class="data">
        <thead>
            <tr>
                <th style="width: 28px;" class="center">No.</th>
                <th>Kode Transaksi</th>

                @if($mode === 'admin')
                    <th>Nama Penghuni</th>
                    <th style="width: 48px;" class="center">Kamar</th>
                @endif

                <th>Periode</th>
                <th style="width: 46px;" class="center">Bulan</th>
                <th style="width: 96px;" class="amount">Total Dibayar</th>
                <th style="width: 68px;">Tgl. Bayar</th>
                <th style="width: 52px;" class="center">Metode</th>
                <th>Catatan</th>
                <th style="width: 52px;" class="center">Status</th>
            </tr>
        </thead>

        <tbody>
            @forelse($transaksi->values() as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $item->kode_transaksi ?: 'Transaksi lama' }}</td>

                    @if($mode === 'admin')
                        <td>{{ $item->penghuni?->nama ?? 'Penghuni dihapus' }}</td>
                        <td class="center">{{ $item->penghuni?->room?->nomor_kamar ?? '-' }}</td>
                    @endif

                    <td>{{ $item->periode }}</td>
                    <td class="center">{{ $item->jumlah_bulan }}</td>
                    <td class="amount">
                        Rp {{ number_format((float) $item->total, 0, ',', '.') }}
                    </td>
                    <td>{{ $item->tanggal_bayar?->format('d-m-Y') ?? '-' }}</td>
                    <td class="center">{{ $item->metode_label }}</td>
                    <td>{{ $item->catatan ?: '-' }}</td>
                    <td class="center"><span class="status">{{ $item->status_label }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $mode === 'admin' ? 11 : 9 }}" class="center">
                        Belum ada riwayat pembayaran.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="summary">
        <tr>
            <td class="summary-label">Total Pembayaran</td>
            <td class="summary-value">
                Rp {{ number_format((float) $transaksi->sum('total_dihitung'), 0, ',', '.') }}
            </td>
        </tr>
    </table>

    <p class="footer">
        Dokumen ini dihasilkan otomatis oleh Kosanku pada
        {{ now()->format('d-m-Y H:i:s') }}. Riwayat hanya mencakup transaksi
        berstatus lunas.
    </p>

</body>
</html>
