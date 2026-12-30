@extends('layouts.app')

@php
    $outputFilter = request()->get('output') ?? '';
    $selectedOutput = $selectedOutput ?? $outputFilter;
    $mainFilterCount = count(array_filter([request('kegiatan'), request('output'), request('akun_id')]));
    $summaryFilterCount = count(
        array_filter([request('summary_kegiatan'), request('summary_output'), request('summary_akun_id')]),
    );
@endphp

@section('content')

    <x-page-header title="Rencana Kegiatan Tahun {{ $tahun ?? date('Y') }}"
        description="Pengelolaan data rencana kegiatan dan Rencana Penarikan Dana (RPD) bulanan.">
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

        <!-- Card utama -->
        <div class="card p-5">

            <!-- Kontrol -->
            <div class="controls mb-4 flex flex-wrap items-center justify-between gap-3">
                <span class="controls-text text-sm font-semibold text-ink">Daftar Rencana Kegiatan</span>
                <div class="flex items-center gap-2">
                    <button type="button" id="openMainFilterBtn" class="btn btn-secondary btn-md shrink-0">
                        <x-icon name="funnel" :size="16" /> Filter
                        @if ($mainFilterCount)
                            <span
                                class="ml-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-primary-600 px-1.5 text-[11px] font-semibold text-white">{{ $mainFilterCount }}</span>
                        @endif
                    </button>
                    @if (auth()->user() && auth()->user()->role === 'admin')
                        <button id="openModalBtn" class="btn btn-primary btn-md shrink-0">
                            <x-icon name="plus" :size="16" /> Tambah Data
                        </button>
                    @endif
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        // Filter modal utama: cascade Kegiatan -> Output -> Sub Komponen (tanpa reload)
                        const mainKegiatanEl = document.getElementById('mainKegiatanFilter');
                        const mainOutputEl = document.getElementById('mainOutputFilter');
                        const mainAkunEl = document.getElementById('mainAkunFilter');
                        const mainFilterModal = document.getElementById('mainFilterModal');
                        const mainPageTahun = @json($tahun ?? date('Y'));
                        const mainAllOutputs = @json($allOutputPairs);
                        const mainAllAkuns = @json(($allAkuns ?? $akuns)->map(fn($a) => [$a->id_akun, $a->kode . ' - ' . $a->nama]));
                        // Triple [kegiatan, output, akun_id] dari data rencana asli — sama dengan filter rekapitulasi
                        const mainKegOutAkuns = @json($rencanaAll->map(fn($r) => [$r->kegiatan, $r->output, $r->akun_id])->unique()->values());

                        function rebuildMainAkunOptions(keg, out) {
                            mainAkunEl.innerHTML = '';
                            const optAll = document.createElement('option');
                            optAll.value = '';
                            optAll.textContent = out ? 'Semua Sub Komponen' : 'Pilih Output dulu';
                            mainAkunEl.appendChild(optAll);
                            if (out) {
                                const idSet = new Set();
                                mainKegOutAkuns.forEach(function(t) {
                                    if (t[1] === out && (!keg || t[0] === keg)) idSet.add(String(t[2]));
                                });
                                mainAllAkuns.forEach(function(a) {
                                    if (!idSet.has(String(a[0]))) return;
                                    const opt = document.createElement('option');
                                    opt.value = a[0];
                                    opt.textContent = a[1];
                                    mainAkunEl.appendChild(opt);
                                });
                                const lastAkun = "{{ request('akun_id') }}";
                                if (lastAkun && Array.from(mainAkunEl.options).some(function(opt) {
                                        return opt.value === String(lastAkun);
                                    })) {
                                    mainAkunEl.value = lastAkun;
                                }
                            }
                            mainAkunEl.disabled = !out;
                        }

                        mainKegiatanEl.addEventListener('change', function() {
                            const keg = this.value;
                            const outputSet = new Set();
                            if (keg) {
                                mainAllOutputs.forEach(function(pair) {
                                    if (pair[0] === keg) outputSet.add(pair[1]);
                                });
                            } else {
                                mainAllOutputs.forEach(function(pair) {
                                    outputSet.add(pair[1]);
                                });
                            }
                            mainOutputEl.innerHTML = '';
                            const optAll = document.createElement('option');
                            optAll.value = '';
                            optAll.textContent = keg ? 'Semua Output' : 'Pilih Kegiatan dulu';
                            mainOutputEl.appendChild(optAll);
                            outputSet.forEach(function(out) {
                                const opt = document.createElement('option');
                                opt.value = out;
                                opt.textContent = out;
                                mainOutputEl.appendChild(opt);
                            });
                            const lastOutput = "{{ $selectedOutput ?? request('output') }}";
                            mainOutputEl.value = (lastOutput && outputSet.has(lastOutput)) ? lastOutput : '';
                            mainOutputEl.disabled = !keg;
                            rebuildMainAkunOptions(keg, mainOutputEl.value);
                        });

                        mainOutputEl.addEventListener('change', function() {
                            rebuildMainAkunOptions(mainKegiatanEl.value, this.value);
                        });

                        // Sync sub komponen options on initial load (server-side may render unfiltered list)
                        rebuildMainAkunOptions(mainKegiatanEl.value, mainOutputEl.value);

                        function openMainFilter() {
                            mainFilterModal.classList.remove('hidden');
                            mainFilterModal.classList.add('flex');
                            document.body.style.overflow = 'hidden';
                        }

                        function closeMainFilter() {
                            mainFilterModal.classList.add('hidden');
                            mainFilterModal.classList.remove('flex');
                            document.body.style.overflow = '';
                        }
                        document.getElementById('openMainFilterBtn').addEventListener('click', openMainFilter);
                        mainFilterModal.querySelectorAll('[data-close-modal]').forEach(function(btn) {
                            btn.addEventListener('click', closeMainFilter);
                        });
                        mainFilterModal.addEventListener('click', function(e) {
                            if (e.target === this) closeMainFilter();
                        });
                        document.addEventListener('keydown', function(e) {
                            if (e.key === 'Escape' && !mainFilterModal.classList.contains('hidden')) closeMainFilter();
                        });

                        document.getElementById('mainFilterApply').addEventListener('click', function() {
                            const url = new URL(window.location.href);
                            const keg = mainKegiatanEl.value;
                            const out = mainOutputEl.value;
                            const akun = mainAkunEl.value;
                            if (keg) url.searchParams.set('kegiatan', keg);
                            else url.searchParams.delete('kegiatan');
                            if (out) url.searchParams.set('output', out);
                            else url.searchParams.delete('output');
                            if (akun) url.searchParams.set('akun_id', akun);
                            else url.searchParams.delete('akun_id');
                            url.searchParams.set('rencana_page', 1);
                            if (mainPageTahun) url.searchParams.set('tahun', mainPageTahun);
                            window.location.href = url.toString();
                        });
                        document.getElementById('mainFilterReset').addEventListener('click', function() {
                            const url = new URL(window.location.href);
                            ['kegiatan', 'output', 'akun_id'].forEach(function(k) {
                                url.searchParams.delete(k);
                            });
                            url.searchParams.set('rencana_page', 1);
                            if (mainPageTahun) url.searchParams.set('tahun', mainPageTahun);
                            window.location.href = url.toString();
                        });
                    });
                </script>
            </div><!-- /controls -->

            {{-- Tabel Utama Rencana Kegiatan --}}
            <div class="overflow-x-auto">
                <table class="grid-table min-w-350" id="mainTable">
                    <thead>
                        <tr class="bg-canvas text-muted">
                            <th rowspan="2" class="align-middle w-10 bg-canvas">No</th>
                            <th rowspan="2" class="align-middle w-37.5 bg-canvas">Kegiatan</th>
                            <th rowspan="2" class="align-middle">Output/KRO/RO</th>
                            <th rowspan="2" class="align-middle">Komponen</th>
                            <th rowspan="2" class="align-middle">Jenis Belanja</th>
                            <th rowspan="2" class="align-middle">Bagian Kelompok Substansi</th>
                            <th rowspan="2" class="align-middle">Sub Komponen</th>
                            <th rowspan="2" class="align-middle">Akun</th>
                            <th rowspan="2" class="align-middle">Uraian Kegiatan</th>
                            <th rowspan="2" class="text-center align-middle">Pagu</th>
                            <th colspan="12" class="text-center">Bulan</th>
                            <th rowspan="2" class="text-center align-middle">RPD</th>
                            <th rowspan="2" class="text-center align-middle">Selisih (Pagu - RPD)</th>
                            <th rowspan="2" class="text-center align-middle">Keterangan</th>
                            <th rowspan="2" class="text-center align-middle">Aksi</th>
                        </tr>
                        <tr>
                            <th class="text-center">Januari</th>
                            <th class="text-center">Februari</th>
                            <th class="text-center">Maret</th>
                            <th class="text-center">April</th>
                            <th class="text-center">Mei</th>
                            <th class="text-center">Juni</th>
                            <th class="text-center">Juli</th>
                            <th class="text-center">Agustus</th>
                            <th class="text-center">September</th>
                            <th class="text-center">Oktober</th>
                            <th class="text-center">November</th>
                            <th class="text-center">Desember</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        @foreach ($rencana as $item)
                            @php
                                $total_bulan = 0;
                                foreach (
                                    ['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des']
                                    as $m
                                ) {
                                    $total_bulan += (int) $item->$m;
                                }

                                // Hitung indeks baris berkelanjutan (continuous numbering)
                                if (
                                    $rencana instanceof \Illuminate\Pagination\LengthAwarePaginator ||
                                    $rencana instanceof \Illuminate\Pagination\Paginator
                                ) {
                                    $index = $rencana->perPage() * ($rencana->currentPage() - 1) + $loop->iteration;
                                } else {
                                    $index = $loop->iteration;
                                }
                            @endphp

                            <tr data-id_rencana="{{ $item->id_rencana }}" data-akun="{{ $item->akun_id }}"
                                data-uraian="{{ $item->uraian_id }}" data-target="{{ $item->target }}"
                                @foreach (['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'] as $m)
                  data-{{ $m }}="{{ $item->$m }}" @endforeach
                                class="transition-colors">

                                <td class="text-center w-10 bg-white">{{ $index }}</td>
                                <td class="text-center w-37.5 bg-white">{{ $item->kegiatan }}</td>
                                <td class="text-center">{{ $item->output }}</td>
                                <td class="text-center">{{ $item->komponen }}</td>
                                <td class="text-center">{{ $item->jenis_belanja }}</td>
                                <td class="text-center">{{ $item->unit_kerja }}</td>
                                <td>
                                    <span
                                        class="font-semibold text-primary-600">{{ $item->akun ? $item->akun->kode : '-' }}</span>
                                    <span class="text-muted">- {{ $item->akun ? $item->akun->nama : '-' }}</span>
                                </td>
                                <td>
                                    <span
                                        class="font-semibold text-ink">{{ $item->uraian ? $item->uraian->kode : '-' }}</span>
                                    <span class="text-muted">- {{ $item->uraian ? $item->uraian->nama : '-' }}</span>
                                </td>
                                <td class="text-left">
                                    @php
                                        $raw = trim($item->uraians ?? '');

                                        if ($raw === '') {
                                            echo '-';
                                        } else {
                                            // Pisahkan berdasarkan koma
                                            $parts = array_filter(array_map('trim', explode(',', $raw)));

                                            // Cek apakah ini list (semua bagian 1 kata)
                                            $isList = true;
                                            foreach ($parts as $p) {
                                                if (str_contains($p, ' ')) {
                                                    $isList = false;
                                                    break;
                                                }
                                            }

                                            if ($isList && count($parts) > 1) {
                                                // Jika benar list ↁEboleh sort
                                                usort($parts, fn($a, $b) => strcasecmp($a, $b));
                                                echo implode(', ', $parts);
                                            } else {
                                                // Jika kalimat ↁETIDAK disort
                                                echo $raw;
                                            }
                                        }
                                    @endphp
                                </td>
                                <td class="text-right font-bold">
                                    <span class="whitespace-nowrap">Rp {{ number_format($item->target) }}</span>
                                </td>

                                @foreach (['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'] as $m)
                                    <td class="text-right">
                                        <span class="whitespace-nowrap">Rp {{ number_format($item->$m) }}</span>
                                    </td>
                                @endforeach

                                <td class="text-right">
                                    <span class="whitespace-nowrap font-bold text-ink">Rp
                                        {{ number_format($total_bulan) }}</span>
                                </td>

                                <td class="whitespace-nowrap text-right font-bold text-error-600">
                                    Rp {{ number_format((int) $item->target - $total_bulan) }}
                                </td>

                                <td class="text-center font-bold">
                                    @if ($item->target == $total_bulan)
                                        <span class="text-success-700">Sesuai</span>
                                    @else
                                        <span class="text-error-600">Tidak Sesuai</span>
                                    @endif
                                </td>

                                <td class="text-center">
                                    <button type="button" title="Edit" aria-label="Edit" data-action="edit"
                                        class="btn mb-1 inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-400 text-amber-950 transition-colors hover:bg-amber-500 max-md:h-11 max-md:w-11 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-warning-600"><x-icon
                                            name="pencil" :size="16" /></button>
                                    @if (auth()->user() && auth()->user()->role === 'admin')
                                        <button type="button" title="Hapus" aria-label="Hapus" data-action="delete"
                                            class="btn mb-1 inline-flex h-8 w-8 items-center justify-center rounded-lg bg-error-600 text-white transition-colors hover:bg-error-700 max-md:h-11 max-md:w-11 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-error-600"><x-icon
                                                name="trash" :size="16" /></button>
                                    @endif
                                </td>

                            </tr>
                        @endforeach

                        @if ($rencana->count() === 0)
                            <tr>
                                <td colspan="26" class="text-center text-muted italic">Tidak ada data</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-2.5">
                @if ($rencana instanceof \Illuminate\Pagination\LengthAwarePaginator)
                    {{ $rencana->links('vendor.pagination.custom') }}
                @else
                    <div class="border-t border-line px-1 py-3 text-sm text-muted">
                        Total <strong class="font-medium text-ink">{{ $rencana->count() }}</strong> data
                    </div>
                @endif
            </div>

        </div><!-- /card utama -->

        <!-- Card Rekapitulasi Rincian Kegiatan -->
        <div class="card p-5 mt-5">
            <div class="summary-controls">
                <h3 class="mb-2.5 text-center text-base font-semibold">Rekapitulasi Rincian Kegiatan</h3>
                <div class="summary-filters mb-2.5 flex items-center justify-end gap-3">
                    <button type="button" id="openSummaryFilterBtn" class="btn btn-secondary btn-md">
                        <x-icon name="funnel" :size="16" /> Filter
                        @if ($summaryFilterCount)
                            <span
                                class="ml-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-primary-600 px-1.5 text-[11px] font-semibold text-white">{{ $summaryFilterCount }}</span>
                        @endif
                    </button>
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        // Filter modal ringkasan: cascade tanpa reload
                        const summaryKegiatanEl = document.getElementById('summaryKegiatanFilter');
                        const summaryOutputEl = document.getElementById('summaryOutputFilter');
                        const summaryAkunEl = document.getElementById('summaryAkunFilter');
                        const summaryFilterModal = document.getElementById('summaryFilterModal');
                        const summaryPageTahun = @json($tahun ?? date('Y'));
                        const summaryKegOutAkuns = @json($rencanaAll->map(fn($r) => [$r->kegiatan, $r->output, $r->akun_id])->unique()->values());
                        const summaryAkunList = @json($summaryAkuns->map(fn($a) => [$a->id_akun, $a->kode . ' - ' . $a->nama]));

                        function summaryOutputsFor(keg) {
                            const set = new Set();
                            summaryKegOutAkuns.forEach(function(t) {
                                if (!keg || t[0] === keg) set.add(t[1]);
                            });
                            return set;
                        }

                        function rebuildSummaryAkunOptions(keg, out) {
                            if (!summaryAkunEl) return;
                            summaryAkunEl.innerHTML = '';
                            const optAll = document.createElement('option');
                            optAll.value = '';
                            optAll.textContent = out ? 'Semua Sub Komponen' : 'Pilih Output dulu';
                            summaryAkunEl.appendChild(optAll);
                            if (out) {
                                const idSet = new Set();
                                summaryKegOutAkuns.forEach(function(t) {
                                    if (t[1] === out && (!keg || t[0] === keg)) idSet.add(t[2]);
                                });
                                summaryAkunList.forEach(function(a) {
                                    if (!idSet.has(a[0])) return;
                                    const opt = document.createElement('option');
                                    opt.value = a[0];
                                    opt.textContent = a[1];
                                    summaryAkunEl.appendChild(opt);
                                });
                                const lastAkun = "{{ request('summary_akun_id') }}";
                                if (lastAkun) summaryAkunEl.value = lastAkun;
                            }
                            summaryAkunEl.disabled = !out;
                        }

                        summaryKegiatanEl.addEventListener('change', function() {
                            const keg = this.value;
                            const outputSet = summaryOutputsFor(keg);
                            summaryOutputEl.innerHTML = '';
                            const optAll = document.createElement('option');
                            optAll.value = '';
                            optAll.textContent = keg ? 'Semua Output' : 'Pilih Kegiatan dulu';
                            summaryOutputEl.appendChild(optAll);
                            outputSet.forEach(function(out) {
                                const opt = document.createElement('option');
                                opt.value = out;
                                opt.textContent = out;
                                summaryOutputEl.appendChild(opt);
                            });
                            const lastOutput = "{{ $selectedSummaryOutput ?? request('summary_output') }}";
                            summaryOutputEl.value = (lastOutput && outputSet.has(lastOutput)) ? lastOutput : '';
                            summaryOutputEl.disabled = !keg;
                            rebuildSummaryAkunOptions(keg, summaryOutputEl.value);
                        });

                        summaryOutputEl.addEventListener('change', function() {
                            rebuildSummaryAkunOptions(summaryKegiatanEl.value, this.value);
                        });

                        function openSummaryFilter() {
                            summaryFilterModal.classList.remove('hidden');
                            summaryFilterModal.classList.add('flex');
                            document.body.style.overflow = 'hidden';
                        }

                        function closeSummaryFilter() {
                            summaryFilterModal.classList.add('hidden');
                            summaryFilterModal.classList.remove('flex');
                            document.body.style.overflow = '';
                        }
                        document.getElementById('openSummaryFilterBtn').addEventListener('click', openSummaryFilter);
                        summaryFilterModal.querySelectorAll('[data-close-modal]').forEach(function(btn) {
                            btn.addEventListener('click', closeSummaryFilter);
                        });
                        summaryFilterModal.addEventListener('click', function(e) {
                            if (e.target === this) closeSummaryFilter();
                        });
                        document.addEventListener('keydown', function(e) {
                            if (e.key === 'Escape' && !summaryFilterModal.classList.contains('hidden'))
                                closeSummaryFilter();
                        });

                        document.getElementById('summaryFilterApply').addEventListener('click', function() {
                            const url = new URL(window.location.href);
                            const keg = summaryKegiatanEl.value;
                            const out = summaryOutputEl.value;
                            const akun = summaryAkunEl ? summaryAkunEl.value : '';
                            if (keg) url.searchParams.set('summary_kegiatan', keg);
                            else url.searchParams.delete('summary_kegiatan');
                            if (out) url.searchParams.set('summary_output', out);
                            else url.searchParams.delete('summary_output');
                            if (akun) url.searchParams.set('summary_akun_id', akun);
                            else url.searchParams.delete('summary_akun_id');
                            url.searchParams.set('summary_page', 1);
                            if (summaryPageTahun) url.searchParams.set('tahun', summaryPageTahun);
                            window.location.href = url.toString();
                        });
                        document.getElementById('summaryFilterReset').addEventListener('click', function() {
                            const url = new URL(window.location.href);
                            ['summary_kegiatan', 'summary_output', 'summary_akun_id'].forEach(function(k) {
                                url.searchParams.delete(k);
                            });
                            url.searchParams.set('summary_page', 1);
                            if (summaryPageTahun) url.searchParams.set('tahun', summaryPageTahun);
                            window.location.href = url.toString();
                        });
                    });
                </script>
                <div class="overflow-x-auto">
                    <table class="grid-table">
                        <thead>
                            <tr class="bg-canvas text-muted">
                                <th class="text-center align-middle">No</th>
                                <th class="text-center align-middle">Kegiatan</th>
                                <th class="text-center align-middle">Output/KRO/RO</th>
                                <th class="text-center align-middle">Sub Komponen</th>
                                <th class="text-center align-middle">Pagu</th>
                                <th class="text-center align-middle">RPD</th>
                                <th class="text-center align-middle">Selisih (Pagu - RPD)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                // Hitung rowspan berdasarkan kombinasi kegiatan+output dari paginated $summaryData
                                $groupCounts = [];
                                foreach ($summaryData as $row) {
                                    $kegiatanVal = isset($row['kegiatan']) ? $row['kegiatan'] : '';
                                    $outputVal = isset($row['output']) ? $row['output'] : '';
                                    $gk = $kegiatanVal . '|' . $outputVal;
                                    if (!isset($groupCounts[$gk])) {
                                        $groupCounts[$gk] = 0;
                                    }
                                    $groupCounts[$gk]++;
                                }
                                $lastGroup = null;
                            @endphp
                            @php
                                // Build a global ordered list of unique groups (kegiatan|output)
                                // using the full dataset $rencanaAll so we can compute a global
                                // group index (continuous across pages) without controller changes.
                                $globalGroups = [];
                                if (isset($rencanaAll)) {
                                    foreach ($rencanaAll as $gitem) {
                                        $gk =
                                            (isset($gitem->kegiatan) ? $gitem->kegiatan : '') .
                                            '|' .
                                            (isset($gitem->output) ? $gitem->output : '');
                                        if (!in_array($gk, $globalGroups)) {
                                            $globalGroups[] = $gk;
                                        }
                                    }
                                }
                                // Sort to have deterministic ordering (kegiatan then output lexicographically)
                                sort($globalGroups, SORT_STRING);
                            @endphp
                            @php
                                // detect if a kegiatan filter is active for the summary
                                $selectedKeg = $selectedSummaryKegiatan ?? request('summary_kegiatan');
                                // counter for filtered numbering (starts at 1 when filter active)
                                $filterLocalNo = 1;
                            @endphp
                            @foreach ($summaryData as $row)
                                @php
                                    $currentGroup = ($row['kegiatan'] ?? '') . '|' . ($row['output'] ?? '');
                                    $isNewGroup = $lastGroup !== $currentGroup;
                                    if ($isNewGroup) {
                                        if ($selectedKeg && $selectedKeg !== '') {
                                            // when filtering by kegiatan, only number groups that match the selected kegiatan
                                            if ((string) ($row['kegiatan'] ?? '') === (string) $selectedKeg) {
                                                $groupNo = $filterLocalNo;
                                                $filterLocalNo++;
                                            } else {
                                                $groupNo = '';
                                            }
                                        } else {
                                            // default paginated numbering: position in the global groups
                                            $pos = array_search($currentGroup, $globalGroups);
                                            $groupNo = $pos === false ? 0 : $pos + 1;
                                        }
                                    }
                                @endphp
                                <tr>
                                    @if ($isNewGroup)
                                        <td rowspan="{{ $groupCounts[$currentGroup] }}" class="align-top text-center">
                                            {{ $groupNo }}</td>
                                    @endif
                                    @if ($isNewGroup)
                                        <td rowspan="{{ $groupCounts[$currentGroup] }}" class="align-top text-center">
                                            {{ $row['kegiatan'] }}</td>
                                        <td rowspan="{{ $groupCounts[$currentGroup] }}" class="align-top text-center">
                                            {{ $row['output'] }}</td>
                                        @php $lastGroup = $currentGroup; @endphp
                                    @endif
                                    <td>{{ $row['akun'] }}</td>
                                    <td class="text-right"><span class="whitespace-nowrap">Rp
                                            {{ number_format($row['total_pagu']) }}</span></td>
                                    <td class="text-right"><span class="whitespace-nowrap">Rp
                                            {{ number_format($row['total_rpd']) }}</span></td>
                                    <td class="text-right text-error-600"><span class="whitespace-nowrap">Rp
                                            {{ number_format($row['total_pagu'] - $row['total_rpd']) }}</span></td>
                                </tr>
                            @endforeach
                            @if ($summaryData->count() === 0)
                                <tr>
                                    <td colspan="7" class="text-center text-muted italic">Tidak ada data</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                <!-- Pagination for summary table -->
                @if (empty($selectedSummaryKegiatan) && empty($selectedSummaryOutput))
                    @php
                        // Gunakan $globalGroups (array 'kegiatan|output') yang sudah dibangun sebelumnya
                        $summaryGroups = $globalGroups ?? [];

                        // Jika ada filter kegiatan pada ringkasan, hitung total grup yang sesuai filter
                        $selectedKeg = $selectedSummaryKegiatan ?? request('summary_kegiatan');
                        if ($selectedKeg && $selectedKeg !== '') {
                            $summaryTotalGroups = 0;
                            foreach ($summaryGroups as $g) {
                                $parts = explode('|', $g);
                                if ((string) ($parts[0] ?? '') === (string) $selectedKeg) {
                                    $summaryTotalGroups++;
                                }
                            }
                        } else {
                            $summaryTotalGroups = is_array($summaryGroups) ? count($summaryGroups) : 0;
                        }

                        // Build ordered list of unique groups present on this page
                        $groupsOnPageOrdered = [];
                        foreach ($summaryData as $row) {
                            $gk =
                                (isset($row['kegiatan']) ? $row['kegiatan'] : '') .
                                '|' .
                                (isset($row['output']) ? $row['output'] : '');
                            if (!in_array($gk, $groupsOnPageOrdered)) {
                                $groupsOnPageOrdered[] = $gk;
                            }
                        }
                        $groupsOnPageCount = count($groupsOnPageOrdered);

                        // Determine summaryStart/summaryEnd based on global ordering in $summaryGroups (aka $globalGroups)
                        if ($groupsOnPageCount > 0) {
                            $firstKey = $groupsOnPageOrdered[0];
                            $lastKey = $groupsOnPageOrdered[$groupsOnPageCount - 1];
                            $firstPos = array_search($firstKey, $summaryGroups);
                            $lastPos = array_search($lastKey, $summaryGroups);
                            $summaryStart = $firstPos === false ? 1 : $firstPos + 1;
                            $summaryEnd = $lastPos === false ? $summaryStart : $lastPos + 1;
                        } else {
                            $summaryStart = 0;
                            $summaryEnd = 0;
                        }
                    @endphp

                    <div class="mt-4 flex w-full flex-col items-center justify-center gap-2 text-center">

                        <!-- Summary -->
                        <div class="text-sm text-muted">
                            Menampilkan <strong class="text-ink">{{ $summaryStart }}</strong> -
                            <strong class="text-ink">{{ $summaryEnd }}</strong>
                            dari <strong class="text-ink">{{ number_format($summaryTotalGroups) }}</strong> hasil
                        </div>

                        <!-- Pagination -->
                        <div class="shrink-0">
                            <x-summary-pagination :page="$summaryPage" :pages="$summaryPages" :extra="$outputFilter ? '&summary_output='.urlencode($outputFilter) : ''"
                                anchor="#summary" />
                        </div>
                    </div>
                @endif
            </div><!-- /summary-controls -->
        </div><!-- /card ringkasan -->

        <!-- Card Rekapitulasi Total Anggaran dan RPD -->
        <div class="card p-5 mt-5">
            <div class="w-full text-center">
                <h3 class="mb-2.5 text-center text-base font-semibold">
                    Rekapitulasi Total Anggaran dan RPD
                </h3>

                @php
                    $kegiatanOutputTotals = [];
                    foreach ($rencanaAll as $item) {
                        $key = $item->kegiatan . '|||' . $item->output;
                        if (!isset($kegiatanOutputTotals[$key])) {
                            $kegiatanOutputTotals[$key] = [
                                'kegiatan' => $item->kegiatan,
                                'output' => $item->output,
                                'pagu' => 0,
                                'rpd' => 0,
                            ];
                        }
                        $kegiatanOutputTotals[$key]['pagu'] += $item->target;
                        foreach (
                            ['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des']
                            as $m
                        ) {
                            $kegiatanOutputTotals[$key]['rpd'] += (int) $item->$m;
                        }
                    }
                    $kegiatanOutputSummary = collect($kegiatanOutputTotals)->sortBy([
                        ['kegiatan', 'asc'],
                        ['output', 'asc'],
                    ]);
                @endphp

                <!-- Table Wrapper -->
                <div class="w-full overflow-x-auto mx-auto ">
                    <table class="w-full mx-auto grid-table">
                        <thead>
                            <tr class="bg-canvas text-muted">
                                <th class="text-center ">Kegiatan</th>
                                <th class="text-center ">Output</th>
                                <th class="text-center ">Pagu</th>
                                <th class="text-center ">RPD</th>
                                <th class="text-center ">Selisih (Pagu - RPD)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $grandTotal = 0;
                                $grandTotalRpd = 0;
                            @endphp
                            @foreach ($kegiatanOutputSummary as $row)
                                @php
                                    $grandTotal += $row['pagu'];
                                    $grandTotalRpd += $row['rpd'];
                                @endphp
                                <tr>
                                    <td class="text-center ">{{ $row['kegiatan'] }}</td>
                                    <td class="text-center ">{{ $row['output'] }}</td>
                                    <td class="text-right  whitespace-nowrap">Rp {{ number_format($row['pagu']) }}</td>
                                    <td class="text-right text-ink  whitespace-nowrap">Rp {{ number_format($row['rpd']) }}
                                    </td>
                                    <td class="text-right text-error-600 whitespace-nowrap">Rp
                                        {{ number_format($row['pagu'] - $row['rpd']) }}</td>
                                </tr>
                            @endforeach
                            <tr class="bg-canvas font-bold text-ink">
                                <td colspan="2" class="text-center ">Total</td>
                                <td class="text-right  whitespace-nowrap">Rp {{ number_format($grandTotal) }}</td>
                                <td class="text-right text-ink  whitespace-nowrap">Rp {{ number_format($grandTotalRpd) }}
                                </td>
                                <td class="text-right text-error-600 whitespace-nowrap">Rp
                                    {{ number_format($grandTotal - $grandTotalRpd) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div><!-- /text-center -->
        </div><!-- /card total pagu -->
        @php
            // Daftar bulan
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

            // Jenis belanja yang ingin ditampilkan
            $orderedJenis = ['51', '52', '53'];

            // Inisialisasi array total per jenis per bulan
            $summaryTable = [];
            foreach ($bulanLabels as $m => $label) {
                foreach ($orderedJenis as $jenis) {
                    $summaryTable[$m][$jenis] = 0;
                }
                $summaryTable[$m]['total_bulan'] = 0; // kolom total per bulan
            }

            // Isi data dari $rencanaAll
            foreach ($rencanaAll as $item) {
                $jenis = $item->jenis_belanja;
                if (in_array($jenis, $orderedJenis)) {
                    foreach (array_keys($bulanLabels) as $m) {
                        $val = (int) ($item->$m ?? 0);
                        $summaryTable[$m][$jenis] += $val;
                        $summaryTable[$m]['total_bulan'] += $val; // hitung total bulanan
                    }
                }
            }

            // Hitung grand total per jenis
            $grandTotal = [];
            $grandTotal['total_bulan'] = 0;
            foreach ($orderedJenis as $jenis) {
                $grandTotal[$jenis] = array_sum(array_column($summaryTable, $jenis));
                $grandTotal['total_bulan'] += $grandTotal[$jenis]; // grand total keseluruhan
            }
        @endphp

        <!-- Card Ringkasan Rencana per Jenis Belanja -->
        <div class="card p-5 mt-5">
            <h3 class="mb-2.5 text-center text-base font-semibold">
                Rekapitulasi Jenis Belanja
            </h3>
            <div class="overflow-x-auto">
                <!-- Judul sticky di sebelah kiri ketika scroll horizontal -->

                <table class="grid-table mt-2 w-full text-sm">
                    <thead>
                        <tr class="bg-canvas text-muted text-center">
                            <!-- Kolom 'Bulan' sticky -->
                            <th class="text-center sticky left-0 z-20 bg-canvas shadow-[3px_0_4px_-3px_rgba(0,0,0,0.25)]">
                                Bulan
                            </th>

                            @foreach ($orderedJenis as $jenis)
                                <th class="text-center ">
                                    Jenis Belanja {{ $jenis }}
                                </th>
                            @endforeach

                            <th class="text-center ">
                                Total Bulanan
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($bulanLabels as $m => $label)
                            <tr class="text-right text-ink">
                                <td
                                    class="text-center sticky left-0 z-10 bg-white shadow-[3px_0_4px_-3px_rgba(0,0,0,0.25)]">
                                    {{ $label }}
                                </td>

                                @foreach ($orderedJenis as $jenis)
                                    <td class="text-right  whitespace-nowrap">
                                        Rp {{ number_format($summaryTable[$m][$jenis]) }}
                                    </td>
                                @endforeach

                                <td class="text-right  whitespace-nowrap">
                                    Rp {{ number_format($summaryTable[$m]['total_bulan']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot class="bg-canvas font-bold text-right">
                        <tr>
                            <td
                                class="text-center sticky left-0 z-10 bg-canvas font-bold shadow-[3px_0_4px_-3px_rgba(0,0,0,0.25)]">
                                Grand Total
                            </td>

                            @foreach ($orderedJenis as $jenis)
                                <td class="text-right font-bold whitespace-nowrap">
                                    Rp {{ number_format($grandTotal[$jenis]) }}
                                </td>
                            @endforeach

                            <td class="text-right font-bold whitespace-nowrap">
                                Rp {{ number_format($grandTotal['total_bulan']) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div><!-- /card jenis belanja -->
    </div><!-- /container -->

    <!-- Modal Gabungan untuk Rencana & Realisasi -->
    <div id="mainFilterModal"
        class="modal animate-fade-in fixed inset-0 z-1000 hidden items-center justify-center bg-slate-900/50 p-4">
        <div
            class="modal-content animate-slide-up flex max-h-[calc(100vh-2rem)] w-full max-w-md flex-col overflow-hidden rounded-xl bg-white shadow-2xl">
            <div class="modal-header flex items-center justify-between border-b border-line px-6 py-4">
                <h2 class="m-0 text-base font-semibold text-ink">Filter Rencana Kegiatan</h2>
                <button type="button"
                    class="close cursor-pointer rounded-lg p-1.5 text-muted transition-colors hover:bg-line-soft hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                    aria-label="Tutup" data-close-modal>&times;</button>
            </div>
            <div class="overflow-y-auto px-6 py-5">
                <div class="mb-3 text-left">
                    <label class="mb-1.5 block text-sm font-medium text-ink">Kegiatan</label>
                    <select id="mainKegiatanFilter" aria-label="Filter Kegiatan" class="input w-full">
                        <option value="">Semua Kegiatan</option>
                        @foreach ($kegiatanOptions as $keg)
                            <option value="{{ $keg }}" @if ((string) ($selectedKegiatan ?? request('kegiatan')) === (string) $keg) selected @endif>
                                {{ $keg }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3 text-left">
                    <label class="mb-1.5 block text-sm font-medium text-ink">Output</label>
                    <select id="mainOutputFilter" aria-label="Filter Output"
                        @if (!($selectedKegiatan ?? request('kegiatan'))) disabled @endif class="input w-full">
                        <option value="">
                            @if (!($selectedKegiatan ?? request('kegiatan')))
                                Pilih Kegiatan dulu
                            @else
                                Semua Output
                            @endif
                        </option>
                        @php
                            $kegVal = $selectedKegiatan ?? request('kegiatan');
                            $outVal = $selectedOutput ?? request('output');
                            $mainOutputOptions = collect();
                            if ($kegVal && $kegVal !== '') {
                                $mainOutputOptions = $rencanaAll
                                    ->where('kegiatan', (string) $kegVal)
                                    ->pluck('output')
                                    ->unique()
                                    ->values();
                            }
                        @endphp
                        @foreach ($mainOutputOptions as $output)
                            <option value="{{ $output }}" @if ((string) $outVal === (string) $output) selected @endif>
                                {{ $output }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="text-left">
                    <label class="mb-1.5 block text-sm font-medium text-ink">Sub Komponen</label>
                    <select id="mainAkunFilter" name="akun_id" aria-label="Filter Sub Komponen"
                        @if (!($selectedKegiatan ?? request('kegiatan')) || !($selectedOutput ?? request('output'))) disabled @endif class="input w-full">
                        <option value="">
                            @if (!($selectedKegiatan ?? request('kegiatan')))
                                Pilih Kegiatan dulu
                            @elseif(!($selectedOutput ?? request('output')))
                                Pilih Output dulu
                            @else
                                Semua Sub Komponen
                            @endif
                        </option>
                        @php
                            $kegVal = $selectedKegiatan ?? request('kegiatan');
                            $outVal = $selectedOutput ?? request('output');
                            // Sub komponen yang benar-benar ada data rencananya untuk kegiatan+output terpilih
                            $mainAllowedAkunIds =
                                $kegVal && $outVal
                                    ? $rencanaAll
                                        ->filter(
                                            fn($r) => (string) $r->kegiatan === (string) $kegVal &&
                                                (string) $r->output === (string) $outVal,
                                        )
                                        ->pluck('akun_id')
                                        ->unique()
                                        ->values()
                                    : collect();
                        @endphp
                        @if (($selectedKegiatan ?? request('kegiatan')) && ($selectedOutput ?? request('output')))
                            @foreach ($akuns->whereIn('id_akun', $mainAllowedAkunIds) as $akun)
                                <option value="{{ $akun->id_akun }}" @if ((string) request('akun_id') === (string) $akun->id_akun) selected @endif>
                                    {{ $akun->kode }} - {{ $akun->nama }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-line px-6 py-4">
                <button type="button" id="mainFilterReset" class="btn btn-secondary btn-md">Reset</button>
                <button type="button" id="mainFilterApply" class="btn btn-primary btn-md">Terapkan</button>
            </div>
        </div>
    </div>

    <div id="summaryFilterModal"
        class="modal animate-fade-in fixed inset-0 z-1000 hidden items-center justify-center bg-slate-900/50 p-4">
        <div
            class="modal-content animate-slide-up flex max-h-[calc(100vh-2rem)] w-full max-w-md flex-col overflow-hidden rounded-xl bg-white shadow-2xl">
            <div class="modal-header flex items-center justify-between border-b border-line px-6 py-4">
                <h2 class="m-0 text-base font-semibold text-ink">Filter Rekapitulasi</h2>
                <button type="button"
                    class="close cursor-pointer rounded-lg p-1.5 text-muted transition-colors hover:bg-line-soft hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                    aria-label="Tutup" data-close-modal>&times;</button>
            </div>
            <div class="overflow-y-auto px-6 py-5">
                <div class="mb-3 text-left">
                    <label class="mb-1.5 block text-sm font-medium text-ink">Kegiatan</label>
                    <select id="summaryKegiatanFilter" aria-label="Filter Kegiatan (Ringkasan)" class="input w-full">
                        <option value="">Semua Kegiatan</option>
                        @foreach ($kegiatanOptions as $keg)
                            <option value="{{ $keg }}" @if ((string) ($selectedSummaryKegiatan ?? request('summary_kegiatan')) === (string) $keg) selected @endif>
                                {{ $keg }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3 text-left">
                    <label class="mb-1.5 block text-sm font-medium text-ink">Output</label>
                    <select id="summaryOutputFilter" aria-label="Filter Output (Ringkasan)"
                        @if (!($selectedSummaryKegiatan ?? request('summary_kegiatan'))) disabled @endif class="input w-full">
                        <option value="">
                            @if (!($selectedSummaryKegiatan ?? request('summary_kegiatan')))
                                Pilih Kegiatan dulu
                            @else
                                Semua Output
                            @endif
                        </option>
                        @php
                            $kegVal = $selectedSummaryKegiatan ?? request('summary_kegiatan');
                            $outVal = $selectedSummaryOutput ?? request('summary_output');
                            $summaryOutputOptions = collect();
                            if ($kegVal && $kegVal !== '') {
                                $summaryOutputOptions = $rencanaAll
                                    ->where('kegiatan', (string) $kegVal)
                                    ->pluck('output')
                                    ->unique()
                                    ->values();
                            }
                        @endphp
                        @foreach ($summaryOutputOptions as $output)
                            <option value="{{ $output }}" @if ((string) $outVal === (string) $output) selected @endif>
                                {{ $output }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="text-left">
                    <label class="mb-1.5 block text-sm font-medium text-ink">Sub Komponen</label>
                    <select id="summaryAkunFilter" name="summary_akun_id" aria-label="Filter Sub Komponen (Ringkasan)"
                        @if (!($selectedSummaryOutput ?? request('summary_output'))) disabled @endif class="input w-full">
                        <option value="">Semua Sub Komponen</option>
                        @if ($selectedSummaryOutput ?? request('summary_output'))
                            @php
                                $summarySelOutput = $selectedSummaryOutput ?? request('summary_output');
                                $summarySelKeg = $selectedSummaryKegiatan ?? request('summary_kegiatan');
                                $summaryAkunIds = $rencanaAll
                                    ->when($summarySelKeg, fn($q) => $q->where('kegiatan', (string) $summarySelKeg))
                                    ->where('output', (string) $summarySelOutput)
                                    ->pluck('akun_id')
                                    ->unique();
                                $summaryAkunOptions = $summaryAkuns->whereIn('id_akun', $summaryAkunIds);
                            @endphp
                            @foreach ($summaryAkunOptions as $akun)
                                <option value="{{ $akun->id_akun }}" @if ((string) request('summary_akun_id') === (string) $akun->id_akun) selected @endif>
                                    {{ $akun->kode }} - {{ $akun->nama }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-line px-6 py-4">
                <button type="button" id="summaryFilterReset" class="btn btn-secondary btn-md">Reset</button>
                <button type="button" id="summaryFilterApply" class="btn btn-primary btn-md">Terapkan</button>
            </div>
        </div>
    </div>

    <div id="dataModal"
        class="modal animate-fade-in fixed inset-0 z-1000 hidden items-center justify-center bg-slate-900/50 p-4">
        <div
            class="modal-content animate-slide-up flex max-h-[calc(100vh-2rem)] w-full max-w-2xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl">
            <div class="modal-header flex items-center justify-between border-b border-line px-6 py-4">
                <h2 id="modalTitle" class="m-0 text-base font-semibold text-ink">Tambah Rencana Kegiatan</h2>
                <button type="button" id="closeModal"
                    class="close cursor-pointer rounded-lg p-1.5 text-muted transition-colors hover:bg-line-soft hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                    aria-label="Tutup">&times;</button>
            </div>
            <form id="dataForm" class="overflow-y-auto px-6 py-5">
                <div class="form-section mb-4">
                    <h3 class="mb-3 text-left text-sm font-semibold uppercase tracking-wide text-muted">Informasi Utama
                    </h3>
                    <div class="grid-main grid grid-cols-1 gap-x-8 gap-y-3 sm:grid-cols-2">
                        <div class="text-left">
                            <label class="mb-1.5 block text-sm font-medium text-ink">Kegiatan</label>
                            @if (auth()->user() && auth()->user()->role === 'user')
                                <select id="kegiatan" name="kegiatan" required disabled tabindex="-1"
                                    data-readonly="1"
                                    class="disabled-readonly-select input cursor-not-allowed bg-line-soft">
                                @else
                                    <select id="kegiatan" name="kegiatan" required class="input">
                            @endif
                            <option value="">- Pilih Kegiatan -</option>
                            @if (isset($kegiatans))
                                @foreach ($kegiatans as $keg)
                                    <option value="{{ $keg->kode }}">{{ $keg->kode }}@if ($keg->nama)
                                            - {{ $keg->nama }}
                                        @endif
                                    </option>
                                @endforeach
                            @endif
                            </select>
                        </div>
                        <div class="text-left">
                            <label class="mb-1.5 block text-sm font-medium text-ink">Output/KRO/RO</label>
                            <select id="output" required
                                @if (auth()->user() && auth()->user()->role === 'user') disabled
                  tabindex="-1"
                  data-readonly="1"
                  class="disabled-readonly-select input cursor-not-allowed bg-line-soft"
                @else
                  class="input" @endif>
                                <option value="">- Pilih Output -</option>
                                @if (isset($allOutputs))
                                    @foreach ($allOutputs as $o)
                                        @php $kcodes = $o->kegiatans->pluck('kode')->join(','); @endphp
                                        <option value="{{ $o->kode }}" data-output-id="{{ $o->id_output }}"
                                            data-kegiatan="{{ $kcodes }}">{{ $o->kode }}@if ($o->nama)
                                                - {{ $o->nama }}
                                            @endif
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div class="text-left">
                            <label class="mb-1.5 block text-sm font-medium text-ink">Komponen</label>
                            <input type="text" id="komponen" name="komponen" required
                                class="input @if (auth()->user() && auth()->user()->role === 'user') bg-line-soft @endif"
                                @if (auth()->user() && auth()->user()->role === 'user') readonly @endif>
                        </div>
                        <div class="text-left">
                            <label class="mb-1.5 block text-sm font-medium text-ink">Jenis Belanja</label>
                            <select id="jenis_belanja" name="jenis_belanja" required
                                class="input @if (auth()->user() && auth()->user()->role === 'user') bg-line-soft @endif"
                                @if (auth()->user() && auth()->user()->role === 'user') disabled @endif>
                                <option value="">- Pilih Jenis Belanja -</option>
                                <option value="51">51</option>
                                <option value="52">52</option>
                                <option value="53">53</option>
                            </select>
                        </div>
                        <div class="text-left">
                            <label class="mb-1.5 block text-sm font-medium text-ink">Bagian Kelompok Substansi</label>
                            <select id="unit_kerja" name="unit_kerja" required
                                class="input @if (auth()->user() && auth()->user()->role === 'user') bg-line-soft @endif"
                                @if (auth()->user() && auth()->user()->role === 'user') disabled @endif>
                                <option value="">- Pilih Bag. Kelompok Substansi -</option>
                                <option option value="Penyedik">Penyedik</option>
                                <option value="Sijitu">Sijitu</option>
                                <option value="Renbang">Renbang</option>
                                <option value="Umum">Umum</option>
                            </select>
                        </div>
                        <div id="wrap-akun" class="hidden text-left">
                            <label class="mb-1.5 block text-sm font-medium text-ink">Sub Komponen</label>
                            <select id="akun" required
                                class="input @if (auth()->user()->role === 'user') bg-line-soft cursor-not-allowed @endif"
                                @if (auth()->user()->role === 'user') disabled @endif>
                                <option value="">- Pilih Sub Komponen -</option>
                                @if (isset($allAkuns))
                                    @foreach ($allAkuns as $a)
                                        <option value="{{ $a->id_akun }}" data-akun-kode="{{ $a->kode }}"
                                            data-akun-nama="{{ $a->nama }}">
                                            {{ $a->kode }} - {{ $a->nama }}
                                        </option>
                                    @endforeach
                                @else
                                    @foreach ($akuns as $a)
                                        <option value="{{ $a->id_akun }}" data-akun-kode="{{ $a->kode }}"
                                            data-akun-nama="{{ $a->nama }}">
                                            {{ $a->kode }} - {{ $a->nama }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div id="wrap-uraian" class="hidden text-left">
                            <label class="mb-1.5 block text-sm font-medium text-ink">Akun</label>
                            <select id="uraian" required
                                class="input @if (auth()->user() && auth()->user()->role === 'user') bg-line-soft @endif"
                                @if (auth()->user() && auth()->user()->role === 'user') disabled @endif>
                                <option value="">- Pilih Akun -</option>
                                @foreach ($uraians as $u)
                                    <option value="{{ $u->id_uraian }}" data-uraian-kode="{{ $u->kode }}"
                                        data-uraian-nama="{{ $u->nama }}">{{ $u->kode }} - {{ $u->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="text-left">
                            <label class="mb-1.5 block text-sm font-medium text-ink">Uraian Kegiatan (Opsional)</label>
                            <input type="text" id="uraians" name="uraians"
                                class="input @if (auth()->user() && auth()->user()->role === 'user') bg-line-soft @endif"
                                @if (auth()->user() && auth()->user()->role === 'user') readonly @endif>
                        </div>
                        <label class="block text-left text-sm font-medium text-ink">Pagu
                            <input type="number" id="target" value="0" required
                                class="input mt-1.5 @if (auth()->user() && auth()->user()->role === 'user') bg-line-soft @endif"
                                @if (auth()->user() && auth()->user()->role === 'user') readonly @endif>
                        </label>
                    </div>
                </div>
                <div class="form-section mb-4">
                    <h3 class="mb-3 text-left text-sm font-semibold uppercase tracking-wide text-muted">Rencana per Bulan
                    </h3>
                    <div class="grid-bulan grid grid-cols-2 gap-x-7 gap-y-3 text-left sm:grid-cols-3">
                        @foreach (['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'] as $m)
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-ink">{{ $m }}</label>
                                <input type="number" id="bulan-{{ $m }}" value="0" required
                                    class="input @if (auth()->user() && auth()->user()->role === 'user') bg-line-soft @endif"
                                    @if (auth()->user() && auth()->user()->role === 'user') readonly @endif>
                            </div>
                        @endforeach
                    </div>
                </div>
                {{-- Keterangan --}}
                <div
                    class="mt-4 rounded-lg border-l-4 border-primary-600 bg-canvas px-4 py-3 text-left text-sm text-muted">
                    <strong class="text-slate-800">Keterangan:</strong>
                    <ul class="mt-1.5 ml-5 list-disc">
                        @if (auth()->user() && auth()->user()->role === 'admin')
                            <li>Setiap kolom bulan <strong>wajib diisi</strong> dan tidak boleh kosong.</li>
                            <li>Jika tidak ada rencana pada bulan tertentu, isi dengan <strong>0 (nol)</strong> sebagai
                                nilai default.</li>
                            <li>Nilai input harus berupa <strong>angka bulat (integer)</strong>.</li>
                        @endif

                        @if (auth()->user() && auth()->user()->role === 'user')
                            <li>Bagi pengguna dengan peran <em>User</em>, kolom hanya dapat dilihat (tidak bisa diubah).
                            </li>
                        @endif
                    </ul>
                </div>
                <div class="modal-footer mt-4 flex justify-end gap-3 border-t border-line pt-4">
                    @if (!(auth()->user() && auth()->user()->role === 'user'))
                        <button type="submit" class="btn btn-primary btn-md">
                            <x-icon name="save" :size="16" /> Simpan
                        </button>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Script AJAX -->
    <script src="{{ asset('js/rencana.js') }}"></script>
    <script>
        // Output mapping from backend
        const outputMap = @json($outputMap);

        function filterAkunUraianByOutput() {
            const outputEl = document.getElementById('output');
            const output = outputEl ? outputEl.value : '';
            const akunSelect = document.getElementById('akun');
            const uraianSelect = document.getElementById('uraian');
            const wrapAkun = document.getElementById('wrap-akun');
            const wrapUraian = document.getElementById('wrap-uraian');
            const kegiatanVal = (document.getElementById('kegiatan') && document.getElementById('kegiatan').value) || '';
            // Show/hide akun & uraian
            if (output) {
                wrapAkun.classList.remove('hidden');
                wrapUraian.classList.remove('hidden');
            } else {
                wrapAkun.classList.add('hidden');
                wrapUraian.classList.add('hidden');
            }
            akunSelect.required = Boolean(output);
            uraianSelect.required = Boolean(output);
            // Akun
            Array.from(akunSelect.options).forEach(opt => {
                if (!opt.value) return opt.style.display = '';

                const output = outputEl ? outputEl.value : '';
                const kegiatanVal = (document.getElementById('kegiatan') && document.getElementById('kegiatan')
                    .value) || '';

                // Gunakan kegiatan + output untuk lookup akun yang valid
                if (output && kegiatanVal && outputMap[output] && outputMap[output][kegiatanVal]) {
                    const allowedAkunIds = outputMap[output][kegiatanVal].akuns;
                    if (allowedAkunIds.includes(parseInt(opt.value))) {
                        opt.style.display = '';
                    } else {
                        opt.style.display = 'none';
                    }
                    return;
                }

                // Jika tidak ada mapping kegiatan+output, sembunyikan
                if (output) {
                    opt.style.display = 'none';
                    return;
                }

                // Jika tidak ada output yang dipilih, tampilkan semua
                opt.style.display = '';
            });

            // Uraian (special-case: when output === 'EBA.994' we also filter by kegiatan)
            Array.from(uraianSelect.options).forEach(opt => {
                if (!opt.value) return opt.style.display = '';

                const output = outputEl ? outputEl.value : '';
                const kegiatanVal = (document.getElementById('kegiatan') && document.getElementById('kegiatan')
                    .value) || '';

                // Sembunyikan 524119 jika output DCF.001
                if (opt.getAttribute('data-hide-on-dcf001') === '1' && output === 'DCF.001') {
                    opt.style.display = 'none';
                    return;
                }

                // Gunakan kegiatan + output untuk lookup uraian yang valid
                if (output && kegiatanVal && outputMap[output] && outputMap[output][kegiatanVal]) {
                    const allowedUraianIds = outputMap[output][kegiatanVal].uraians;
                    if (allowedUraianIds.includes(parseInt(opt.value))) {
                        opt.style.display = '';
                    } else {
                        opt.style.display = 'none';
                    }
                    return;
                }

                // Jika tidak ada mapping kegiatan+output, sembunyikan
                if (output) {
                    opt.style.display = 'none';
                    return;
                }

                // Jika tidak ada output yang dipilih, tampilkan semua
                opt.style.display = '';
            });
            // Reset selection if not valid - SELALU reset jika option tidak visible
            if (akunSelect.value && akunSelect.options[akunSelect.selectedIndex] && akunSelect.options[akunSelect
                    .selectedIndex].style.display === 'none') {
                akunSelect.value = '';
            }
            if (uraianSelect.value && uraianSelect.options[uraianSelect.selectedIndex] && uraianSelect.options[uraianSelect
                    .selectedIndex].style.display === 'none') {
                uraianSelect.value = '';
            }
        }
        const _outEl_for_filter = document.getElementById('output');
        let _isLoadingData = false; // Flag untuk mencegah reset saat loading data
        if (_outEl_for_filter) {
            _outEl_for_filter.addEventListener('change', function() {
                // Hanya filter jika bukan sedang loading data dari edit form
                if (!_isLoadingData) {
                    filterAkunUraianByOutput();
                }
            });
        }

        // Juga filter akun ketika kegiatan berubah di saat bukan loading
        const _kegEl = document.getElementById('kegiatan');
        if (_kegEl) {
            _kegEl.addEventListener('change', function() {
                if (!_isLoadingData) {
                    filterAkunUraianByOutput();
                }
            });
        }

        if (document.getElementById('openModalBtn')) document.getElementById('openModalBtn').addEventListener('click',
            filterAkunUraianByOutput);

        // Enable/disable dan filter opsi output pada form tambah/edit data
        const kegiatanInput = document.getElementById('kegiatan');
        const outputInput = document.getElementById('output');
        // Current authenticated user role (empty string when not authenticated)
        const _currentUserRole = "{{ auth()->user()->role ?? '' }}";
        if (kegiatanInput && outputInput) {
            function updateOutputState() {
                // If current user is role `user`, keep output disabled regardless of other state
                if (_currentUserRole === 'user') {
                    // Force fully non-interactive state for `user` role
                    outputInput.disabled = true;
                    outputInput.setAttribute('disabled', 'disabled');
                    outputInput.style.background = '#f9fafb';
                    outputInput.style.cursor = 'not-allowed';
                    outputInput.style.pointerEvents = 'none';
                    // remove from tab order
                    try {
                        outputInput.tabIndex = -1;
                    } catch (e) {}
                    // prevent accidental programmatic focus/interaction
                    outputInput.addEventListener('mousedown', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                    }, {
                        capture: true
                    });
                    outputInput.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                    }, {
                        capture: true
                    });
                    outputInput.addEventListener('keydown', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                    }, {
                        capture: true
                    });
                    // also add an inert overlay style so it's visually obvious
                    outputInput.classList.add('disabled-readonly-select');
                    return;
                }

                const keg = kegiatanInput.value;
                let hasKeg = !!keg;
                outputInput.disabled = !hasKeg;
                // Tampilkan/hide opsi sesuai kegiatan
                Array.from(outputInput.options).forEach(opt => {
                    if (!opt.value) return opt.style.display = '';
                    if (!hasKeg) {
                        opt.style.display = 'none';
                    } else {
                        // Tampilkan jika data-kegiatan mengandung kode kegiatan atau 'all'
                        const allowed = (opt.dataset.kegiatan || '').split(',');
                        if (allowed.includes(keg) || allowed.includes('all')) opt.style.display = '';
                        else opt.style.display = 'none';
                    }
                });
                // Reset value jika tidak valid
                if (!hasKeg) outputInput.value = '';
                else if (outputInput.options[outputInput.selectedIndex] && outputInput.options[outputInput.selectedIndex]
                    .style.display === 'none') outputInput.value = '';
            }
            kegiatanInput.addEventListener('change', updateOutputState);
            // Inisialisasi saat load
            updateOutputState();
        }

        // Re-filter akun/uraian when kegiatan changes in the modal form (so EBA.994 special-case works)
        if (document.getElementById('kegiatan')) {
            document.getElementById('kegiatan').addEventListener('change', function() {
                // small timeout to allow output state update to run first
                setTimeout(filterAkunUraianByOutput, 50);
            });
        }
    </script>
@endsection
