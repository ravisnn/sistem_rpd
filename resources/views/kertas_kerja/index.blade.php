@extends('layouts.app')

@section('content')

    <x-page-header title="Monitoring RPD Tahun {{ $tahunAktif }}"
        description="Pemantauan rencana dan realisasi penarikan dana kegiatan.">
        <x-slot:actions>
            <form method="get" class="header-tahun flex flex-wrap items-center gap-2">
                <label for="tahun" class="text-sm font-medium text-muted">Tahun</label>
                <input type="number" name="tahun" id="tahun" value="{{ $tahunAktif ?? date('Y') }}" min="2020"
                    max="{{ date('Y') + 1 }}" class="input w-28">
                <x-button type="submit" variant="primary">
                    <x-icon name="funnel" :size="15" /> Tampilkan
                </x-button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="mx-auto w-full max-w-350">
        <div class="card p-5">
            @php
                // Hitung total RPD, Realisasi, Selisih per bulan hanya dari nilai yang tampil (rowspan), tidak double count
                $totalRpdPerBulan = [];
                $totalRealisasiPerBulan = [];
                $totalSelisihPerBulan = [];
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
                $rpdRowspanValues = [];
                $realisasiRowspanValues = [];
                $selisihRowspanValues = [];
                $totalPaguAkun = [];
                foreach (['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'] as $m) {
                    $totalRpdPerBulan[$m] = 0;
                    $totalRealisasiPerBulan[$m] = 0;
                    $totalSelisihPerBulan[$m] = 0;
                    $rpdRowspanValues[$m] = [];
                    $realisasiRowspanValues[$m] = [];
                    $selisihRowspanValues[$m] = [];
                }
                foreach ($data as $row) {
                    $parentKey = $row['output'] . '|' . $row['akun_kode'] . '|' . ($row['total_pagu_output_akun'] ?? 0);
                    // Hitung total pagu per akun
                    $akun = $row['akun_kode'];
                    if (!isset($totalPaguAkun[$akun])) {
                        $totalPaguAkun[$akun] = 0;
                    }
                    $totalPaguAkun[$akun] += $row['pagu'] ?? ($row['total_pagu_akun'] ?? 0);
                    foreach (
                        ['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des']
                        as $m
                    ) {
                        $rpdValue = $row['rpd'][$m] ?? 0;
                        $realisasiValue = $row['realisasi'][$m] ?? 0;
                        $selisihValue = $rpdValue - $realisasiValue;
                        $rpdKey = $parentKey . '|' . $m . '|' . $rpdValue;
                        $realisasiKey = $parentKey . '|' . $m . '|' . $realisasiValue;
                        $selisihKey = $parentKey . '|' . $m . '|' . $selisihValue;
                        if (!isset($rpdRowspanValues[$m][$rpdKey])) {
                            $totalRpdPerBulan[$m] += $rpdValue;
                            $rpdRowspanValues[$m][$rpdKey] = true;
                        }
                        if (!isset($realisasiRowspanValues[$m][$realisasiKey])) {
                            $totalRealisasiPerBulan[$m] += $realisasiValue;
                            $realisasiRowspanValues[$m][$realisasiKey] = true;
                        }
                        if (!isset($selisihRowspanValues[$m][$selisihKey])) {
                            $totalSelisihPerBulan[$m] += $selisihValue;
                            $selisihRowspanValues[$m][$selisihKey] = true;
                        }
                    }
                }
                $grandTotalPagu = array_sum($totalPaguAkun);
                $grandTotalRpd = array_sum($totalRpdPerBulan);
                $grandTotalRealisasi = array_sum($totalRealisasiPerBulan);
                $grandTotalSelisih = array_sum($totalSelisihPerBulan);
            @endphp

            <!-- Ringkasan Total Cards -->
            @php
                $selisihPaguRpd = ($grandTotalPagu ?? 0) - ($grandTotalRpd ?? 0);
                $selisihPaguRealisasi = ($grandTotalPagu ?? 0) - ($grandTotalRealisasi ?? 0);
                $summaryCards = [
                    ['label' => 'Total Pagu', 'value' => $grandTotalPagu, 'tone' => 'slate'],
                    ['label' => 'Total RPD', 'value' => $grandTotalRpd, 'tone' => 'slate'],
                    ['label' => 'Total Realisasi', 'value' => $grandTotalRealisasi, 'tone' => 'slate'],
                    ['label' => 'Selisih (Pagu - RPD)', 'value' => $selisihPaguRpd, 'tone' => 'red'],
                    ['label' => 'Selisih (RPD - Realisasi)', 'value' => $grandTotalSelisih, 'tone' => 'red'],
                    ['label' => 'Selisih (Pagu - Realisasi)', 'value' => $selisihPaguRealisasi, 'tone' => 'red'],
                ];
            @endphp

            <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($summaryCards as $card)
                    @php
                        $isRed = $card['tone'] === 'red';
                    @endphp
                    <div
                        class="card flex flex-col justify-between p-4 {{ $isRed ? 'border-red-100 bg-red-50/50' : 'bg-canvas' }}">
                        <p
                            class="text-xs font-semibold uppercase tracking-wide {{ $isRed ? 'text-red-500' : 'text-muted' }}">
                            {{ $card['label'] }}
                        </p>
                        <p
                            class="mt-2 text-lg font-bold tabular-nums sm:text-xl {{ $isRed ? 'text-error-600' : 'text-ink' }}">
                            Rp {{ number_format($card['value']) }}
                        </p>
                    </div>
                @endforeach
            </div>

            <h3 class="mb-2.5 text-center text-base font-semibold">Tabel Monitoring RPD per Rincian Kegiatan
            </h3>
            <div class="overflow-x-auto block w-full">
                <table class="w-full bg-white rounded-lg text-ink text-sm grid-table">
                    <thead>
                        <tr class="bg-canvas text-muted">
                            <th rowspan="2" class="text-center w-35 bg-canvas">Kegiatan</th>
                            <th rowspan="2" class="text-center">Output/KRO/RO</th>
                            <th rowspan="2" class="text-center">Komponen</th>
                            <th rowspan="2" class="text-center">Jenis Belanja</th>
                            <th rowspan="2" class="text-center">Bagian Kelompok
                                Substansi</th>
                            <th rowspan="2" class="text-center">Sub Komponen</th>
                            <th rowspan="2" class="text-center">Pagu</th>
                            @foreach (['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $m)
                                <th colspan="3" class="text-center">{{ $m }}
                                </th>
                            @endforeach
                            <th rowspan="2" class="text-center">Total RPD</th>
                        </tr>
                        <tr class="bg-canvas text-muted">
                            @foreach (['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'] as $m)
                                <th class="text-center">RPD</th>
                                <th class="text-center">Realisasi</th>
                                <th class="text-center">
                                    Selisih</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            // Hitung rowspan untuk output, kegiatan, komponen, jenis belanja, akun, unit kerja
                            $outputCounts = $kegiatanCounts = $komponenCounts = $jenisBelanjaCounts = $akunCounts = $unitKerjaCounts = [];
                            $totalPaguAkun = [];
                            foreach ($data as $row) {
                                $output = $row['output'];
                                $kegiatan = $row['kegiatan'];
                                $komponen = $row['komponen'];
                                $jenisBelanja = $row['jenis_belanja'] ?? '-';
                                $akun = $row['akun_kode'];
                                $unitKerja = $row['unit_kerja'] ?? '-';
                                if (!isset($outputCounts[$output])) {
                                    $outputCounts[$output] = 0;
                                }
                                if (!isset($kegiatanCounts[$kegiatan])) {
                                    $kegiatanCounts[$kegiatan] = 0;
                                }
                                if (!isset($komponenCounts[$komponen])) {
                                    $komponenCounts[$komponen] = 0;
                                }
                                if (!isset($jenisBelanjaCounts[$jenisBelanja])) {
                                    $jenisBelanjaCounts[$jenisBelanja] = 0;
                                }
                                if (!isset($akunCounts[$akun])) {
                                    $akunCounts[$akun] = 0;
                                }
                                if (!isset($unitKerjaCounts[$unitKerja])) {
                                    $unitKerjaCounts[$unitKerja] = 0;
                                }
                                $outputCounts[$output]++;
                                $kegiatanCounts[$kegiatan]++;
                                $komponenCounts[$komponen]++;
                                $jenisBelanjaCounts[$jenisBelanja]++;
                                $akunCounts[$akun]++;
                                $unitKerjaCounts[$unitKerja]++;
                                if (!isset($totalPaguAkun[$akun])) {
                                    $totalPaguAkun[$akun] = 0;
                                }
                                $totalPaguAkun[$akun] += $row['pagu'] ?? ($row['total_pagu_akun'] ?? 0);
                            }
                            $outputRendered = $kegiatanRendered = $komponenRendered = $jenisBelanjaRendered = $akunRendered = $unitKerjaRendered = [];
                        @endphp
                        @php
                            // Sort data by kegiatan then output
                            $sortedData = collect($data)
                                ->sortBy([['kegiatan', 'asc'], ['output', 'asc']])
                                ->values();
                            // Hitung kombinasi unik kegiatan+output dan mapping baris
                            $comboCounts = [];
                            $akunByCombo = [];
                            foreach ($sortedData as $row) {
                                $key = $row['kegiatan'] . '|' . $row['output'];
                                if (!isset($comboCounts[$key])) {
                                    $comboCounts[$key] = 0;
                                }
                                $comboCounts[$key]++;
                                if (!isset($akunByCombo[$key])) {
                                    $akunByCombo[$key] = [];
                                }
                                if (!in_array($row['akun_kode'], $akunByCombo[$key])) {
                                    $akunByCombo[$key][] = $row['akun_kode'];
                                }
                            }
                            $renderedCombo = [];
                        @endphp
                        @php
                            // Hitung total per unit kerja (pagu, total RPD 12 bulan, total realisasi, selisih = pagu - rpd)
                            // plus per-bulan breakdown untuk RPD/Realisasi/Selisih
                            $unitTotals = [];
                            $unitTotalsByMonth = []; // $unitTotalsByMonth[unit][m] = ['rpd'=>..,'realisasi'=>..,'selisih'=>..]
                            $months = [
                                'jan',
                                'feb',
                                'mar',
                                'apr',
                                'mei',
                                'jun',
                                'jul',
                                'agt',
                                'sep',
                                'okt',
                                'nov',
                                'des',
                            ];
                            foreach ($sortedData as $row) {
                                $unit = $row['unit_kerja'] ?? 'Umum';
                                $unitKey = trim($unit) === '' ? 'Umum' : $unit;
                                if (!isset($unitTotals[$unitKey])) {
                                    $unitTotals[$unitKey] = [
                                        'pagu' => 0,
                                        'rpd' => 0,
                                        'realisasi' => 0,
                                        'selisih' => 0,
                                    ];
                                }
                                if (!isset($unitTotalsByMonth[$unitKey])) {
                                    $unitTotalsByMonth[$unitKey] = [];
                                    foreach ($months as $mm) {
                                        $unitTotalsByMonth[$unitKey][$mm] = [
                                            'rpd' => 0,
                                            'realisasi' => 0,
                                            'selisih' => 0,
                                        ];
                                    }
                                }
                                $paguVal = $row['total_pagu_output_akun'] ?? ($row['pagu'] ?? 0);
                                $rpdVal = array_sum($row['rpd'] ?? []);
                                $realisasiVal = array_sum($row['realisasi'] ?? []);
                                $selisihVal = $paguVal - $rpdVal; // selisih summary = Pagu - RPD
                                $unitTotals[$unitKey]['pagu'] += $paguVal;
                                $unitTotals[$unitKey]['rpd'] += $rpdVal;
                                $unitTotals[$unitKey]['realisasi'] += $realisasiVal;
                                $unitTotals[$unitKey]['selisih'] += $selisihVal;

                                // per-month accumulation (monthly selisih = rpd_month - realisasi_month)
                                foreach ($months as $m) {
                                    $rpdMonth = $row['rpd'][$m] ?? 0;
                                    $realisasiMonth = $row['realisasi'][$m] ?? 0;
                                    $selisihMonth = $rpdMonth - $realisasiMonth;
                                    $unitTotalsByMonth[$unitKey][$m]['rpd'] += $rpdMonth;
                                    $unitTotalsByMonth[$unitKey][$m]['realisasi'] += $realisasiMonth;
                                    $unitTotalsByMonth[$unitKey][$m]['selisih'] += $selisihMonth;
                                }
                            }
                        @endphp
                        @if ($sortedData->count() === 0)
                            <tr>
                                <td colspan="44" class="text-center text-muted italic">Tidak ada data</td>
                            </tr>
                        @else
                            @php $rowspanRemaining = []; @endphp
                            @foreach ($sortedData as $row)
                                <tr>
                                    @php
                                        $key = $row['kegiatan'] . '|' . $row['output'];
                                        if (!isset($rowspanRemaining[$key])) {
                                            $rowspanRemaining[$key] = $comboCounts[$key] ?? 1;
                                        }
                                        $rowspanRemaining[$key]--;
                                    @endphp
                                    @if (empty($renderedCombo[$key]))
                                        <td rowspan="{{ $comboCounts[$key] }}" class="align-top text-center w-35 bg-white">
                                            {{ $row['kegiatan'] }}</td>
                                        <td rowspan="{{ $comboCounts[$key] }}" class="align-top text-center">
                                            {{ $row['output'] }}</td>
                                        @php $renderedCombo[$key] = true; @endphp
                                    @endif
                                    <td class="align-top text-center">
                                        {{ $row['komponen'] }}</td>
                                    <td class="align-top text-center">
                                        {{ $row['jenis_belanja'] ?? '-' }}</td>
                                    <td class="align-top text-center">
                                        {{ $row['unit_kerja'] ?? '-' }}</td>
                                    <td class="align-top text-center">
                                        {{ $row['akun_kode'] }}</td>
                                    <td class="nominal-cell align-top text-right">
                                        Rp {{ number_format($row['total_pagu_output_akun'] ?? 0) }}</td>
                                    @foreach (['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'] as $m)
                                        <td class="nominal-cell align-top text-right">
                                            Rp {{ number_format($row['rpd'][$m] ?? 0) }}
                                        </td>
                                        <td class="nominal-cell align-top text-right">
                                            Rp {{ number_format($row['realisasi'][$m] ?? 0) }}
                                        </td>
                                        <td class="nominal-cell align-top text-error-600 text-right">
                                            Rp
                                            {{ number_format(($row['rpd'][$m] ?? 0) - ($row['realisasi'][$m] ?? 0)) }}
                                        </td>
                                    @endforeach
                                    {{-- Total RPD untuk baris ini (jumlah 12 bulan) --}}
                                    <td class="nominal-cell align-top font-bold text-right">
                                        Rp {{ number_format(array_sum($row['rpd'] ?? [])) }}
                                    </td>
                                </tr>
                            @endforeach
                        @endif

                        {{-- Tampilkan baris ringkasan untuk Unit Kerja "Umum" (letakkan sebelum baris Total global) --}}
                        @php
                            $umumTotal = ['pagu' => 0, 'rpd' => 0, 'realisasi' => 0, 'selisih' => 0];
                            $umumKey = null;
                            foreach ($unitTotals as $uk => $vals) {
                                if (strtolower(trim($uk)) === 'umum') {
                                    $umumTotal = $vals;
                                    $umumKey = $uk;
                                    break;
                                }
                            }
                            $umumByMonth = [];
                            if ($umumKey && isset($unitTotalsByMonth[$umumKey])) {
                                $umumByMonth = $unitTotalsByMonth[$umumKey];
                            } else {
                                // default zeros
                                $umumByMonth = [];
                                foreach (
                                    ['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des']
                                    as $mm
                                ) {
                                    $umumByMonth[$mm] = ['rpd' => 0, 'realisasi' => 0, 'selisih' => 0];
                                }
                            }
                            $activeRowspan = false;
                            foreach ($rowspanRemaining ?? [] as $rem) {
                                if ($rem > 0) {
                                    $activeRowspan = true;
                                    break;
                                }
                            }
                            $summaryColspan = $activeRowspan ? 4 : 6;
                        @endphp
                        <tr class="font-bold">
                            <td colspan="{{ $summaryColspan }}" class="align-top text-center">Umum</td>
                            <td class="nominal-cell align-top text-right whitespace-nowrap">Rp
                                {{ number_format($umumTotal['pagu']) }}</td>
                            @foreach (['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'] as $m)
                                <td class="nominal-cell align-top text-right whitespace-nowrap">Rp
                                    {{ number_format($umumByMonth[$m]['rpd'] ?? 0) }}</td>
                                <td class="nominal-cell align-top text-right whitespace-nowrap">Rp
                                    {{ number_format($umumByMonth[$m]['realisasi'] ?? 0) }}</td>
                                <td class="nominal-cell align-top text-right whitespace-nowrap text-error-600">Rp
                                    {{ number_format($umumByMonth[$m]['selisih'] ?? 0) }}</td>
                            @endforeach
                            <td class="nominal-cell align-top text-right whitespace-nowrap font-bold">Rp
                                {{ number_format($umumTotal['rpd']) }}</td>
                        </tr>

                        {{-- TOTAL BARIS UNTUK TABEL MONITORING: Total Pagu + Total per bulan (RPD/Realisasi/Selisih) --}}
                        <tr class="bg-canvas font-bold">
                            <td colspan="{{ $summaryColspan ?? 6 }}" class="align-top text-center">Total Pagu</td>
                            {{-- Total Pagu --}}
                            <td class="nominal-cell align-top text-right whitespace-nowrap">Rp
                                {{ number_format($grandTotalPagu ?? array_sum($totalPaguAkun ?? [])) }}</td>
                            {{-- Per-bulan totals: gunakan totalRpdPerBulan, totalRealisasiPerBulan, totalSelisihPerBulan yang dihitung di atas --}}
                            @foreach (['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'] as $m)
                                <td class="nominal-cell align-top text-right whitespace-nowrap">Rp
                                    {{ number_format($totalRpdPerBulan[$m] ?? 0) }}</td>
                                <td class="nominal-cell align-top text-right whitespace-nowrap">Rp
                                    {{ number_format($totalRealisasiPerBulan[$m] ?? 0) }}</td>
                                <td class="nominal-cell align-top text-right whitespace-nowrap text-error-600">Rp
                                    {{ number_format($totalSelisihPerBulan[$m] ?? ($totalRpdPerBulan[$m] ?? 0) - ($totalRealisasiPerBulan[$m] ?? 0)) }}
                                </td>
                            @endforeach
                            {{-- Total dari Total RPD per baris (jumlah keseluruhan RPD) --}}
                            <td class="nominal-cell align-top text-right whitespace-nowrap">Rp
                                {{ number_format($grandTotalRpd ?? array_sum($totalRpdPerBulan ?? [])) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div> <!-- penutup overflow-x-auto -->
        </div><!-- /card utama -->

        {{-- Tabel Rekapitulasi Rincian Kegiatan --}}
        @php
            $ringkasan = [];
            $grandPagu = 0;
            $grandRpd = 0;
            $grandRealisasi = 0;
            $grandSelisih = 0;

            foreach ($data as $row) {
                // Parent key unik
                $key = $row['kegiatan'] . '|' . $row['output'] . '|' . $row['akun_kode'];

                if (!isset($ringkasan[$key])) {
                    $ringkasan[$key] = [
                        'kegiatan' => $row['kegiatan'],
                        'output' => $row['output'],
                        'komponen' => $row['komponen'],
                        'jenis_belanja' => $row['jenis_belanja'],
                        'unit_kerja' => $row['unit_kerja'],
                        'akun' => $row['akun_kode'],
                        'pagu' => 0,
                        'rpd' => 0,
                        'realisasi' => 0,
                        'selisih' => 0,
                    ];
                }

                // Ambil pagu
                $pagu = $row['total_pagu_output_akun'] ?? ($row['pagu'] ?? 0);

                // Hitung total RPD & Realisasi 12 bulan
                $totalRpd = array_sum($row['rpd']);
                $totalRealisasi = array_sum($row['realisasi']);

                // ❁ESelisih baru = Pagu - RPD
                $totalSelisih = $pagu - $totalRpd;

                // Simpan ke ringkasan
                $ringkasan[$key]['pagu'] += $pagu;
                $ringkasan[$key]['rpd'] += $totalRpd;
                $ringkasan[$key]['realisasi'] += $totalRealisasi;
                $ringkasan[$key]['selisih'] += $totalSelisih;

                // Hitung grand total
                $grandPagu += $pagu;
                $grandRpd += $totalRpd;
                $grandRealisasi += $totalRealisasi;
                $grandSelisih += $totalSelisih;
            }
            // Hitung rowspan
            $rowspanData = [];
            foreach ($ringkasan as $key => $item) {
                $kegiatan = $item['kegiatan'];
                $output = $item['output'];
                $akun = $item['akun'];

                // ROWSPAN KEGIATAN PER OUTPUT
                // contoh: "3365|DCF.001"
                $kgKey = $kegiatan . '|' . $output;
                if (!isset($rowspanData['kegiatan'][$kgKey])) {
                    $rowspanData['kegiatan'][$kgKey] = 0;
                }
                $rowspanData['kegiatan'][$kgKey]++;

                // ROWSPAN OUTPUT
                if (!isset($rowspanData['output'][$kgKey])) {
                    $rowspanData['output'][$kgKey] = 0;
                }
                $rowspanData['output'][$kgKey]++;

                // ROWSPAN AKUN
                $kaKey = $kgKey . '|' . $akun;
                if (!isset($rowspanData['akun'][$kaKey])) {
                    $rowspanData['akun'][$kaKey] = 0;
                }
                $rowspanData['akun'][$kaKey]++;
            }

            // Penanda cell yang sudah ditampilkan
            $printedKegiatan = [];
            $printedOutput = [];
            $printedAkun = [];
        @endphp
        <!-- Card Rekapitulasi Rincian Kegiatan -->
        <div class="card p-5 mt-5">
            <h3 class="mb-2.5 text-center text-base font-semibold">
                Rekapitulasi Rincian Kegiatan
            </h3>

            <div class="w-full overflow-x-auto mt-4">
                <table class="w-full min-w-225 text-sm bg-white grid-table">
                    <thead>
                        <tr class="bg-canvas text-muted">
                            <th class="text-center ">Kegiatan</th>
                            <th class="text-center ">Output</th>
                            <th class="text-center ">Komponen</th>
                            <th class="text-center ">Jenis Belanja</th>
                            <th class="text-center ">Bagian Kelompok
                                Substansi</th>
                            <th class="text-center ">Sub Komponen</th>
                            <th class="text-center ">Pagu</th>
                            <th class="text-center ">RPD</th>
                            <th class="text-center ">Realisasi</th>
                            <th class="text-center ">Selisih (Pagu - RPD)
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($ringkasan as $key => $item)
                            @php
                                // Key untuk grouping rowspan
                                $kgKey = $item['kegiatan'] . '|' . $item['output'];
                                $outputKey = $kgKey;
                                $akunKey = $kgKey . '|' . $item['akun'];
                            @endphp

                            <tr>

                                {{-- =======================
                        KEGIATAN (ROWSPAN PER OUTPUT)
                      ======================= --}}
                                @if (!isset($printedKegiatan[$kgKey]))
                                    <td rowspan="{{ $rowspanData['kegiatan'][$kgKey] }}" class="align-top text-center ">
                                        {{ $item['kegiatan'] }}
                                    </td>
                                    @php $printedKegiatan[$kgKey] = true; @endphp
                                @endif

                                {{-- OUTPUT --}}
                                @if (!isset($printedOutput[$outputKey]))
                                    <td rowspan="{{ $rowspanData['output'][$outputKey] }}" class="align-top text-center ">
                                        {{ $item['output'] }}
                                    </td>
                                    @php $printedOutput[$outputKey] = true; @endphp
                                @endif

                                {{-- tampilkan field dari $item (bukan $row) --}}
                                <td class="align-top text-center">
                                    {{ $item['komponen'] }}</td>
                                <td class="align-top text-center">
                                    {{ $item['jenis_belanja'] ?? '-' }}</td>
                                <td class="align-top text-center">
                                    {{ $item['unit_kerja'] ?? '-' }}</td>

                                {{-- AKUN / SUB KOMPONEN --}}
                                @if (!isset($printedAkun[$akunKey]))
                                    <td rowspan="{{ $rowspanData['akun'][$akunKey] }}" class="text-center ">
                                        {{ $item['akun'] }}
                                    </td>
                                    @php $printedAkun[$akunKey] = true; @endphp
                                @endif


                                {{-- PAGU --}}
                                <td class="text-right ">
                                    Rp {{ number_format($item['pagu'], 0, ',', '.') }}
                                </td>

                                {{-- RPD --}}
                                <td class="text-right ">
                                    Rp {{ number_format($item['rpd'], 0, ',', '.') }}
                                </td>

                                {{-- REALISASI --}}
                                <td class="text-right ">
                                    Rp {{ number_format($item['realisasi'], 0, ',', '.') }}
                                </td>

                                {{-- SELISIH --}}
                                <td class="text-right  text-error-600">
                                    Rp {{ number_format($item['selisih'], 0, ',', '.') }}
                                </td>

                            </tr>
                        @endforeach
                        @php
                            // Hitung ringkasan total untuk unit kerja 'Umum' (case-insensitive)
                            $umumRingkasan = ['pagu' => 0, 'rpd' => 0, 'realisasi' => 0, 'selisih' => 0];
                            foreach ($ringkasan as $k => $it) {
                                $uk = strtolower(trim($it['unit_kerja'] ?? ''));
                                if ($uk === '' || $uk === 'umum') {
                                    $umumRingkasan['pagu'] += $it['pagu'] ?? 0;
                                    $umumRingkasan['rpd'] += $it['rpd'] ?? 0;
                                    $umumRingkasan['realisasi'] += $it['realisasi'] ?? 0;
                                    $umumRingkasan['selisih'] += $it['selisih'] ?? 0;
                                }
                            }
                        @endphp

                        {{-- Total Unit Kerja: Umum (ringkasan per kolom) --}}
                        <tr class="font-bold">
                            <td colspan="6" class="text-center">Umum</td>
                            <td class="text-right whitespace-nowrap">Rp {{ number_format($umumRingkasan['pagu'] ?? 0) }}
                            </td>
                            <td class="text-right whitespace-nowrap">Rp {{ number_format($umumRingkasan['rpd'] ?? 0) }}
                            </td>
                            <td class="text-right whitespace-nowrap">Rp
                                {{ number_format($umumRingkasan['realisasi'] ?? 0) }}</td>
                            <td class="text-right text-error-600 whitespace-nowrap">Rp
                                {{ number_format($umumRingkasan['selisih'] ?? 0) }}</td>
                        </tr>

                        {{-- GRAND TOTAL --}}
                        <tr class="bg-canvas font-bold">
                            <td colspan="6" class=" text-center">
                                Total Pagu
                            </td>

                            <td class=" text-right whitespace-nowrap">
                                Rp {{ number_format($grandPagu) }}
                            </td>

                            <td class=" text-right whitespace-nowrap">
                                Rp {{ number_format($grandRpd) }}
                            </td>

                            <td class=" text-right whitespace-nowrap">
                                Rp {{ number_format($grandRealisasi) }}
                            </td>

                            <td class=" text-right text-error-600 whitespace-nowrap">
                                Rp {{ number_format($grandSelisih) }}
                            </td>
                        </tr>

                    </tbody>
                </table>
            </div>
        </div><!-- /card ringkasan -->
        <!-- Card Tabel Monitoring RPD per Rincian Output + Ringkasan lanjutan -->
        <div class="card p-5 mt-5">
            {{-- Summary tabel per Kegiatan + Output: Kegiatan | Output | Komponen | Jenis Belanja | Bag. Kelompok Substansi | Pagu | RPD | Realisasi | Selisih (Pagu - RPD) --}}
            @php
                // Build summary grouped by kegiatan|output
                $summary = [];
                foreach ($data as $row) {
                    $keg = $row['kegiatan'] ?? '';
                    $out = $row['output'] ?? '';
                    $key = $keg . '|' . $out;
                    if (!isset($summary[$key])) {
                        $summary[$key] = [
                            'kegiatan' => $keg,
                            'output' => $out,
                            'komponen' => [],
                            'jenis_belanja' => [],
                            'bag_kelompok_substansi' => [],
                            'pagu' => 0,
                            'rpd' => 0,
                            'realisasi' => 0,
                        ];
                    }
                    // collect unique komponen / jenis / unit
                    if (!empty($row['komponen'])) {
                        $summary[$key]['komponen'][$row['komponen']] = true;
                    }
                    $jb = $row['jenis_belanja'] ?? '-';
                    if (!empty($jb)) {
                        $summary[$key]['jenis_belanja'][$jb] = true;
                    }
                    $unit = $row['unit_kerja'] ?? '-';
                    if (!empty($unit)) {
                        $summary[$key]['bag_kelompok_substansi'][$unit] = true;
                    }

                    // pagu: prefer pre-aggregated keys when present
                    $paguVal = $row['total_pagu_output_akun'] ?? ($row['total_pagu_akun'] ?? ($row['pagu'] ?? 0));
                    $summary[$key]['pagu'] += (int) $paguVal;

                    // rpd and realisasi are arrays per month in $row
                    $rpdVal = is_array($row['rpd'] ?? null) ? array_sum($row['rpd']) : (int) ($row['rpd'] ?? 0);
                    $realVal = is_array($row['realisasi'] ?? null)
                        ? array_sum($row['realisasi'])
                        : (int) ($row['realisasi'] ?? 0);
                    $summary[$key]['rpd'] += (int) $rpdVal;
                    $summary[$key]['realisasi'] += (int) $realVal;
                }
                // Convert sets to readable strings and sort summary by kegiatan/output
                $summaryList = collect($summary)
                    ->map(function ($s) {
                        $s['komponen'] = empty($s['komponen']) ? '-' : implode(', ', array_keys($s['komponen']));
                        $s['jenis_belanja'] = empty($s['jenis_belanja'])
                            ? '-'
                            : implode(', ', array_keys($s['jenis_belanja']));
                        $s['bag_kelompok_substansi'] = empty($s['bag_kelompok_substansi'])
                            ? '-'
                            : implode(', ', array_keys($s['bag_kelompok_substansi']));
                        $s['selisih'] = $s['pagu'] - $s['rpd'];
                        return $s;
                    })
                    ->sortBy([['kegiatan', 'asc'], ['output', 'asc']])
                    ->values();

                // Compute Umum and Grand totals from original $summary (which still contains arrays for bag_kelompok_substansi)
                $umumPagu = $umumRpd = $umumRealisasi = 0;
                $grandPagu = $grandRpd = $grandRealisasi = 0;
                foreach ($summary as $orig) {
                    $paguVal = (int) ($orig['pagu'] ?? 0);
                    $rpdVal = (int) ($orig['rpd'] ?? 0);
                    $realVal = (int) ($orig['realisasi'] ?? 0);
                    $grandPagu += $paguVal;
                    $grandRpd += $rpdVal;
                    $grandRealisasi += $realVal;
                    // detect 'Umum' unit: either explicit 'Umum' key or empty unit
                    $units = array_keys($orig['bag_kelompok_substansi'] ?? []);
                    $hasUmum = false;
                    foreach ($units as $u) {
                        if (trim($u) === '' || strtolower(trim($u)) === 'umum') {
                            $hasUmum = true;
                            break;
                        }
                    }
                    if ($hasUmum) {
                        $umumPagu += $paguVal;
                        $umumRpd += $rpdVal;
                        $umumRealisasi += $realVal;
                    }
                }
            @endphp
            <h3 class="mb-2.5 text-center text-base font-semibold">Tabel Monitoring RPD per Rincian Output</h3>

            @php
                $months = ['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'];

                // Build aggregation per kegiatan|output with per-month RPD/Realisasi
                $monitor = [];
                foreach ($data as $row) {
                    $keg = $row['kegiatan'] ?? '';
                    $out = $row['output'] ?? '';
                    $key = $keg . '|' . $out;
                    if (!isset($monitor[$key])) {
                        $monitor[$key] = [
                            'kegiatan' => $keg,
                            'output' => $out,
                            'komponen' => [],
                            'jenis_belanja' => [],
                            'bag_kelompok_substansi' => [],
                            'pagu' => 0,
                            'rpd_month' => [],
                            'realisasi_month' => [],
                        ];
                        foreach ($months as $m) {
                            $monitor[$key]['rpd_month'][$m] = 0;
                            $monitor[$key]['realisasi_month'][$m] = 0;
                        }
                    }

                    if (!empty($row['komponen'])) {
                        $monitor[$key]['komponen'][$row['komponen']] = true;
                    }
                    $jb = $row['jenis_belanja'] ?? '-';
                    if (!empty($jb)) {
                        $monitor[$key]['jenis_belanja'][$jb] = true;
                    }
                    $unit = $row['unit_kerja'] ?? '-';
                    if (!empty($unit)) {
                        $monitor[$key]['bag_kelompok_substansi'][$unit] = true;
                    }

                    $paguVal = $row['total_pagu_output_akun'] ?? ($row['total_pagu_akun'] ?? ($row['pagu'] ?? 0));
                    $monitor[$key]['pagu'] += (int) $paguVal;

                    foreach ($months as $m) {
                        $monitor[$key]['rpd_month'][$m] += $row['rpd'][$m] ?? 0;
                        $monitor[$key]['realisasi_month'][$m] += $row['realisasi'][$m] ?? 0;
                    }
                }

                // Prepare list and compute totals per key
                $monitorList = collect($monitor)
                    ->map(function ($s) use ($months) {
                        $s['komponen'] = empty($s['komponen']) ? '-' : implode(', ', array_keys($s['komponen']));
                        $s['jenis_belanja'] = empty($s['jenis_belanja'])
                            ? '-'
                            : implode(', ', array_keys($s['jenis_belanja']));
                        $s['bag_kelompok_substansi'] = empty($s['bag_kelompok_substansi'])
                            ? '-'
                            : implode(', ', array_keys($s['bag_kelompok_substansi']));
                        $s['rpd_total'] = array_sum($s['rpd_month'] ?? []);
                        $s['realisasi_total'] = array_sum($s['realisasi_month'] ?? []);
                        $s['selisih_total'] = $s['pagu'] - $s['rpd_total'];
                        return $s;
                    })
                    ->sortBy([['kegiatan', 'asc'], ['output', 'asc']])
                    ->values();

                // Compute Umum totals (unit_kerja empty or 'Umum') and grand totals
                $umum = [
                    'pagu' => 0,
                    'rpd_month' => [],
                    'realisasi_month' => [],
                    'rpd_total' => 0,
                    'realisasi_total' => 0,
                ];
                foreach ($months as $m) {
                    $umum['rpd_month'][$m] = 0;
                    $umum['realisasi_month'][$m] = 0;
                }
                $grand = [
                    'pagu' => 0,
                    'rpd_month' => [],
                    'realisasi_month' => [],
                    'rpd_total' => 0,
                    'realisasi_total' => 0,
                ];
                foreach ($months as $m) {
                    $grand['rpd_month'][$m] = 0;
                    $grand['realisasi_month'][$m] = 0;
                }

                foreach ($data as $row) {
                    $unit = strtolower(trim($row['unit_kerja'] ?? ''));
                    $isUmum = $unit === '' || $unit === 'umum';
                    $paguVal = $row['total_pagu_output_akun'] ?? ($row['total_pagu_akun'] ?? ($row['pagu'] ?? 0));
                    if ($isUmum) {
                        $umum['pagu'] += (int) $paguVal;
                    }
                    $grand['pagu'] += (int) $paguVal;
                    foreach ($months as $m) {
                        $r = $row['rpd'][$m] ?? 0;
                        $re = $row['realisasi'][$m] ?? 0;
                        if ($isUmum) {
                            $umum['rpd_month'][$m] += $r;
                            $umum['realisasi_month'][$m] += $re;
                        }
                        $grand['rpd_month'][$m] += $r;
                        $grand['realisasi_month'][$m] += $re;
                    }
                }
                $umum['rpd_total'] = array_sum($umum['rpd_month']);
                $umum['realisasi_total'] = array_sum($umum['realisasi_month']);
                $umum['selisih_total'] = $umum['pagu'] - $umum['rpd_total'];

                $grand['rpd_total'] = array_sum($grand['rpd_month']);
                $grand['realisasi_total'] = array_sum($grand['realisasi_month']);
                $grand['selisih_total'] = $grand['pagu'] - $grand['rpd_total'];
            @endphp

            <div class="overflow-x-auto mb-3">
                <table class="w-full text-sm bg-white min-w-275 grid-table">
                    <thead>
                        <tr class="bg-canvas text-muted">
                            <th rowspan="2" class=" text-center">Kegiatan</th>
                            <th rowspan="2" class=" text-center">Output</th>
                            <th rowspan="2" class=" text-center">Komponen</th>
                            <th rowspan="2" class=" text-center">Jenis Belanja</th>
                            <th rowspan="2" class=" text-center">Bagian Kelompok Substansi</th>
                            <th rowspan="2" class=" text-center">Pagu</th>
                            @foreach (['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $month)
                                <th colspan="3" class="text-center ">{{ $month }}</th>
                            @endforeach
                            <th rowspan="2" class=" text-center">Total RPD</th>
                        </tr>
                        <tr class="bg-canvas text-muted">
                            @foreach ($months as $m)
                                <th class=" text-center">RPD</th>
                                <th class=" text-center">Realisasi</th>
                                <th class=" text-center">Selisih</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($monitorList as $s)
                            <tr>
                                <td class="text-center ">{{ $s['kegiatan'] }}</td>
                                <td class="">{{ $s['output'] }}</td>
                                <td class="text-center ">{{ $s['komponen'] }}</td>
                                <td class="text-center ">{{ $s['jenis_belanja'] }}</td>
                                <td class="text-center ">{{ $s['bag_kelompok_substansi'] }}</td>
                                <td class=" text-right whitespace-nowrap">Rp {{ number_format($s['pagu']) }}</td>
                                @foreach ($months as $m)
                                    @php
                                        $rpd = $s['rpd_month'][$m] ?? 0;
                                        $re = $s['realisasi_month'][$m] ?? 0;
                                        $sel = $rpd - $re;
                                    @endphp
                                    <td class=" text-right whitespace-nowrap">Rp {{ number_format($rpd) }}</td>
                                    <td class=" text-right whitespace-nowrap">Rp {{ number_format($re) }}</td>
                                    <td class=" text-right text-error-600 whitespace-nowrap">Rp {{ number_format($sel) }}
                                    </td>
                                @endforeach
                                <td class=" text-right font-bold whitespace-nowrap">Rp
                                    {{ number_format($s['rpd_total']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 6 + count($months) * 3 + 1 }}" class="text-center  text-muted">Tidak ada
                                    data</td>
                            </tr>
                        @endforelse

                        {{-- Baris Umum --}}
                        <tr class="font-bold">
                            <td colspan="5" class="text-center ">Umum</td>
                            <td class=" text-right whitespace-nowrap">Rp {{ number_format($umum['pagu']) }}</td>
                            @foreach ($months as $m)
                                <td class=" text-right whitespace-nowrap">Rp
                                    {{ number_format($umum['rpd_month'][$m] ?? 0) }}</td>
                                <td class=" text-right whitespace-nowrap">Rp
                                    {{ number_format($umum['realisasi_month'][$m] ?? 0) }}</td>
                                <td class=" text-right text-error-600 whitespace-nowrap">Rp
                                    {{ number_format(($umum['rpd_month'][$m] ?? 0) - ($umum['realisasi_month'][$m] ?? 0)) }}
                                </td>
                            @endforeach
                            <td class=" text-right font-bold">Rp {{ number_format($umum['rpd_total']) }}</td>
                        </tr>

                        {{-- Grand Total --}}
                        <tr class="font-bold">
                            <td colspan="5" class="text-center">Total</td>
                            <td class=" text-right whitespace-nowrap">Rp {{ number_format($grand['pagu']) }}</td>
                            @foreach ($months as $m)
                                <td class=" text-right whitespace-nowrap">Rp
                                    {{ number_format($grand['rpd_month'][$m] ?? 0) }}</td>
                                <td class=" text-right whitespace-nowrap">Rp
                                    {{ number_format($grand['realisasi_month'][$m] ?? 0) }}</td>
                                <td class=" text-right text-error-600 whitespace-nowrap">Rp
                                    {{ number_format(($grand['rpd_month'][$m] ?? 0) - ($grand['realisasi_month'][$m] ?? 0)) }}
                                </td>
                            @endforeach
                            <td class=" text-right font-bold whitespace-nowrap">Rp
                                {{ number_format($grand['rpd_total']) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div><!-- /card section 3: Tabel Monitoring RPD per Rincian Output -->

        <div class="card p-5 mt-5"><!-- section 4: Rekapitulasi Rincian Output -->
            <h3 class="mb-2 text-center text-base font-semibold">Rekapitulasi Rincian Output</h3>
            <div class="overflow-x-auto mb-3">
                <table class="w-full text-sm grid-table">
                    <thead>
                        <tr class="bg-canvas text-muted">
                            <th class=" text-center">Kegiatan</th>
                            <th class=" text-center">Output</th>
                            <th class=" text-center">Komponen</th>
                            <th class=" text-center">Jenis Belanja</th>
                            <th class=" text-center">Bagian Kelompok Substansi</th>
                            <th class=" text-center">Pagu</th>
                            <th class=" text-center">RPD</th>
                            <th class=" text-center">Realisasi</th>
                            <th class=" text-center">Selisih (Pagu - RPD)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($summaryList as $s)
                            <tr>
                                <td class="text-center ">{{ $s['kegiatan'] }}</td>
                                <td class="">{{ $s['output'] }}</td>
                                <td class="text-center ">{{ $s['komponen'] }}</td>
                                <td class="text-center ">{{ $s['jenis_belanja'] }}</td>
                                <td class="text-center ">{{ $s['bag_kelompok_substansi'] }}</td>
                                <td class=" text-right whitespace-nowrap">Rp {{ number_format($s['pagu']) }}</td>
                                <td class=" text-right whitespace-nowrap">Rp {{ number_format($s['rpd']) }}</td>
                                <td class=" text-right whitespace-nowrap">Rp {{ number_format($s['realisasi']) }}</td>
                                <td class=" text-right text-error-600 whitespace-nowrap">Rp
                                    {{ number_format($s['selisih']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center  text-muted">Tidak ada data</td>
                            </tr>
                        @endforelse
                        {{-- Baris khusus: Umum (gabungan untuk unit kosong/Umum) --}}
                        <tr class="bg-canvas font-bold">
                            <td colspan="5" class=" text-center">Umum</td>
                            <td class=" text-right whitespace-nowrap">Rp {{ number_format($umumPagu) }}</td>
                            <td class=" text-right whitespace-nowrap">Rp {{ number_format($umumRpd) }}</td>
                            <td class=" text-right whitespace-nowrap">Rp {{ number_format($umumRealisasi) }}</td>
                            <td class=" text-right text-error-600 whitespace-nowrap">Rp
                                {{ number_format($umumPagu - $umumRpd) }}</td>
                        </tr>
                        {{-- Baris total keseluruhan ringkasan --}}
                        <tr class="bg-canvas font-bold">
                            <td colspan="5" class=" text-center">Total Pagu</td>
                            <td class=" text-right whitespace-nowrap">Rp {{ number_format($grandPagu) }}</td>
                            <td class=" text-right whitespace-nowrap">Rp {{ number_format($grandRpd) }}</td>
                            <td class=" text-right whitespace-nowrap">Rp {{ number_format($grandRealisasi) }}</td>
                            <td class=" text-right text-error-600 whitespace-nowrap">Rp
                                {{ number_format($grandPagu - $grandRpd) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div><!-- /card section 4: Rekapitulasi Rincian Output -->
        {{-- Ringkasan Tabel RPD, Realisasi & Selisih per Bulan --}}
        @php
            // Hitung total RPD, Realisasi, Selisih per bulan hanya dari nilai yang tampil (rowspan), tidak double count
            $totalRpdPerBulan = [];
            $totalRealisasiPerBulan = [];
            $totalSelisihPerBulan = [];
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
            $rpdRowspanValues = [];
            $realisasiRowspanValues = [];
            $selisihRowspanValues = [];
            foreach (['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'] as $m) {
                $totalRpdPerBulan[$m] = 0;
                $totalRealisasiPerBulan[$m] = 0;
                $totalSelisihPerBulan[$m] = 0;
                $rpdRowspanValues[$m] = [];
                $realisasiRowspanValues[$m] = [];
                $selisihRowspanValues[$m] = [];
            }
            foreach ($data as $row) {
                $parentKey = $row['output'] . '|' . $row['akun_kode'] . '|' . ($row['total_pagu_output_akun'] ?? 0);
                foreach (['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'] as $m) {
                    $rpdValue = $row['rpd'][$m] ?? 0;
                    $realisasiValue = $row['realisasi'][$m] ?? 0;
                    $selisihValue = $rpdValue - $realisasiValue;
                    $rpdKey = $parentKey . '|' . $m . '|' . $rpdValue;
                    $realisasiKey = $parentKey . '|' . $m . '|' . $realisasiValue;
                    $selisihKey = $parentKey . '|' . $m . '|' . $selisihValue;
                    if (!isset($rpdRowspanValues[$m][$rpdKey])) {
                        $totalRpdPerBulan[$m] += $rpdValue;
                        $rpdRowspanValues[$m][$rpdKey] = true;
                    }
                    if (!isset($realisasiRowspanValues[$m][$realisasiKey])) {
                        $totalRealisasiPerBulan[$m] += $realisasiValue;
                        $realisasiRowspanValues[$m][$realisasiKey] = true;
                    }
                    if (!isset($selisihRowspanValues[$m][$selisihKey])) {
                        $totalSelisihPerBulan[$m] += $selisihValue;
                        $selisihRowspanValues[$m][$selisihKey] = true;
                    }
                }
            }
        @endphp
        <div class="card p-5 mt-5"><!-- section 5: Ringkasan Tabel RPD, Realisasi & Selisih Per Bulan -->
            <h3 class="mb-2.5 text-center text-base font-semibold">
                Rekapitulasi Bulanan RPD, Realisasi, dan Selisih
            </h3>
            <div class="w-full overflow-x-auto">
                <table class="min-w-162.5 w-full table-auto shadow-card grid-table">
                    <thead>
                        <tr class="bg-canvas text-muted">
                            <th
                                class="sticky left-0 z-20 text-center whitespace-nowrap bg-canvas shadow-[3px_0_4px_-3px_rgba(0,0,0,0.25)]">
                                Bulan</th>
                            <th class=" text-center whitespace-nowrap">
                                Total RPD</th>
                            <th class=" text-center whitespace-nowrap">
                                Total Realisasi</th>
                            <th class=" text-center whitespace-nowrap">
                                Selisih (RPD - Realisasi)</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach (['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'] as $m)
                            @php
                                $rpd = $totalRpdPerBulan[$m] ?? 0;
                                $realisasi = $totalRealisasiPerBulan[$m] ?? 0;
                                $selisih = $rpd - $realisasi;
                            @endphp

                            <tr>
                                <td
                                    class="sticky left-0 z-10 text-center bg-canvas whitespace-nowrap shadow-[3px_0_4px_-3px_rgba(0,0,0,0.25)]">
                                    {{ $bulanLabels[$m] }}
                                </td>
                                <td class="text-right ">Rp
                                    {{ number_format($rpd) }}</td>
                                <td class="text-right ">Rp
                                    {{ number_format($realisasi) }}</td>
                                <td class="text-right  text-error-600">
                                    Rp {{ number_format($selisih) }}</td>
                            </tr>
                        @endforeach

                        <tr class="bg-canvas font-bold">
                            <td
                                class="sticky left-0 z-10 text-center whitespace-nowrap bg-canvas shadow-[3px_0_4px_-3px_rgba(0,0,0,0.25)]">
                                Grand Total</td>
                            <td class="text-right ">Rp
                                {{ number_format(array_sum($totalRpdPerBulan)) }}</td>
                            <td class="text-right ">Rp
                                {{ number_format(array_sum($totalRealisasiPerBulan)) }}</td>
                            <td class="text-right  text-error-600">
                                Rp {{ number_format(array_sum($totalSelisihPerBulan)) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-5 rounded-lg border-l-4 border-primary-600 bg-canvas px-4 py-3 text-sm text-slate-700">
                <strong class="text-slate-800">Keterangan:</strong>
                <ul class="mt-1.5 ml-5 list-disc">
                    <li>Tabel ini menyajikan Rekapitulasi Bulanan RPD, Realisasi, dan Selisih beserta total keseluruhan.
                    </li>
                    <li>Selisih dihitung dari nilai RPD dikurangi nilai realisasi.</li>
                    <li>Seluruh nilai ditampilkan dalam satuan rupiah (Rp).</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
