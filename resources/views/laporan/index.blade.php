@extends('layouts.app')
@section('content')
    @push('head')
        <style>
            @media print {

                header,
                aside,
                #sidebarOverlay,
                #sidebarToggle {
                    display: none !important;
                }

                main {
                    padding: 0 !important;
                }

                body {
                    background: #fff !important;
                }

                .laporan-cards {
                    display: block !important;
                }

                .card {
                    break-inside: avoid;
                    break-before: page;
                    box-shadow: none !important;
                    border: 1px solid #cbd5e1;
                    margin-bottom: 0;
                }

                .card:first-of-type {
                    break-before: auto;
                }

                .overflow-x-auto {
                    overflow: visible !important;
                }

                table {
                    page-break-inside: avoid;
                    break-inside: avoid;
                }

                @page {
                    size: A4;
                    margin: 14mm;
                }
            }
        </style>
    @endpush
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
    @endphp

    <x-page-header title="Laporan Rencana Penarikan Dana"
        description="Ringkasan RPD per jenis belanja tahun anggaran {{ $tahun }}.">
        <x-slot:actions>
            <form method="get" class="header-tahun flex flex-wrap items-center gap-2 no-print sm:flex-nowrap">
                <div class="flex items-center gap-2">
                    <label for="tahun" class="text-sm font-medium text-muted">Tahun</label>
                    <input type="number" name="tahun" id="tahun" value="{{ $tahun ?? date('Y') }}" min="2020"
                        max="{{ date('Y') + 1 }}" class="input w-24 sm:w-28">
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <x-button type="submit" variant="secondary">
                        <x-icon name="funnel" :size="15" /> Terapkan
                    </x-button>
                    <x-button variant="primary" target="_blank" rel="noopener" :href="route('laporan.previewPdf', ['tahun' => $tahun])">
                        <x-icon name="arrow-down-tray" :size="16" /> Unduh PDF
                    </x-button>
                </div>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="mx-auto w-full max-w-350">
        <div class="mt-2">
            <div class="laporan-cards flex flex-col gap-4">
                @php
                    $orderJenis = ['51', '52', '53'];
                @endphp
                @foreach ($orderJenis as $jenis)
                    @if (isset($rekap[$jenis]))
                        @php
                            $bulanData = $rekap[$jenis];
                            $totalJenis = array_sum($bulanData);
                        @endphp
                        <div class="card w-full p-4 sm:p-5">
                            <div class="mb-3 inline-flex items-center gap-2">
                                <span
                                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-semibold text-ink transition-colors hover:border-slate-400 hover:bg-slate-100">Jenis
                                    Belanja</span>
                                <span
                                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-bold text-ink transition-colors hover:border-slate-400 hover:bg-slate-100">{{ $jenis }}</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-80 grid-table">
                                    <thead>
                                        <tr class="bg-canvas text-muted">
                                            <th class="text-center text-[14px]">Bulan</th>
                                            <th class="whitespace-nowrap text-center text-[14px]">Total (Rp)</th>
                                            @if (in_array($jenis, ['51', '52', '53']))
                                                <th class="text-center text-[14px]">IKPA</th>
                                                <th class="text-center text-[14px]">Target</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($bulanLabels as $m => $label)
                                            <tr>
                                                <td class="text-center">{{ $label }}</td>
                                                <td class="whitespace-nowrap text-right font-semibold text-slate-800">Rp
                                                    {{ number_format($bulanData[$m], 0, ',', '.') }}</td>
                                                @if (in_array($jenis, ['51', '52', '53']))
                                                    @php
                                                        $ikpaVal = 0;
                                                        $ikpaKet = '';
                                                        $targetVal = '';
                                                        $showTargetInput = false;
                                                        $tw = 0;
                                                        // Ganti pengecekan label ke nama bulan panjang
                                                        if ($label == 'Maret') {
                                                            $tw = 1;
                                                            $ikpaVal =
                                                                $totalJenis > 0
                                                                    ? (($bulanData['jan'] +
                                                                            $bulanData['feb'] +
                                                                            $bulanData['mar']) /
                                                                            $totalJenis) *
                                                                        100
                                                                    : 0;
                                                            $targetVal = $targets[$jenis][$tw] ?? 15;
                                                            $ikpaKet =
                                                                $ikpaVal > $targetVal
                                                                    ? 'Melebihi target'
                                                                    : ($ikpaVal < $targetVal
                                                                        ? 'Belum mencapai target'
                                                                        : '');
                                                            $showTargetInput = true;
                                                        } elseif ($label == 'Juni') {
                                                            $tw = 2;
                                                            $ikpaVal =
                                                                $totalJenis > 0
                                                                    ? (($bulanData['jan'] +
                                                                            $bulanData['feb'] +
                                                                            $bulanData['mar'] +
                                                                            $bulanData['apr'] +
                                                                            $bulanData['mei'] +
                                                                            $bulanData['jun']) /
                                                                            $totalJenis) *
                                                                        100
                                                                    : 0;
                                                            $targetVal = $targets[$jenis][$tw] ?? 50;
                                                            $ikpaKet =
                                                                $ikpaVal > $targetVal
                                                                    ? 'Melebihi target'
                                                                    : ($ikpaVal < $targetVal
                                                                        ? 'Belum mencapai target'
                                                                        : '');
                                                            $showTargetInput = true;
                                                        } elseif ($label == 'September') {
                                                            $tw = 3;
                                                            $ikpaVal =
                                                                $totalJenis > 0
                                                                    ? (($bulanData['jan'] +
                                                                            $bulanData['feb'] +
                                                                            $bulanData['mar'] +
                                                                            $bulanData['apr'] +
                                                                            $bulanData['mei'] +
                                                                            $bulanData['jun'] +
                                                                            $bulanData['jul'] +
                                                                            $bulanData['agt'] +
                                                                            $bulanData['sep']) /
                                                                            $totalJenis) *
                                                                        100
                                                                    : 0;
                                                            $targetVal = $targets[$jenis][$tw] ?? 70;
                                                            $ikpaKet =
                                                                $ikpaVal > $targetVal
                                                                    ? 'Melebihi target'
                                                                    : ($ikpaVal < $targetVal
                                                                        ? 'Belum mencapai target'
                                                                        : '');
                                                            $showTargetInput = true;
                                                        } elseif ($label == 'Desember') {
                                                            $tw = 4;
                                                            $ikpaVal =
                                                                $totalJenis > 0
                                                                    ? (($bulanData['jan'] +
                                                                            $bulanData['feb'] +
                                                                            $bulanData['mar'] +
                                                                            $bulanData['apr'] +
                                                                            $bulanData['mei'] +
                                                                            $bulanData['jun'] +
                                                                            $bulanData['jul'] +
                                                                            $bulanData['agt'] +
                                                                            $bulanData['sep'] +
                                                                            $bulanData['okt'] +
                                                                            $bulanData['nov'] +
                                                                            $bulanData['des']) /
                                                                            $totalJenis) *
                                                                        100
                                                                    : 0;
                                                            $targetVal = $targets[$jenis][$tw] ?? 90;
                                                            if ($ikpaVal >= 100) {
                                                                $ikpaKet = 'Tercapai';
                                                            } elseif ($ikpaVal > $targetVal) {
                                                                $ikpaKet = 'Melebihi target ' . $targetVal . '%';
                                                            } else {
                                                                $ikpaKet = 'Belum mencapai target ' . $targetVal . '%';
                                                            }
                                                            $showTargetInput = true;
                                                        }
                                                    @endphp
                                                    <td class="text-center text-slate-800 font-semibold">
                                                        @if ($ikpaVal)
                                                            {{ number_format($ikpaVal, 2) }}% <span
                                                                class="text-sm max-md:text-xs text-muted">{{ $ikpaKet }}</span>
                                                        @endif
                                                    </td>
                                                    <td class="text-center text-primary-700 font-semibold">
                                                        @if ($showTargetInput)
                                                            <form method="POST"
                                                                action="{{ route('laporan.updateTarget') }}"
                                                                class="mx-auto inline-flex items-center justify-center gap-1 whitespace-nowrap">
                                                                @csrf
                                                                <input type="hidden" name="tahun"
                                                                    value="{{ $tahun }}">
                                                                <input type="hidden" name="jenis_belanja"
                                                                    value="{{ $jenis }}">
                                                                <input type="hidden" name="triwulan"
                                                                    value="{{ $tw }}">
                                                                <input required type="number" name="target"
                                                                    value="{{ $targetVal }}" min="0"
                                                                    max="100" inputmode="numeric"
                                                                    class="input h-8! w-14! shrink-0 px-1! text-center text-xs font-semibold text-primary-700 md:h-9! md:w-16! md:text-sm">
                                                                <span class="shrink-0 text-xs">%</span>
                                                                <button type="submit"
                                                                    class="btn btn-primary h-8 w-12 shrink-0 px-2 text-xs md:h-9 md:w-14 md:text-sm">Set</button>
                                                            </form>
                                                        @endif
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                        <tr class="bg-canvas font-bold">
                                            <td class="text-center text-slate-800">Total</td>
                                            <td class="whitespace-nowrap text-right text-slate-800">Rp
                                                {{ number_format($totalJenis, 0, ',', '.') }}</td>
                                            @if (in_array($jenis, ['51', '52', '53']))
                                                <td></td>
                                                <td></td>
                                            @endif
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
@endsection
