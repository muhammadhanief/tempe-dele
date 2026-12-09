@extends('layouts.app')

@section('title', 'Daftar Pengajuan Lembur - ' . ($tim->nama_tim ?? ''))

@section('content')

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 my-5">

    {{-- Page Header --}}
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-gray-100">
        <div>
            <h1 class="text-xl sm:text-2xl font-black tracking-tight text-gray-900">
                Persetujuan Pengajuan Lembur
            </h1>
            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                {{ $tim->nama_tim ?? 'Tim Kerja BPS' }} — Kelola dan verifikasi persetujuan lembur anggota tim.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            {{-- Toggle Mode Tampilan (Tabel vs Timeline) --}}
            <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200/80 shadow-2xs shrink-0">
                <button type="button" id="btnViewTable" onclick="switchViewMode('table')"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all bg-white text-slate-800 shadow-2xs cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Tabel</span>
                </button>
                <button type="button" id="btnViewTimeline" onclick="switchViewMode('timeline')"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-500 hover:text-slate-800 transition-all cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Timeline</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Toolbar --}}
    @php
        $currentStatus = $status ?? 'all';
        $statusMap = [
            'all' => [
                'label' => 'Semua Status',
                'dot' => 'bg-slate-400',
            ],
            'pending' => [
                'label' => 'Menunggu',
                'dot' => 'bg-amber-500',
            ],
            'menunggu_kabag' => [
                'label' => 'Menunggu Kabag',
                'dot' => 'bg-blue-600',
            ],
            'approved' => [
                'label' => 'Disetujui',
                'dot' => 'bg-emerald-500',
            ],
            'rejected' => [
                'label' => 'Ditolak',
                'dot' => 'bg-rose-500',
            ],
        ];
        $activeStatusConfig = $statusMap[$currentStatus] ?? $statusMap['all'];
        $hasActiveFilter = ($bulan !== 'all' && !empty($bulan)) || !empty($search) || ($currentStatus !== 'all' && !empty($currentStatus));
    @endphp

    <div class="mb-4 sm:mb-5">
        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2.5 sm:gap-3">

            {{-- Baris 1 Mobile: Grid 2 Kolom (Bulan 50% & Status 50%) | Desktop: Item Langsung --}}
            <div class="grid grid-cols-2 gap-2 sm:contents">
                {{-- Period Picker --}}
                <div class="relative w-full sm:w-auto shrink-0 sm:order-1" id="periodPicker">
                    <button type="button" id="periodBtn"
                        class="inline-flex w-full sm:w-auto items-center justify-between sm:justify-start h-10 gap-1.5 sm:gap-2 px-3 sm:px-4 text-xs sm:text-sm font-medium border border-gray-200 bg-white text-gray-700 rounded-xl hover:border-[#faa938] transition-colors cursor-pointer select-none">

                        <span class="inline-flex items-center gap-1.5 sm:gap-2 min-w-0 truncate pointer-events-none">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" class="w-3.5 h-3.5 fill-current text-[#faa938] shrink-0">
                                <path d="M208 64c17.7 0 32 14.3 32 32v32h160V96c0-17.7 14.3-32 32-32s32 14.3 32 32v32h32c35.3 0 64 28.7 64 64v320c0 35.3-28.7 64-64 64H128c-35.3 0-64-28.7-64-64V192c0-35.3 28.7-64 64-64h32V96c0-17.7 14.3-32 32-32zm336 160H96v288c0 17.7 14.3 32 32 32h384c17.7 0 32-14.3 32-32V224z"/>
                            </svg>

                            <span id="periodLabel" class="leading-none truncate text-xs sm:text-sm font-medium text-gray-800">
                                @if(empty($selectedMonth))
                                    Semua Bulan {{ $selectedYear }}
                                @else
                                    {{ \Carbon\Carbon::create($selectedYear, $selectedMonth, 1)->translatedFormat('M Y') }}
                                @endif
                            </span>
                        </span>

                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512" class="w-2.5 h-2.5 fill-current text-gray-400 shrink-0 pointer-events-none">
                            <path d="M143 352.3L7 216.3c-9.4-9.4-9.4-24.6 0-33.9s24.6-9.4 33.9 0L160 301.5l119.1-119.1c9.4-9.4 24.6-9.4 33.9 0s9.4 24.6 0 33.9l-136 136c-9.4 9.4-24.6 9.4-34 0z"/>
                        </svg>
                    </button>

                    <input type="hidden" id="periodValue" name="period" value="{{ $bulan }}">

                    <div id="periodPanel"
                        class="hidden absolute z-50 mt-1.5 left-0 w-72 max-w-[calc(100vw-2rem)] rounded-2xl border border-gray-200 bg-white shadow-xl p-3.5">

                        <div class="flex items-center justify-between mb-3">
                            <button type="button" id="yearPrev"
                                class="p-2 rounded-lg border border-gray-200 hover:border-[#faa938] hover:text-[#faa938] transition-colors cursor-pointer">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512" class="w-3 h-3 fill-current">
                                    <path d="M41.4 233.4c-12.5 12.5-12.5 32.8 0 45.3l160 160c12.5 12.5 32.8 12.5 45.3 0s12.5-32.8 0-45.3L109.3 256 246.6 118.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0l-160 160z"/>
                                </svg>
                            </button>

                            <span id="yearLabel" class="text-sm font-semibold text-gray-900">{{ $selectedYear }}</span>

                            <button type="button" id="yearNext"
                                class="p-2 rounded-lg border border-gray-200 hover:border-[#faa938] hover:text-[#faa938] transition-colors cursor-pointer">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512" class="w-3 h-3 fill-current">
                                    <path d="M278.6 278.6c12.5-12.5 12.5-32.8 0-45.3l-160-160c-12.5-12.5-32.8-12.5-45.3 0s-12.5 32.8 0 45.3L210.7 256 73.4 393.4c12.5 12.5 12.5 32.8 0 45.3s32.8 12.5 45.3 0l160-160z"/>
                                </svg>
                            </button>
                        </div>

                        <div class="mb-2.5">
                            <button type="button" id="btnAllMonthsOfYear"
                                class="w-full py-1.5 px-3 text-xs font-semibold rounded-lg border transition text-center cursor-pointer {{ empty($selectedMonth) ? 'bg-[#faa938] text-white border-[#faa938]' : 'border-gray-200 text-gray-700 bg-white hover:border-[#faa938] hover:text-[#faa938]' }}">
                                Semua Bulan (<span id="allMonthsYearLabel">{{ $selectedYear }}</span>)
                            </button>
                        </div>

                        <div class="grid grid-cols-3 gap-2" id="monthGrid"></div>

                        <div class="flex items-center justify-between mt-3 pt-2 border-t border-gray-100">
                            <button type="button" id="btnThisMonth"
                                class="text-xs font-semibold text-gray-500 hover:text-[#faa938] transition-colors cursor-pointer">
                                Bulan ini
                            </button>

                            <button type="button" id="btnClosePanel"
                                class="px-3 py-1 text-xs font-medium rounded-full border border-gray-200 text-gray-600 hover:border-[#faa938] hover:text-[#faa938] transition-colors cursor-pointer">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Custom Filter Status Dropdown --}}
                <div class="relative w-full sm:w-48 shrink-0 sm:order-3" id="wrapStatusFilter">
                    <button type="button" id="btnStatusDropdown" onclick="toggleStatusDropdown(event)"
                        class="inline-flex w-full h-10 items-center justify-between gap-1.5 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm font-medium text-gray-700 shadow-2xs hover:border-[#faa938] active:bg-gray-50 transition-all cursor-pointer select-none">
                        <span class="inline-flex items-center gap-1.5 sm:gap-2 min-w-0 truncate pointer-events-none">
                            @if($currentStatus === 'menunggu_kabag')
                                <span class="relative flex h-2 w-2 shrink-0">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-blue-600"></span>
                                </span>
                            @else
                                <span class="h-2 w-2 rounded-full {{ $activeStatusConfig['dot'] }} shrink-0"></span>
                            @endif
                            <span class="truncate font-medium text-gray-800">{{ $activeStatusConfig['label'] }}</span>
                        </span>

                        <svg id="iconChevronStatus" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512" class="h-2.5 w-2.5 fill-current text-gray-400 shrink-0 transition-transform duration-200 pointer-events-none">
                            <path d="M143 352.3L7 216.3c-9.4-9.4-9.4-24.6 0-33.9s24.6-9.4 33.9 0L160 301.5l119.1-119.1c9.4-9.4 24.6-9.4 33.9 0s9.4 24.6 0 33.9l-136 136c-9.4 9.4-24.6 9.4-34 0z"/>
                        </svg>
                    </button>

                    <input type="hidden" id="filterStatus" value="{{ $currentStatus }}">

                    {{-- Menu Dropdown Status Custom --}}
                    <div id="menuStatusDropdown"
                        class="hidden absolute right-0 sm:left-0 sm:right-auto top-full mt-1.5 z-50 w-56 max-w-[calc(100vw-2rem)] bg-white rounded-2xl border border-gray-100 shadow-xl overflow-hidden py-1 divide-y divide-gray-50/80">
                        @foreach($statusMap as $val => $cfg)
                            @php $isSelected = ($currentStatus === $val); @endphp
                            <button type="button" onclick="selectStatusOption('{{ $val }}')"
                                class="w-full flex items-center justify-between px-3.5 py-2.5 text-xs sm:text-sm text-left transition-colors cursor-pointer group {{ $isSelected ? 'bg-amber-50/70 font-semibold text-amber-900' : 'text-gray-700 hover:bg-gray-50' }}">
                                <span class="inline-flex items-center gap-2.5 pointer-events-none">
                                    @if($val === 'menunggu_kabag')
                                        <span class="relative flex h-2 w-2 shrink-0">
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-2 w-2 bg-blue-600"></span>
                                        </span>
                                    @else
                                        <span class="h-2 w-2 rounded-full {{ $cfg['dot'] }} shrink-0"></span>
                                    @endif
                                    <span class="{{ $isSelected ? 'font-semibold text-gray-900' : 'text-gray-700 group-hover:text-gray-900' }}">
                                        {{ $cfg['label'] }}
                                    </span>
                                </span>

                                @if($isSelected)
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-[#faa938] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Filter Pegawai --}}
            <div class="relative w-full sm:flex-1 sm:min-w-[240px] sm:order-2" id="wrapSearchPegawai">
                <div class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text" id="searchPegawai" placeholder="Cari nama pegawai..."
                    onclick="openDropdownPegawai()" onfocus="openDropdownPegawai()" oninput="filterDropdownPegawai()" autocomplete="off"
                    class="h-10 w-full rounded-xl border border-gray-200 bg-white pl-9 pr-12 text-xs sm:text-sm text-gray-700 shadow-2xs focus:border-[#faa938] focus:outline-none focus:ring-2 focus:ring-[#faa938]/20 transition-all placeholder:text-gray-400">

                <div class="absolute inset-y-0 right-2.5 flex items-center gap-1">
                    <button type="button" id="btnClearPegawai" onclick="pilihPegawai(null)" class="hidden p-1 text-gray-400 hover:text-red-500 rounded-full hover:bg-gray-100 transition-colors" title="Hapus filter pegawai">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                    <button type="button" onclick="toggleDropdownPegawai()" class="flex items-center text-gray-400 hover:text-gray-600 focus:outline-none p-0.5" title="Buka daftar pegawai">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" class="h-2.5 w-2.5 fill-current">
                            <path d="M300.3 440.8C312.9 451 331.4 450.3 343.1 438.6L471.1 310.6C480.3 301.4 483 287.7 478 275.7C473 263.7 461.4 256 448.5 256L192.5 256C179.6 256 167.9 263.8 162.9 275.8C157.9 287.8 160.7 301.5 169.9 310.6L297.9 438.6L300.3 440.8z"/>
                        </svg>
                    </button>
                </div>

                <div id="dropdownPegawai"
                    class="absolute z-40 mt-1 hidden max-h-56 w-full overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-xl">
                    <ul id="listPegawai"></ul>
                </div>
            </div>

            {{-- Reset filter --}}
            @if($hasActiveFilter)
                <a href="{{ url()->current() }}"
                    class="h-10 w-full sm:w-auto px-3.5 inline-flex items-center justify-center gap-1.5 text-xs sm:text-sm font-medium border border-rose-200 bg-rose-50/70 text-rose-600 rounded-xl hover:bg-rose-100 hover:border-rose-300 transition-colors sm:order-4 cursor-pointer"
                    title="Reset semua filter">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span>Reset Filter</span>
                </a>
            @endif
        </div>
    </div>

    {{-- Container 1: Tampilan Tabel Standar --}}
    <div id="viewContainerTable">
        {{-- Petunjuk Geser & Scrollbar di Layar HP (Mobile) --}}
    <div class="sm:hidden table-scroll-hint flex flex-col gap-1.5 px-1 mb-2.5 text-[11px] font-medium text-slate-500">
        <div class="flex items-center justify-between">
            <span class="inline-flex items-center gap-1.5">
                <svg class="h-3.5 w-3.5 text-[#faa938] shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                </svg>
                <span>Geser tabel ke kiri / kanan</span>
            </span>
            <span class="table-scroll-pct text-[10px] font-mono text-slate-400 shrink-0">Geser »</span>
        </div>
        <div class="table-scroll-track w-full h-1.5 bg-slate-200/90 rounded-full overflow-hidden cursor-pointer relative">
            <div class="table-scroll-thumb absolute top-0 left-0 h-full bg-[#faa938] rounded-full" style="width: 30%; transform: translateX(0px);"></div>
        </div>
    </div>

    {{-- Tabel: mobile horizontal scroll dengan sticky header/column, desktop pas 100% --}}
    <div class="overflow-x-auto rounded-xl bg-white shadow-2xs border border-gray-200/80">
        <table class="w-full text-left text-xs min-w-[760px] lg:min-w-full table-fixed">
            <colgroup>
                <col class="w-10 lg:w-[3.5%]">
                <col class="w-44 lg:w-[17%]">
                <col class="w-28 lg:w-[10.5%]">
                <col class="w-28 lg:w-[10.5%]">
                <col class="w-32 lg:w-[11.5%]">
                <col class="w-52 lg:w-[20%]">
                <col class="w-24 lg:w-[9%]">
                <col class="w-32 lg:w-[12.5%]">
                <col class="w-14 lg:w-[5.5%]">
            </colgroup>
            <thead>
                <tr class="bg-gray-100/90 text-gray-800 border-b border-gray-200">
                    <th class="px-1 py-2.5 text-center text-xs font-semibold rounded-tl-xl sticky lg:static left-0 bg-gray-100 z-30">No</th>
                    <th class="px-2.5 py-2.5 text-left text-xs font-semibold sticky lg:static left-10 lg:left-auto bg-gray-100 z-30 border-r border-gray-200/90 lg:border-r-0 shadow-[4px_0_6px_-2px_rgba(0,0,0,0.08)] lg:shadow-none">Nama Pegawai</th>
                    <th class="px-1 py-1.5 text-center text-xs font-semibold whitespace-nowrap align-middle">
                        <div class="flex flex-col items-center justify-center gap-1 w-full">
                            <span class="leading-tight">Tanggal</span>
                            <div class="relative inline-block text-left">
                                <select id="headerSortTanggal" onchange="onHeaderSortChange(this.value)"
                                    class="appearance-none bg-white hover:bg-gray-50 rounded-md pl-1.5 pr-3.5 py-0.5 text-[10px] font-medium text-gray-700 cursor-pointer border border-gray-300 shadow-2xs focus:border-[#faa938] focus:outline-none focus:ring-1 focus:ring-[#faa938]/40 transition-all">
                                    <option value="desc" {{ (($sort ?? 'desc') === 'desc') ? 'selected' : '' }}>Terbaru</option>
                                    <option value="asc" {{ (($sort ?? 'desc') === 'asc') ? 'selected' : '' }}>Terlama</option>
                                    <option value="priority" {{ (($sort ?? 'desc') === 'priority') ? 'selected' : '' }}>Prioritas</option>
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-1 flex items-center text-gray-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-2 w-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </th>
                    <th class="px-1 py-2.5 text-center text-xs font-semibold whitespace-nowrap">Jam Diajukan</th>
                    <th class="px-1 py-2.5 text-center text-xs font-semibold whitespace-nowrap">Jam Disetujui</th>
                    <th class="px-2.5 py-2.5 text-left text-xs font-semibold">Uraian Kegiatan</th>
                    <th class="px-1 py-2.5 text-center text-xs font-semibold whitespace-nowrap">Data Presensi</th>
                    <th class="px-1.5 py-2.5 text-center text-xs font-semibold whitespace-nowrap">Status</th>
                    <th class="rounded-tr-xl px-1 py-2.5 text-center text-xs font-semibold whitespace-nowrap">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200" id="tabelPengajuan">
                @forelse($pengajuan as $i => $p)
                    @php
                        $jamPengajuanMulai = $p->jam_mulai ? substr($p->jam_mulai, 0, 5) : '';
                        $jamPengajuanSelesai = $p->jam_selesai ? substr($p->jam_selesai, 0, 5) : '';

                        // Untuk pengajuan baru/pending, jam persetujuan SELALU default ke jam yang diajukan pegawai
                        $jamMulaiDefault = ($p->status === 'pending' || empty($p->jam_mulai_disetujui))
                            ? $jamPengajuanMulai
                            : substr($p->jam_mulai_disetujui, 0, 5);

                        $jamSelesaiDefault = ($p->status === 'pending' || empty($p->jam_selesai_disetujui))
                            ? $jamPengajuanSelesai
                            : substr($p->jam_selesai_disetujui, 0, 5);
                    @endphp

                    <tr class="group bg-white h-16 transition-all duration-150 hover:bg-amber-50/30"
                        data-nama="{{ strtolower($p->nama_pegawai) }}"
                        data-nip="{{ $p->nip_pegawai }}"
                        data-tanggal="{{ $p->date }}">

                        {{-- 1. No (Sticky di mobile, normal di desktop) --}}
                        <td class="px-1 py-2 text-center text-xs text-gray-600 align-middle sticky lg:static left-0 bg-white group-hover:bg-amber-50/60 z-20 transition-colors">
                            {{ $pengajuan->firstItem() + $i }}
                        </td>

                        {{-- 2. Nama Pegawai (Sticky di mobile dengan border pemisah, normal di desktop) --}}
                        <td class="px-2.5 py-2 text-xs text-gray-900 align-middle sticky lg:static left-10 lg:left-auto bg-white group-hover:bg-amber-50/60 z-20 border-r border-gray-200/90 lg:border-r-0 shadow-[4px_0_6px_-2px_rgba(0,0,0,0.08)] lg:shadow-none transition-colors">
                            <div class="font-semibold text-gray-900 truncate" title="{{ $p->nama_pegawai }}">
                                {{ $p->nama_pegawai }}
                            </div>
                            <div class="text-[11px] font-mono text-slate-500 mt-0.5 truncate">
                                {{ $p->nip_pegawai }}
                            </div>
                        </td>

                        {{-- 3. Tanggal Lembur --}}
                        <td class="whitespace-nowrap px-1 py-2 text-center text-xs text-gray-800 align-middle">
                            <span class="font-medium">{{ \Carbon\Carbon::parse($p->date)->translatedFormat('d M Y') }}</span>
                        </td>

                        {{-- 4. Jam Diajukan --}}
                        <td class="whitespace-nowrap px-1 py-2 text-center font-mono text-[11px] text-gray-700 align-middle">
                            {{ $p->jam_mulai ? substr($p->jam_mulai, 0, 5) . ' - ' . substr($p->jam_selesai, 0, 5) : '-' }}
                        </td>

                        {{-- 5. Jam Disetujui --}}
                        <td class="whitespace-nowrap px-1 py-2 text-center text-xs align-middle" id="jam-disetujui-{{ $p->id_transaksi }}">
                            @if($p->has_presensi && $p->jam_mulai_disetujui && $p->jam_selesai_disetujui && $p->status !== 'rejected')
                                <span class="inline-flex items-center justify-center font-mono font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200/70 px-1.5 py-0.5 rounded text-[10.5px] whitespace-nowrap">
                                    {{ substr($p->jam_mulai_disetujui, 0, 5) }} - {{ substr($p->jam_selesai_disetujui, 0, 5) }}
                                </span>
                            @else
                                <span class="text-gray-400 font-mono">-</span>
                            @endif
                        </td>

                        {{-- 6. Uraian Kegiatan (Line-clamp-2 + Modal Detail) --}}
                        <td class="px-2.5 py-2 text-gray-800 align-middle">
                            @php
                                $uraianText = trim($p->uraian ?? '');
                                $isLong = mb_strlen($uraianText) > 28;
                            @endphp
                            @if(empty($uraianText) || $uraianText === '-')
                                <span class="text-gray-400 text-xs">-</span>
                            @else
                                <div id="trigger-uraian-{{ $p->id_transaksi }}" onclick="openModalUraian(this)"
                                    data-pegawai="{{ $p->nama_pegawai }}"
                                    data-nip="{{ $p->nip_pegawai }}"
                                    data-tanggal="{{ \Carbon\Carbon::parse($p->date)->translatedFormat('l, d F Y') }}"
                                    data-jam="{{ ($p->jam_mulai && $p->jam_selesai) ? substr($p->jam_mulai, 0, 5).' - '.substr($p->jam_selesai, 0, 5) : '-' }}"
                                    data-jam-disetujui="{{ ($p->has_presensi && $p->jam_mulai_disetujui && $p->jam_selesai_disetujui && $p->status !== 'rejected') ? substr($p->jam_mulai_disetujui, 0, 5).' - '.substr($p->jam_selesai_disetujui, 0, 5) : '' }}"
                                    data-tim="{{ $p->nama_tim ?? ($tim->nama_tim ?? '-') }}"
                                    data-status="{{ $p->status }}"
                                    data-uraian="{{ $uraianText }}"
                                    data-catatan="{{ $p->note ?? '' }}"
                                    data-catatan-kabag="{{ $p->note_kabag ?? '' }}"
                                    class="group/item cursor-pointer rounded-lg px-1.5 py-1 -mx-1 hover:bg-amber-50/80 transition-all flex items-start justify-between gap-1"
                                    title="Klik untuk melihat rincian lengkap uraian kegiatan">
                                    <div class="line-clamp-2 break-words text-xs leading-snug tracking-tight text-gray-800 group-hover/item:text-amber-800 transition-colors flex-1 min-w-0" id="uraian-display-{{ $p->id_transaksi }}">
                                        {{ $uraianText }}
                                    </div>
                                    @if($isLong)
                                        <span class="text-amber-500 group-hover/item:text-amber-700 shrink-0 mt-0.5 transition-colors" title="Lihat detail lengkap">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                            </svg>
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </td>

                        {{-- 7. Data Presensi --}}
                        <td class="px-1 py-2 text-center align-middle whitespace-nowrap">
                            <button type="button" onclick="openModalPresensi({{ $p->id_transaksi }})"
                                class="inline-flex items-center justify-center gap-1 text-[10.5px] font-medium transition-colors px-1.5 py-0.5 rounded-md
                                {{ $p->has_presensi ? 'text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/70' : 'text-slate-400 hover:text-slate-600' }}">
                                @if($p->has_presensi)
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                    <span>Tersedia</span>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-2.5 w-2.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25"/>
                                    </svg>
                                @else
                                    <span>-</span>
                                @endif
                            </button>
                        </td>

                        {{-- 8. Status --}}
                        <td class="px-1.5 py-2 text-center align-middle whitespace-nowrap" id="status-{{ $p->id_transaksi }}">
                            @if($p->status === 'pending')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap">Menunggu</span>
                            @elseif($p->status === 'menunggu_kabag')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-blue-50 text-blue-700 border border-blue-200 whitespace-nowrap">Menunggu Kabag</span>
                            @elseif($p->status === 'approved')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">Disetujui</span>
                            @elseif($p->status === 'rejected')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap">Ditolak</span>
                            @elseif($p->status === 'cancelled')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-gray-50 text-gray-700 border border-gray-300 whitespace-nowrap">Dibatalkan</span>
                            @endif
                        </td>

                        {{-- 9. Aksi --}}
                        <td class="px-1 py-2 text-center align-middle whitespace-nowrap" id="aksi-{{ $p->id_transaksi }}">
                            @if($p->status === 'pending')
                                <button type="button"
                                    onclick="openModalKeputusan({{ $p->id_transaksi }}, '{{ $jamMulaiDefault }}', '{{ $jamSelesaiDefault }}', {{ json_encode($p->note ?? '') }}, 'pending', {{ json_encode($p->uraian ?? '') }}, {{ $p->has_presensi ? 1 : 0 }}, '{{ $p->jam_selesai_presensi ?? '' }}', '{{ $jamPengajuanMulai }}', '{{ $jamPengajuanSelesai }}', {{ !empty($p->approved_kabag_at) ? 1 : 0 }})"
                                    class="inline-flex items-center justify-center h-7 w-7 rounded-lg text-slate-950 bg-[#faa938] hover:bg-[#fd9a10] border border-[#f59e0b] transition-all shadow-2xs hover:shadow-xs cursor-pointer group mx-auto"
                                    title="Proses Keputusan Pengajuan">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 transition-transform group-hover:scale-110" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </button>
                            @elseif($p->status === 'cancelled')
                                <span class="text-slate-400 text-xs italic">-</span>
                            @else
                                <button type="button"
                                    onclick="openModalKeputusan({{ $p->id_transaksi }}, '{{ $jamMulaiDefault }}', '{{ $jamSelesaiDefault }}', {{ json_encode($p->note ?? '') }}, '{{ $p->status }}', {{ json_encode($p->uraian ?? '') }}, {{ $p->has_presensi ? 1 : 0 }}, '{{ $p->jam_selesai_presensi ?? '' }}', '{{ $jamPengajuanMulai }}', '{{ $jamPengajuanSelesai }}', {{ !empty($p->approved_kabag_at) ? 1 : 0 }})"
                                    class="inline-flex items-center justify-center h-7 w-7 rounded-lg text-slate-600 bg-white hover:bg-slate-50 border border-slate-200/90 transition-all shadow-2xs hover:shadow-xs cursor-pointer group mx-auto"
                                    title="Koreksi Keputusan Pengajuan">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-500 group-hover:text-slate-800 transition-transform group-hover:scale-110" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125"/>
                                    </svg>
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-3 py-10 text-center text-sm text-slate-500 font-medium">
                            Belum ada pengajuan lembur yang sesuai dengan kriteria yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    </div>

    {{-- Container 2: Tampilan Visual Timeline Card --}}
    <div id="viewContainerTimeline" class="hidden">
        @if($pengajuan->isEmpty())
            <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white p-12 sm:p-16 text-center shadow-xs">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-[#faa938] mb-3 border border-amber-100/80 shadow-xs">
                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="text-sm font-bold text-gray-900 mb-1">Belum Ada Pengajuan Lembur</h3>
                <p class="text-xs text-gray-500 mb-4 text-center leading-relaxed">Belum ada pengajuan lembur anggota tim yang sesuai dengan kriteria yang dipilih.</p>
            </div>
        @else
            <div class="max-w-4xl mx-auto py-2">
                <div class="relative" id="timelineList">
                    @foreach($pengajuan as $p)
                        @php
                            $carbonDate = \Carbon\Carbon::parse($p->date);
                            $jamMulai = $p->jam_mulai ? substr($p->jam_mulai, 0, 5) : '-';
                            $jamSelesai = $p->jam_selesai ? substr($p->jam_selesai, 0, 5) : '-';
                            $jamMulaiAcc = $p->jam_mulai_disetujui ? substr($p->jam_mulai_disetujui, 0, 5) : null;
                            $jamSelesaiAcc = $p->jam_selesai_disetujui ? substr($p->jam_selesai_disetujui, 0, 5) : null;
                            $isAdjusted = $p->status === 'approved' && $jamMulaiAcc && $jamSelesaiAcc && ($jamMulaiAcc !== $jamMulai || $jamSelesaiAcc !== $jamSelesai);
                            $jamMulaiDefault = $p->jam_mulai_disetujui ? substr($p->jam_mulai_disetujui, 0, 5) : $jamMulai;
                            $jamSelesaiDefault = $p->jam_selesai_disetujui ? substr($p->jam_selesai_disetujui, 0, 5) : $jamSelesai;
                            $jamPengajuanMulai = $jamMulai;
                            $jamPengajuanSelesai = $jamSelesai;
                        @endphp

                        <div class="flex items-start gap-3 sm:gap-5 group timeline-item pb-5 sm:pb-6 last:pb-2" data-tanggal="{{ $p->date }}" data-nip="{{ $p->nip_pegawai }}">
                            {{-- 1. Date Box Kompak & Elegan --}}
                            <div class="w-16 sm:w-20 shrink-0 flex flex-col items-center justify-center rounded-2xl bg-white border border-slate-300 py-2.5 px-1.5 shadow-2xs group-hover:border-slate-400 transition-all duration-200">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 font-mono">
                                    {{ $carbonDate->translatedFormat('D') }}
                                </span>
                                <span class="text-xl sm:text-2xl font-black font-mono text-slate-800 leading-none my-1 tracking-tight">
                                    {{ $carbonDate->format('d') }}
                                </span>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 font-mono">
                                    {{ $carbonDate->translatedFormat('M Y') }}
                                </span>
                            </div>

                            {{-- 2. Kolom Bulatan Status + Garis Aksis Vertikal Menyambung --}}
                            <div class="relative flex flex-col items-center shrink-0 w-6 self-stretch pt-3.5">
                                <div class="timeline-stem absolute left-1/2 -translate-x-1/2 bg-slate-300 z-0"
                                     style="width: 2px; display: none;"></div>

                                <div class="relative z-10 flex items-center justify-center" id="dot-timeline-{{ $p->id_transaksi }}">
                                    @if($p->status === 'approved')
                                        <span class="block h-3.5 w-3.5 rounded-full bg-emerald-500 ring-4 ring-white shadow-2xs"></span>
                                    @elseif($p->status === 'menunggu_kabag')
                                        <span class="block h-3.5 w-3.5 rounded-full bg-blue-600 ring-4 ring-white shadow-2xs animate-pulse"></span>
                                    @elseif($p->status === 'pending')
                                        <span class="block h-3.5 w-3.5 rounded-full bg-amber-500 ring-4 ring-white shadow-2xs animate-pulse"></span>
                                    @elseif($p->status === 'rejected')
                                        <span class="block h-3.5 w-3.5 rounded-full bg-rose-500 ring-4 ring-white shadow-2xs"></span>
                                    @else
                                        <span class="block h-3.5 w-3.5 rounded-full bg-slate-400 ring-4 ring-white shadow-2xs"></span>
                                    @endif
                                </div>
                            </div>

                            {{-- 3. Kartu Timeline Clean, Proporsional & Elegan --}}
                            <div class="flex-1 min-w-0">
                                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 sm:p-5 shadow-2xs hover:shadow-md transition-all duration-200 space-y-3.5">
                                    {{-- Header: Profil Pegawai (Kiri) + Status Pill (Kanan) --}}
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-2 border-b border-gray-100">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/10 text-xs font-bold text-amber-700 border border-amber-200/60 shadow-2xs">
                                                {{ strtoupper(substr($p->nama_pegawai, 0, 2)) }}
                                            </div>
                                            <div class="min-w-0">
                                                <h4 class="text-xs sm:text-sm font-bold text-slate-900 truncate">{{ $p->nama_pegawai }}</h4>
                                                <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                                    <span class="text-[11px] font-mono text-slate-500">NIP. {{ $p->nip_pegawai ?? $p->submitted_by_NIP }}</span>
                                                    @if(!empty($p->nip_lama))
                                                        <span class="text-[11px] font-mono text-slate-400">({{ $p->nip_lama }})</span>
                                                    @endif
                                                    @if(!empty($p->nama_tim))
                                                        <span class="text-slate-300">·</span>
                                                        <span class="text-[11px] font-medium text-slate-600 bg-slate-100 px-2 py-0.5 rounded-md">
                                                            {{ $p->nama_tim }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <div id="status-timeline-{{ $p->id_transaksi }}" class="shrink-0">
                                            @if($p->status === 'pending')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                                    Menunggu
                                                </span>
                                            @elseif($p->status === 'menunggu_kabag')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                                                    Menunggu Kabag
                                                </span>
                                            @elseif($p->status === 'approved')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                    Disetujui
                                                </span>
                                            @elseif($p->status === 'rejected')
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                                    Ditolak
                                                </span>
                                            @elseif($p->status === 'cancelled')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                                                    Dibatalkan
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Baris Jam Pengajuan & Jam Disetujui --}}
                                    <div class="flex flex-wrap items-center gap-2 sm:gap-4 py-2 px-3 rounded-xl bg-slate-50/80 border border-slate-100 text-xs">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-slate-400 text-[11px] font-medium">Jam Diajukan:</span>
                                            <span class="font-mono font-bold text-slate-700 bg-white px-2 py-0.5 rounded border border-slate-200/60 shadow-2xs">
                                                {{ $jamMulai }} - {{ $jamSelesai }}
                                            </span>
                                        </div>
                                        <span class="text-slate-300 hidden sm:inline">|</span>
                                        <div class="flex items-center gap-1.5" id="jam-disetujui-box-timeline-{{ $p->id_transaksi }}">
                                            <span class="text-slate-400 text-[11px] font-medium">Jam Disetujui:</span>
                                            @if($p->has_presensi && $p->status !== 'rejected' && $jamMulaiAcc && $jamSelesaiAcc)
                                                <span class="font-mono font-bold text-emerald-800 bg-emerald-100/70 border border-emerald-200/80 px-2 py-0.5 rounded shadow-2xs" id="jam-disetujui-timeline-{{ $p->id_transaksi }}">
                                                    {{ $jamMulaiAcc }} - {{ $jamSelesaiAcc }}
                                                </span>
                                            @else
                                                <span class="font-mono font-bold text-slate-500 bg-white px-2 py-0.5 rounded border border-slate-200/60 shadow-2xs" id="jam-disetujui-timeline-{{ $p->id_transaksi }}">
                                                    -
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Uraian Tugas Kegiatan Lembur --}}
                                    <div class="bg-slate-50/50 rounded-xl p-3 border border-slate-100/80">
                                        <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 block mb-1">Uraian Kegiatan Lembur:</span>
                                        <p class="text-xs sm:text-sm font-medium text-slate-800 leading-relaxed break-words" id="uraian-timeline-{{ $p->id_transaksi }}">
                                            {{ $p->uraian ?? 'Pengajuan Tugas Lembur' }}
                                        </p>
                                    </div>

                                    {{-- Catatan Persetujuan (Clean Quote Bar) --}}
                                    <div id="catatan-timeline-{{ $p->id_transaksi }}">
                                        @if(!empty($p->note) || !empty($p->note_kabag))
                                            <div class="space-y-1.5 pt-1">
                                                @php
                                                    $rawNote = $p->note ?? '';
                                                    $isAdminCancelled = ($p->status === 'cancelled') || str_contains($rawNote, '[Dibatalkan Admin]');
                                                    $cleanNote = str_contains($rawNote, '[Dibatalkan Admin]') ? trim(str_replace('[Dibatalkan Admin]', '', $rawNote)) : $rawNote;
                                                    $isSystemNote = !$isAdminCancelled && !empty($rawNote) && (
                                                        str_contains(strtolower($rawNote), 'durasi lembur') ||
                                                        str_contains(strtolower($rawNote), 'proses bisnis') ||
                                                        str_contains(strtolower($rawNote), 'kebijakan') ||
                                                        str_contains(strtolower($rawNote), 'sistem')
                                                    );
                                                @endphp
                                                @if(!empty($rawNote))
                                                    @if($isAdminCancelled)
                                                        <div class="border-l-2 border-rose-400 pl-3 py-0.5 text-xs text-slate-600 bg-rose-50/40 rounded-r-lg">
                                                            <span class="font-semibold text-rose-800">Catatan Admin:</span>
                                                            <span class="italic text-slate-700 ml-1">"{{ $cleanNote }}"</span>
                                                        </div>
                                                    @elseif($isSystemNote)
                                                        <div class="border-l-2 border-slate-400 pl-3 py-0.5 text-xs text-slate-600 bg-slate-50 rounded-r-lg">
                                                            <span class="font-semibold text-slate-700">Catatan Sistem:</span>
                                                            <span class="italic text-slate-700 ml-1">"{{ $cleanNote }}"</span>
                                                        </div>
                                                    @else
                                                        <div class="border-l-2 border-amber-400 pl-3 py-0.5 text-xs text-slate-600 bg-amber-50/40 rounded-r-lg">
                                                            <span class="font-semibold text-amber-800">Catatan Ketua:</span>
                                                            <span class="italic text-slate-700 ml-1">"{{ $cleanNote }}"</span>
                                                        </div>
                                                    @endif
                                                @endif
                                                @if(!empty($p->note_kabag))
                                                    <div class="border-l-2 border-blue-400 pl-3 py-0.5 text-xs text-slate-600 bg-blue-50/40 rounded-r-lg">
                                                        <span class="font-semibold text-blue-800">Catatan Kabag:</span>
                                                        <span class="italic text-slate-800 ml-1">"{{ $p->note_kabag }}"</span>
                                                    </div>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Footer Card: Presensi (Kiri) & Tombol Aksi (Kanan) --}}
                                    <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-xs">
                                        {{-- Informasi Presensi --}}
                                        <div>
                                            @if($p->has_presensi)
                                                <button type="button"
                                                    onclick="openModalPresensi({{ $p->id_transaksi }}, '{{ $p->nama_pegawai }}', '{{ $p->nip_pegawai }}')"
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-medium bg-emerald-50 text-emerald-700 hover:bg-emerald-100 transition-colors border border-emerald-200/60 shadow-2xs cursor-pointer">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                    <span>Lihat Presensi ↗</span>
                                                </button>
                                            @else
                                                <span class="inline-flex items-center gap-1 text-[11px] text-slate-400">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-slate-300"></span>
                                                    <span>Presensi belum ada</span>
                                                </span>
                                            @endif
                                        </div>

                                        {{-- Tombol Aksi (Proses / Koreksi) --}}
                                        <div id="aksi-timeline-{{ $p->id_transaksi }}">
                                            @if($p->status === 'pending')
                                                <button type="button"
                                                    onclick="openModalKeputusan({{ $p->id_transaksi }}, '{{ $jamMulaiDefault }}', '{{ $jamSelesaiDefault }}', {{ json_encode($p->note ?? '') }}, '{{ $p->status }}', {{ json_encode($p->uraian ?? '') }}, {{ $p->has_presensi ? 1 : 0 }}, '{{ $p->jam_selesai_presensi ?? '' }}', '{{ $jamPengajuanMulai }}', '{{ $jamPengajuanSelesai }}', {{ !empty($p->approved_kabag_at) ? 1 : 0 }})"
                                                    class="inline-flex items-center justify-center h-8 w-8 rounded-xl text-slate-950 bg-[#faa938] hover:bg-[#fd9a10] border border-[#f59e0b] shadow-2xs hover:shadow transition-all cursor-pointer group"
                                                    title="Proses Keputusan Pengajuan">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 transition-transform group-hover:scale-110" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                </button>
                                            @elseif($p->status === 'cancelled')
                                                <span class="text-slate-500 text-xs italic">Dibatalkan</span>
                                            @else
                                                <button type="button"
                                                    onclick="openModalKeputusan({{ $p->id_transaksi }}, '{{ $jamMulaiDefault }}', '{{ $jamSelesaiDefault }}', {{ json_encode($p->note ?? '') }}, '{{ $p->status }}', {{ json_encode($p->uraian ?? '') }}, {{ $p->has_presensi ? 1 : 0 }}, '{{ $p->jam_selesai_presensi ?? '' }}', '{{ $jamPengajuanMulai }}', '{{ $jamPengajuanSelesai }}', {{ !empty($p->approved_kabag_at) ? 1 : 0 }})"
                                                    class="inline-flex items-center justify-center h-8 w-8 rounded-xl text-slate-600 bg-white hover:bg-slate-50 border border-slate-200/90 shadow-2xs hover:shadow-xs transition-all cursor-pointer group"
                                                    title="Koreksi Keputusan Pengajuan">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-500 group-hover:text-slate-800 transition-transform group-hover:scale-110" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125"/>
                                                    </svg>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Pagination --}}
    @if($pengajuan->hasPages())
        <div class="mt-6 flex justify-center">
            <nav class="inline-flex items-center gap-2 rounded bg-white p-1">

                @if($pengajuan->onFirstPage())
                    <span class="cursor-not-allowed rounded border p-1 text-gray-300">
                        <svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 16 16">
                            <path fill-rule="evenodd" d="M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0z"/>
                        </svg>
                    </span>
                @else
                    <a class="rounded border bg-white p-1 text-black hover:border-[#faa938] hover:bg-[#faa938] hover:text-white"
                        href="{{ $pengajuan->previousPageUrl() }}">
                        <svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 16 16">
                            <path fill-rule="evenodd" d="M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0z"/>
                        </svg>
                    </a>
                @endif

                <p class="whitespace-nowrap text-sm text-gray-500">
                    Page {{ $pengajuan->currentPage() }} of {{ $pengajuan->lastPage() }}
                </p>

                @if($pengajuan->hasMorePages())
                    <a class="rounded border bg-white p-1 text-black hover:border-[#faa938] hover:bg-[#faa938] hover:text-white"
                        href="{{ $pengajuan->nextPageUrl() }}">
                        <svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 16 16">
                            <path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z"/>
                        </svg>
                    </a>
                @else
                    <span class="cursor-not-allowed rounded border p-1 text-gray-300">
                        <svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 16 16">
                            <path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z"/>
                        </svg>
                    </span>
                @endif

            </nav>
        </div>
    @endif
</div>

{{-- Modal Presensi --}}
<div id="modalPresensi" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/40" onclick="closeModalPresensi()"></div>

    <div class="relative flex min-h-full items-center justify-center px-4 py-6">
        <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white shadow-xl">

            <div class="flex items-center justify-between border-b px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">Informasi Presensi</h2>
                    <p class="mt-0.5 text-xs text-gray-400" id="presensiSubtitle">-</p>
                </div>

                <button type="button" onclick="closeModalPresensi()"
                    class="text-xl leading-none text-gray-400 hover:text-gray-600">
                    &times;
                </button>
            </div>

            <div class="space-y-4 px-5 py-5 sm:px-6" id="presensiBody">
                <p class="py-4 text-center text-sm text-gray-400">Memuat data...</p>
            </div>

        </div>
    </div>
</div>

{{-- Modal Keputusan --}}
<div id="modalKeputusan" class="fixed inset-0 z-50 hidden overflow-y-auto">
    <div class="fixed inset-0 bg-black/40 backdrop-blur-xs" onclick="closeModalKeputusan()"></div>

    <div class="relative flex min-h-screen items-center justify-center p-3 sm:p-4 my-auto">
        <div class="w-full max-w-lg flex flex-col rounded-2xl bg-white shadow-2xl overflow-hidden my-auto border border-gray-100">

            {{-- Modal Header --}}
            <div class="shrink-0 flex items-center justify-between border-b px-4 sm:px-6 py-3 bg-white">
                <div>
                    <h2 class="text-base font-bold text-gray-900" id="modalTitle">Keputusan Lembur</h2>
                    <p class="text-xs text-gray-500" id="modalSubtitle">Pilih keputusan persetujuan atau penolakan lembur pegawai.</p>
                </div>

                <button type="button" onclick="closeModalKeputusan()"
                    class="text-xl leading-none text-gray-400 hover:text-gray-700 p-1">
                    &times;
                </button>
            </div>

            {{-- Modal Body (Compact & Langsung Terlihat Semua Tanpa Scroll) --}}
            <div class="p-4 sm:p-5 space-y-3">
                {{-- Info Pengaju (Foto + Nama + Tanggal/Tim) --}}
                <div id="kPengajuCard" class="flex items-center gap-3 rounded-xl bg-slate-50 border border-slate-200 px-3 py-2">
                    <div class="relative h-9 w-9 shrink-0">
                        <img id="kPengajuFoto" src="" alt="" referrerpolicy="no-referrer"
                            style="object-fit: cover; object-position: center top;"
                            onerror="this.classList.add('hidden'); document.getElementById('kPengajuInisial')?.classList.remove('hidden');"
                            class="hidden h-9 w-9 rounded-full object-cover object-top border border-slate-200 bg-white">
                        <div id="kPengajuInisial"
                            class="flex h-9 w-9 items-center justify-center rounded-full bg-amber-50 border border-amber-200 text-xs font-bold text-amber-700">
                            -
                        </div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div id="kPengajuNama" class="text-xs sm:text-sm font-semibold text-slate-900 truncate">-</div>
                        <div id="kPengajuMeta" class="text-[11px] text-slate-500 truncate">-</div>
                    </div>
                </div>

                {{-- Status Terkunci Banner (Jika status bukan pending) --}}
                <div id="wrapperStatusLocked" class="hidden">
                    <div id="statusLockedBanner" class="flex items-center gap-2 rounded-xl p-2.5 border text-xs font-medium">
                        <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                        </svg>
                        <span id="statusLockedText">Status terkunci.</span>
                    </div>
                </div>

                {{-- Warning durasi --}}
                <div id="warningDurasi" class="hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs text-amber-700">
                    ⚠️ <span id="warningText"></span>
                </div>

                {{-- 1. Jam Disetujui (2 Kolom Rapi) --}}
                <div id="wrapperJamDisetujui" class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700">Jam Mulai Disetujui</label>
                        <input id="kJamMulai" type="time"
                            class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs sm:text-sm outline-none focus:border-[#faa938] focus:ring-1 focus:ring-[#faa938]/30">
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700">Jam Selesai Disetujui</label>
                        <input id="kJamSelesai" type="time"
                            class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs sm:text-sm outline-none focus:border-[#faa938] focus:ring-1 focus:ring-[#faa938]/30">
                        <p id="kJamSelesaiPresensiHint" class="mt-1 hidden flex items-center gap-1 text-[11px] text-blue-700 font-medium">
                            <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="truncate">Maks: <strong id="kJamSelesaiPresensiVal">-</strong> (presensi)</span>
                        </p>
                    </div>
                </div>

                {{-- 2. Uraian Kegiatan (Compact Rows=2 dengan Counter) --}}
                <div>
                    <div class="mb-1 flex items-center justify-between">
                        <label class="block text-xs font-semibold text-gray-700">Uraian Kegiatan</label>
                        <div class="flex items-center gap-1.5">
                            <span id="kUraianCount" class="text-[10px] text-gray-400">0 / 2000</span>
                            <span id="kUraianBadge" class="rounded-full px-1.5 py-0.2 text-[10px] font-medium"></span>
                        </div>
                    </div>
                    <textarea id="kUraian" rows="2" maxlength="2000"
                        class="w-full resize-y rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs sm:text-sm outline-none transition-all focus:border-[#faa938] focus:ring-1 focus:ring-[#faa938]/30"
                        placeholder="Uraian kegiatan lembur..."></textarea>
                    <p id="kUraianLockedHint" class="mt-1 hidden flex items-center gap-1 text-[11px] text-amber-700">
                        <svg class="h-3 w-3 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                        </svg>
                        <span>Uraian terkunci karena belum ada presensi.</span>
                    </p>
                </div>

                {{-- 3. Catatan (Compact Rows=2) --}}
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700">
                        Catatan <span class="text-gray-400 font-normal" id="kCatatanHint">(Opsional)</span>
                    </label>
                    <textarea id="kCatatan" rows="2"
                        class="w-full rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs sm:text-sm outline-none focus:border-[#faa938] focus:ring-1 focus:ring-[#faa938]/30"
                        placeholder="Tambahkan catatan jika diperlukan..."></textarea>
                </div>

                {{-- 4. Pilihan Keputusan: DI BAWAH (ALUR NATURAL SETELAH REVIEW DATA) --}}
                <div id="wrapperPilihanKeputusan" class="space-y-1 pt-1 border-t border-gray-100">
                    <label class="block text-xs font-semibold text-gray-700">Keputusan Akhir:</label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" onclick="setKeputusan('approved')" id="kBtnSetujui"
                            class="flex items-center justify-center gap-1.5 rounded-xl border-2 border-emerald-500 bg-emerald-50 px-3 py-2 text-xs sm:text-sm font-bold text-emerald-800 transition-all hover:bg-emerald-100">
                            <svg class="h-4 w-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Setujui</span>
                        </button>

                        <button type="button" onclick="setKeputusan('rejected')" id="kBtnTolak"
                            class="flex items-center justify-center gap-1.5 rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs sm:text-sm font-semibold text-gray-600 transition-all hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700">
                            <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            <span>Tolak</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="shrink-0 flex items-center justify-end gap-2 border-t px-4 py-2.5 sm:px-6 sm:py-3 bg-gray-50">
                <button type="button" onclick="closeModalKeputusan()"
                    class="rounded-lg border border-gray-300 px-3.5 py-1.5 sm:px-4 sm:py-2 text-xs sm:text-sm font-medium text-gray-700 hover:bg-gray-100 bg-white">
                    Batal
                </button>

                <button type="button" onclick="simpanKeputusan()" id="btnSimpan"
                    class="rounded-lg bg-[#faa938] px-4 py-1.5 sm:px-5 sm:py-2 text-xs sm:text-sm font-bold text-slate-950 transition-all hover:bg-[#fd9a10] shadow-sm">
                    Simpan Keputusan
                </button>
            </div>

        </div>
    </div>
</div>

{{-- Modal Detail Uraian Kegiatan --}}
<div id="modalDetailUraian" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" onclick="closeModalUraian()"></div>

    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-center justify-center p-4 sm:p-6 text-center">
            <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 w-full max-w-lg border border-slate-100">

                {{-- Header Modal --}}
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6 bg-slate-50/70">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200/60">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-semibold text-slate-900">Detail Uraian Kegiatan</h3>
                            <p class="text-[11px] text-slate-500">Rincian pekerjaan & status pengajuan lembur</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeModalUraian()"
                        class="rounded-lg p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer" title="Tutup">
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Body Modal --}}
                <div class="px-5 py-5 sm:px-6 space-y-4">
                    {{-- Metadata Strip --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 bg-slate-50/80 border border-slate-200/70 rounded-xl p-3 text-xs">
                        <div class="sm:col-span-2">
                            <span class="block text-[10.5px] font-semibold text-slate-400 uppercase tracking-wider">Pegawai</span>
                            <div class="flex items-center gap-2 mt-0.5">
                                <span id="detailPegawai" class="font-bold text-slate-900">-</span>
                                <span class="text-slate-300">•</span>
                                <span id="detailNip" class="text-slate-500 font-mono text-[11px]">-</span>
                            </div>
                        </div>
                        <div>
                            <span class="block text-[10.5px] font-semibold text-slate-400 uppercase tracking-wider">Tanggal Lembur</span>
                            <span id="detailTanggal" class="font-medium text-slate-800 mt-0.5 block">-</span>
                        </div>
                        <div>
                            <span class="block text-[10.5px] font-semibold text-slate-400 uppercase tracking-wider">Jam Lembur</span>
                            <span id="detailJam" class="font-mono font-medium text-slate-800 mt-0.5 block">-</span>
                        </div>
                        <div class="sm:col-span-2 pt-1 border-t border-slate-200/50 flex items-center justify-between">
                            <div>
                                <span class="block text-[10.5px] font-semibold text-slate-400 uppercase tracking-wider">Tim Kerja</span>
                                <span id="detailTim" class="font-medium text-slate-800 mt-0.5 block">-</span>
                            </div>
                            <div class="text-right">
                                <span class="block text-[10.5px] font-semibold text-slate-400 uppercase tracking-wider">Status Pengajuan</span>
                                <span id="detailStatusBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-700 mt-0.5">-</span>
                            </div>
                        </div>
                    </div>

                    {{-- Isi Uraian Lengkap --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 text-amber-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12" />
                            </svg>
                            <span>Uraian Pekerjaan Lengkap</span>
                        </label>
                        <div class="max-h-56 overflow-y-auto rounded-xl border border-slate-200 bg-white p-3.5 shadow-2xs">
                            <p id="detailUraian" class="whitespace-pre-line text-xs sm:text-sm text-slate-800 leading-relaxed font-normal break-words selection:bg-amber-100">
                                -
                            </p>
                        </div>
                    </div>

                    {{-- Catatan (Ketua & Kabag) --}}
                    <div id="detailCatatanWrapper" class="hidden space-y-2 pt-1 border-t border-slate-100">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v4.77z" />
                            </svg>
                            <span>Catatan / Keterangan</span>
                        </label>
                        <div id="detailCatatanKetuaBox" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs">
                            <span class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Catatan Ketua Tim:</span>
                            <p id="detailCatatanKetua" class="text-slate-800 italic whitespace-pre-line leading-relaxed">-</p>
                        </div>
                        <div id="detailCatatanKabagBox" class="hidden rounded-xl border border-blue-200 bg-blue-50/60 p-3 text-xs">
                            <span class="block text-[10px] font-bold uppercase text-blue-700 mb-1">Catatan Kepala Bagian Umum:</span>
                            <p id="detailCatatanKabag" class="text-blue-950 italic whitespace-pre-line leading-relaxed">-</p>
                        </div>
                    </div>
                </div>

                {{-- Footer Modal --}}
                <div class="border-t border-slate-100 bg-slate-50/50 px-5 py-3.5 sm:px-6 flex justify-end">
                    <button type="button" onclick="closeModalUraian()"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 hover:border-slate-300 transition-all cursor-pointer">
                        <span>Tutup</span>
                    </button>
                </div>

            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function makeBtn(text, className, onClick) {
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = text;
    button.className = className;
    button.addEventListener('click', function (event) {
        event.stopPropagation();
        onClick();
    });
    return button;
}

function pad2(value) {
    return String(value).padStart(2, '0');
}

// =====================
// STATE FILTER
// =====================
const urlParams = new URLSearchParams(window.location.search);
const activeNip = urlParams.get('nip') || '';
const activeStatus = urlParams.get('status') || '';
const activeSort = urlParams.get('sort') || '';
const activeBulan = urlParams.get('bulan') || '';
let cachedAnggota = [];

// =====================
// FETCH ANGGOTA TIM
// =====================
fetch('/ketua-tim/pengajuan/anggota')
    .then(response => response.json())
    .then(data => {
        const uniqueMap = new Map();
        (Array.isArray(data) ? data : []).forEach(emp => {
            if (emp && emp.nip && !uniqueMap.has(emp.nip)) {
                uniqueMap.set(emp.nip, emp);
            }
        });
        cachedAnggota = Array.from(uniqueMap.values());
        if (activeNip) {
            const emp = cachedAnggota.find(e => e.nip === activeNip);
            if (emp) {
                document.getElementById('searchPegawai').value = `${emp.nama} (${emp.nip})`;
                document.getElementById('btnClearPegawai')?.classList.remove('hidden');
            }
        }
        updateResetBtn();
        renderDropdownPegawai('');
    })
    .catch(() => {
        cachedAnggota = [];
    });

function renderDropdownPegawai(filter = '') {
    const list = document.getElementById('listPegawai');
    if (!list) return;

    list.innerHTML = '';

    const liSemua = document.createElement('li');
    liSemua.className = 'cursor-pointer px-4 py-2.5 text-sm text-gray-500 hover:bg-gray-50 flex items-center justify-between ' + (!activeNip ? 'bg-amber-50/70 font-semibold text-amber-700' : '');
    liSemua.innerHTML = '<span>Semua anggota</span>' + (!activeNip ? '<svg class="w-4 h-4 text-[#faa938]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>' : '');
    liSemua.onclick = () => pilihPegawai(null);
    list.appendChild(liSemua);

    const keyword = (filter || '').toLowerCase().trim();

    const filtered = cachedAnggota.filter(emp => {
        if (!keyword) return true;
        return `${emp.nama ?? ''} ${emp.nip ?? ''}`.toLowerCase().includes(keyword);
    });

    if (filtered.length === 0) {
        const liEmpty = document.createElement('li');
        liEmpty.className = 'px-4 py-3 text-xs text-gray-400 text-center';
        liEmpty.textContent = 'Pegawai tidak ditemukan';
        list.appendChild(liEmpty);
        return;
    }

    filtered.forEach(emp => {
        const isSelected = activeNip === emp.nip;
        const li = document.createElement('li');
        li.className = 'cursor-pointer px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 flex items-center justify-between ' + (isSelected ? 'bg-amber-50/70 font-semibold text-amber-700' : '');
        li.innerHTML = `<span>${emp.nama} (${emp.nip})</span>` + (isSelected ? '<svg class="w-4 h-4 text-[#faa938] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>' : '');
        li.onclick = () => pilihPegawai(emp);
        list.appendChild(li);
    });
}

window.openDropdownPegawai = function () {
    const dropdown = document.getElementById('dropdownPegawai');
    const search = document.getElementById('searchPegawai');

    if (!dropdown || !search) return;

    const menuStatus = document.getElementById('menuStatusDropdown');
    if (menuStatus) menuStatus.classList.add('hidden');
    const chevronStatus = document.getElementById('iconChevronStatus');
    if (chevronStatus) chevronStatus.classList.remove('rotate-180');

    renderDropdownPegawai(''); // Always render full list when opened
    dropdown.classList.remove('hidden');
    setTimeout(() => search.select(), 10);
};

window.toggleDropdownPegawai = function () {
    const dropdown = document.getElementById('dropdownPegawai');
    if (!dropdown) return;

    if (dropdown.classList.contains('hidden')) {
        openDropdownPegawai();
    } else {
        dropdown.classList.add('hidden');
    }
};

window.filterDropdownPegawai = function () {
    const dropdown = document.getElementById('dropdownPegawai');
    const search = document.getElementById('searchPegawai');

    if (!dropdown || !search) return;

    renderDropdownPegawai(search.value);
    dropdown.classList.remove('hidden');

    const btnClear = document.getElementById('btnClearPegawai');
    if (btnClear) {
        search.value.trim() ? btnClear.classList.remove('hidden') : (activeNip ? btnClear.classList.remove('hidden') : btnClear.classList.add('hidden'));
    }
};

// Close dropdown when clicked outside and restore active value if untouched
document.addEventListener('click', (e) => {
    const wrap = document.getElementById('wrapSearchPegawai');
    const dropdown = document.getElementById('dropdownPegawai');
    const search = document.getElementById('searchPegawai');
    if (wrap && dropdown && search && !wrap.contains(e.target)) {
        dropdown.classList.add('hidden');
        if (activeNip) {
            const emp = cachedAnggota.find(emp => emp.nip === activeNip);
            if (emp) search.value = `${emp.nama} (${emp.nip})`;
        } else {
            search.value = '';
        }
    }
});

function pilihPegawai(emp) {
    const params = new URLSearchParams(window.location.search);
    const pVal = document.getElementById('periodValue').value;
    if (pVal && pVal !== 'all') {
        params.set('bulan', pVal);
    } else {
        params.delete('bulan');
    }

    if (emp) {
        params.set('nip', emp.nip);
    } else {
        params.delete('nip');
    }
    params.delete('page');

    window.location.href = `?${params.toString()}`;
}

// =====================
// FILTER STATUS & SORT TANGGAL
// =====================
window.toggleStatusDropdown = function(e) {
    if (e) e.stopPropagation();
    const menu = document.getElementById('menuStatusDropdown');
    const chevron = document.getElementById('iconChevronStatus');
    if (!menu) return;

    const isHidden = menu.classList.contains('hidden');
    // Tutup panel lain jika terbuka
    const periodPanel = document.getElementById('periodPanel');
    if (periodPanel) periodPanel.classList.add('hidden');
    const dropdownPegawai = document.getElementById('dropdownPegawai');
    if (dropdownPegawai) dropdownPegawai.classList.add('hidden');

    if (isHidden) {
        menu.classList.remove('hidden');
        if (chevron) chevron.classList.add('rotate-180');
    } else {
        menu.classList.add('hidden');
        if (chevron) chevron.classList.remove('rotate-180');
    }
};

window.selectStatusOption = function(statusVal) {
    const menu = document.getElementById('menuStatusDropdown');
    const chevron = document.getElementById('iconChevronStatus');
    if (menu) menu.classList.add('hidden');
    if (chevron) chevron.classList.remove('rotate-180');
    window.onFilterStatusChange(statusVal);
};

// Tutup dropdown status jika klik di luar
document.addEventListener('click', function(e) {
    const wrap = document.getElementById('wrapStatusFilter');
    const menu = document.getElementById('menuStatusDropdown');
    const chevron = document.getElementById('iconChevronStatus');
    if (wrap && menu && !wrap.contains(e.target)) {
        menu.classList.add('hidden');
        if (chevron) chevron.classList.remove('rotate-180');
    }
});

window.onFilterStatusChange = function(statusVal) {
    const params = new URLSearchParams(window.location.search);
    if (statusVal && statusVal !== 'all') {
        params.set('status', statusVal);
    } else {
        params.delete('status');
    }
    params.delete('page');
    window.location.href = `?${params.toString()}`;
};

window.onHeaderSortChange = function(sortVal) {
    const params = new URLSearchParams(window.location.search);
    if (sortVal && sortVal !== 'desc') {
        params.set('sort', sortVal);
    } else {
        params.delete('sort');
    }
    params.delete('page');
    window.location.href = `?${params.toString()}`;
};

function updateResetBtn() {
    const btn = document.getElementById('btnResetFilter');
    if (!btn) return;

    const hasBulanFilter = (activeBulan && activeBulan !== 'all' && !activeBulan.endsWith('-all'));
    (activeNip || (activeStatus && activeStatus !== 'all') || (activeSort && activeSort !== 'desc') || hasBulanFilter)
        ? btn.classList.remove('hidden')
        : btn.classList.add('hidden');
}

updateResetBtn();

document.getElementById('btnResetFilter')?.addEventListener('click', () => {
    window.location.href = window.location.pathname;
});

    // =====================
    // PERIOD PICKER
    // =====================
    (function () {
        const el = (id) => document.getElementById(id);

        const now = new Date();
        function pad2(n) { return String(n).padStart(2, '0'); }

        const picker = el('periodPicker');
        const btn = el('periodBtn');
        const panel = el('periodPanel');
        const grid = el('monthGrid');
        const navLabel = el('yearLabel');
        const periodLabel = el('periodLabel');
        const periodValue = el('periodValue');
        const btnPrev = el('yearPrev');
        const btnNext = el('yearNext');
        const btnThisMonth = el('btnThisMonth');
        const btnClose = el('btnClosePanel');

        if (!picker || !btn || !panel) return;

        const monthShort = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        const monthNames = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

        let view = 'month';
        let selYear  = {{ $selectedYear }};
        let selMonth = {{ $selectedMonth !== null ? ($selectedMonth - 1) : 'null' }};
        let viewYear = selYear;

        function updateDisplayOnly(y, m) {
            if (m === null) {
                periodLabel.textContent = `Semua Bulan ${y}`;
                periodValue.value = (y === now.getFullYear()) ? 'all' : `${y}-all`;
            } else {
                periodLabel.textContent = `${monthShort[m]} ${y}`;
                periodValue.value = `${y}-${pad2(m + 1)}`;
            }
        }

        function setPeriod(y, m) {
            selYear = y;
            selMonth = m;
            updateDisplayOnly(y, m);

            const params = new URLSearchParams(window.location.search);
            if (m === null) {
                if (y === now.getFullYear()) {
                    params.set('bulan', 'all');
                } else {
                    params.set('bulan', `${y}-all`);
                }
            } else {
                params.set('bulan', `${y}-${pad2(m + 1)}`);
            }
            params.delete('page');

            window.location.href = `?${params.toString()}`;
        }

        function openPanel() {
            viewYear = selYear;
            renderMonth();
            panel.classList.remove('hidden');

            const menuStatus = document.getElementById('menuStatusDropdown');
            if (menuStatus) menuStatus.classList.add('hidden');
            const chevronStatus = document.getElementById('iconChevronStatus');
            if (chevronStatus) chevronStatus.classList.remove('rotate-180');
            const dropPegawai = document.getElementById('dropdownPegawai');
            if (dropPegawai) dropPegawai.classList.add('hidden');
        }

        function closePanel() {
            panel.classList.add('hidden');
        }

        function renderMonth() {
            view = 'month';
            navLabel.textContent = String(viewYear);
            navLabel.className = 'text-sm font-medium text-gray-900 cursor-pointer hover:text-[#faa938] select-none';

            const allMonthsBtn = el('btnAllMonthsOfYear');
            const allMonthsLabel = el('allMonthsYearLabel');
            if (allMonthsLabel) allMonthsLabel.textContent = String(viewYear);
            if (allMonthsBtn) {
                const isAllMonthsSelected = (selMonth === null && viewYear === selYear);
                allMonthsBtn.className = 'w-full py-1.5 px-3 text-xs font-semibold rounded-lg border transition text-center ' + (
                    isAllMonthsSelected
                        ? 'bg-[#faa938] text-white border-[#faa938]'
                        : 'border-gray-200 text-gray-700 bg-white hover:border-[#faa938] hover:text-[#faa938]'
                );
                allMonthsBtn.onclick = (e) => {
                    e.stopPropagation();
                    setPeriod(viewYear, null);
                    closePanel();
                };
            }

            grid.innerHTML = '';

            monthNames.forEach((name, m) => {
                const isSel = (m === selMonth && viewYear === selYear);
                const isNow = (m === now.getMonth() && viewYear === now.getFullYear());

                const cls = 'px-2 py-2 text-sm rounded-lg border transition ' + (
                    isSel
                        ? 'bg-[#faa938] text-white border-[#faa938]'
                        : isNow
                            ? 'border-[#faa938] text-[#faa938] bg-white'
                            : 'border-gray-200 text-gray-800 hover:border-[#faa938] hover:text-[#faa938]'
                );

                grid.appendChild(makeBtn(name.slice(0, 3), cls, () => {
                    setPeriod(viewYear, m);
                    closePanel();
                }));
            });
        }

        function renderYear() {
            view = 'year';

            const startYear = Math.floor(viewYear / 12) * 12;

            navLabel.textContent = `${startYear} - ${startYear + 11}`;
            navLabel.className = 'text-sm font-medium text-gray-400 select-none cursor-default';
            grid.innerHTML = '';

            for (let y = startYear; y < startYear + 12; y++) {
                const isSel = (y === selYear);
                const isNow = (y === now.getFullYear());
                const _y = y;

                const cls = 'px-2 py-2 text-sm rounded-lg border transition ' + (
                    isSel
                        ? 'bg-[#faa938] text-white border-[#faa938]'
                        : isNow
                            ? 'border-[#faa938] text-[#faa938] bg-white'
                            : 'border-gray-200 text-gray-800 hover:border-[#faa938] hover:text-[#faa938]'
                );

                grid.appendChild(makeBtn(String(_y), cls, () => {
                    viewYear = _y;
                    renderMonth();
                }));
            }
        }

        function navigate(dir) {
            if (view === 'month') {
                viewYear += dir;
                renderMonth();
            } else {
                viewYear += dir * 12;
                renderYear();
            }
        }

        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            panel.classList.contains('hidden') ? openPanel() : closePanel();
        });

        navLabel.addEventListener('click', (e) => {
            e.stopPropagation();
            if (view === 'month') renderYear();
        });

        btnPrev?.addEventListener('click', (e) => {
            e.stopPropagation();
            navigate(-1);
        });

        btnNext?.addEventListener('click', (e) => {
            e.stopPropagation();
            navigate(1);
        });

        btnThisMonth?.addEventListener('click', (e) => {
            e.stopPropagation();
            setPeriod(now.getFullYear(), now.getMonth());
            closePanel();
        });

        btnClose?.addEventListener('click', (e) => {
            e.stopPropagation();
            closePanel();
        });

        document.addEventListener('click', (e) => {
            if (!picker.contains(e.target)) closePanel();
        });

        updateDisplayOnly(selYear, selMonth);
    })();

// =====================
// MODAL PRESENSI
// =====================
window.openModalPresensi = function(id) {
    const modal = document.getElementById('modalPresensi');
    const subtitle = document.getElementById('presensiSubtitle');
    const body = document.getElementById('presensiBody');

    subtitle.textContent = '-';
    body.innerHTML = '<p class="py-4 text-center text-sm text-gray-400">Memuat data...</p>';

    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');

    fetch(`/ketua-tim/pengajuan/${id}/presensi`, {
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        }
    })
    .then(response => response.json())
    .then(data => {
        subtitle.textContent = `${data.nama} · ${data.nip}`;

        body.innerHTML = `
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700">Tanggal</label>
                <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-2 text-sm text-gray-700">${data.tanggal}</div>
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700">Status Kehadiran</label>
                <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-2 text-sm text-gray-700">
                    ${data.status ?? '<span class="text-gray-400">Tidak ada data presensi</span>'}
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Jam Kedatangan</label>
                    <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-2 text-sm text-gray-700">${data.jam_masuk ?? '-'}</div>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">Jam Kepulangan</label>
                    <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-2 text-sm text-gray-700">${data.jam_pulang ?? '-'}</div>
                </div>
            </div>
        `;
    })
    .catch(() => {
        body.innerHTML = '<p class="py-4 text-center text-sm text-red-400">Gagal memuat data presensi.</p>';
    });
};

window.closeModalPresensi = function() {
    document.getElementById('modalPresensi').classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
};

// =====================
// MODAL KEPUTUSAN
// =====================
let currentId = null;
let keputusan = null;
let isStatusLocked = false;
let currentUraian = '';
let currentHasPresensi = false;
let currentJamSelesaiPresensi = '';
let currentJamPengajuanMulai = '';
let currentJamPengajuanSelesai = '';

function updateCatatanWajibHint() {
    const catatanHint = document.getElementById('kCatatanHint');
    if (!catatanHint) return;

    if (keputusan === 'rejected') {
        catatanHint.className = 'text-rose-600 font-semibold text-[11px]';
        catatanHint.textContent = '(Wajib jika menolak) *';
        return;
    }

    const mulai = document.getElementById('kJamMulai').value;
    const selesai = document.getElementById('kJamSelesai').value;
    const isJamDiubah = (currentJamPengajuanMulai && mulai !== currentJamPengajuanMulai) ||
                        (currentJamPengajuanSelesai && selesai !== currentJamPengajuanSelesai);

    if (isJamDiubah) {
        catatanHint.className = 'text-rose-600 font-semibold text-[11px]';
        catatanHint.textContent = '(Wajib diisi karena jam disetujui berbeda) *';
    } else {
        catatanHint.className = 'text-gray-400 font-normal text-xs';
        catatanHint.textContent = '(Opsional)';
    }
}

// Nilai untuk atribut onclick: tanda kutip pada catatan/uraian tidak boleh memotong atribut.
function argAttr(value) {
    return JSON.stringify(value ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
}

const pengajuMetaMap = {!! json_encode(
    $pengajuan->mapWithKeys(fn($p) => [
        $p->id_transaksi => [
            'nama' => $p->nama_pegawai ?? '-',
            'tim'  => $p->nama_tim ?? '-',
            'tgl'  => !empty($p->date) ? \Carbon\Carbon::parse($p->date)->locale('id')->translatedFormat('d M Y') : '',
            'foto' => $p->foto_url ?? '',
        ]
    ])
) !!};

window.openModalKeputusan = function(id, jamMulai, jamSelesai, catatan, status, uraian, hasPresensi, jamSelesaiPresensi, jamPengajuanMulai, jamPengajuanSelesai, isKabagProcessed) {
    currentId = id;
    const meta = pengajuMetaMap[id] || {};
    const namaPengaju = meta.nama || '-';
    const inisial = namaPengaju.trim().split(/\s+/).slice(0, 2).map(s => s[0] || '').join('').toUpperCase() || '-';
    const elFoto = document.getElementById('kPengajuFoto');
    const elInisial = document.getElementById('kPengajuInisial');
    const elNama = document.getElementById('kPengajuNama');
    const elMeta = document.getElementById('kPengajuMeta');
    if (elNama) elNama.textContent = namaPengaju;
    if (elMeta) elMeta.textContent = [meta.tgl, meta.tim].filter(Boolean).join(' · ') || '-';
    if (elInisial) elInisial.textContent = inisial;
    if (elFoto && elInisial) {
        if (meta.foto) {
            elFoto.src = meta.foto;
            elFoto.alt = namaPengaju;
            elFoto.classList.remove('hidden');
            elInisial.classList.add('hidden');
        } else {
            elFoto.src = '';
            elFoto.classList.add('hidden');
            elInisial.classList.remove('hidden');
        }
    }
    const currentStatus = status || 'pending';
    const kabagProcessed = Boolean(isKabagProcessed);
    isStatusLocked = (currentStatus === 'approved' || (currentStatus === 'rejected' && kabagProcessed));
    keputusan = (currentStatus === 'approved' || currentStatus === 'menunggu_kabag') ? 'approved' : (currentStatus === 'rejected' ? 'rejected' : null);
    currentUraian = (uraian !== undefined && uraian !== null) ? uraian : '';
    currentHasPresensi = Boolean(hasPresensi);
    currentJamSelesaiPresensi = (jamSelesaiPresensi !== undefined && jamSelesaiPresensi !== null) ? String(jamSelesaiPresensi).trim() : '';
    currentJamPengajuanMulai = (jamPengajuanMulai !== undefined && jamPengajuanMulai !== null && String(jamPengajuanMulai).trim() !== '') ? String(jamPengajuanMulai).trim() : (jamMulai || '');
    currentJamPengajuanSelesai = (jamPengajuanSelesai !== undefined && jamPengajuanSelesai !== null && String(jamPengajuanSelesai).trim() !== '') ? String(jamPengajuanSelesai).trim() : (jamSelesai || '');

    const elJamMulai = document.getElementById('kJamMulai');
    const elJamSelesai = document.getElementById('kJamSelesai');
    const elPresensiHint = document.getElementById('kJamSelesaiPresensiHint');
    const elPresensiVal = document.getElementById('kJamSelesaiPresensiVal');

    elJamMulai.value = jamMulai || '';
    elJamSelesai.value = jamSelesai || '';
    document.getElementById('kCatatan').value = catatan || '';

    if (currentJamSelesaiPresensi) {
        elJamSelesai.setAttribute('max', currentJamSelesaiPresensi);
        if (elPresensiHint && elPresensiVal) {
            elPresensiVal.textContent = currentJamSelesaiPresensi;
            elPresensiHint.classList.remove('hidden');
        }
    } else {
        elJamSelesai.removeAttribute('max');
        if (elPresensiHint) {
            elPresensiHint.classList.add('hidden');
        }
    }

    const elUraian = document.getElementById('kUraian');
    const elUraianBadge = document.getElementById('kUraianBadge');
    const elUraianHint = document.getElementById('kUraianLockedHint');

    elUraian.value = currentUraian;
    const elUraianCount = document.getElementById('kUraianCount');
    if (elUraianCount) elUraianCount.textContent = `${currentUraian.length} / 2000`;

    if (currentHasPresensi) {
        elUraian.readOnly = false;
        elUraian.className = 'w-full resize-y rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none transition-all focus:border-[#faa938] focus:ring-2 focus:ring-[#faa938]/20';
        elUraianBadge.textContent = 'Presensi Ada (Dapat Diedit)';
        elUraianBadge.className = 'rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 border border-emerald-200';
        elUraianHint.classList.add('hidden');
    } else {
        elUraian.readOnly = true;
        elUraian.className = 'w-full resize-y rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-500 outline-none cursor-not-allowed';
        elUraianBadge.textContent = 'Presensi Belum Ada';
        elUraianBadge.className = 'rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800 border border-amber-200';
        elUraianHint.classList.remove('hidden');
    }

    const modalTitle = document.getElementById('modalTitle');
    const modalSubtitle = document.getElementById('modalSubtitle');
    const wrapperPilihan = document.getElementById('wrapperPilihanKeputusan');
    const wrapperLocked = document.getElementById('wrapperStatusLocked');
    const bannerLocked = document.getElementById('statusLockedBanner');
    const lockedText = document.getElementById('statusLockedText');
    const wrapperJam = document.getElementById('wrapperJamDisetujui');
    const catatanHint = document.getElementById('kCatatanHint');
    const btnSimpan = document.getElementById('btnSimpan');

    resetBtnKeputusan();

    if (currentStatus === 'menunggu_kabag') {
        modalTitle.textContent = 'Koreksi Keputusan & Jam';
        modalSubtitle.textContent = 'Status masih Menunggu Kabag. Anda masih dapat mengubah keputusan menjadi Ditolak atau mengoreksi jam & catatan.';
        wrapperPilihan.classList.remove('hidden');
        wrapperLocked.classList.add('hidden');
        wrapperJam.classList.remove('hidden');
        btnSimpan.textContent = 'Simpan Keputusan';
        setKeputusan('approved');
    } else if (currentStatus === 'approved') {
        modalTitle.textContent = 'Koreksi Jam & Catatan';
        modalSubtitle.textContent = 'Status Disetujui Final terkunci. Anda dapat mengoreksi jam disetujui atau catatan.';
        wrapperPilihan.classList.add('hidden');
        wrapperLocked.classList.remove('hidden');
        bannerLocked.className = 'flex items-center gap-2 rounded-xl bg-emerald-50 p-3 border border-emerald-200 text-xs text-emerald-800 font-medium';
        lockedText.innerHTML = 'Status <b>Disetujui Final</b> terkunci. Anda hanya dapat mengoreksi jam disetujui dan catatan.';
        wrapperJam.classList.remove('hidden');
        btnSimpan.textContent = 'Simpan Koreksi';
    } else if (currentStatus === 'rejected') {
        if (kabagProcessed) {
            modalTitle.textContent = 'Koreksi Catatan Penolakan';
            modalSubtitle.textContent = 'Pengajuan ditolak oleh Kabag Umum. Anda hanya dapat mengoreksi catatan alasan penolakan.';
            wrapperPilihan.classList.add('hidden');
            wrapperLocked.classList.remove('hidden');
            bannerLocked.className = 'flex items-center gap-2 rounded-xl bg-rose-50 p-3 border border-rose-200 text-xs text-rose-800 font-medium';
            lockedText.innerHTML = 'Status <b>Ditolak Kabag Umum</b> terkunci. Anda tidak dapat mengubah keputusan pimpinan.';
            wrapperJam.classList.add('hidden');
            btnSimpan.textContent = 'Simpan Koreksi';
        } else {
            modalTitle.textContent = 'Koreksi Keputusan (Sebelumnya Ditolak)';
            modalSubtitle.textContent = 'Pengajuan ini sebelumnya Anda tolak. Anda dapat mengubah keputusan menjadi Disetujui (diteruskan ke Kabag) atau memperbarui catatan penolakan.';
            wrapperPilihan.classList.remove('hidden');
            wrapperLocked.classList.add('hidden');
            btnSimpan.textContent = 'Simpan Keputusan';
            setKeputusan('rejected');
            wrapperJam.classList.add('hidden');
        }
    } else {
        // Pending
        modalTitle.textContent = 'Keputusan Lembur';
        modalSubtitle.textContent = 'Pilih keputusan persetujuan atau penolakan lembur pegawai.';
        wrapperPilihan.classList.remove('hidden');
        wrapperLocked.classList.add('hidden');
        wrapperJam.classList.remove('hidden');
        btnSimpan.textContent = 'Simpan Keputusan';
        setKeputusan('approved');
    }

    cekWarningDurasi();
    updateCatatanWajibHint();

    document.getElementById('modalKeputusan').classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
};

window.closeModalKeputusan = function() {
    document.getElementById('modalKeputusan').classList.add('hidden');
    document.body.classList.remove('overflow-hidden');

    currentId = null;
    keputusan = null;
    isStatusLocked = false;
    currentUraian = '';
    currentHasPresensi = false;
    currentJamPengajuanMulai = '';
    currentJamPengajuanSelesai = '';
};

window.setKeputusan = function(value) {
    if (isStatusLocked) return;

    keputusan = value;
    resetBtnKeputusan();

    const wrapperJam = document.getElementById('wrapperJamDisetujui');

    if (value === 'rejected') {
        document.getElementById('kBtnTolak').className = 'flex items-center justify-center gap-1.5 rounded-xl border-2 border-rose-500 bg-rose-50 px-3 py-2 text-xs sm:text-sm font-bold text-rose-700 transition-all shadow-xs';
        wrapperJam.classList.add('hidden');
    } else {
        document.getElementById('kBtnSetujui').className = 'flex items-center justify-center gap-1.5 rounded-xl border-2 border-emerald-500 bg-emerald-50 px-3 py-2 text-xs sm:text-sm font-bold text-emerald-800 transition-all shadow-xs';
        wrapperJam.classList.remove('hidden');
        const elM = document.getElementById('kJamMulai');
        const elS = document.getElementById('kJamSelesai');
        if (!elM.value && currentJamPengajuanMulai) elM.value = currentJamPengajuanMulai;
        if (!elS.value && currentJamPengajuanSelesai) elS.value = currentJamPengajuanSelesai;
    }
    cekWarningDurasi();
    updateCatatanWajibHint();
};

function resetBtnKeputusan() {
    document.getElementById('kBtnTolak').className = 'flex items-center justify-center gap-1.5 rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs sm:text-sm font-semibold text-gray-600 transition-all hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700';
    document.getElementById('kBtnSetujui').className = 'flex items-center justify-center gap-1.5 rounded-xl border border-gray-300 bg-white px-3 py-2 text-xs sm:text-sm font-semibold text-gray-600 transition-all hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700';
}

function cekWarningDurasi() {
    const mulai = document.getElementById('kJamMulai').value;
    const selesai = document.getElementById('kJamSelesai').value;
    const warning = document.getElementById('warningDurasi');
    const text = document.getElementById('warningText');

    if (!mulai || !selesai) {
        warning.classList.add('hidden');
        return;
    }

    const [jm, mm] = mulai.split(':').map(Number);
    const [js, ms] = selesai.split(':').map(Number);
    const totalMenit = (js * 60 + ms) - (jm * 60 + mm);

    if (totalMenit <= 0) {
        warning.classList.add('hidden');
        return;
    }

    const jam = Math.floor(totalMenit / 60);

    if (jam > 6) {
        text.textContent = `Durasi ${jam} jam melebihi batas maksimal lembur hari libur (6 jam).`;
        warning.classList.remove('hidden');
    } else if (jam > 4) {
        text.textContent = `Durasi ${jam} jam melebihi batas maksimal lembur hari kerja (4 jam).`;
        warning.classList.remove('hidden');
    } else {
        warning.classList.add('hidden');
    }
}

document.getElementById('kJamMulai')?.addEventListener('change', () => { cekWarningDurasi(); updateCatatanWajibHint(); });
document.getElementById('kJamMulai')?.addEventListener('input', updateCatatanWajibHint);
document.getElementById('kJamSelesai')?.addEventListener('change', () => { cekWarningDurasi(); updateCatatanWajibHint(); });
document.getElementById('kJamSelesai')?.addEventListener('input', updateCatatanWajibHint);
document.getElementById('kUraian')?.addEventListener('input', function() {
    const elCount = document.getElementById('kUraianCount');
    if (elCount) elCount.textContent = `${this.value.length} / 2000`;
});

window.simpanKeputusan = function() {
    if (!keputusan) {
        alert('Pilih keputusan terlebih dahulu.');
        return;
    }

    const jamMulai = document.getElementById('kJamMulai').value;
    const jamSelesai = document.getElementById('kJamSelesai').value;
    const catatan = document.getElementById('kCatatan').value;
    const uraian = document.getElementById('kUraian').value;

    if (keputusan !== 'rejected') {
        if (!jamMulai || !jamSelesai) {
            alert('Jam mulai dan jam selesai wajib diisi.');
            return;
        }

        const isJamDiubah = (currentJamPengajuanMulai && jamMulai !== currentJamPengajuanMulai) ||
                            (currentJamPengajuanSelesai && jamSelesai !== currentJamPengajuanSelesai);
        if (isJamDiubah && !catatan.trim()) {
            alert('Catatan wajib diisi jika jam lembur yang disetujui berbeda dari jam pengajuan.');
            document.getElementById('kCatatan').focus();
            return;
        }
    }

    if (keputusan !== 'rejected' && currentJamSelesaiPresensi && jamSelesai > currentJamSelesaiPresensi) {
        alert(`Jam selesai disetujui (${jamSelesai}) tidak boleh melebihi jam kepulangan presensi pegawai (${currentJamSelesaiPresensi}).`);
        document.getElementById('kJamSelesai').focus();
        return;
    }

    if (keputusan === 'rejected' && !catatan.trim()) {
        alert('Kolom catatan wajib diisi untuk memberikan alasan penolakan.');
        document.getElementById('kCatatan').focus();
        return;
    }

    const btn = document.getElementById('btnSimpan');
    btn.disabled = true;
    btn.textContent = 'Menyimpan...';

    const payload = {
        status: keputusan,
        jam_mulai_disetujui: jamMulai || null,
        jam_selesai_disetujui: jamSelesai || null,
        note: catatan,
    };

    // Hanya sertakan uraian jika field dapat diedit (ada presensi) dan teksnya benar-benar diubah
    const normUraian = (uraian || '').replace(/\r\n|\r/g, '\n').trim();
    const normCurrentUraian = (currentUraian || '').replace(/\r\n|\r/g, '\n').trim();
    if (currentHasPresensi && normUraian !== normCurrentUraian) {
        payload.uraian = uraian;
    }

    fetch(`/ketua-tim/pengajuan/${currentId}/approve`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        },
        body: JSON.stringify(payload)
    })
    .then(async response => {
        const data = await response.json();
        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Gagal menyimpan, coba lagi.');
        }
        return data;
    })
    .then(data => {
        const approvedMulai = data.jam_mulai_disetujui ? data.jam_mulai_disetujui.substring(0, 5) : '';
        const approvedSelesai = data.jam_selesai_disetujui ? data.jam_selesai_disetujui.substring(0, 5) : '';

        const finalStatus = data.status || keputusan;
        let badgeClass = 'bg-amber-100 text-amber-700';
        let badgeText = 'Menunggu';

        if (finalStatus === 'menunggu_kabag') {
            badgeClass = 'bg-blue-100 text-blue-700';
            badgeText = 'Menunggu Kabag';
        } else if (finalStatus === 'approved') {
            badgeClass = 'bg-green-100 text-green-700';
            badgeText = 'Disetujui';
        } else if (finalStatus === 'rejected') {
            badgeClass = 'bg-red-100 text-red-600';
            badgeText = 'Ditolak';
        }

        const statusElement = document.getElementById(`status-${currentId}`);
        if (statusElement) {
            statusElement.innerHTML = `<span class="${badgeClass} whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium">${badgeText}</span>`;
        }

        if (data.uraian !== undefined) {
            currentUraian = data.uraian;
            const uraianElement = document.getElementById(`uraian-display-${currentId}`);
            if (uraianElement) {
                uraianElement.textContent = data.uraian || '-';
            }
        }

        const triggerUraianEl = document.getElementById(`trigger-uraian-${currentId}`);
        if (triggerUraianEl) {
            if (data.uraian !== undefined) triggerUraianEl.setAttribute('data-uraian', data.uraian || '');
            triggerUraianEl.setAttribute('data-status', finalStatus);
            if (approvedMulai && approvedSelesai) {
                triggerUraianEl.setAttribute('data-jam-disetujui', `${approvedMulai} - ${approvedSelesai}`);
            }
            if (data.note || catatan) {
                triggerUraianEl.setAttribute('data-catatan', data.note || catatan);
            }
        }

        const safeKabagProcessed = (finalStatus === 'approved' || (data.approved_kabag_at ? 1 : 0));

        const aksiElement = document.getElementById(`aksi-${currentId}`);
        if (aksiElement) {
            const safeNote = argAttr(data.note || catatan || '');
            const safeUraian = argAttr(currentUraian);
            const presensiFlag = currentHasPresensi ? 1 : 0;
            aksiElement.innerHTML = `
                <button type="button" onclick="openModalKeputusan(${currentId}, '${approvedMulai}', '${approvedSelesai}', ${safeNote}, '${finalStatus}', ${safeUraian}, ${presensiFlag}, '${currentJamSelesaiPresensi}', '${currentJamPengajuanMulai}', '${currentJamPengajuanSelesai}', ${safeKabagProcessed})"
                    class="inline-flex items-center justify-center h-7 w-7 rounded-lg text-slate-600 bg-white hover:bg-slate-50 border border-slate-200/90 transition-all shadow-2xs hover:shadow-xs cursor-pointer group mx-auto"
                    title="Koreksi Keputusan Pengajuan">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-500 group-hover:text-slate-800 transition-transform group-hover:scale-110" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125"/>
                    </svg>
                </button>
            `;
        }

        const jamDisetujuiElement = document.getElementById(`jam-disetujui-${currentId}`);
        if (jamDisetujuiElement) {
            if (currentHasPresensi && finalStatus !== 'rejected' && approvedMulai && approvedSelesai) {
                jamDisetujuiElement.innerHTML = `
                    <span class="inline-flex items-center justify-center font-mono font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200/70 px-1.5 py-0.5 rounded text-[10.5px] whitespace-nowrap">
                        ${approvedMulai} - ${approvedSelesai}
                    </span>
                `;
            } else {
                jamDisetujuiElement.innerHTML = `<span class="text-gray-400 font-mono">-</span>`;
            }
        }

        // ==========================================
        // Sinkronisasi Real-Time Elemen Visual Timeline
        // ==========================================
        const statusTimelineEl = document.getElementById(`status-timeline-${currentId}`);
        if (statusTimelineEl) {
            let pillBg = 'bg-amber-50 text-amber-700';
            let dotBg = 'bg-amber-500';
            if (finalStatus === 'menunggu_kabag') {
                pillBg = 'bg-blue-50 text-blue-700';
                dotBg = 'bg-blue-600';
            } else if (finalStatus === 'approved') {
                pillBg = 'bg-emerald-50 text-emerald-700';
                dotBg = 'bg-emerald-500';
            } else if (finalStatus === 'rejected') {
                pillBg = 'bg-rose-50 text-rose-700';
                dotBg = 'bg-rose-500';
            }
            statusTimelineEl.innerHTML = `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold ${pillBg}"><span class="h-1.5 w-1.5 rounded-full ${dotBg}"></span>${badgeText}</span>`;
        }

        const dotTimelineEl = document.getElementById(`dot-timeline-${currentId}`);
        if (dotTimelineEl) {
            let dotColor = 'bg-amber-500';
            let pulse = ' animate-pulse';
            if (finalStatus === 'menunggu_kabag') { dotColor = 'bg-blue-600'; pulse = ' animate-pulse'; }
            else if (finalStatus === 'approved') { dotColor = 'bg-emerald-500'; pulse = ''; }
            else if (finalStatus === 'rejected') { dotColor = 'bg-rose-500'; pulse = ''; }
            dotTimelineEl.innerHTML = `<span class="block h-3.5 w-3.5 rounded-full ${dotColor} ring-4 ring-white shadow-2xs${pulse}"></span>`;
        }

        const uraianTimelineEl = document.getElementById(`uraian-timeline-${currentId}`);
        if (uraianTimelineEl && data.uraian !== undefined) {
            uraianTimelineEl.textContent = data.uraian || '-';
        }

        const aksiTimelineEl = document.getElementById(`aksi-timeline-${currentId}`);
        if (aksiTimelineEl) {
            const safeNote = argAttr(data.note || catatan || '');
            const safeUraian = argAttr(currentUraian);
            const presensiFlag = currentHasPresensi ? 1 : 0;
            aksiTimelineEl.innerHTML = `
                <button type="button" onclick="openModalKeputusan(${currentId}, '${approvedMulai}', '${approvedSelesai}', ${safeNote}, '${finalStatus}', ${safeUraian}, ${presensiFlag}, '${currentJamSelesaiPresensi}', '${currentJamPengajuanMulai}', '${currentJamPengajuanSelesai}', ${safeKabagProcessed})"
                    class="inline-flex items-center justify-center h-8 w-8 rounded-xl text-slate-600 bg-white hover:bg-slate-50 border border-slate-200/90 shadow-2xs hover:shadow-xs transition-all cursor-pointer group"
                    title="Koreksi Keputusan Pengajuan">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-slate-500 group-hover:text-slate-800 transition-transform group-hover:scale-110" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125"/>
                    </svg>
                </button>
            `;
        }

        const jamDisetujuiBoxTimelineEl = document.getElementById(`jam-disetujui-box-timeline-${currentId}`);
        if (jamDisetujuiBoxTimelineEl) {
            if (currentHasPresensi && finalStatus !== 'rejected' && approvedMulai && approvedSelesai) {
                jamDisetujuiBoxTimelineEl.innerHTML = `
                    <span class="text-slate-400 text-[11px] font-medium">Jam Disetujui:</span>
                    <span class="font-mono font-bold text-emerald-800 bg-emerald-100/70 border border-emerald-200/80 px-2 py-0.5 rounded shadow-2xs" id="jam-disetujui-timeline-${currentId}">
                        ${approvedMulai} - ${approvedSelesai}
                    </span>
                `;
            } else {
                jamDisetujuiBoxTimelineEl.innerHTML = `
                    <span class="text-slate-400 text-[11px] font-medium">Jam Disetujui:</span>
                    <span class="font-mono font-bold text-slate-500 bg-white px-2 py-0.5 rounded border border-slate-200/60 shadow-2xs" id="jam-disetujui-timeline-${currentId}">
                        -
                    </span>
                `;
            }
        }

        const catatanTimelineEl = document.getElementById(`catatan-timeline-${currentId}`);
        if (catatanTimelineEl) {
            const newNote = (data.note || catatan || '').trim();
            if (newNote) {
                catatanTimelineEl.innerHTML = `
                    <div class="space-y-1.5 pt-1">
                        <div class="border-l-2 border-amber-400 pl-3 py-0.5 text-xs text-slate-600 bg-amber-50/40 rounded-r-lg">
                            <span class="font-semibold text-amber-800">Catatan Ketua:</span>
                            <span class="italic text-slate-700 ml-1">"${newNote}"</span>
                        </div>
                    </div>
                `;
            }
        }

        closeModalKeputusan();
    })
    .catch(error => {
        alert(error.message || 'Gagal memproses dan menyimpan keputusan. Silakan coba beberapa saat lagi.');
    })
    .finally(() => {
        btn.disabled = false;
        btn.textContent = isStatusLocked ? 'Simpan Koreksi' : 'Simpan Keputusan';
    });
};

// =====================
// TOGGLE VIEW MODE (TABEL VS TIMELINE)
// =====================
window.switchViewMode = function(mode) {
    const containerTable = document.getElementById('viewContainerTable');
    const containerTimeline = document.getElementById('viewContainerTimeline');
    const btnTable = document.getElementById('btnViewTable');
    const btnTimeline = document.getElementById('btnViewTimeline');

    if (mode === 'timeline') {
        containerTable?.classList.add('hidden');
        containerTimeline?.classList.remove('hidden');

        btnTable?.classList.remove('bg-white', 'text-slate-800', 'shadow-2xs');
        btnTable?.classList.add('text-slate-500');

        btnTimeline?.classList.add('bg-white', 'text-slate-800', 'shadow-2xs');
        btnTimeline?.classList.remove('text-slate-500');

        updateTimelineStems();
        localStorage.setItem('ketuaTimPengajuanViewMode', 'timeline');
    } else {
        containerTimeline?.classList.add('hidden');
        containerTable?.classList.remove('hidden');

        btnTimeline?.classList.remove('bg-white', 'text-slate-800', 'shadow-2xs');
        btnTimeline?.classList.add('text-slate-500');

        btnTable?.classList.add('bg-white', 'text-slate-800', 'shadow-2xs');
        btnTable?.classList.remove('text-slate-500');

        localStorage.setItem('ketuaTimPengajuanViewMode', 'table');
    }
};

function updateTimelineStems() {
    const visibleItems = Array.from(document.querySelectorAll('#viewContainerTimeline .timeline-item')).filter(el => !el.classList.contains('hidden'));
    if (!visibleItems.length) return;

    visibleItems.forEach((item, idx) => {
        const stem = item.querySelector('.timeline-stem');
        if (!stem) return;

        if (visibleItems.length === 1) {
            stem.style.display = 'none';
        } else if (idx === 0) {
            stem.style.display = 'block';
            stem.style.top = '21px';
            stem.style.bottom = '0';
            stem.style.height = '';
        } else if (idx === visibleItems.length - 1) {
            stem.style.display = 'block';
            stem.style.top = '0';
            stem.style.height = '21px';
            stem.style.bottom = '';
        } else {
            stem.style.display = 'block';
            stem.style.top = '0';
            stem.style.bottom = '0';
            stem.style.height = '';
        }
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const savedMode = localStorage.getItem('ketuaTimPengajuanViewMode') || 'table';
    if (savedMode === 'timeline') {
        window.switchViewMode('timeline');
    }
});

window.addEventListener('resize', updateTimelineStems);

// ==========================================
// MODAL DETAIL RINCIAN URAIAN KEGIATAN
// ==========================================
window.openModalUraian = function (el) {
    if (!el) return;
    const pegawai = el.getAttribute('data-pegawai') || '-';
    const nip = el.getAttribute('data-nip') || '-';
    const tanggal = el.getAttribute('data-tanggal') || '-';
    const jam = el.getAttribute('data-jam') || '-';
    const jamDisetujui = el.getAttribute('data-jam-disetujui') || '';
    const tim = el.getAttribute('data-tim') || '-';
    const uraian = el.getAttribute('data-uraian') || '-';
    const status = el.getAttribute('data-status') || '';
    const catatanKetua = el.getAttribute('data-catatan') || '';
    const catatanKabag = el.getAttribute('data-catatan-kabag') || '';

    const labelPegawai = document.getElementById('detailPegawai');
    const labelNip = document.getElementById('detailNip');
    const labelTanggal = document.getElementById('detailTanggal');
    const labelJam = document.getElementById('detailJam');
    const labelTim = document.getElementById('detailTim');
    const textUraian = document.getElementById('detailUraian');
    const badgeStatus = document.getElementById('detailStatusBadge');

    if (labelPegawai) labelPegawai.textContent = pegawai;
    if (labelNip) labelNip.textContent = `NIP. ${nip}`;
    if (labelTanggal) labelTanggal.textContent = tanggal;
    if (labelJam) {
        labelJam.textContent = jamDisetujui ? `${jam} (Disetujui: ${jamDisetujui})` : jam;
    }
    if (labelTim) labelTim.textContent = tim;
    if (textUraian) textUraian.textContent = uraian;

    if (badgeStatus) {
        if (status === 'approved') {
            badgeStatus.textContent = 'Disetujui';
            badgeStatus.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200';
        } else if (status === 'rejected') {
            badgeStatus.textContent = 'Ditolak';
            badgeStatus.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200';
        } else if (status === 'menunggu_kabag') {
            badgeStatus.textContent = 'Menunggu Kabag';
            badgeStatus.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200';
        } else if (status === 'cancelled') {
            badgeStatus.textContent = 'Dibatalkan';
            badgeStatus.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-50 text-gray-700 border border-gray-300';
        } else {
            badgeStatus.textContent = 'Menunggu';
            badgeStatus.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200';
        }
    }

    const wrapperCatatan = document.getElementById('detailCatatanWrapper');
    const boxKetua = document.getElementById('detailCatatanKetuaBox');
    const textCatatanKetua = document.getElementById('detailCatatanKetua');
    const boxKabag = document.getElementById('detailCatatanKabagBox');
    const textCatatanKabag = document.getElementById('detailCatatanKabag');

    let hasCatatan = false;
    if (catatanKetua.trim()) {
        if (boxKetua) {
            boxKetua.classList.remove('hidden');
            const isAdminCancel = (status === 'cancelled') || catatanKetua.includes('[Dibatalkan Admin]');
            const labelKetua = boxKetua.querySelector('span');
            if (labelKetua) {
                labelKetua.textContent = isAdminCancel ? 'Catatan Admin:' : 'Catatan Ketua Tim:';
                labelKetua.className = isAdminCancel ? 'block text-[10px] font-bold uppercase text-rose-600 mb-1' : 'block text-[10px] font-bold uppercase text-slate-500 mb-1';
            }
            const cleanCatatanKetua = catatanKetua.replace('[Dibatalkan Admin]', '').trim();
            if (textCatatanKetua) textCatatanKetua.textContent = isAdminCancel ? cleanCatatanKetua : catatanKetua;
        }
        hasCatatan = true;
    } else {
        if (boxKetua) boxKetua.classList.add('hidden');
    }

    if (catatanKabag.trim()) {
        if (boxKabag) boxKabag.classList.remove('hidden');
        if (textCatatanKabag) textCatatanKabag.textContent = catatanKabag;
        hasCatatan = true;
    } else {
        if (boxKabag) boxKabag.classList.add('hidden');
    }

    if (hasCatatan) {
        wrapperCatatan?.classList.remove('hidden');
    } else {
        wrapperCatatan?.classList.add('hidden');
    }

    const modal = document.getElementById('modalDetailUraian');
    if (modal) {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }
};

window.closeModalUraian = function () {
    const modal = document.getElementById('modalDetailUraian');
    if (modal) {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }
};

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        window.closeModalUraian?.();
    }
});
</script>
@endpush

@endsection