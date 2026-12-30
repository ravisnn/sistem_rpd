@extends('layouts.app')

@section('content')
    <x-page-header title="Monitoring RPD per Bagian Substansi"
        description="Ringkasan Rencana Penarikan Dana (RPD) dan realisasi per bagian substansi.">
        <x-slot:actions>
            <form method="get" class="header-tahun flex flex-wrap items-center gap-2">
                <label for="tahun" class="text-sm font-medium text-muted">Tahun</label>
                <input type="number" name="tahun" id="tahun" value="{{ $tahun ?? date('Y') }}" min="2020"
                    max="{{ date('Y') + 1 }}" class="input w-28">
                <x-button type="submit" variant="primary">
                    <x-icon name="funnel" :size="15" /> Tampilkan
                </x-button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="mx-auto w-full max-w-350">
        <div class="w-full space-y-5">


            {{-- ================= RINGKASAN ================= --}}
            <div class="card p-5">
                <h3 class="mb-2.5 text-center text-base font-semibold">Rekapitulasi Bagian Kelompok Substansi</h3>
                <div class="overflow-x-auto">
                    <table class="grid-table w-full">
                        <thead>
                            <tr class="bg-canvas text-muted">
                                <th class="text-center">Bagian Kelompok Substansi</th>
                                <th class="text-center">Pagu</th>
                                <th class="text-center">RPD</th>
                                <th class="text-center">Realisasi</th>
                                <th class="text-center">Selisih (Pagu - RPD)</th>
                                <th class="text-center">Deviasi</th>
                                <th class="text-center">%Dev</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rekap as $uk => $bulanData)
                                @php
                                    $totalRpd = $totalRealisasi = $totalDeviasi = 0;
                                    foreach ($bulanLabels as $m => $label) {
                                        $totalRpd += $bulanData[$m]['rpd'] ?? 0;
                                        $totalRealisasi += $bulanData[$m]['realisasi'] ?? 0;
                                        $totalDeviasi += $bulanData[$m]['deviasi'] ?? 0;
                                    }
                                    $totalPagu = $totalPaguPerUnitKerja[$uk] ?? 0;
                                    $selisih = $totalPagu - $totalRpd;
                                    $percentDev = $totalRpd != 0 ? ($totalDeviasi / $totalRpd) * 100 : 0;
                                @endphp
                                <tr>
                                    <td class="font-bold text-center">{{ $uk }}</td>
                                    <td class="text-right whitespace-nowrap">Rp {{ number_format($totalPagu, 0, ',', '.') }}
                                    </td>
                                    <td class="text-right whitespace-nowrap">Rp {{ number_format($totalRpd, 0, ',', '.') }}
                                    </td>
                                    <td class="text-right whitespace-nowrap">Rp
                                        {{ number_format($totalRealisasi, 0, ',', '.') }}</td>
                                    <td class="text-right whitespace-nowrap text-error-600">Rp
                                        {{ number_format($selisih, 0, ',', '.') }}</td>
                                    <td class="text-right text-error-600 whitespace-nowrap">Rp
                                        {{ number_format($totalDeviasi, 0, ',', '.') }}</td>
                                    <td class="text-center">{{ number_format($percentDev, 2) }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ================= TABEL PER BULAN DAN TRIWULAN ================= --}}
            <div class="card p-5">
                <h3 class="mb-2.5 text-center text-base font-semibold">Tabel per Bulan Bagian Kelompok Substansi</h3>
                <div class="overflow-x-auto">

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
                        $bulanKeys = array_keys($bulanLabels);
                        $triwulanList = [
                            'I' => ['jan', 'feb', 'mar'],
                            'II' => ['apr', 'mei', 'jun'],
                            'III' => ['jul', 'agt', 'sep'],
                            'IV' => ['okt', 'nov', 'des'],
                        ];
                        $kumulatifRealisasi = [];
                    @endphp

                    <table class="grid-table w-full">
                        <thead>
                            <tr class="bg-canvas text-muted">
                                <th rowspan="2" class="sticky left-0 z-10 bg-canvas text-center">Bulan</th>
                                @foreach ($rekap as $uk => $bulanData)
                                    <th colspan="4" class="text-center">{{ $uk }}</th>
                                @endforeach
                            </tr>
                            <tr class="bg-canvas text-muted">
                                @foreach ($rekap as $uk => $bulanData)
                                    <th class="text-center">RPD</th>
                                    <th class="text-center">Realisasi</th>
                                    <th class="text-center">Deviasi</th>
                                    <th class="text-center">%Dev</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bulanLabels as $m => $label)
                                <tr>
                                    <td class="text-center sticky bg-white z-10 left-0">
                                        {{ $label }}
                                    </td>
                                    @foreach ($rekap as $uk => $data)
                                        @php
                                            $rpd = $data[$m]['rpd'] ?? 0;
                                            $realisasi = $data[$m]['realisasi'] ?? 0;
                                            $deviasi = $data[$m]['deviasi'] ?? 0;
                                            $percent = $rpd != 0 ? ($deviasi / $rpd) * 100 : 0;
                                        @endphp
                                        <td class="text-right whitespace-nowrap">Rp {{ number_format($rpd, 0, ',', '.') }}
                                        </td>
                                        <td class="text-right whitespace-nowrap">Rp
                                            {{ number_format($realisasi, 0, ',', '.') }}</td>
                                        <td class="text-right text-error-600 whitespace-nowrap">Rp
                                            {{ number_format($deviasi, 0, ',', '.') }}</td>
                                        <td class="text-center">{{ number_format($percent, 2) }}%</td>
                                    @endforeach
                                </tr>

                                {{-- ===== BARIS TRIWULAN ===== --}}
                                @foreach ($triwulanList as $twName => $months)
                                    @if (end($months) === $m)
                                        <tr class="bg-primary-50 font-semibold">
                                            <td class="sticky left-0 z-10 whitespace-nowrap bg-primary-50">
                                                Triwulan {{ $twName }}
                                            </td>
                                            @foreach ($rekap as $uk => $data)
                                                @php
                                                    // Hitung total RPD per triwulan
                                                    $rpdT = 0;
                                                    foreach ($months as $bm) {
                                                        $rpdT += $data[$bm]['rpd'] ?? 0;
                                                    }

                                                    // Simpan kumulatif RPD untuk perhitungan persen kumulatif
                                                    $kumulatifRpd[$uk] = ($kumulatifRpd[$uk] ?? 0) + $rpdT;

                                                    // Ambil total pagu berdasarkan unit kerja
                                                    $totalPagu = $totalPaguPerUnitKerja[$uk] ?? 0;

                                                    // Hitung persentase kumulatif berdasarkan total RPD kumulatif
                                                    $persenKumulatif =
                                                        $totalPagu != 0 ? ($kumulatifRpd[$uk] / $totalPagu) * 100 : 0;
                                                @endphp

                                                {{-- Tampilkan total RPD dan % kumulatif --}}
                                                <td class="text-right whitespace-nowrap">
                                                    Rp {{ number_format($rpdT, 0, ',', '.') }}
                                                </td>
                                                <td class="text-center">
                                                    {{ number_format($persenKumulatif, 2) }}%
                                                </td>
                                                <td></td>
                                                <td></td>
                                            @endforeach
                                        </tr>
                                    @endif
                                @endforeach
                            @endforeach

                            {{-- BARIS TOTAL RPD PER UNIT KERJA (setelah Triwulan IV) --}}
                            @php
                                $monthsList = array_keys($bulanLabels);
                                $totalsPerUnit = [];
                                foreach ($rekap as $uk => $bulanData) {
                                    $totalsPerUnit[$uk] = ['rpd' => 0, 'realisasi' => 0, 'deviasi' => 0];
                                    foreach ($monthsList as $bm) {
                                        $totalsPerUnit[$uk]['rpd'] += $bulanData[$bm]['rpd'] ?? 0;
                                        $totalsPerUnit[$uk]['realisasi'] += $bulanData[$bm]['realisasi'] ?? 0;
                                        $totalsPerUnit[$uk]['deviasi'] += $bulanData[$bm]['deviasi'] ?? 0;
                                    }
                                }
                            @endphp

                            <tr class="bg-primary-100 font-bold">
                                <td class="sticky left-0 z-10 bg-primary-100 text-center">Total RPD</td>
                                @foreach ($rekap as $uk => $data)
                                    @php $t = $totalsPerUnit[$uk]; @endphp
                                    <td class="text-right whitespace-nowrap">Rp {{ number_format($t['rpd'], 0, ',', '.') }}
                                    </td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                @endforeach
                            </tr>

                        </tbody>
                    </table>
                </div>

                <div class="mt-5 rounded-lg border-l-4 border-primary-600 bg-canvas px-4 py-3 text-sm text-slate-700">
                    <strong class="text-slate-800">Keterangan:</strong>
                    <ul class="mt-1.5 ml-5 list-disc">
                        <li>Tabel menampilkan rekapitulasi RPD, realisasi, deviasi, dan persentase deviasi per bulan untuk
                            setiap bagian substansi.</li>
                        <li>Baris triwulan menampilkan total RPD triwulan dan persentase kumulatif terhadap pagu.</li>
                        <li>Seluruh nilai nominal ditampilkan dalam satuan rupiah (Rp).</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
