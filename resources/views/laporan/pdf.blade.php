<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>LAPORAN RENCANA PENARIKAN DANA TAHUN ANGGARAN
        {{ $tahun }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 0.85rem;
            color: #111;
        }

        .kop {
            width: 100%;
            border-bottom: 3px double #111;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .kop td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }

        .kop-logo {
            width: 80px;
            text-align: center;
        }

        .kop-logo img {
            width: 64px;
            height: auto;
        }

        .kop-text {
            text-align: center;
        }

        .kop-instansi {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .kop-unit {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .kop-alamat {
            font-size: 10px;
            margin-top: 4px;
            color: #333;
        }

        h1 {
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            margin: 0 0 6px 0;
            text-transform: uppercase;
        }

        .meta {
            font-size: 11px;
            color: #333;
            margin-bottom: 14px;
            text-align: center;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }

        table.data th,
        table.data td {
            border: 1px solid #333;
            padding: 6px 10px;
            font-size: 0.85rem;
        }

        table.data th {
            /* Light blue header ties the printout to the on-screen brand. */
            background: #eff6ff;
            font-size: 14px;
        }

        .jenis-wrap {
            margin-top: 10px;
            margin-bottom: 8px;
            page-break-after: avoid;
            break-after: avoid;
        }

        .jenis-label,
        .jenis-value {
            display: inline-block;
            font-size: 11px;
            padding: 4px 10px;
            border: 1px solid #6b7280;
            border-radius: 4px;
            font-weight: bold;
            background: #ffffff;
            color: #111111;
        }

        .jenis-label {
            margin-right: 4px;
        }

        table.data {
            page-break-inside: auto;
            break-inside: auto;
        }

        tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        thead {
            display: table-header-group;
        }

        .page-break {
            page-break-before: always;
            break-before: page;
        }

        .ttd {
            width: 280px;
            margin-left: auto;
            margin-top: 28px;
            text-align: center;
            font-size: 11px;
            page-break-inside: avoid;
        }

        .ttd .nama {
            margin-top: 64px;
            font-weight: bold;
            text-decoration: underline;
        }

        .catatan {
            font-size: 10px;
            color: #333;
            margin-top: 8px;
        }
    </style>
</head>

<body>
    @php
        $bulanLabels = [
            'jan' => 'Januari',
            'feb' => 'Februari',
            'mar' => 'Maret',
            'apr' => 'April',
            'mei' => 'Mei',
            'jun' => 'Juni',
            'jul' => 'Juli',
            'agt' => 'Agustus',
            'sep' => 'September',
            'okt' => 'Oktober',
            'nov' => 'November',
            'des' => 'Desember',
        ];
        $hariIndo = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        $now = \Carbon\Carbon::now('Asia/Jakarta');
        $now->locale('id');
        $hari = $hariIndo[$now->format('l')] ?? $now->format('l');
        $tanggalCetak =
            $hari . ', ' . $now->format('d') . ' ' . $now->translatedFormat('F Y') . ' ' . $now->format('H:i') . ' WIB';
        $tanggalTtd = $now->translatedFormat('d F Y');
        $logoPath = public_path('images/Logo_PPATK_(2014).png');
    @endphp
    @foreach ($orderJenis as $jenis)
        @if ($loop->first)
            <table class="kop">
                <tr>
                    <td class="kop-logo">
                        @if (file_exists($logoPath))
                            <img src="{{ $logoPath }}" alt="Logo PPATK">
                        @endif
                    </td>
                    <td class="kop-text">
                        <div class="kop-instansi">Pusat Pelaporan dan Analisis Transaksi Keuangan</div>
                        <div class="kop-unit">Pusdiklat APU-PPT PPATK</div>
                        <div class="kop-alamat">Jl. Ir. H. Juanda No. 35, Jakarta Pusat 10120</div>
                    </td>
                    <td class="kop-logo"></td>
                </tr>
            </table>

            <h1>LAPORAN RENCANA PENARIKAN DANA<br>TAHUN ANGGARAN {{ $tahun }}</h1>
            <div class="meta">
                Dicetak: {{ $tanggalCetak }}<br>
                Sumber: Sistem RPD Pusdiklat APU-PPT PPATK
            </div>
        @else
            <div class="page-break"></div>
        @endif
        <div>
            <div class="jenis-wrap">
                <span class="jenis-label">Jenis Belanja</span>
                <span class="jenis-value">{{ $jenis }}</span>
            </div>
            <table class="data">
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th>Total (Rp)</th>
                        <th>IKPA</th>
                        <th>Target</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bulanLabels as $m => $label)
                        @php
                            $hasData = isset($rekap[$jenis]);
                            $totalJenis = $hasData ? array_sum($rekap[$jenis]) : 0;
                            $ikpaVal = 0;
                            $targetVal = '';
                            $tw = 0;
                            if ($label == 'Maret') {
                                $tw = 1;
                                $ikpaVal =
                                    $totalJenis > 0
                                        ? (($hasData
                                                ? $rekap[$jenis]['jan'] + $rekap[$jenis]['feb'] + $rekap[$jenis]['mar']
                                                : 0) /
                                                $totalJenis) *
                                            100
                                        : 0;
                                $targetVal = $targets[$jenis][$tw] ?? 15;
                            } elseif ($label == 'Juni') {
                                $tw = 2;
                                $ikpaVal =
                                    $totalJenis > 0
                                        ? (($hasData
                                                ? $rekap[$jenis]['jan'] +
                                                    $rekap[$jenis]['feb'] +
                                                    $rekap[$jenis]['mar'] +
                                                    $rekap[$jenis]['apr'] +
                                                    $rekap[$jenis]['mei'] +
                                                    $rekap[$jenis]['jun']
                                                : 0) /
                                                $totalJenis) *
                                            100
                                        : 0;
                                $targetVal = $targets[$jenis][$tw] ?? 50;
                            } elseif ($label == 'September') {
                                $tw = 3;
                                $ikpaVal =
                                    $totalJenis > 0
                                        ? (($hasData
                                                ? $rekap[$jenis]['jan'] +
                                                    $rekap[$jenis]['feb'] +
                                                    $rekap[$jenis]['mar'] +
                                                    $rekap[$jenis]['apr'] +
                                                    $rekap[$jenis]['mei'] +
                                                    $rekap[$jenis]['jun'] +
                                                    $rekap[$jenis]['jul'] +
                                                    $rekap[$jenis]['agt'] +
                                                    $rekap[$jenis]['sep']
                                                : 0) /
                                                $totalJenis) *
                                            100
                                        : 0;
                                $targetVal = $targets[$jenis][$tw] ?? 70;
                            } elseif ($label == 'Desember') {
                                $tw = 4;
                                $ikpaVal =
                                    $totalJenis > 0
                                        ? (($hasData
                                                ? $rekap[$jenis]['jan'] +
                                                    $rekap[$jenis]['feb'] +
                                                    $rekap[$jenis]['mar'] +
                                                    $rekap[$jenis]['apr'] +
                                                    $rekap[$jenis]['mei'] +
                                                    $rekap[$jenis]['jun'] +
                                                    $rekap[$jenis]['jul'] +
                                                    $rekap[$jenis]['agt'] +
                                                    $rekap[$jenis]['sep'] +
                                                    $rekap[$jenis]['okt'] +
                                                    $rekap[$jenis]['nov'] +
                                                    $rekap[$jenis]['des']
                                                : 0) /
                                                $totalJenis) *
                                            100
                                        : 0;
                                $targetVal = $targets[$jenis][$tw] ?? 90;
                            }
                        @endphp
                        <tr>
                            <td style="text-align:center;">{{ $label }}</td>
                            <td style="text-align:right; color:#222;">Rp
                                {{ number_format($hasData ? $rekap[$jenis][$m] : 0, 0, ',', '.') }}</td>
                            <td style="text-align:center; color:#222;">
                                @if ($ikpaVal)
                                    {{ number_format($ikpaVal, 2) }}%
                                    <br>
                                    @php
                                        $ikpaKet = '';
                                        if ($label == 'Desember' && $ikpaVal >= 100) {
                                            $ikpaKet = 'Tercapai';
                                        } elseif ($ikpaVal > $targetVal) {
                                            $ikpaKet = 'Melebihi target';
                                        } elseif ($ikpaVal < $targetVal) {
                                            $ikpaKet = 'Belum mencapai target';
                                        }
                                    @endphp
                                    <span
                                        style="font-size:0.95em; color:#222; font-family:Arial, sans-serif; font-weight:normal;">{{ $ikpaKet }}</span>
                                @endif
                            </td>
                            <td style="text-align:center;">
                                @if ($targetVal !== '')
                                    {{ $targetVal }}%
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr style="background:#f9fafb; font-weight:bold;">
                        <td style="text-align:center; color:#222;">Total</td>
                        <td style="text-align:right;">Rp
                            {{ number_format($hasData ? array_sum($rekap[$jenis]) : 0, 0, ',', '.') }}</td>
                        <td style="color:#222;"></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endforeach

    <div class="catatan">
        Catatan: Laporan ini dihasilkan oleh Sistem RPD berdasarkan data yang tersimpan pada tanggal cetak.
    </div>

    <div class="ttd">
        <div>Jakarta, {{ $tanggalTtd }}</div>
        <div>Pejabat Penanggung Jawab,</div>
        <div class="nama">{{ auth()->user()->name ?? '' }}</div>
    </div>
</body>

</html>
