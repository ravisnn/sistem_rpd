@extends('layouts.app')

@section('content')

    @php
        $mainFilterCount = count(array_filter([request('kegiatan'), request('output'), request('akun_id')]));
        $summaryFilterCount = count(
            array_filter([request('summary_kegiatan'), request('summary_output'), request('summary_akun_id')]),
        );
        $kegiatanOptions = $rencanaAll->pluck('kegiatan')->unique()->sort();
        $selectedSummaryKegiatan = $selectedSummaryKegiatan ?? request('summary_kegiatan');
        $selectedSummaryOutput = $selectedSummaryOutput ?? request('summary_output');
    @endphp

    <x-page-header title="Realisasi Tahun {{ $tahun ?? date('Y') }}"
        description="Pemantauan data realisasi kegiatan dan Rencana Penarikan Dana (RPD) bulanan.">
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

        <!-- ========== CARD UTAMA: MEMBUNGKUS TABEL + SEMUA RINGKASAN ========== -->
        <div class="card p-5">

            <!-- Kontrol & Filter Output -->
            <div
                class="controls mb-4 flex flex-col items-start justify-start gap-3 sm:flex-row sm:items-center sm:justify-between">
                <span class="controls-text text-sm font-semibold text-ink">Daftar Realisasi Kegiatan</span>
                <div class="flex items-center gap-2">
                    <button type="button" id="openMainFilterBtn" class="btn btn-secondary btn-md shrink-0">
                        <x-icon name="funnel" :size="16" /> Filter
                        @if ($mainFilterCount)
                            <span
                                class="ml-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-primary-600 px-1.5 text-[11px] font-semibold text-white">{{ $mainFilterCount }}</span>
                        @endif
                    </button>
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        // Filter modal utama: cascade tanpa reload
                        const mainKegiatanEl = document.getElementById('mainKegiatanFilter');
                        const mainOutputEl = document.getElementById('mainOutputFilter');
                        const mainAkunEl = document.getElementById('mainAkunFilter');
                        const mainFilterModal = document.getElementById('mainFilterModal');
                        const mainAllOutputs = @json($rencanaAll->map(fn($r) => [$r->kegiatan, $r->output])->unique()->values());
                        const mainAllAkuns = @json($akuns->map(fn($a) => [$a->id_akun, $a->kode . ' - ' . $a->nama]));

                        function rebuildMainAkunOptions(out) {
                            const keg = mainKegiatanEl.value;
                            mainAkunEl.innerHTML = '';
                            const optAll = document.createElement('option');
                            optAll.value = '';
                            optAll.textContent = out ? 'Semua Sub Komponen' : 'Pilih Output dulu';
                            mainAkunEl.appendChild(optAll);
                            if (out) {
                                let allowed = null;
                                if (typeof mainOutputMap !== 'undefined' && mainOutputMap[out]) {
                                    if (Array.isArray(mainOutputMap[out].akuns)) allowed = mainOutputMap[out].akuns.map(Number);
                                    else if (keg && mainOutputMap[out][keg] && Array.isArray(mainOutputMap[out][keg].akuns))
                                        allowed = mainOutputMap[out][keg].akuns.map(Number);
                                }
                                mainAllAkuns.forEach(function(a) {
                                    if (allowed && !allowed.includes(Number(a[0]))) return;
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
                            mainOutputEl.disabled = !keg;
                            rebuildMainAkunOptions(mainOutputEl.value);
                        });

                        mainOutputEl.addEventListener('change', function() {
                            rebuildMainAkunOptions(this.value);
                        });

                        // Sync sub komponen options on initial load (server-side may render unfiltered list)
                        rebuildMainAkunOptions(mainOutputEl.value);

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
                            window.location.href = url.toString();
                        });
                        document.getElementById('mainFilterReset').addEventListener('click', function() {
                            const url = new URL(window.location.href);
                            ['kegiatan', 'output', 'akun_id'].forEach(function(k) {
                                url.searchParams.delete(k);
                            });
                            url.searchParams.set('rencana_page', 1);
                            window.location.href = url.toString();
                        });
                    });
                </script>
            </div><!-- /controls -->

            <!-- Tabel Utama Realisasi -->
            <div class="overflow-x-auto">
                <table class="grid-table min-w-350 text-xs" id="mainTable">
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
                            <th rowspan="2" class="align-middle">Pagu</th>
                            <th rowspan="2" class="align-middle">RPD</th>
                            <th colspan="12" class="text-center">Bulan</th>
                            <th rowspan="2" class="text-center align-middle">Realisasi</th>
                            <th rowspan="2" class="text-center align-middle">Selisih (RPD - Realisasi)</th>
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
                        @php
                            // Selalu gunakan data hasil paginasi ($rencana) agar pagination tetap konsisten
                            // Urutkan data paginasi berdasarkan kegiatan, output, akun, uraian, dan uraians (alphabetical)
                            $sorted = $rencana->sortBy(function ($item) {
                                $kegiatan = strtolower($item->kegiatan ?? '');
                                $output = strtolower($item->output ?? '');
                                $akunKode = strtolower($item->akun ? $item->akun->kode : '');
                                $akunKodePadded = str_pad($akunKode, 3, '0', STR_PAD_RIGHT);
                                $uraianKode = strtolower($item->uraian ? $item->uraian->kode : '');
                                $uraianNama = strtolower($item->uraian ? $item->uraian->nama : '');
                                $uraiansText = strtolower(trim($item->uraians ?? ''));
                                return $kegiatan .
                                    '|' .
                                    $output .
                                    '|' .
                                    $akunKodePadded .
                                    '|' .
                                    $uraianKode .
                                    '|' .
                                    $uraianNama .
                                    '|' .
                                    $uraiansText;
                            });
                        @endphp
                        @foreach ($sorted as $item)
                            @php
                                // Ambil realisasi berdasarkan composite key output-akun_id-uraian_id-uraians (uraians sebagai pembeda)
                                $uraiansKey = trim($item->uraians ?? '');
                                $realKey =
                                    $item->output . '-' . $item->akun_id . '-' . $item->uraian_id . '-' . $uraiansKey;
                                // Fallback: if no exact uraians match, accept a record with empty/NULL uraians
                                $emptyKey = $item->output . '-' . $item->akun_id . '-' . $item->uraian_id . '-';
                                $real = $realisasi[$realKey] ?? ($realisasi[$emptyKey] ?? null);
                            @endphp
                            @php
                                // compute continuous index for this row (supports paginator)
                                if (
                                    $rencana instanceof \Illuminate\Pagination\LengthAwarePaginator ||
                                    $rencana instanceof \Illuminate\Pagination\Paginator
                                ) {
                                    $index = $rencana->perPage() * ($rencana->currentPage() - 1) + $loop->iteration;
                                } else {
                                    $index = $loop->iteration;
                                }
                            @endphp
                            <tr data-id_rencana="{{ $item->id_rencana }}"
                                data-id_realisasi="{{ $real ? $real->id_realisasi : '' }}"
                                @foreach (['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'] as $m)
                  data-{{ $m }}="{{ $real ? $real->$m : 0 }}" @endforeach
                                class="transition-colors text-sm">
                                <td class="text-center w-10 bg-white">{{ $index }}</td>
                                <td class="text-center w-37.5 bg-white">{{ $item->kegiatan }}</td>
                                <td class="text-center">{{ $item->output }}</td>
                                <td class="text-center">{{ $item->komponen }}</td>
                                <td class="text-center">{{ $item->jenis_belanja }}</td>
                                <td class="text-center">{{ $item->unit_kerja }}</td>
                                <td><span class="font-semibold text-primary-600">{{ $item->akun->kode }}</span> <span
                                        class="text-muted">- {{ $item->akun->nama }}</span></td>
                                <td><span class="font-semibold text-ink">{{ $item->uraian->kode }}</span> <span
                                        class="text-muted">- {{ $item->uraian->nama }}</span></td>
                                <td>
                                    @php
                                        $raw = trim($item->uraians ?? '');

                                        if ($raw === '') {
                                            echo '-';
                                        } else {
                                            // Pecah berdasarkan koma
                                            $parts = array_filter(array_map('trim', explode(',', $raw)));

                                            // Deteksi apakah semua item adalah 1 kata (tanpa spasi)
                                            $isList = true;
                                            foreach ($parts as $p) {
                                                if (str_contains($p, ' ')) {
                                                    $isList = false;
                                                    break;
                                                }
                                            }

                                            if ($isList && count($parts) > 1) {
                                                // Jika benar-benar list ↁEsort
                                                usort($parts, fn($a, $b) => strcasecmp($a, $b));
                                                echo implode(', ', $parts);
                                            } else {
                                                // Jika bukan list (kalimat dan mengandung spasi) ↁEjangan sort
                                                echo $raw;
                                            }
                                        }
                                    @endphp
                                </td>
                                <td class="text-right font-bold">
                                    <span class="whitespace-nowrap">Rp {{ number_format($item->target) }}</span>
                                </td>
                                <td class="text-right">
                                    <span class="whitespace-nowrap font-bold text-ink">Rp
                                        {{ number_format(
                                            collect(['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'])->reduce(function (
                                                $carry,
                                                $m,
                                            ) use ($item) {
                                                return $carry + (isset($item->$m) ? (int) $item->$m : 0);
                                            }, 0),
                                        ) }}</span>
                                </td>
                                @foreach (['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'] as $m)
                                    <td class="text-right">
                                        <span class="whitespace-nowrap">Rp
                                            {{ number_format(isset($real) && isset($real->$m) ? $real->$m : 0) }}</span>
                                    </td>
                                @endforeach
                                <td class="text-right font-bold">
                                    <span class="whitespace-nowrap">Rp
                                        {{ number_format(
                                            collect(['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'])->reduce(function (
                                                $carry,
                                                $m,
                                            ) use ($real) {
                                                return $carry + (isset($real) && isset($real->$m) ? (int) $real->$m : 0);
                                            }, 0),
                                        ) }}</span>
                                </td>
                                <td class="text-right font-bold text-error-600">
                                    @php
                                        $rpdVal = collect([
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
                                        ])->reduce(function ($carry, $m) use ($item) {
                                            return $carry + (isset($item->$m) ? (int) $item->$m : 0);
                                        }, 0);
                                        $realVal = collect([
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
                                        ])->reduce(function ($carry, $m) use ($real) {
                                            return $carry + (isset($real) && isset($real->$m) ? (int) $real->$m : 0);
                                        }, 0);
                                    @endphp
                                    <span class="whitespace-nowrap">Rp {{ number_format($rpdVal - $realVal) }}</span>
                                </td>
                                <td>
                                    <button data-action="edit" data-id="{{ $item->id_rencana }}"
                                        data-kegiatan="{{ e($item->kegiatan) }}" data-output="{{ e($item->output) }}"
                                        data-komponen="{{ e($item->komponen) }}"
                                        data-jenis_belanja="{{ e($item->jenis_belanja) }}"
                                        data-unit_kerja="{{ e($item->unit_kerja) }}"
                                        data-sub_komponen="{{ e(($item->akun->kode ?? '') . ' - ' . ($item->akun->nama ?? '')) }}"
                                        data-akun="{{ e(($item->uraian->kode ?? '') . ' - ' . ($item->uraian->nama ?? '')) }}"
                                        data-uraian="{{ e(($item->uraian->kode ?? '') . ' - ' . ($item->uraian->nama ?? '')) }}"
                                        data-uraians="{{ e($item->uraians ?? '') }}"
                                        data-target="{{ (int) $item->target }}" aria-label="Edit"
                                        class="btn inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-400 text-amber-950 transition-colors hover:bg-amber-500 max-md:h-11 max-md:w-11 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-warning-600"><x-icon
                                            name="pencil" :size="15" />
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                        @if ($rencana->count() === 0)
                            <tr>
                                <td colspan="26" class="text-center text-[14px] text-muted italic">Tidak ada data</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-2.5">
                @if (
                    $rencana instanceof \Illuminate\Pagination\LengthAwarePaginator ||
                        $rencana instanceof \Illuminate\Pagination\Paginator)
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
            <div class="summary-totals">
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
                <!-- Tabel Ringkasan Realisasi -->
                <div class="overflow-x-auto">
                    <table class="grid-table" id="summaryTable">
                        <thead>
                            <tr class="bg-canvas text-muted">
                                <th class="text-center align-middle">No</th>
                                <th class="text-center align-middle ">Kegiatan</th>
                                <th class="text-center align-middle ">Output/KRO/RO</th>
                                <th class="text-center align-middle ">Sub Komponen</th>
                                <th class="text-center align-middle ">Pagu</th>
                                <th class="text-center align-middle ">RPD</th>
                                <th class="text-center align-middle ">Realisasi</th>
                                <th class="text-center align-middle ">Selisih (RPD - Realisasi)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                // Use all rencana data for summary (not just paginated page)
                                $rencanaAll =
                                    isset($rencanaAll) && $rencanaAll->count()
                                        ? $rencanaAll
                                        : (method_exists($rencana, 'getCollection')
                                            ? $rencana->getCollection()
                                            : collect($rencana));
                                $summaryKegiatanFilter = request()->get('summary_kegiatan') ?? '';
                                $outputFilter = request()->get('summary_output') ?? '';
                                $summaryPage = (int) (request()->get('summary_page') ?? 1);
                                $perPage = 8;
                                $summaryData = [];
                                foreach ($rencanaAll as $item) {
                                    if ($summaryKegiatanFilter && $item->kegiatan !== $summaryKegiatanFilter) {
                                        continue;
                                    }
                                    if ($outputFilter && $item->output !== $outputFilter) {
                                        continue;
                                    }
                                    if (
                                        request('summary_akun_id') &&
                                        (string) $item->akun_id !== (string) request('summary_akun_id')
                                    ) {
                                        continue;
                                    }
                                    $key = $item->kegiatan . '-' . $item->output . '-' . $item->akun->kode;
                                    if (!isset($summaryData[$key])) {
                                        $summaryData[$key] = [
                                            'kegiatan' => $item->kegiatan,
                                            'output' => $item->output,
                                            'akun' => $item->akun->kode . ' - ' . $item->akun->nama,
                                            'total_pagu' => 0,
                                            'total_rpd' => 0,
                                            'total_realisasi' => 0,
                                        ];
                                    }
                                    $summaryData[$key]['total_pagu'] += isset($item->target) ? (int) $item->target : 0;
                                    $rpd = 0;
                                    foreach (
                                        [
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
                                        ]
                                        as $m
                                    ) {
                                        $rpd += isset($item->$m) ? (int) $item->$m : 0;
                                    }
                                    $summaryData[$key]['total_rpd'] += $rpd;
                                    $uraiansKey = trim($item->uraians ?? '');
                                    $realKey =
                                        $item->output .
                                        '-' .
                                        $item->akun_id .
                                        '-' .
                                        $item->uraian_id .
                                        '-' .
                                        $uraiansKey;
                                    $emptyKey = $item->output . '-' . $item->akun_id . '-' . $item->uraian_id . '-';
                                    $real = $realisasi[$realKey] ?? ($realisasi[$emptyKey] ?? null);
                                    foreach (
                                        [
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
                                        ]
                                        as $m
                                    ) {
                                        $summaryData[$key]['total_realisasi'] += $real ? (int) $real->$m : 0;
                                    }
                                }
                                // Urutkan berdasarkan kegiatan dan output
                                $sortedSummary = collect($summaryData)
                                    ->sortBy([['kegiatan', 'asc'], ['output', 'asc']])
                                    ->values();
                                // Group by output untuk rowspan
                                $grouped = $sortedSummary->groupBy(function ($row) {
                                    return $row['kegiatan'] . '|' . $row['output'];
                                });
                                $flatRows = [];
                                foreach ($grouped as $groupKey => $rows) {
                                    foreach ($rows as $row) {
                                        $flatRows[] = $row;
                                    }
                                }
                                $totalRows = count($flatRows);
                                $summaryPages = ceil($totalRows / $perPage);
                                // Jika user akses summary_page di luar range, tampilkan data kosong (tidak redirect)
                                if ($summaryPage > $summaryPages || $summaryPages == 0) {
                                    $pagedRows = [];
                                } else {
                                    $pagedRows = array_slice($flatRows, ($summaryPage - 1) * $perPage, $perPage);
                                }
                                // For rowspan calculation
                                $groupCounts = [];
                                foreach ($pagedRows as $row) {
                                    $gk = $row['kegiatan'] . '|' . $row['output'];
                                    if (!isset($groupCounts[$gk])) {
                                        $groupCounts[$gk] = 0;
                                    }
                                    $groupCounts[$gk]++;
                                }
                                $lastGroup = null;
                            @endphp
                            @php
                                // Build global group list based on the filtered/sorted flatRows so
                                // numbering reflects only the groups currently shown in summary filters.
                                $globalGroups = [];
                                foreach ($flatRows as $fr) {
                                    $gk = $fr['kegiatan'] . '|' . $fr['output'];
                                    if (!in_array($gk, $globalGroups)) {
                                        $globalGroups[] = $gk;
                                    }
                                }
                                // Keep order as in sortedSummary (already sorted by kegiatan/output)
                                $groupNo = 0;
                            @endphp
                            @php
                                // Determine starting group number for this paginated slice.
                                // If a summary filter is active, restart numbering from 1 for the filtered results.
                                $hasSummaryFilter =
                                    ($summaryKegiatanFilter && $summaryKegiatanFilter !== '') ||
                                    ($outputFilter && $outputFilter !== '') ||
                                    (request()->has('summary_akun_id') && request('summary_akun_id'));

                                // First group key shown on this page (kegiatan|output)
                                $firstGroupKey = null;
                                if (!empty($pagedRows)) {
                                    $first = $pagedRows[0];
                                    $firstGroupKey = ($first['kegiatan'] ?? '') . '|' . ($first['output'] ?? '');
                                }

                                if ($hasSummaryFilter) {
                                    $startNo = 1;
                                } else {
                                    if ($firstGroupKey !== null && in_array($firstGroupKey, $globalGroups)) {
                                        $startNo = array_search($firstGroupKey, $globalGroups) + 1; // 1-based
                                    } else {
                                        $startNo = 1;
                                    }
                                }

                                $localNo = $startNo;
                            @endphp
                            @foreach ($pagedRows as $row)
                                @php
                                    $currentGroup = $row['kegiatan'] . '|' . $row['output'];
                                    $isNewGroup = $lastGroup !== $currentGroup;
                                @endphp
                                <tr>
                                    @if ($isNewGroup)
                                        <td rowspan="{{ $groupCounts[$row['kegiatan'] . '|' . $row['output']] }}"
                                            class="align-top text-center">{{ $localNo }}</td>
                                    @endif
                                    @if ($isNewGroup)
                                        <td rowspan="{{ $groupCounts[$row['kegiatan'] . '|' . $row['output']] }}"
                                            class="align-top text-center">
                                            {{ $row['kegiatan'] }}
                                        </td>
                                        <td rowspan="{{ $groupCounts[$row['kegiatan'] . '|' . $row['output']] }}"
                                            class="align-top text-center">
                                            {{ $row['output'] }}
                                        </td>
                                        @php
                                            $lastGroup = $row['kegiatan'] . '|' . $row['output'];
                                            $localNo++;
                                        @endphp
                                    @endif
                                    <td>{{ $row['akun'] }}</td>
                                    <td class="text-right">
                                        <span class="whitespace-nowrap">Rp {{ number_format($row['total_pagu']) }}</span>
                                    </td>
                                    <td class="text-right">
                                        <span class="whitespace-nowrap">Rp {{ number_format($row['total_rpd']) }}</span>
                                    </td>
                                    <td class="text-right">
                                        <span class="whitespace-nowrap">Rp
                                            {{ number_format($row['total_realisasi']) }}</span>
                                    </td>
                                    <td class="text-right">
                                        <span class="whitespace-nowrap text-error-600">Rp
                                            {{ number_format($row['total_rpd'] - $row['total_realisasi']) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                            @if (count($pagedRows) === 0)
                                <tr>
                                    <td colspan="8" class="text-center text-[14px] text-muted italic">Tidak ada data
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                <!-- Pagination for summary table -->
                @if (empty(request('summary_kegiatan')) && empty(request('summary_output')))
                    @if (empty($selectedSummaryKegiatan) && empty($selectedSummaryOutput))
                        @php
                            // Compute summary range based on unique groups (kegiatan|output) so numbering
                            // matches the 'No' column which numbers groups, not rows.
                            $groupsOnPageOrdered = [];
                            foreach ($pagedRows as $row) {
                                $gk = ($row['kegiatan'] ?? '') . '|' . ($row['output'] ?? '');
                                if (!in_array($gk, $groupsOnPageOrdered)) {
                                    $groupsOnPageOrdered[] = $gk;
                                }
                            }
                            $groupsCount = count($groupsOnPageOrdered);

                            if ($groupsCount > 0) {
                                $firstKey = $groupsOnPageOrdered[0];
                                $lastKey = $groupsOnPageOrdered[$groupsCount - 1];
                                $firstPos = array_search($firstKey, $globalGroups);
                                $lastPos = array_search($lastKey, $globalGroups);
                                $from = $firstPos === false ? 1 : $firstPos + 1;
                                $to = $lastPos === false ? $from : $lastPos + 1;
                            } else {
                                $from = 0;
                                $to = 0;
                            }

                            // totalRows should represent total groups (kegiatan|output) in current filters
                            $totalRows = count($globalGroups);
                        @endphp

                        <!-- WRAP FLEX RESPONSIVE -->
                        <div class="mt-4 flex w-full flex-col items-center justify-center gap-2 text-center">

                            <!-- SUMMARY -->
                            <div class="text-sm text-muted">
                                Menampilkan <strong class="text-ink">{{ $from }}</strong> - <strong
                                    class="text-ink">{{ $to }}</strong>
                                dari <strong class="text-ink">{{ $totalRows }}</strong> hasil
                            </div>

                            <!-- PAGINATION -->
                            <div class="shrink-0">
                                <x-summary-pagination :page="$summaryPage" :pages="$summaryPages" :extra="$outputFilter ? '&summary_output='.urlencode($outputFilter) : ''"
                                    anchor="#summary" />
                            </div>
                        </div>
                    @endif
                @endif
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        // Filter modal ringkasan: cascade tanpa reload
                        const summaryKegiatanEl = document.getElementById('summaryKegiatanFilter');
                        const summaryOutputEl = document.getElementById('summaryOutputFilter');
                        const summaryAkunEl = document.getElementById('summaryAkunFilter');
                        const summaryFilterModal = document.getElementById('summaryFilterModal');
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
                            window.location.href = url.toString();
                        });
                        document.getElementById('summaryFilterReset').addEventListener('click', function() {
                            const url = new URL(window.location.href);
                            ['summary_kegiatan', 'summary_output', 'summary_akun_id'].forEach(function(k) {
                                url.searchParams.delete(k);
                            });
                            url.searchParams.set('summary_page', 1);
                            window.location.href = url.toString();
                        });
                    });
                </script>
            </div><!-- /summary-totals -->
        </div><!-- /card ringkasan -->

        <!-- ================== Total Realisasi per Output (ringkasan kecil) ================== -->
        @php
            // Use all rencana data for summary (not just paginated page)
            $rencanaAll =
                isset($rencanaAll) && $rencanaAll->count()
                    ? $rencanaAll
                    : (method_exists($rencana, 'getCollection')
                        ? $rencana->getCollection()
                        : collect($rencana));
            $outputRealisasiSummary = [];
            foreach ($rencanaAll as $item) {
                $uraiansKey = trim($item->uraians ?? '');
                $realKey = $item->output . '-' . $item->akun_id . '-' . $item->uraian_id . '-' . $uraiansKey;
                $real = $realisasi[$realKey] ?? null;
                if (!isset($outputRealisasiSummary[$item->output])) {
                    $outputRealisasiSummary[$item->output] = 0;
                }
                foreach (['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'] as $m) {
                    $outputRealisasiSummary[$item->output] += $real ? (int) $real->$m : 0;
                }
            }
        @endphp

        <!-- Card Rekapitulasi Total Realisasi -->
        <div class="card p-5 mt-5">
            <div class="w-full text-center">
                <h3 class="mb-2.5 text-center text-base font-semibold">
                    Rekapitulasi Total Realisasi
                </h3>
                <div class="overflow-x-auto mb-0">
                    <table class="mx-auto text-center mb-0 grid-table">
                        <thead>
                            <tr class="bg-canvas text-muted">
                                <th class="text-center">Kegiatan</th>
                                <th class="text-center">Output</th>
                                <th class="text-center">Pagu</th>
                                <th class="text-center">RPD</th>
                                <th class="text-center">Realisasi</th>
                                <th class="text-center">Selisih (RPD - Realisasi)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $grandTotalRpd = 0;
                                $grandTotalRealisasi = 0;
                                $grandTotalPagu = 0;
                                $rows = [];
                                $grouped = collect($rencanaAll)->groupBy(function ($item) {
                                    return $item->kegiatan . '|||' . $item->output;
                                });
                                foreach ($grouped as $key => $items) {
                                    $first = $items->first();
                                    $kegiatan = $first->kegiatan;
                                    $output = $first->output;
                                    $pagu = 0;
                                    $rpd = 0;
                                    $realisasiSum = 0;
                                    foreach ($items as $item) {
                                        $pagu += isset($item->target) ? (int) $item->target : 0;
                                        foreach (
                                            [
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
                                            ]
                                            as $m
                                        ) {
                                            $rpd += (int) $item->$m;
                                        }
                                        $uraiansKey = trim($item->uraians ?? '');
                                        $realKey =
                                            $item->output .
                                            '-' .
                                            $item->akun_id .
                                            '-' .
                                            $item->uraian_id .
                                            '-' .
                                            $uraiansKey;
                                        $emptyKey = $item->output . '-' . $item->akun_id . '-' . $item->uraian_id . '-';
                                        $real = $realisasi[$realKey] ?? ($realisasi[$emptyKey] ?? null);
                                        foreach (
                                            [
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
                                            ]
                                            as $m
                                        ) {
                                            $realisasiSum += $real ? (int) $real->$m : 0;
                                        }
                                    }
                                    $rows[] = [
                                        'kegiatan' => $kegiatan,
                                        'output' => $output,
                                        'pagu' => $pagu,
                                        'rpd' => $rpd,
                                        'realisasi' => $realisasiSum,
                                        'selisih' => $rpd - $realisasiSum,
                                    ];
                                }
                                $rows = collect($rows)
                                    ->sortBy([['kegiatan', 'asc'], ['output', 'asc']])
                                    ->values();
                            @endphp
                            @foreach ($rows as $row)
                                @php
                                    $grandTotalPagu += $row['pagu'];
                                    $grandTotalRpd += $row['rpd'];
                                    $grandTotalRealisasi += $row['realisasi'];
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $row['kegiatan'] }}</td>
                                    <td class="text-center">{{ $row['output'] }}</td>
                                    <td class="text-right whitespace-nowrap">Rp {{ number_format($row['pagu']) }}</td>
                                    <td class="text-right whitespace-nowrap">Rp {{ number_format($row['rpd']) }}</td>
                                    <td class="text-right whitespace-nowrap">Rp {{ number_format($row['realisasi']) }}
                                    </td>
                                    <td class="text-right text-error-600 whitespace-nowrap">Rp
                                        {{ number_format($row['selisih']) }}</td>
                                </tr>
                            @endforeach
                            <tr class="bg-canvas font-bold text-ink">
                                <td colspan="2" class="text-center">Total</td>
                                <td class="text-right whitespace-nowrap">Rp {{ number_format($grandTotalPagu) }}</td>
                                <td class="text-right whitespace-nowrap">Rp {{ number_format($grandTotalRpd) }}</td>
                                <td class="text-right whitespace-nowrap">Rp {{ number_format($grandTotalRealisasi) }}</td>
                                <td class="text-right text-error-600 whitespace-nowrap">Rp
                                    {{ number_format($grandTotalRpd - $grandTotalRealisasi) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div><!-- /text-center -->
        </div><!-- /card total realisasi -->

        <!-- ================== Rekapitulasi Jenis Belanja per Bulan ================== -->
        @php
            // Ambil data realisasi
            $rencanaAll =
                isset($rencanaAll) && $rencanaAll->count()
                    ? $rencanaAll
                    : (method_exists($rencana, 'getCollection')
                        ? $rencana->getCollection()
                        : collect($rencana));

            $jenisBelanjaSummary = [];

            foreach ($rencanaAll as $item) {
                $uraiansKey = trim($item->uraians ?? '');
                $realKey = $item->output . '-' . $item->akun_id . '-' . $item->uraian_id . '-' . $uraiansKey;
                $emptyKey = $item->output . '-' . $item->akun_id . '-' . $item->uraian_id . '-';
                $real = $realisasi[$realKey] ?? ($realisasi[$emptyKey] ?? null);
                $jenis = $item->jenis_belanja;

                if (!isset($jenisBelanjaSummary[$jenis])) {
                    $jenisBelanjaSummary[$jenis] = array_fill_keys(
                        ['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'],
                        0,
                    );
                }

                foreach (['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'] as $m) {
                    $jenisBelanjaSummary[$jenis][$m] += $real ? (int) $real->$m : 0;
                }
            }
            // Pastikan key 51, 52, 53 selalu ada meskipun data kosong
            foreach (['51', '52', '53'] as $j) {
                if (!isset($jenisBelanjaSummary[$j])) {
                    $jenisBelanjaSummary[$j] = array_fill_keys(
                        ['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep', 'okt', 'nov', 'des'],
                        0,
                    );
                }
            }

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

            // Pastikan jenis belanja 51,52,53 ada
            $orderedJenis = ['51', '52', '53'];
        @endphp


        <!-- Card Ringkasan Realisasi per Jenis Belanja -->
        <div class="card p-5 mt-5">
            <h3 class="mb-2.5 text-center text-base font-semibold">
                Rekapitulasi Jenis Belanja
            </h3>
            <div class="overflow-x-auto relative">
                <table class="w-full text-right text-sm min-w-175 grid-table">
                    <thead>
                        <tr class="bg-canvas text-muted">
                            <!-- Kolom Bulan sticky -->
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
                        @php $grandTotal = 0; @endphp
                        @foreach ($bulanLabels as $m => $label)
                            <tr>
                                <!-- Bulan sticky di setiap baris -->
                                <td
                                    class="text-center sticky left-0 z-10 bg-white shadow-[3px_0_4px_-3px_rgba(0,0,0,0.25)]">
                                    {{ $label }}
                                </td>
                                @php $totalBulanan = 0; @endphp
                                @foreach ($orderedJenis as $jenis)
                                    @php
                                        $val = $jenisBelanjaSummary[$jenis][$m] ?? 0;
                                        $totalBulanan += $val;
                                    @endphp
                                    <td class="text-right ">
                                        Rp {{ number_format($val) }}
                                    </td>
                                @endforeach
                                <td class="text-right ">
                                    Rp {{ number_format($totalBulanan) }}
                                </td>
                                @php $grandTotal += $totalBulanan; @endphp
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-canvas font-bold">
                            <td
                                class="text-center sticky left-0 z-10 bg-canvas font-bold shadow-[3px_0_4px_-3px_rgba(0,0,0,0.25)]">
                                Grand Total
                            </td>
                            @foreach ($orderedJenis as $jenis)
                                @php $totalJenis = array_sum($jenisBelanjaSummary[$jenis]); @endphp
                                <td class="text-right font-bold">
                                    Rp {{ number_format($totalJenis) }}
                                </td>
                            @endforeach
                            <td class="text-right font-bold">
                                Rp {{ number_format($grandTotal) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div><!-- /card jenis belanja -->
        <!-- /section ringkasan -->

        <!-- Modal Tambah/Edit Data Realisasi (readonly master, input bulanan) -->
        <div id="mainFilterModal"
            class="modal animate-fade-in fixed inset-0 z-1000 hidden items-center justify-center bg-slate-900/50 p-4">
            <div
                class="modal-content animate-slide-up flex max-h-[calc(100vh-2rem)] w-full max-w-md flex-col overflow-hidden rounded-xl bg-white shadow-2xl">
                <div class="modal-header flex items-center justify-between border-b border-line px-6 py-4">
                    <h2 class="m-0 text-base font-semibold text-ink">Filter Realisasi</h2>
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
                            @if (($selectedKegiatan ?? request('kegiatan')) && ($selectedOutput ?? request('output')))
                                @foreach ($akuns as $akun)
                                    <option value="{{ $akun->id_akun }}"
                                        @if ((string) request('akun_id') === (string) $akun->id_akun) selected @endif>{{ $akun->kode }} -
                                        {{ $akun->nama }}</option>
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
                                <option value="{{ $keg }}" @if ((string) $selectedSummaryKegiatan === (string) $keg) selected @endif>
                                    {{ $keg }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3 text-left">
                        <label class="mb-1.5 block text-sm font-medium text-ink">Output</label>
                        <select id="summaryOutputFilter" aria-label="Filter Output (Ringkasan)"
                            @if (!$selectedSummaryKegiatan) disabled @endif class="input w-full">
                            <option value="">
                                @if (!$selectedSummaryKegiatan)
                                    Pilih Kegiatan dulu
                                @else
                                    Semua Output
                                @endif
                            </option>
                            @php
                                $kegVal = $selectedSummaryKegiatan;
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
                                <option value="{{ $output }}" @if ((string) $selectedSummaryOutput === (string) $output) selected @endif>
                                    {{ $output }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="text-left">
                        <label class="mb-1.5 block text-sm font-medium text-ink">Sub Komponen</label>
                        <select id="summaryAkunFilter" name="summary_akun_id"
                            aria-label="Filter Sub Komponen (Ringkasan)" @if (!$selectedSummaryOutput) disabled @endif
                            class="input w-full">
                            <option value="">Semua Sub Komponen</option>
                            @if ($selectedSummaryOutput)
                                @php
                                    $summaryAkunIds = $rencanaAll
                                        ->when(
                                            $selectedSummaryKegiatan,
                                            fn($q) => $q->where('kegiatan', (string) $selectedSummaryKegiatan),
                                        )
                                        ->where('output', (string) $selectedSummaryOutput)
                                        ->pluck('akun_id')
                                        ->unique();
                                    $summaryAkunOptions = $summaryAkuns->whereIn('id_akun', $summaryAkunIds);
                                @endphp
                                @foreach ($summaryAkunOptions as $akun)
                                    <option value="{{ $akun->id_akun }}"
                                        @if ((string) request('summary_akun_id') === (string) $akun->id_akun) selected @endif>{{ $akun->kode }} -
                                        {{ $akun->nama }}</option>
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
                    <h2 id="modalTitle" class="m-0 text-base font-semibold text-ink">Edit Realisasi</h2>
                    <button type="button" id="closeModal"
                        class="close cursor-pointer rounded-lg p-1.5 text-muted transition-colors hover:bg-line-soft hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                        aria-label="Tutup">&times;</button>
                </div>
                <form id="dataForm" class="overflow-y-auto px-6 py-5">
                    <input type="hidden" id="modalRencanaId">
                    <div class="form-section mb-4">
                        <h3 class="mb-3 text-left text-sm font-semibold uppercase tracking-wide text-muted">Data Master
                            (readonly)</h3>
                        <div class="grid grid-cols-1 gap-x-8 gap-y-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-ink">Kegiatan</label>
                                <input type="text" id="kegiatan" readonly class="input cursor-default bg-line-soft">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-ink">Output/KRO/RO</label>
                                <input type="text" id="output" readonly class="input cursor-default bg-line-soft">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-ink">Komponen</label>
                                <input type="text" id="komponen" readonly class="input cursor-default bg-line-soft">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-ink">Jenis Belanja</label>
                                <input type="text" id="jenis_belanja" readonly
                                    class="input cursor-default bg-line-soft">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-ink">Bagian Kelompok Substansi</label>
                                <input type="text" id="unit_kerja" readonly class="input cursor-default bg-line-soft">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-ink">Sub Komponen</label>
                                <input type="text" id="sub_komponen" readonly
                                    class="input cursor-default bg-line-soft">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-ink">Akun</label>
                                <input type="text" id="akun" readonly class="input cursor-default bg-line-soft">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-ink">Uraian Kegiatan (Opsional)</label>
                                <input type="text" id="uraians" readonly class="input cursor-default bg-line-soft">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-ink">Pagu</label>
                                <input type="number" id="target" readonly class="input cursor-default bg-line-soft">
                            </div>
                        </div>
                    </div>

                    <div class="form-section mb-4">
                        <h3 class="mb-3 text-left text-sm font-semibold uppercase tracking-wide text-muted">Realisasi per
                            Bulan</h3>
                        <div class="grid-bulan grid grid-cols-2 gap-x-7 gap-y-3 sm:grid-cols-3">
                            @foreach (['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'] as $m)
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-ink">{{ $m }}</label>
                                    <input type="number" id="bulan-{{ $m }}" value="0" required
                                        class="input">
                                </div>
                            @endforeach
                        </div>
                    </div>
                    {{-- Keterangan --}}
                    <div
                        class="mt-4 rounded-lg border-l-4 border-primary-600 bg-canvas px-4 py-3 text-left text-sm text-muted">
                        <strong class="text-slate-800">Keterangan:</strong>
                        <ul class="mt-1.5 ml-5 list-disc">
                            <li>Setiap kolom bulan <strong>wajib diisi</strong> dan tidak boleh kosong.</li>
                            <li>Jika tidak ada realisasi pada bulan tertentu, isi dengan <strong>0 (nol)</strong> sebagai
                                nilai default.</li>
                            <li>Nilai input harus berupa <strong>angka bulat (integer)</strong>.</li>
                        </ul>
                    </div>
                    <div class="modal-footer mt-4 flex justify-end gap-3 border-t border-line pt-4">
                        <button type="submit" class="btn btn-primary btn-md"><x-icon name="save" :size="16" />
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div><!-- /container -->

    <!-- Output mapping (dipakai di JS) -->
    @php
        $outputMap = [];
        foreach ($rencanaAll ?? [] as $r) {
            $out = $r->output;
            if (!$out) {
                continue;
            }
            if (!isset($outputMap[$out])) {
                $outputMap[$out] = ['akuns' => [], 'uraians' => []];
            }
            if (!empty($r->akun_id) && !in_array($r->akun_id, $outputMap[$out]['akuns'])) {
                $outputMap[$out]['akuns'][] = $r->akun_id;
            }
            if (!empty($r->uraian_id) && !in_array($r->uraian_id, $outputMap[$out]['uraians'])) {
                $outputMap[$out]['uraians'][] = $r->uraian_id;
            }
        }
    @endphp
    <script>
        const mainOutputMap = @json($outputMap ?? []);
    </script>

    <!-- External JS (fungsi yang kamu miliki) -->
    <script src="{{ asset('js/realisasi.js') }}"></script>

    <!-- Inline JS: filter output, mapping akun/uraian, modal open/close, summary filter -->
    <script>
        // Filter tabel berdasarkan dropdown output (mengalihkan URL)
        const filterOutputEl = document.getElementById('filterOutput');
        if (filterOutputEl) {
            filterOutputEl.addEventListener('change', function() {
                const val = this.value;
                const url = new URL(window.location.href);
                if (val) url.searchParams.set('output', val);
                else url.searchParams.delete('output');
                window.location.href = url.toString();
            });
        }

        // Event listeners untuk modal + filter akun/uraian
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('dataModal');
            const dataForm = document.getElementById('dataForm');

            function openDataModal() {
                if (!modal) return;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                modal.style.display = 'flex';
            }

            function closeDataModal() {
                if (!modal) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                modal.style.display = 'none';
            }

            const outputSel = document.getElementById('output');
            if (outputSel) outputSel.addEventListener('change', function() {
                if (typeof filterAkunUraianByOutput === 'function') filterAkunUraianByOutput();
                // juga sinkron ke filter tabel
                const val = this.value;
                const filterOut = document.getElementById('filterOutput');
                if (filterOut && val) filterOut.value = val;
            });

            document.getElementById('openModalBtn')?.addEventListener('click', function(e) {
                e.preventDefault();
                dataForm?.reset();
                document.getElementById('modalRencanaId').value = '';
                openDataModal();
                if (typeof filterAkunUraianByOutput === 'function') filterAkunUraianByOutput();
            });

            // Edit realisasi: isi modal dari data-* tombol/baris
            document.querySelectorAll('[data-action="edit"]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const row = btn.closest('tr');
                    document.getElementById('modalRencanaId').value = btn.dataset.id || '';
                    document.getElementById('kegiatan').value = btn.dataset.kegiatan || '';
                    document.getElementById('output').value = btn.dataset.output || '';
                    document.getElementById('komponen').value = btn.dataset.komponen || '';
                    document.getElementById('jenis_belanja').value = btn.dataset.jenis_belanja ||
                        '';
                    document.getElementById('unit_kerja').value = btn.dataset.unit_kerja || '';
                    document.getElementById('sub_komponen').value = btn.dataset.sub_komponen || '';
                    document.getElementById('akun').value = btn.dataset.akun || '';
                    document.getElementById('uraians').value = btn.dataset.uraians || '';
                    document.getElementById('target').value = btn.dataset.target || 0;

                    const months = ['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agt', 'sep',
                        'okt', 'nov', 'des'
                    ];
                    const labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep',
                        'Okt', 'Nov', 'Des'
                    ];
                    months.forEach(function(m, i) {
                        const input = document.getElementById('bulan-' + labels[i]);
                        if (input) input.value = (row && row.dataset[m] !== undefined) ? row
                            .dataset[m] : 0;
                    });

                    openDataModal();
                });
            });

            // Simpan realisasi
            dataForm?.addEventListener('submit', async function(e) {
                e.preventDefault();
                const rencanaId = document.getElementById('modalRencanaId').value;
                if (!rencanaId) {
                    alert('Data rencana tidak ditemukan.');
                    return;
                }
                const payload = new URLSearchParams();
                payload.append('rencana_kegiatan_id', rencanaId);
                payload.append('tahun', '{{ $tahun }}');
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt',
                    'Nov', 'Des'
                ];
                months.forEach(function(m) {
                    const el = document.getElementById('bulan-' + m);
                    payload.append(m.toLowerCase(), el ? (el.value || 0) : 0);
                });

                try {
                    const res = await fetch("{{ url('/realisasi') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .content,
                            'Accept': 'application/json'
                        },
                        body: payload.toString()
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();
                    if (data.success) {
                        closeDataModal();
                        window.location.reload();
                    } else {
                        alert('Gagal menyimpan realisasi.');
                    }
                } catch (err) {
                    console.error(err);
                    alert('Gagal menyimpan realisasi.');
                }
            });

            document.getElementById('closeModal')?.addEventListener('click', closeDataModal);

            // close modal on outside click
            modal?.addEventListener('click', function(e) {
                if (e.target === this) closeDataModal();
            });
        });
    </script>
@endsection
