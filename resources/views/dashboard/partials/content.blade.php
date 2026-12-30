@php
    // SAFETY / FALLBACKS - jangan ubah nama variabel utama
    $summaryOutput = $summaryOutput ?? [];
    $summaryUnitKerja = $summaryUnitKerja ?? [];
    $summaryJenisBelanjaBulan = $summaryJenisBelanjaBulan ?? [];
    $summaryJenisBelanjaBulanRencana = $summaryJenisBelanjaBulanRencana ?? [];
    $bulanLabels = $bulanLabels ?? ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $orderJenis = $orderJenis ?? ['51', '52', '53'];

    $totalPagu =
        $totalPagu ?? (is_array($summaryUnitKerja) ? array_sum(array_column($summaryUnitKerja, 'total_pagu')) : 0);
    $totalRpd = is_array($summaryOutput) ? array_sum(array_column($summaryOutput, 'total_rpd')) : 0;
    $totalRealisasiNominal =
        $totalRealisasiNominal ??
        (is_array($summaryOutput) ? array_sum(array_column($summaryOutput, 'total_realisasi')) : 0);

    $selisihPaguRpd = $totalPagu - $totalRpd;
    $selisihRpdRealisasi = $totalRpd - $totalRealisasiNominal;
    $selisihPaguRealisasi = $totalPagu - $totalRealisasiNominal;

    $summaryOutputList = is_array($summaryOutput) ? array_values($summaryOutput) : [];

    $ringkasanJenisBelanja = $ringkasanJenisBelanja ?? [];
    if (!is_array($ringkasanJenisBelanja) || count($ringkasanJenisBelanja) === 0) {
        foreach ($orderJenis as $j) {
            $bulanReal = is_array($summaryJenisBelanjaBulan[$j] ?? null)
                ? $summaryJenisBelanjaBulan[$j]
                : array_fill(0, count($bulanLabels), 0);
            $bulanRenc = is_array($summaryJenisBelanjaBulanRencana[$j] ?? null)
                ? $summaryJenisBelanjaBulanRencana[$j]
                : array_fill(0, count($bulanLabels), 0);
            $pagu = 0;
            $rpd = array_sum($bulanRenc);
            $realisasi = array_sum($bulanReal);
            $ringkasanJenisBelanja[$j] = ['label' => $j, 'pagu' => $pagu, 'rpd' => $rpd, 'realisasi' => $realisasi];
        }
    }

    $grandJenisPagu = 0;
    $grandJenisRpd = 0;
    $grandJenisRealisasi = 0;
    foreach ($ringkasanJenisBelanja as $k => $v) {
        $grandJenisPagu += $v['pagu'] ?? 0;
        $grandJenisRpd += $v['rpd'] ?? 0;
        $grandJenisRealisasi += $v['realisasi'] ?? 0;
    }

    $rupiah = fn($n) => 'Rp' . "\u{00A0}" . number_format($n ?? 0, 0, ',', '.');
@endphp

<x-page-header title="Dashboard"
    description="Ringkasan pagu, Rencana Penarikan Dana (RPD), dan realisasi tahun anggaran {{ $tahun ?? date('Y') }}.">
    <x-slot:actions>
        <form method="get" class="header-tahun flex flex-wrap items-center gap-2">
            <label for="tahun" class="text-sm font-medium text-slate-600">Tahun</label>
            <input type="number" name="tahun" id="tahun" value="{{ $tahun ?? date('Y') }}" min="2020"
                max="{{ date('Y') + 1 }}" class="input w-28">
            <x-button type="submit" variant="primary">
                <x-icon name="funnel" :size="15" /> Tampilkan
            </x-button>
        </form>
    </x-slot:actions>
</x-page-header>

<div class="mx-auto w-full max-w-350">

    {{-- Statistik utama --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Total Pagu" :value="$rupiah($totalPagu)" icon="banknotes" tone="default" />
        <x-stat label="Total RPD" :value="$rupiah($totalRpd)" icon="document" tone="amber" />
        <x-stat label="Total Realisasi" :value="$rupiah($totalRealisasiNominal)" icon="check-circle" tone="green" />
        <x-stat label="Pagu - Realisasi" :value="$rupiah($selisihPaguRealisasi)" icon="arrow-trend-up" tone="red" />
    </div>

    {{-- Selisih + Donut --}}
    <div class="mt-4 grid grid-cols-1 items-stretch gap-4 lg:grid-cols-2">
        <x-card class="flex h-full flex-col" title="Statistik Ringkasan"
            description="Perbandingan pagu, RPD, dan realisasi tahun anggaran {{ $tahun ?? date('Y') }}."
            bodyClass="p-3 flex-1">
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-3 rounded-lg bg-canvas px-3 py-2">
                    <span class="min-w-0 text-sm text-slate-600">Total Pagu</span>
                    <span class="shrink-0 text-sm font-bold tabular-nums text-ink">{{ $rupiah($totalPagu) }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 rounded-lg bg-canvas px-3 py-2">
                    <span class="min-w-0 text-sm text-slate-600">Total RPD</span>
                    <span class="shrink-0 text-sm font-bold tabular-nums text-ink">{{ $rupiah($totalRpd) }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 rounded-lg bg-canvas px-3 py-2">
                    <span class="min-w-0 text-sm text-slate-600">Total Realisasi</span>
                    <span
                        class="shrink-0 text-sm font-bold tabular-nums text-ink">{{ $rupiah($totalRealisasiNominal) }}</span>
                </div>

                <div class="grid grid-cols-1 gap-2 pt-1 sm:grid-cols-3">
                    <x-tile color="amber" class="@container min-w-0 overflow-hidden">
                        <p class="text-[11px] font-medium leading-tight text-amber-600">Pagu - RPD</p>
                        <p
                            class="mt-1 whitespace-nowrap text-[14px] font-semibold leading-snug tabular-nums tracking-tight text-amber-800">
                            {{ $rupiah($selisihPaguRpd) }}</p>
                    </x-tile>
                    <x-tile color="red" class="@container min-w-0 overflow-hidden">
                        <p class="text-[11px] font-medium leading-tight text-red-600">RPD - Realisasi</p>
                        <p
                            class="mt-1 whitespace-nowrap text-[14px] font-semibold leading-snug tabular-nums tracking-tight text-red-800">
                            {{ $rupiah($selisihRpdRealisasi) }}</p>
                    </x-tile>
                    <x-tile color="green" class="@container min-w-0 overflow-hidden">
                        <p class="text-[11px] font-medium leading-tight text-success-700">Pagu - Realisasi</p>
                        <p
                            class="mt-1 whitespace-nowrap text-[14px] font-semibold leading-snug tabular-nums tracking-tight text-success-800">
                            {{ $rupiah($selisihPaguRealisasi) }}</p>
                    </x-tile>
                </div>
            </div>
        </x-card>

        <x-card class="flex h-full flex-col" title="Ringkasan Selisih"
            description="Perbandingan pagu, RPD, dan realisasi."
            bodyClass="p-3 flex-1 flex items-center justify-center">
            <div class="relative mx-auto w-full max-w-105" style="height: 180px;">
                <canvas id="statistikChartDonut"></canvas>
            </div>
        </x-card>
    </div>

    {{-- Ringkasan Kegiatan & Output --}}
    <x-card class="mt-5" title="Rekapitulasi Rincian Output" description="Tahun anggaran {{ $tahun }}"
        headerAlign="center" bodyClass="px-4 pb-4">
        <div class="mt-4 overflow-x-auto">
            <x-table>
                <thead>
                    <tr class="bg-canvas text-muted">
                        <th>Kegiatan</th>
                        <th>Output/KRO/RO</th>
                        <th class="text-center!">Pagu</th>
                        <th class="text-center!">RPD</th>
                        <th class="text-center!">Realisasi</th>
                        <th class="text-center!">Selisih (Pagu - RPD)</th>
                        <th class="text-center!">Selisih (RPD - Realisasi)</th>
                        <th class="text-center!">Selisih (Pagu - Realisasi)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($summaryOutput as $key => $row)
                        <tr>
                            <td class="max-w-50 whitespace-normal text-center">{{ $row['kegiatan'] ?? '-' }}</td>
                            <td class="max-w-50 whitespace-normal text-center">{{ $row['output'] ?? '-' }}</td>
                            <td class="whitespace-nowrap text-right">{{ $rupiah($row['total_pagu']) }}</td>
                            <td class="whitespace-nowrap text-right">{{ $rupiah($row['total_rpd']) }}</td>
                            <td class="whitespace-nowrap text-right">{{ $rupiah($row['total_realisasi']) }}</td>
                            <td class="whitespace-nowrap text-right text-red-600">
                                {{ $rupiah(($row['total_pagu'] ?? 0) - ($row['total_rpd'] ?? 0)) }}</td>
                            <td class="whitespace-nowrap text-right text-red-600">
                                {{ $rupiah($row['total_rpd'] - $row['total_realisasi']) }}</td>
                            <td class="whitespace-nowrap text-right text-red-600">
                                {{ $rupiah(($row['total_pagu'] ?? 0) - ($row['total_realisasi'] ?? 0)) }}</td>
                        </tr>
                    @endforeach
                    @php
                        $grandPagu = array_sum(array_column($summaryOutput, 'total_pagu'));
                        $grandRpd = array_sum(array_column($summaryOutput, 'total_rpd'));
                        $grandRealisasi = array_sum(array_column($summaryOutput, 'total_realisasi'));
                        $grandSelisih = $grandRpd - $grandRealisasi;
                        $grandSelisihPaguRpd = $grandPagu - $grandRpd;
                        $grandSelisihPaguRealisasi = $grandPagu - $grandRealisasi;
                    @endphp
                    <tr class="row-total bg-primary-50/70 font-bold hover:bg-primary-50">
                        <td colspan="2" class="bg-transparent! text-center text-ink">Total</td>
                        <td class="whitespace-nowrap text-right bg-transparent! text-ink">{{ $rupiah($grandPagu) }}
                        </td>
                        <td class="whitespace-nowrap text-right bg-transparent! text-ink">{{ $rupiah($grandRpd) }}</td>
                        <td class="whitespace-nowrap text-right bg-transparent! text-ink">
                            {{ $rupiah($grandRealisasi) }}</td>
                        <td class="whitespace-nowrap text-right bg-transparent! text-red-600">
                            {{ $rupiah($grandSelisihPaguRpd) }}</td>
                        <td class="whitespace-nowrap text-right bg-transparent! text-red-600">
                            {{ $rupiah($grandSelisih) }}</td>
                        <td class="whitespace-nowrap text-right bg-transparent! text-red-600">
                            {{ $rupiah($grandSelisihPaguRealisasi) }}</td>
                    </tr>
                </tbody>
            </x-table>
        </div>

        <div class="border-t border-line p-4">
            <p class="mb-3 text-center text-xs font-medium uppercase tracking-wide text-slate-500">Grafik Rekapitulasi
                Rincian Output</p>
            <canvas id="outputChartBar" height="160"></canvas>
        </div>
    </x-card>

    {{-- Ringkasan Bagian Kelompok Substansi --}}
    <x-card class="mt-5" title="Rekapitulasi Bagian Kelompok Substansi"
        description="Tahun anggaran {{ $tahun }}" headerAlign="center" bodyClass="px-4 pb-4">
        <div class="mt-4 overflow-x-auto">
            <x-table>
                <thead>
                    <tr class="bg-canvas text-muted">
                        <th>Bagian Kelompok Substansi</th>
                        <th class="text-center!">Pagu</th>
                        <th class="text-center!">RPD</th>
                        <th class="text-center!">Realisasi</th>
                        <th class="text-center!">Selisih (Pagu - RPD)</th>
                        <th class="text-center!">Deviasi</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $totalPaguUK = 0;
                        $totalRpdUK = 0;
                        $totalRealisasiUK = 0;
                        $totalSelisihPaguRpdUK = 0;
                        $totalDeviasiUK = 0;
                    @endphp
                    @foreach ($summaryUnitKerja as $unit => $row)
                        @php
                            $paguU = $row['total_pagu'] ?? 0;
                            $rpdU = $row['total_rpd'] ?? 0;
                            $realU = $row['total_realisasi'] ?? 0;
                            $devU = $row['deviasi'] ?? 0;
                            $selisihPaguRpdU = $paguU - $rpdU;
                            $totalPaguUK += $paguU;
                            $totalRpdUK += $rpdU;
                            $totalRealisasiUK += $realU;
                            $totalSelisihPaguRpdUK += $selisihPaguRpdU;
                            $totalDeviasiUK += $devU;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $unit }}</td>
                            <td class="whitespace-nowrap text-right">{{ $rupiah($paguU) }}</td>
                            <td class="whitespace-nowrap text-right">{{ $rupiah($rpdU) }}</td>
                            <td class="whitespace-nowrap text-right">{{ $rupiah($realU) }}</td>
                            <td class="whitespace-nowrap text-right text-red-600">{{ $rupiah($selisihPaguRpdU) }}</td>
                            <td class="whitespace-nowrap text-right text-red-600">{{ $rupiah($devU) }}</td>
                        </tr>
                    @endforeach
                    <tr class="row-total bg-primary-50/70 font-bold hover:bg-primary-50">
                        <td class="bg-transparent! text-center text-ink">Total</td>
                        <td class="whitespace-nowrap text-right bg-transparent! text-ink">{{ $rupiah($totalPaguUK) }}
                        </td>
                        <td class="whitespace-nowrap text-right bg-transparent! text-ink">{{ $rupiah($totalRpdUK) }}
                        </td>
                        <td class="whitespace-nowrap text-right bg-transparent! text-ink">
                            {{ $rupiah($totalRealisasiUK) }}</td>
                        <td class="whitespace-nowrap text-right bg-transparent! text-red-600">
                            {{ $rupiah($totalSelisihPaguRpdUK) }}</td>
                        <td class="whitespace-nowrap text-right bg-transparent! text-red-600">
                            {{ $rupiah($totalDeviasiUK) }}</td>
                    </tr>
                </tbody>
            </x-table>
        </div>

        <div class="border-t border-line p-4">
            <p class="mb-3 text-center text-xs font-medium uppercase tracking-wide text-slate-500">Grafik Rekapitulasi
                Bagian Kelompok Substansi</p>
            <canvas id="unitKerjaChart" height="160"></canvas>
        </div>
    </x-card>

    {{-- Jenis Belanja - Realisasi --}}
    <x-card class="mt-5" title="Rekapitulasi Bulanan per Jenis Belanja" description="Sumber data: Realisasi"
        headerAlign="center" bodyClass="px-4 pb-4">
        <div class="mt-4 overflow-x-auto">
            <x-table>
                <thead>
                    <tr class="bg-canvas text-muted">
                        <th>Bulan</th>
                        @foreach ($orderJenis as $jenis)
                            <th class="text-center!">Jenis Belanja {{ $jenis }}</th>
                        @endforeach
                        <th class="text-center!">Total Bulanan</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $grandTotalJenis = array_fill_keys($orderJenis, 0);
                        $grandTotalKeseluruhan = 0;
                    @endphp

                    @foreach ($bulanLabels as $m => $label)
                        @php
                            $namaBulan = match ($label) {
                                'Jan' => 'Januari',
                                'Feb' => 'Februari',
                                'Mar' => 'Maret',
                                'Apr' => 'April',
                                'May' => 'Mei',
                                'Jun' => 'Juni',
                                'Jul' => 'Juli',
                                'Aug' => 'Agustus',
                                'Sep' => 'September',
                                'Oct' => 'Oktober',
                                'Nov' => 'November',
                                'Dec' => 'Desember',
                                default => $label,
                            };
                            $totalBulan = 0;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $namaBulan }}</td>
                            @foreach ($orderJenis as $jenis)
                                @php
                                    $nilai = $summaryJenisBelanjaBulan[$jenis][$m] ?? 0;
                                    $grandTotalJenis[$jenis] += $nilai;
                                    $totalBulan += $nilai;
                                @endphp
                                <td class="whitespace-nowrap text-right">{{ $rupiah($nilai) }}</td>
                            @endforeach
                            <td class="whitespace-nowrap text-right font-bold text-ink">{{ $rupiah($totalBulan) }}
                            </td>
                            @php $grandTotalKeseluruhan += $totalBulan; @endphp
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-canvas font-bold">
                        <td class="border-slate-200! text-center font-bold text-ink">Grand Total</td>
                        @foreach ($orderJenis as $jenis)
                            <td class="whitespace-nowrap text-right border-slate-200! font-bold text-ink">
                                {{ $rupiah($grandTotalJenis[$jenis]) }}</td>
                        @endforeach
                        <td class="whitespace-nowrap text-right border-slate-200! font-bold text-ink">
                            {{ $rupiah($grandTotalKeseluruhan) }}</td>
                    </tr>
                </tfoot>
            </x-table>
        </div>
    </x-card>

    {{-- Jenis Belanja - Rencana --}}
    <x-card class="mt-5" title="Rekapitulasi Bulanan per Jenis Belanja" description="Sumber data: Rencana Kegiatan"
        headerAlign="center" bodyClass="px-4 pb-4">
        <div class="mt-4 overflow-x-auto">
            <x-table>
                <thead>
                    <tr class="bg-canvas text-muted">
                        <th>Bulan</th>
                        @foreach ($orderJenis as $jenis)
                            <th class="text-center!">Jenis Belanja {{ $jenis }}</th>
                        @endforeach
                        <th class="text-center!">Total Bulanan</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $grandTotalJenis = array_fill_keys($orderJenis, 0);
                        $grandTotalKeseluruhan = 0;
                    @endphp

                    @foreach ($bulanLabels as $m => $label)
                        @php
                            $namaBulan = match ($label) {
                                'Jan' => 'Januari',
                                'Feb' => 'Februari',
                                'Mar' => 'Maret',
                                'Apr' => 'April',
                                'May' => 'Mei',
                                'Jun' => 'Juni',
                                'Jul' => 'Juli',
                                'Aug' => 'Agustus',
                                'Sep' => 'September',
                                'Oct' => 'Oktober',
                                'Nov' => 'November',
                                'Dec' => 'Desember',
                                default => $label,
                            };
                            $totalBulan = 0;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $namaBulan }}</td>
                            @foreach ($orderJenis as $jenis)
                                @php
                                    $nilai = $summaryJenisBelanjaBulanRencana[$jenis][$m] ?? 0;
                                    $grandTotalJenis[$jenis] += $nilai;
                                    $totalBulan += $nilai;
                                @endphp
                                <td class="whitespace-nowrap text-right">{{ $rupiah($nilai) }}</td>
                            @endforeach
                            <td class="whitespace-nowrap text-right font-bold text-ink">{{ $rupiah($totalBulan) }}
                            </td>
                            @php $grandTotalKeseluruhan += $totalBulan; @endphp
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-canvas font-bold">
                        <td class="border-slate-200! text-center font-bold text-ink">Grand Total</td>
                        @foreach ($orderJenis as $jenis)
                            <td class="whitespace-nowrap text-right border-slate-200! font-bold text-ink">
                                {{ $rupiah($grandTotalJenis[$jenis]) }}</td>
                        @endforeach
                        <td class="whitespace-nowrap text-right border-slate-200! font-bold text-ink">
                            {{ $rupiah($grandTotalKeseluruhan) }}</td>
                    </tr>
                </tfoot>
            </x-table>
        </div>
    </x-card>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const FONT = "'Poppins', sans-serif";
        const gridColor = 'rgba(148, 163, 184, 0.18)';
        const tickColor = '#64748b';
        Chart.defaults.font.family = FONT;
        Chart.defaults.color = tickColor;
        const compactRupiah = value => {
            const amount = Number(value);
            const absoluteAmount = Math.abs(amount);
            if (absoluteAmount >= 1_000_000_000) {
                return `Rp ${(amount / 1_000_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} miliar`;
            }
            if (absoluteAmount >= 1_000_000) {
                return `Rp ${(amount / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt`;
            }
            if (absoluteAmount >= 1_000) {
                return `Rp ${(amount / 1_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} rb`;
            }
            return `Rp ${amount.toLocaleString('id-ID')}`;
        };

        const donutCtx = document.getElementById('statistikChartDonut');
        if (donutCtx) {
            new Chart(donutCtx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Selisih Pagu - RPD', 'Selisih RPD - Realisasi',
                        'Selisih Pagu - Realisasi'
                    ],
                    datasets: [{
                        data: [
                            Math.abs({{ (int) $selisihPaguRpd }}),
                            Math.abs({{ (int) $selisihRpdRealisasi }}),
                            Math.abs({{ (int) $selisihPaguRealisasi }})
                        ],
                        backgroundColor: ['#d97706', '#dc2626', '#16a34a'],
                        borderColor: '#ffffff',
                        borderWidth: 3,
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: {
                            position: window.innerWidth < 768 ? 'bottom' : 'right',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle',
                                boxWidth: 8,
                                boxHeight: 8,
                                padding: 8,
                                font: {
                                    size: 10
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const idx = context.dataIndex;
                                    const labels = ['Selisih Pagu - RPD', 'Selisih RPD - Realisasi',
                                        'Selisih Pagu - Realisasi'
                                    ];
                                    const signed = [{{ (int) $selisihPaguRpd }},
                                        {{ (int) $selisihRpdRealisasi }},
                                        {{ (int) $selisihPaguRealisasi }}
                                    ][idx];
                                    return labels[idx] + ': Rp ' + signed.toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
        }

        const outputLabels = {!! json_encode(
            array_map(
                fn($r) => trim((string) ($r['kegiatan'] ?? '')) !== ''
                    ? $r['kegiatan'] . ' - ' . ($r['output'] ?? (explode('|', $r)[0] ?? ''))
                    : $r['output'] ?? (is_string($r) ? explode('|', $r)[0] ?? '' : ''),
                array_values($summaryOutput),
            ),
        ) !!};
        const outputPagu = {!! json_encode(array_values(array_map(fn($r) => (int) ($r['total_pagu'] ?? 0), $summaryOutput))) !!};
        const outputRpd = {!! json_encode(array_values(array_map(fn($r) => (int) ($r['total_rpd'] ?? 0), $summaryOutput))) !!};
        const outputRealisasi = {!! json_encode(array_values(array_map(fn($r) => (int) ($r['total_realisasi'] ?? 0), $summaryOutput))) !!};
        const outputSelisih = {!! json_encode(
            array_values(array_map(fn($r) => (int) (($r['total_rpd'] ?? 0) - ($r['total_realisasi'] ?? 0)), $summaryOutput)),
        ) !!};

        const outEl = document.getElementById('outputChartBar');
        if (outEl && outputLabels.length) {
            new Chart(outEl.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: outputLabels,
                    datasets: [{
                            label: 'Total Pagu',
                            data: outputPagu,
                            backgroundColor: '#2563eb',
                            borderRadius: 4
                        },
                        {
                            label: 'Total RPD',
                            data: outputRpd,
                            backgroundColor: '#d97706',
                            borderRadius: 4
                        },
                        {
                            label: 'Total Realisasi',
                            data: outputRealisasi,
                            backgroundColor: '#16a34a',
                            borderRadius: 4
                        },
                        {
                            label: 'Selisih (RPD - Realisasi)',
                            data: outputSelisih,
                            backgroundColor: '#dc2626',
                            borderRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'rectRounded',
                                boxWidth: 12,
                                font: {
                                    size: 11
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: context =>
                                    `${context.dataset.label}: Rp ${Number(context.raw).toLocaleString('id-ID')}`
                            }
                        }
                    },
                    scales: {
                        y: {
                            type: 'logarithmic',
                            grid: {
                                color: gridColor
                            },
                            ticks: {
                                color: tickColor,
                                callback: compactRupiah,
                                font: {
                                    size: 10
                                }
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: tickColor,
                                maxRotation: 60,
                                autoSkip: true,
                                font: {
                                    size: 10
                                }
                            }
                        }
                    }
                }
            });
        }

        const unitEl = document.getElementById('unitKerjaChart');
        if (unitEl) {
            const unitLabels = {!! json_encode(array_keys($summaryUnitKerja)) !!};
            const unitPagu = {!! json_encode(array_values(array_map(fn($r) => (int) ($r['total_pagu'] ?? 0), $summaryUnitKerja))) !!};
            const unitRpd = {!! json_encode(array_values(array_map(fn($r) => (int) ($r['total_rpd'] ?? 0), $summaryUnitKerja))) !!};
            const unitReal = {!! json_encode(array_values(array_map(fn($r) => (int) ($r['total_realisasi'] ?? 0), $summaryUnitKerja))) !!};
            const unitDev = {!! json_encode(array_values(array_map(fn($r) => (int) ($r['deviasi'] ?? 0), $summaryUnitKerja))) !!};

            new Chart(unitEl.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: unitLabels,
                    datasets: [{
                            label: 'Total Pagu',
                            data: unitPagu,
                            backgroundColor: '#2563eb',
                            borderRadius: 4
                        },
                        {
                            label: 'Total RPD',
                            data: unitRpd,
                            backgroundColor: '#d97706',
                            borderRadius: 4
                        },
                        {
                            label: 'Total Realisasi',
                            data: unitReal,
                            backgroundColor: '#16a34a',
                            borderRadius: 4
                        },
                        {
                            label: 'Deviasi',
                            data: unitDev,
                            backgroundColor: '#dc2626',
                            borderRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'rectRounded',
                                boxWidth: 12,
                                font: {
                                    size: 11
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: context =>
                                    `${context.dataset.label}: Rp ${Number(context.raw).toLocaleString('id-ID')}`
                            }
                        }
                    },
                    scales: {
                        y: {
                            type: 'logarithmic',
                            grid: {
                                color: gridColor
                            },
                            ticks: {
                                color: tickColor,
                                callback: compactRupiah,
                                font: {
                                    size: 10
                                }
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: tickColor,
                                maxRotation: 60,
                                autoSkip: true,
                                font: {
                                    size: 10
                                }
                            }
                        }
                    }
                }
            });
        }
    });
</script>
