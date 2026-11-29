@extends('layouts.app')

@section('title', 'Dashboard Utama')

@section('content')
<div class="w-full space-y-6">

    <!-- Header Section -->
    <div>
        <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
            <span>Utama</span>
            <span>/</span>
            <span class="text-blue-600 font-medium">Dashboard</span>
        </nav>
        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Dashboard Utama</h1>
    </div>

    <!-- Hero Welcome Banner -->
    <div class="rounded-2xl bg-slate-900 p-6 md:p-8 text-white shadow-sm border border-slate-800">
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 w-full">
            <div>
                <div class="flex items-center gap-2.5 mb-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-600/20 text-blue-200 border border-blue-500/30 uppercase tracking-wide">
                        {{ strtoupper(is_object(auth()->user()->role) ? auth()->user()->role->value : auth()->user()->role) }}
                    </span>
                    <span class="text-xs text-slate-300 font-medium">
                        {{ $todayDate ?? date('d F Y') }}
                    </span>
                </div>
                <h2 class="text-xl md:text-2xl font-extrabold tracking-tight text-white mt-1">
                    Selamat Datang, {{ auth()->user()->nama_lengkap ?? 'Petugas Poskestren' }}!
                </h2>
                <p class="text-xs text-slate-300 mt-1 max-w-2xl leading-relaxed">
                    Sistem Informasi Pelayanan Kesehatan Santri (SantriSehat) Poskestren Terintegrasi. Pantau antrean, pelayanan, dan ketersediaan obat hari ini secara real-time.
                </p>
            </div>
        </div>
    </div>

    <!-- Baris Kartu Ringkasan Cepat Multi-Role (Universal Responsive Grid) -->
    @include('dashboard.partials.cards')

    <!-- Section Tren Kunjungan Pasien -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 md:p-6 space-y-6">
        
        <!-- Header & Periode Switcher -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                    <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Tren Kunjungan Pasien</h2>
                    <span id="labelPeriodeTerpilih" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                        {{ $trendData['startDateFormatted'] }} - {{ $trendData['endDateFormatted'] }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Dinamika dan volume santri berobat di Poskestren (Rawat Jalan &amp; Rawat Inap)
                </p>
            </div>

            <!-- Controls Group: Periode & Chart Mode Switcher -->
            <div class="flex flex-wrap items-center gap-2 self-start lg:self-center">
                <!-- Chart Type Mode: Garis / Batang -->
                <div class="flex items-center gap-1 bg-slate-100/90 p-1 rounded-xl border border-slate-200/80 shadow-2xs">
                    <button type="button" 
                            onclick="setChartType('line')" 
                            id="btn-chart-line" 
                            class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all bg-white text-blue-700 shadow-sm flex items-center gap-1.5 cursor-pointer"
                            title="Tampilan Grafik Garis">
                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4"/></svg>
                        <span>Garis</span>
                    </button>
                    <button type="button" 
                            onclick="setChartType('bar')" 
                            id="btn-chart-bar" 
                            class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all text-slate-600 hover:text-slate-900 flex items-center gap-1.5 cursor-pointer"
                            title="Tampilan Diagram Batang (Bebas Tumpang Tindih)">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>Batang</span>
                    </button>
                </div>

                <!-- Periode Toggle Buttons -->
                <div class="flex flex-wrap items-center gap-1 bg-slate-100/90 p-1 rounded-xl border border-slate-200/80 shadow-2xs">
                    <button type="button" 
                            onclick="gantiPeriode('minggu_ini')" 
                            id="btn-periode-minggu_ini"
                            class="btn-filter-periode px-3 py-1.5 rounded-lg text-xs font-bold transition-all {{ in_array($trendData['periode'], ['minggu_ini', 'mingguan']) ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }} cursor-pointer">
                        Minggu Ini
                    </button>
                    <button type="button" 
                            onclick="gantiPeriode('bulan_ini')" 
                            id="btn-periode-bulan_ini"
                            class="btn-filter-periode px-3 py-1.5 rounded-lg text-xs font-bold transition-all {{ in_array($trendData['periode'], ['bulan_ini', 'bulanan']) ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }} cursor-pointer">
                        Bulan Ini
                    </button>
                    <button type="button" 
                            onclick="gantiPeriode('tahun_ini')" 
                            id="btn-periode-tahun_ini"
                            class="btn-filter-periode px-3 py-1.5 rounded-lg text-xs font-bold transition-all {{ $trendData['periode'] === 'tahun_ini' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }} cursor-pointer">
                        Tahun Ini
                    </button>
                    <button type="button" 
                            onclick="toggleCustomDateForm()" 
                            id="btn-periode-custom"
                            class="btn-filter-periode px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 {{ $trendData['periode'] === 'custom' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }} cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>Kustom</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Custom Date Range Form (Collapsible) -->
        <div id="containerCustomDate" class="{{ $trendData['periode'] === 'custom' ? 'block' : 'hidden' }} p-4 bg-slate-50 rounded-xl border border-slate-200">
            <form id="formCustomTrend" onsubmit="submitCustomDate(event)" class="flex flex-wrap items-center gap-3 text-xs">
                <span class="font-bold text-slate-700">Rentang Tanggal Kustom:</span>
                <div class="flex items-center gap-2">
                    <input type="date" id="inputTanggalAwal" value="{{ $trendData['startDate'] }}" max="{{ date('Y-m-d') }}" required
                           class="px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-xs">
                    <span class="text-slate-400 font-semibold">s/d</span>
                    <input type="date" id="inputTanggalAkhir" value="{{ $trendData['endDate'] }}" max="{{ date('Y-m-d') }}" required
                           class="px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-xs">
                </div>
                <button type="submit" class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg shadow-sm transition-all flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <span>Tampilkan Grafik</span>
                </button>
            </form>
        </div>

        <!-- Summary KPI Row (6 Cards with responsive layout & no clipping) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3.5">
            <!-- 1. Total Kunjungan (Emerald) -->
            <div class="bg-gradient-to-br from-emerald-50/70 to-emerald-50/20 p-4 rounded-2xl border border-emerald-200/80 shadow-xs hover:shadow-sm transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] uppercase font-bold text-emerald-800 tracking-wider">Total Kunjungan</span>
                    <span class="text-[9px] font-extrabold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200/80">TOTAL</span>
                </div>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span id="kpiTotalKunjungan" class="text-2xl font-black text-emerald-700 font-mono tracking-tight">
                        {{ number_format($trendData['summary']['total_kunjungan']) }}
                    </span>
                    <span class="text-xs text-slate-500 font-semibold">Pasien</span>
                </div>
                <div class="text-[11px] text-slate-500 mt-1 font-medium">Total registrasi pasien</div>
                <div id="kpiKeteranganPeriode" class="text-[10px] text-slate-400 mt-0.5 font-medium truncate">{{ $trendData['summary']['keterangan_periode'] ?? ('Dalam ' . $trendData['summary']['jumlah_hari'] . ' hari terpilih') }}</div>
            </div>

            <!-- 2. Rawat Jalan Murni (Biru) -->
            <div class="bg-gradient-to-br from-blue-50/70 to-blue-50/20 p-4 rounded-2xl border border-blue-200/80 shadow-xs hover:shadow-sm transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] uppercase font-bold text-blue-800 tracking-wider">Rawat Jalan Murni</span>
                    <span id="kpiPersenRawatJalanMurni" class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 border border-blue-200/80">
                        {{ $trendData['summary']['persen_rawat_jalan_murni'] ?? ($trendData['summary']['persen_pulang_asrama'] ?? 0) }}%
                    </span>
                </div>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span id="kpiRawatJalanMurni" class="text-2xl font-black text-blue-600 font-mono tracking-tight">
                        {{ number_format($trendData['summary']['total_rawat_jalan_murni'] ?? ($trendData['summary']['total_pulang_asrama'] ?? 0)) }}
                    </span>
                    <span class="text-xs text-blue-700/70 font-semibold">Santri</span>
                </div>
                <div class="text-[11px] text-slate-500 mt-1 font-medium">Selesai / rawat jalan</div>
                <div class="text-[10px] text-blue-600/80 mt-0.5 font-medium">Poli umum &amp; konsultasi</div>
                <!-- Hidden aliases for backward compatibility -->
                <span id="kpiPulangAsrama" class="hidden">{{ number_format($trendData['summary']['total_rawat_jalan_murni'] ?? 0) }}</span>
                <span id="kpiPersenPulangAsrama" class="hidden">{{ $trendData['summary']['persen_rawat_jalan_murni'] ?? 0 }}%</span>
                <span id="kpiRawatJalan" class="hidden">{{ number_format($trendData['summary']['total_rawat_jalan_murni'] ?? 0) }}</span>
                <span id="kpiPersenRJ" class="hidden">{{ $trendData['summary']['persen_rawat_jalan_murni'] ?? 0 }}%</span>
            </div>

            <!-- 3. Alih Rawat Inap (Amber) -->
            <div class="bg-gradient-to-br from-amber-50/70 to-amber-50/20 p-4 rounded-2xl border border-amber-200/80 shadow-xs hover:shadow-sm transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] uppercase font-bold text-amber-800 tracking-wider">Alih Rawat Inap</span>
                    <span id="kpiPersenAlihRawatInap" class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-200/80">
                        {{ $trendData['summary']['persen_alih_rawat_inap'] ?? ($trendData['summary']['persen_ri'] ?? 0) }}%
                    </span>
                </div>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span id="kpiAlihRawatInap" class="text-2xl font-black text-amber-600 font-mono tracking-tight">
                        {{ number_format($trendData['summary']['total_alih_rawat_inap'] ?? ($trendData['summary']['total_rawat_inap'] ?? 0)) }}
                    </span>
                    <span class="text-xs text-amber-700/70 font-semibold">Pasien</span>
                </div>
                <div class="text-[11px] text-slate-500 mt-1 font-medium">Admisi observasi bangsal</div>
                <div class="text-[10px] text-amber-600/80 mt-0.5 font-medium">Masuk kamar rawat inap</div>
                <!-- Hidden aliases for backward compatibility -->
                <span id="kpiRawatInap" class="hidden">{{ number_format($trendData['summary']['total_alih_rawat_inap'] ?? 0) }}</span>
                <span id="kpiPersenRI" class="hidden">{{ $trendData['summary']['persen_alih_rawat_inap'] ?? 0 }}%</span>
            </div>

            <!-- 4. Izin Pulang ke Rumah (Indigo/Purple) -->
            <div class="bg-gradient-to-br from-purple-50/70 to-purple-50/20 p-4 rounded-2xl border border-purple-200/80 shadow-xs hover:shadow-sm transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] uppercase font-bold text-purple-800 tracking-wider">Izin Pulang ke Rumah</span>
                    <span id="kpiPersenIzinPulang" class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-purple-100 text-purple-800 border border-purple-200/80">
                        {{ $trendData['summary']['persen_izin_pulang'] ?? ($trendData['summary']['persen_pulang'] ?? 0) }}%
                    </span>
                </div>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span id="kpiIzinPulang" class="text-2xl font-black text-purple-600 font-mono tracking-tight">
                        {{ number_format($trendData['summary']['total_izin_pulang'] ?? ($trendData['summary']['total_pulang'] ?? 0)) }}
                    </span>
                    <span class="text-xs text-purple-700/70 font-semibold">Santri</span>
                </div>
                <div class="text-[11px] text-slate-500 mt-1 font-medium">Izin pulang ke rumah</div>
                <div class="text-[10px] text-purple-600/80 mt-0.5 font-medium">Surat istirahat/pulang</div>
                <!-- Hidden aliases for backward compatibility -->
                <span id="kpiPulang" class="hidden">{{ number_format($trendData['summary']['total_izin_pulang'] ?? 0) }}</span>
                <span id="kpiPersenPulang" class="hidden">{{ $trendData['summary']['persen_izin_pulang'] ?? 0 }}%</span>
            </div>

            <!-- 5. Rujukan RS / Faskes Luar (Rose) -->
            <div class="bg-gradient-to-br from-rose-50/70 to-rose-50/20 p-4 rounded-2xl border border-rose-200/80 shadow-xs hover:shadow-sm transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] uppercase font-bold text-rose-800 tracking-wider truncate" title="Rujukan RS / Faskes Luar">Rujukan RS / Faskes Luar</span>
                    <span id="kpiPersenRujukanRS" class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 border border-rose-200/80 flex-shrink-0">
                        {{ $trendData['summary']['persen_rujukan'] ?? ($trendData['summary']['persen_pulang_rujuk'] ?? 0) }}%
                    </span>
                </div>
                <div class="flex items-baseline gap-1.5 mt-2">
                    <span id="kpiRujukanRS" class="text-2xl font-black text-rose-600 font-mono tracking-tight">
                        {{ number_format($trendData['summary']['total_rujukan'] ?? ($trendData['summary']['total_pulang_rujuk'] ?? 0)) }}
                    </span>
                    <span class="text-xs text-rose-700/70 font-semibold">Santri</span>
                </div>
                <div class="text-[11px] text-slate-500 mt-1 font-medium truncate">Rujuk fasilitas RS luar</div>
                <div class="text-[10px] text-rose-600/80 mt-0.5 font-medium">Penanganan lanjutan faskes</div>
                <!-- Hidden aliases for backward compatibility -->
                <span id="kpiPulangRujuk" class="hidden">{{ number_format($trendData['summary']['total_rujukan'] ?? 0) }}</span>
                <span id="kpiPersenPulangRujuk" class="hidden">{{ $trendData['summary']['persen_rujukan'] ?? 0 }}%</span>
            </div>

            <!-- 6. Rata-rata Harian & Puncak (Slate) -->
            <div class="bg-gradient-to-br from-slate-50 to-slate-100/40 p-4 rounded-2xl border border-slate-200 shadow-xs hover:shadow-sm transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] uppercase font-bold text-slate-600 tracking-wider">Rata-rata &amp; Puncak</span>
                    <span class="text-[9px] font-extrabold px-2 py-0.5 rounded-full bg-slate-200 text-slate-700">TREN</span>
                </div>
                <div class="flex items-baseline gap-1 mt-2">
                    <span id="kpiRataRata" class="text-2xl font-black text-slate-800 font-mono tracking-tight">
                        {{ $trendData['summary']['rata_rata_harian'] }}
                    </span>
                    <span id="kpiSatuanRataRata" class="text-xs text-slate-500 font-semibold">{{ $trendData['periode'] === 'tahun_ini' ? 'Pasien/bln' : 'Pasien/hr' }}</span>
                </div>
                <div class="text-[11px] text-slate-600 mt-1 truncate" title="Puncak: {{ $trendData['summary']['puncak_kunjungan'] }} Pasien ({{ $trendData['summary']['hari_puncak'] }})">
                    Puncak: <strong id="kpiPuncak" class="text-slate-900">{{ $trendData['summary']['puncak_kunjungan'] }}</strong> Pasien
                </div>
                <div class="text-[10px] text-slate-400 mt-0.5 truncate font-medium">
                    (<span id="kpiHariPuncak">{{ Str::limit($trendData['summary']['hari_puncak'], 16) }}</span>)
                </div>
            </div>
        </div>

        <!-- Main Chart Layout (Chart + Distribution Aside) -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 pt-2">
            
            <!-- Left 3 Cols: Interactive Canvas Line/Area Chart -->
            <div class="lg:col-span-3 relative">
                <!-- Loading overlay during AJAX -->
                <div id="chartLoadingOverlay" class="hidden absolute inset-0 bg-white/80 backdrop-blur-[2px] z-10 flex items-center justify-center rounded-xl transition-all">
                    <div class="flex items-center gap-2.5 px-4 py-2 bg-white rounded-xl shadow-md border border-slate-200 text-xs font-bold text-blue-700">
                        <svg class="w-4 h-4 animate-spin text-blue-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Memuat data tren...</span>
                    </div>
                </div>

                <!-- Canvas -->
                <div class="h-72 md:h-80 w-full">
                    <canvas id="chartTrendKunjungan"></canvas>
                </div>

                <!-- Interactive Filter Legend Buttons (Clickable Indicator Badges) -->
                <div class="flex flex-wrap items-center justify-center gap-2 pt-4 border-t border-slate-100 text-xs">
                    <button type="button" onclick="toggleDataset(0)" id="legend-btn-0" 
                            class="legend-btn inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100/80 text-emerald-800 font-bold text-xs shadow-2xs transition-all cursor-pointer"
                            title="Klik untuk menyembunyikan/menampilkan grafik Total Kunjungan">
                        <span class="w-3 h-3 rounded-full bg-[#10B981] flex-shrink-0"></span>
                        <span>Total Kunjungan</span>
                    </button>
                    <button type="button" onclick="toggleDataset(1)" id="legend-btn-1" 
                            class="legend-btn inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-blue-200 bg-blue-50 hover:bg-blue-100/80 text-blue-800 font-bold text-xs shadow-2xs transition-all cursor-pointer"
                            title="Klik untuk menyembunyikan/menampilkan grafik Rawat Jalan Murni">
                        <span class="w-3 h-3 rounded-md bg-[#2563EB] flex-shrink-0"></span>
                        <span>Rawat Jalan Murni</span>
                    </button>
                    <button type="button" onclick="toggleDataset(2)" id="legend-btn-2" 
                            class="legend-btn inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-amber-200 bg-amber-50 hover:bg-amber-100/80 text-amber-800 font-bold text-xs shadow-2xs transition-all cursor-pointer"
                            title="Klik untuk menyembunyikan/menampilkan grafik Alih Rawat Inap">
                        <span class="w-3 h-3 rounded-sm bg-[#D97706] flex-shrink-0"></span>
                        <span>Alih Rawat Inap</span>
                    </button>
                    <button type="button" onclick="toggleDataset(3)" id="legend-btn-3" 
                            class="legend-btn inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-purple-200 bg-purple-50 hover:bg-purple-100/80 text-purple-800 font-bold text-xs shadow-2xs transition-all cursor-pointer"
                            title="Klik untuk menyembunyikan/menampilkan grafik Izin Pulang ke Rumah">
                        <span class="w-3 h-3 rotate-45 bg-[#7C3AED] flex-shrink-0"></span>
                        <span>Izin Pulang ke Rumah</span>
                    </button>
                    <button type="button" onclick="toggleDataset(4)" id="legend-btn-4" 
                            class="legend-btn inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100/80 text-rose-800 font-bold text-xs shadow-2xs transition-all cursor-pointer"
                            title="Klik untuk menyembunyikan/menampilkan grafik Rujukan RS">
                        <span class="w-3 h-3 rounded-full bg-[#DC2626] flex-shrink-0"></span>
                        <span>Rujukan RS</span>
                    </button>
                    <button type="button" onclick="resetAllDatasets()" class="text-[11px] font-semibold text-slate-500 hover:text-slate-800 underline ml-2 transition-all cursor-pointer">
                        Reset Filter
                    </button>
                </div>
            </div>

            <!-- Right 1 Col: Asrama Breakdown & Quick Insights -->
            <div class="bg-slate-50/75 rounded-2xl border border-slate-200/80 p-4 flex flex-col justify-between space-y-4">
                <div>
                    <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider mb-2 flex items-center justify-between">
                        <span>Top Asrama Berobat</span>
                        <span class="text-[10px] font-semibold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full border border-blue-200">Asrama</span>
                    </h3>
                    <p class="text-[11px] text-slate-500 mb-3">Distribusi kunjungan terbanyak per asrama pada periode ini:</p>

                    <div id="containerTopAsrama" class="space-y-2.5">
                        @forelse($trendData['topAsrama'] as $asr)
                        @php
                            $pctAsr = $trendData['summary']['total_kunjungan'] > 0 
                                ? round(((int)$asr->jumlah / $trendData['summary']['total_kunjungan']) * 100, 1) 
                                : 0;
                        @endphp
                        <div>
                            <div class="flex justify-between text-[11px] mb-1">
                                <span class="font-bold text-slate-800 truncate max-w-[120px]">{{ $asr->asrama }}</span>
                                <span class="font-mono text-slate-600 font-semibold">{{ $asr->jumlah }} ({{ $pctAsr }}%)</span>
                            </div>
                            <div class="w-full bg-slate-200/80 rounded-full h-1.5 overflow-hidden">
                                <div class="bg-blue-600 h-1.5 rounded-full transition-all duration-500" style="width: {{ $pctAsr }}%"></div>
                            </div>
                        </div>
                        @empty
                        <div class="py-6 text-center text-slate-400 text-xs">
                            Belum ada catatan kunjungan asrama.
                        </div>
                        @endforelse
                    </div>
                </div>

                <!-- Direct Link to Detailed Report -->
                <div class="pt-3 border-t border-slate-200/80">
                    <a href="{{ route('laporan.kunjungan') }}" class="text-xs font-bold text-blue-600 hover:text-blue-800 flex items-center justify-between group">
                        <span>Buka Laporan Detail</span>
                        <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                    </a>
                </div>
            </div>

        </div>

    </div>

    <!-- SECTION ANALISIS SPESIFIK ROLE (DIAGRAM DISTRIBUSI & TREN) -->
    @if(($roleGroup ?? 'admin') !== 'admindata')
    <div class="mt-8 space-y-4">
        @if(!empty($secondaryChartConfig) && in_array(($roleGroup ?? 'admin'), ['medis', 'admin'], true))
            {{-- Dual Pie Charts Grid: Trend Diagnosa ICD-10 & Disposisi Medis --}}
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <!-- Card 1: Trend Diagnosa ICD-10 -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 md:p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600 animate-pulse"></span>
                                    <span id="roleChartTitle">{{ $chartConfig['title'] ?? 'Trend Diagnosa Penyakit (Top ICD-10)' }}</span>
                                </h2>
                                <p id="roleChartSubtitle" class="text-xs text-slate-500 mt-0.5">
                                    {{ $chartConfig['subtitle'] ?? 'Distribusi kasus medis dan morbiditas santri terbanyak di Poskestren' }}
                                </p>
                            </div>
                            <a id="roleChartActionLink" href="{{ $chartConfig['action_url'] ?? route('laporan.top-penyakit') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 flex items-center gap-1 group transition-colors">
                                <span id="roleChartActionLabel">{{ $chartConfig['action_label'] ?? 'Laporan ICD-10' }}</span>
                                <span class="group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                            </a>
                        </div>

                        <div id="containerPieDiagnosa" class="{{ count($chartConfig['items'] ?? $topDiagnosa ?? []) > 0 ? 'block' : 'hidden' }} pt-4">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
                                <div class="sm:col-span-5 relative h-56 w-full flex items-center justify-center">
                                    <canvas id="chartPieDiagnosa"></canvas>
                                </div>
                                <div id="diagnosaLegendList" class="sm:col-span-7 space-y-2 max-h-56 overflow-y-auto pr-1">
                                    <!-- Populated dynamically via JS -->
                                </div>
                            </div>
                        </div>

                        <div id="emptyPieDiagnosa" class="{{ count($chartConfig['items'] ?? $topDiagnosa ?? []) > 0 ? 'hidden' : 'block' }} text-center py-8">
                            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-500 flex items-center justify-center mx-auto mb-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/>
                                </svg>
                            </div>
                            <p id="roleChartEmptyTitle" class="text-xs font-bold text-slate-800">{{ $chartConfig['empty_title'] ?? 'Belum Ada Kasus Diagnosa' }}</p>
                            <p id="roleChartEmptyDesc" class="text-[11px] text-slate-400 mt-0.5 max-w-[260px] mx-auto">{{ $chartConfig['empty_desc'] ?? 'Diagnosa dokter saat pemeriksaan medis santri akan otomatis terpetakan di sini.' }}</p>
                        </div>
                    </div>

                    <div class="pt-3 mt-4 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                        <span>Klasifikasi Standar ICD-10 WHO</span>
                        <span class="font-bold text-slate-600 font-mono">{{ count($chartConfig['items'] ?? $topDiagnosa ?? []) }} Diagnosa Terdata</span>
                    </div>
                </div>

                <!-- Card 2: Distribusi Disposisi Medis & Outcome Pasien + Tindakan Klinis -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 md:p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-600 animate-pulse"></span>
                                    <span>Distribusi Disposisi & Tindakan Medis</span>
                                </h2>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Outcome keputusan klinis dokter & prosedur medis yang diberikan
                                </p>
                            </div>
                            <a href="{{ route('rekam-medis.index') }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-800 flex items-center gap-1 group transition-colors">
                                <span>Rekam Medis</span>
                                <span class="group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                            </a>
                        </div>

                        <div id="containerPieDisposisi" class="{{ count($secondaryChartConfig['items'] ?? []) > 0 ? 'block' : 'hidden' }} pt-4">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
                                <div class="sm:col-span-5 relative h-56 w-full flex items-center justify-center">
                                    <canvas id="chartPieDisposisi"></canvas>
                                </div>
                                <div id="disposisiLegendList" class="sm:col-span-7 space-y-2 max-h-56 overflow-y-auto pr-1">
                                    <!-- Populated dynamically via JS -->
                                </div>
                            </div>
                        </div>

                        <div id="emptyPieDisposisi" class="{{ count($secondaryChartConfig['items'] ?? []) > 0 ? 'hidden' : 'block' }} text-center py-8">
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <p class="text-xs font-bold text-slate-800">Belum Ada Catatan Disposisi</p>
                            <p class="text-[11px] text-slate-400 mt-0.5 max-w-[260px] mx-auto">Keputusan klinis saat pemeriksaan dokter akan otomatis terpetakan di sini.</p>
                        </div>
                    </div>

                    <!-- Mini Strip: Top Tindakan Medis Dilakukan -->
                    <div class="pt-3 mt-4 border-t border-slate-100">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-bold text-slate-600 uppercase tracking-wider flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                Prosedur Tindakan Medis
                            </span>
                            <a href="{{ route('tindakan.index') }}" class="text-[10px] font-semibold text-blue-600 hover:text-blue-800">
                                Katalog Tindakan &rarr;
                            </a>
                        </div>
                        <div id="topTindakanBadges" class="flex flex-wrap gap-1.5">
                            @forelse($topTindakanMedis ?? ($secondaryChartConfig['topTindakan'] ?? []) as $tnd)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80 text-[11px] font-semibold text-slate-700">
                                    <span>{{ $tnd['nama'] }}</span>
                                    <span class="font-mono font-bold text-blue-600 bg-blue-50 px-1.5 py-0.2 rounded text-[10px]">{{ $tnd['total'] }}x</span>
                                </span>
                            @empty
                                <span class="text-[11px] text-slate-400 italic">Belum ada catatan prosedur tindakan.</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @else
            {{-- Single Chart for Other Roles (Apoteker, Kasir, Pendaftaran, AdminData) --}}
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600 animate-pulse"></span>
                        <span id="roleChartTitle">{{ $chartConfig['title'] ?? 'Trend Diagnosa Penyakit (Top ICD-10)' }}</span>
                    </h2>
                    <p id="roleChartSubtitle" class="text-xs text-slate-500 mt-0.5">
                        {{ $chartConfig['subtitle'] ?? 'Distribusi kasus medis dan morbiditas santri terbanyak di Poskestren' }}
                    </p>
                </div>

                <div class="flex items-center flex-wrap gap-2">
                    {{-- Selector Jenis Diagram: Donat, Pie, Batang Horizontal, Batang Vertikal --}}
                    <div class="inline-flex items-center p-1 bg-slate-100/90 rounded-xl border border-slate-200/80 text-xs">
                        <button type="button" id="btn-pie-doughnut" onclick="setPieChartType('doughnut')" title="Diagram Donat"
                            class="px-2.5 py-1 rounded-lg font-bold transition-all bg-white text-blue-700 shadow-2xs flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                            <span class="text-[11px]">Donat</span>
                        </button>
                        <button type="button" id="btn-pie-pie" onclick="setPieChartType('pie')" title="Diagram Lingkaran (Pie)"
                            class="px-2.5 py-1 rounded-lg font-bold transition-all text-slate-600 hover:text-slate-900 flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/></svg>
                            <span class="text-[11px]">Pie</span>
                        </button>
                        <button type="button" id="btn-pie-horizontal" onclick="setPieChartType('horizontalBar')" title="Diagram Batang Mendatar"
                            class="px-2.5 py-1 rounded-lg font-bold transition-all text-slate-600 hover:text-slate-900 flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h14"/></svg>
                            <span class="text-[11px]">Batang H</span>
                        </button>
                        <button type="button" id="btn-pie-vertical" onclick="setPieChartType('verticalBar')" title="Diagram Batang Tegak"
                            class="px-2.5 py-1 rounded-lg font-bold transition-all text-slate-600 hover:text-slate-900 flex items-center gap-1.5 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 20V10m-6 10V4m-6 16v-6"/></svg>
                            <span class="text-[11px]">Batang V</span>
                        </button>
                    </div>

                    @if(!empty($chartConfig['action_url']) && !empty($chartConfig['action_label']))
                    <a id="roleChartActionLink" href="{{ $chartConfig['action_url'] }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 flex items-center gap-1 group transition-colors ml-1">
                        <span id="roleChartActionLabel">{{ $chartConfig['action_label'] }}</span>
                        <span class="group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>
                    @else
                    <a id="roleChartActionLink" href="{{ route('laporan.top-penyakit') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 flex items-center gap-1 group transition-colors ml-1">
                        <span id="roleChartActionLabel">Laporan Lengkap</span>
                        <span class="group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>
                    @endif
                </div>
            </div>

            <!-- Card Trend Diagnosa / Demografi dengan Dynamic Chart -->
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 md:p-6 shadow-sm">
                <div id="containerPieDiagnosa" class="{{ count($chartConfig['items'] ?? $topDiagnosa ?? []) > 0 ? 'block' : 'hidden' }}">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                        <!-- Canvas Dynamic Chart (Donat, Pie, Batang H, Batang V) -->
                        <div class="lg:col-span-6 relative min-h-[300px] h-72 sm:h-80 w-full flex items-center justify-center">
                            <canvas id="chartPieDiagnosa"></canvas>
                        </div>

                        <!-- Legend Items List -->
                        <div id="diagnosaLegendList" class="lg:col-span-6 space-y-2 max-h-80 overflow-y-auto pr-2">
                            <!-- Populated dynamically via JS -->
                        </div>
                    </div>
                </div>

                <!-- Empty State if no items -->
                <div id="emptyPieDiagnosa" class="{{ count($chartConfig['items'] ?? $topDiagnosa ?? []) > 0 ? 'hidden' : 'block' }} text-center py-10">
                    <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-500 flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/>
                        </svg>
                    </div>
                    <p id="roleChartEmptyTitle" class="text-xs font-bold text-slate-800">{{ $chartConfig['empty_title'] ?? 'Belum Ada Data' }}</p>
                    <p id="roleChartEmptyDesc" class="text-[11px] text-slate-400 mt-1 max-w-[280px] mx-auto">{{ $chartConfig['empty_desc'] ?? 'Data aktivitas akan otomatis terpetakan di sini.' }}</p>
                </div>
            </div>
        @endif
    </div>
    @endif

    <!-- SECTION TABEL AKTIVITAS SPESIFIK MULTI-ROLE -->
    <div class="mt-8 space-y-6">
        @if(!empty($viewPartial) && view()->exists($viewPartial))
            @include($viewPartial)
        @elseif(($roleGroup ?? 'admin') === 'medis')
            @include('dashboard.partials.activity_medis')
        @elseif(($roleGroup ?? 'admin') === 'apoteker')
            @include('dashboard.partials.activity_apoteker')
        @elseif(($roleGroup ?? 'admin') === 'kasir')
            @include('dashboard.partials.activity_kasir')
        @elseif(($roleGroup ?? 'admin') === 'pendaftaran')
            @include('dashboard.partials.activity_pendaftaran')
        @elseif(($roleGroup ?? 'admin') === 'admindata')
            @include('dashboard.partials.activity_admindata')
        @else
            @include('dashboard.partials.activity_admin')
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    let chartTrend = null;
    let chartPie = null;
    let chartPieDisposisi = null;
    let currentChartType = 'line';
    let currentPieChartType = 'doughnut';
    let currentDemografiDimension = 'sekolah';
    let currentTrendData = @json($trendData);
    const datasetVisibility = [true, true, true, true, true];

    // Palet Warna Kaya, Beragam, Harmonis & Cerah (32 Warna Unik Berbeda per Item)
    const piePalette = [
        '#2563EB', // Blue 600
        '#10B981', // Emerald 500
        '#F59E0B', // Amber 500
        '#8B5CF6', // Violet 500
        '#EC4899', // Pink 500
        '#06B6D4', // Cyan 500
        '#6366F1', // Indigo 500
        '#14B8A6', // Teal 500
        '#F97316', // Orange 500
        '#84CC16', // Lime 500
        '#E11D48', // Rose 600
        '#0284C7', // Sky 600
        '#D97706', // Amber 600
        '#7C3AED', // Violet 600
        '#059669', // Emerald 600
        '#DB2777', // Pink 600
        '#4F46E5', // Indigo 600
        '#0D9488', // Teal 600
        '#EA580C', // Orange 600
        '#65A30D', // Lime 600
        '#BE123C', // Rose 700
        '#1D4ED8', // Blue 700
        '#0891B2', // Cyan 600
        '#9333EA', // Purple 600
        '#16A34A', // Green 600
        '#C026D3', // Fuchsia 600
        '#3B82F6', // Blue 500
        '#34D399', // Emerald 400
        '#A855F7', // Purple 500
        '#FB923C', // Orange 400
        '#38BDF8', // Sky 400
        '#475569'  // Slate 600
    ];

    const disposisiPalette = [
        '#10B981', // Emerald - Rawat Jalan
        '#F59E0B', // Amber - Rawat Inap
        '#8B5CF6', // Purple - Izin Pulang
        '#EF4444', // Rose - Rujukan RS
        '#3B82F6', // Blue - Lainnya
    ];

    const legendConfig = [
        { id: 'legend-btn-0', activeClass: 'border-emerald-200 bg-emerald-50 hover:bg-emerald-100/80 text-emerald-800' },
        { id: 'legend-btn-1', activeClass: 'border-blue-200 bg-blue-50 hover:bg-blue-100/80 text-blue-800' },
        { id: 'legend-btn-2', activeClass: 'border-amber-200 bg-amber-50 hover:bg-amber-100/80 text-amber-800' },
        { id: 'legend-btn-3', activeClass: 'border-purple-200 bg-purple-50 hover:bg-purple-100/80 text-purple-800' },
        { id: 'legend-btn-4', activeClass: 'border-rose-200 bg-rose-50 hover:bg-rose-100/80 text-rose-800' }
    ];

    document.addEventListener('DOMContentLoaded', function() {
        renderChart(currentTrendData);
        renderPieChart(getActiveDiagnosaList(), currentPieChartType);
        if (currentTrendData.secondaryChartConfig && currentTrendData.secondaryChartConfig.items) {
            renderSecondaryPieChart(currentTrendData.secondaryChartConfig.items, currentTrendData.secondaryChartConfig.topTindakan || @json($topTindakanMedis ?? []));
        } else if (@json(!empty($secondaryChartConfig))) {
            renderSecondaryPieChart(@json($secondaryChartConfig['items'] ?? []), @json($topTindakanMedis ?? []));
        }
    });

    function getActiveDiagnosaList() {
        if (!currentTrendData || !currentTrendData.chartConfig) {
            return @json($chartConfig['items'] ?? $topDiagnosa ?? []);
        }
        return currentTrendData.chartConfig.items || currentTrendData.topDiagnosa || [];
    }

    function setPieChartType(type) {
        if (!['doughnut', 'pie', 'horizontalBar', 'verticalBar'].includes(type)) return;
        currentPieChartType = type;

        const buttons = {
            doughnut: document.getElementById('btn-pie-doughnut'),
            pie: document.getElementById('btn-pie-pie'),
            horizontalBar: document.getElementById('btn-pie-horizontal'),
            verticalBar: document.getElementById('btn-pie-vertical')
        };

        Object.keys(buttons).forEach(k => {
            const el = buttons[k];
            if (el) {
                if (k === type) {
                    el.className = 'px-2.5 py-1 rounded-lg font-bold transition-all bg-white text-blue-700 shadow-2xs flex items-center gap-1.5 cursor-pointer';
                } else {
                    el.className = 'px-2.5 py-1 rounded-lg font-bold transition-all text-slate-600 hover:text-slate-900 flex items-center gap-1.5 cursor-pointer';
                }
            }
        });

        renderPieChart(getActiveDiagnosaList(), currentPieChartType);
    }

    function renderPieChart(diagnosaList, chartType = currentPieChartType) {
        const canvas = document.getElementById('chartPieDiagnosa');
        const container = document.getElementById('containerPieDiagnosa');
        const emptyState = document.getElementById('emptyPieDiagnosa');
        const legendList = document.getElementById('diagnosaLegendList');

        if (!canvas || !container || !emptyState) return;

        if (!Array.isArray(diagnosaList) || diagnosaList.length === 0) {
            container.classList.add('hidden');
            emptyState.classList.remove('hidden');
            if (chartPie) {
                chartPie.destroy();
                chartPie = null;
            }
            return;
        }

        container.classList.remove('hidden');
        emptyState.classList.add('hidden');

        if (chartPie) {
            chartPie.destroy();
            chartPie = null;
        }

        const labels = diagnosaList.map(d => d.nama);
        const dataValues = diagnosaList.map(d => Number(d.total));
        // SETIAP ITEM MEMILIKI WARNA INDEPENDEN BERBEDA DARI PALET KAYA
        const backgroundColors = diagnosaList.map((_, idx) => piePalette[idx % piePalette.length]);
        const ctx = canvas.getContext('2d');
        const unitLabel = (currentTrendData && currentTrendData.chartConfig && currentTrendData.chartConfig.unit)
            ? currentTrendData.chartConfig.unit
            : 'santri';

        if (chartType === 'horizontalBar' || chartType === 'verticalBar') {
            const isHorizontal = (chartType === 'horizontalBar');
            chartPie = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: unitLabel.charAt(0).toUpperCase() + unitLabel.slice(1),
                        data: dataValues,
                        backgroundColor: backgroundColors,
                        borderColor: backgroundColors,
                        borderWidth: 1.5,
                        borderRadius: 6,
                        borderSkipped: false,
                        maxBarThickness: isHorizontal ? 24 : 32
                    }]
                },
                options: {
                    indexAxis: isHorizontal ? 'y' : 'x',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleColor: '#ffffff',
                            bodyColor: '#f8fafc',
                            borderColor: '#334155',
                            borderWidth: 1,
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function(context) {
                                    const val = isHorizontal ? (context.parsed.x || 0) : (context.parsed.y || 0);
                                    const total = dataValues.reduce((a, b) => a + b, 0);
                                    const pct = total > 0 ? Math.round((val / total) * 1000) / 10 : 0;
                                    return ` ${val.toLocaleString()} ${unitLabel} (${pct}%)`;
                                }
                            }
                        }
                    },
                    scales: isHorizontal ? {
                        x: {
                            beginAtZero: true,
                            grid: { color: 'rgba(226, 232, 240, 0.6)' },
                            ticks: { precision: 0, font: { family: 'inherit', size: 11 } }
                        },
                        y: {
                            grid: { display: false },
                            ticks: {
                                font: { family: 'inherit', weight: 'bold', size: 11 },
                                callback: function(val, index) {
                                    const lbl = this.getLabelForValue(index);
                                    return lbl && lbl.length > 18 ? lbl.substring(0, 16) + '...' : lbl;
                                }
                            }
                        }
                    } : {
                        x: {
                            grid: { display: false },
                            ticks: {
                                font: { family: 'inherit', weight: '600', size: 10 },
                                maxRotation: 40,
                                minRotation: 0,
                                callback: function(val, index) {
                                    const lbl = this.getLabelForValue(index);
                                    return lbl && lbl.length > 12 ? lbl.substring(0, 10) + '...' : lbl;
                                }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(226, 232, 240, 0.6)' },
                            ticks: { precision: 0, font: { family: 'inherit', size: 11 } }
                        }
                    }
                }
            });
        } else {
            // Doughnut or Pie
            chartPie = new Chart(ctx, {
                type: chartType,
                data: {
                    labels: labels,
                    datasets: [{
                        data: dataValues,
                        backgroundColor: backgroundColors,
                        borderColor: '#ffffff',
                        borderWidth: 2.5,
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: chartType === 'doughnut' ? '64%' : 0,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleColor: '#ffffff',
                            bodyColor: '#f8fafc',
                            borderColor: '#334155',
                            borderWidth: 1,
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function(context) {
                                    const val = context.parsed || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const pct = total > 0 ? Math.round((val / total) * 1000) / 10 : 0;
                                    return ` ${val.toLocaleString()} ${unitLabel} (${pct}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }

        // Render sleek legend breakdown below
        if (legendList) {
            legendList.innerHTML = diagnosaList.map((item, idx) => {
                const color = piePalette[idx % piePalette.length];
                return `
                    <div class="flex items-center justify-between text-xs py-2 px-2.5 hover:bg-slate-50/80 rounded-xl transition-all">
                        <div class="flex items-center gap-2.5 min-w-0 pr-2">
                            <span class="w-3 h-3 rounded-md shrink-0 shadow-2xs" style="background-color: ${color}"></span>
                            <div class="truncate">
                                <span class="font-bold text-slate-800 text-xs truncate block" title="${item.nama}">${item.nama}</span>
                                <span class="text-[10px] text-slate-400 font-medium">${item.kode && item.kode !== '-' ? item.kode : 'Demografi'}</span>
                            </div>
                        </div>
                        <div class="text-right shrink-0 flex items-center gap-2">
                            <span class="font-black text-slate-900 font-mono text-xs">${Number(item.total).toLocaleString()}</span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-mono">${item.persentase}%</span>
                        </div>
                    </div>
                `;
            }).join('');
        }
    }

    function renderSecondaryPieChart(disposisiList, topTindakanList) {
        const canvas = document.getElementById('chartPieDisposisi');
        const container = document.getElementById('containerPieDisposisi');
        const emptyState = document.getElementById('emptyPieDisposisi');
        const legendList = document.getElementById('disposisiLegendList');
        const badgesContainer = document.getElementById('topTindakanBadges');

        if (!canvas || !container || !emptyState) return;

        if (!Array.isArray(disposisiList) || disposisiList.length === 0) {
            container.classList.add('hidden');
            emptyState.classList.remove('hidden');
            if (chartPieDisposisi) {
                chartPieDisposisi.destroy();
                chartPieDisposisi = null;
            }
            return;
        }

        container.classList.remove('hidden');
        emptyState.classList.add('hidden');

        if (chartPieDisposisi) {
            chartPieDisposisi.destroy();
            chartPieDisposisi = null;
        }

        const labels = disposisiList.map(d => d.nama);
        const dataValues = disposisiList.map(d => Number(d.total));
        const backgroundColors = disposisiList.map((_, idx) => disposisiPalette[idx % disposisiPalette.length]);

        const ctx = canvas.getContext('2d');
        chartPieDisposisi = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: dataValues,
                    backgroundColor: backgroundColors,
                    borderColor: '#ffffff',
                    borderWidth: 2.5,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#ffffff',
                        bodyColor: '#f8fafc',
                        borderColor: '#334155',
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                const val = context.parsed || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const pct = total > 0 ? Math.round((val / total) * 1000) / 10 : 0;
                                return ` ${val} pasien (${pct}%)`;
                            }
                        }
                    }
                }
            }
        });

        if (legendList) {
            legendList.innerHTML = disposisiList.map((item, idx) => {
                const color = disposisiPalette[idx % disposisiPalette.length];
                return `
                    <div class="flex items-center justify-between text-xs py-1.5 hover:bg-slate-50/80 rounded-lg px-2 transition-colors">
                        <div class="flex items-center gap-2 min-w-0 pr-2">
                            <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" style="background-color: ${color}"></span>
                            <span class="font-bold text-slate-800 text-xs truncate block" title="${item.nama}">${item.nama}</span>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <span class="font-black text-slate-900 font-mono text-xs">${item.total}</span>
                            <span class="text-[10px] text-slate-400 font-medium ml-1">(${item.persentase}%)</span>
                        </div>
                    </div>
                `;
            }).join('');
        }

        if (badgesContainer && Array.isArray(topTindakanList) && topTindakanList.length > 0) {
            badgesContainer.innerHTML = topTindakanList.map(tnd => `
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200/80 text-[11px] font-semibold text-slate-700">
                    <span>${tnd.nama}</span>
                    <span class="font-mono font-bold text-blue-600 bg-blue-50 px-1.5 py-0.2 rounded text-[10px]">${tnd.total}x</span>
                </span>
            `).join('');
        }
    }

    function setChartType(type) {
        if (type !== 'line' && type !== 'bar') return;
        currentChartType = type;

        const btnLine = document.getElementById('btn-chart-line');
        const btnBar = document.getElementById('btn-chart-bar');
        if (btnLine && btnBar) {
            if (type === 'line') {
                btnLine.className = 'px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all bg-white text-blue-700 shadow-sm flex items-center gap-1.5 cursor-pointer';
                btnBar.className = 'px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all text-slate-600 hover:text-slate-900 flex items-center gap-1.5 cursor-pointer';
            } else {
                btnBar.className = 'px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all bg-white text-blue-700 shadow-sm flex items-center gap-1.5 cursor-pointer';
                btnLine.className = 'px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all text-slate-600 hover:text-slate-900 flex items-center gap-1.5 cursor-pointer';
            }
        }

        renderChart(currentTrendData);
    }

    function toggleDataset(index) {
        if (!chartTrend || index < 0 || index > 4) return;
        datasetVisibility[index] = !datasetVisibility[index];
        chartTrend.setDatasetVisibility(index, datasetVisibility[index]);
        chartTrend.update();
        updateLegendUI(index, datasetVisibility[index]);
    }

    function updateLegendUI(index, isVisible) {
        const btn = document.getElementById(`legend-btn-${index}`);
        if (!btn) return;
        const cfg = legendConfig[index];
        if (isVisible) {
            btn.className = `legend-btn inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border ${cfg.activeClass} font-bold text-xs shadow-2xs transition-all cursor-pointer`;
        } else {
            btn.className = 'legend-btn inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-300 bg-slate-100 text-slate-400 opacity-50 line-through font-semibold text-xs transition-all cursor-pointer';
        }
    }

    function resetAllDatasets() {
        if (!chartTrend) return;
        for (let i = 0; i < 5; i++) {
            datasetVisibility[i] = true;
            chartTrend.setDatasetVisibility(i, true);
            updateLegendUI(i, true);
        }
        chartTrend.update();
    }

    function renderChart(data) {
        const canvas = document.getElementById('chartTrendKunjungan');
        if (!canvas) return;

        if (chartTrend) {
            chartTrend.destroy();
            chartTrend = null;
        }

        const ctx = canvas.getContext('2d');
        const gradientTotal = ctx.createLinearGradient(0, 0, 0, 300);
        gradientTotal.addColorStop(0, 'rgba(16, 185, 129, 0.22)');
        gradientTotal.addColorStop(1, 'rgba(16, 185, 129, 0.00)');

        const isLongInit = data.labels.length > 20;
        const isVeryLongInit = data.labels.length > 60;
        const initRadius = isVeryLongInit ? 0 : (isLongInit ? 2 : 4);

        const rawRJ = data.dataRawatJalanMurni || data.dataPulangAsrama || [];
        const rawInap = data.dataAlihRawatInap || data.dataRawatInap || [];
        const rawPulang = data.dataIzinPulang || data.dataPulang || [];
        const rawRujuk = data.dataRujukan || data.dataPulangRujuk || [];

        let datasets = [];

        if (currentChartType === 'line') {
            datasets = [
                {
                    label: 'Total Kunjungan',
                    data: data.dataTotal,
                    borderColor: '#10B981',
                    backgroundColor: gradientTotal,
                    fill: true,
                    borderWidth: 3,
                    pointStyle: 'circle',
                    pointRadius: initRadius,
                    pointHoverRadius: 7,
                    pointBackgroundColor: '#10B981',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    tension: 0.35,
                    order: 1,
                    hidden: !datasetVisibility[0]
                },
                {
                    label: 'Rawat Jalan Murni',
                    data: rawRJ,
                    borderColor: '#2563EB',
                    backgroundColor: 'transparent',
                    borderWidth: 2.5,
                    pointStyle: 'rect',
                    pointRadius: initRadius ? initRadius + 0.5 : 0,
                    pointHoverRadius: 7,
                    pointBackgroundColor: '#2563EB',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    tension: 0.35,
                    order: 2,
                    hidden: !datasetVisibility[1]
                },
                {
                    label: 'Alih Rawat Inap',
                    data: rawInap,
                    borderColor: '#D97706',
                    backgroundColor: 'transparent',
                    borderDash: [5, 4],
                    borderWidth: 2.5,
                    pointStyle: 'rectRot',
                    pointRadius: initRadius ? initRadius + 1.5 : 0,
                    pointHoverRadius: 8,
                    pointBackgroundColor: '#D97706',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    tension: 0.35,
                    order: 3,
                    hidden: !datasetVisibility[2]
                },
                {
                    label: 'Izin Pulang ke Rumah',
                    data: rawPulang,
                    borderColor: '#7C3AED',
                    backgroundColor: 'transparent',
                    borderDash: [2.5, 2.5],
                    borderWidth: 2.5,
                    pointStyle: 'triangle',
                    pointRadius: initRadius ? initRadius + 1.5 : 0,
                    pointHoverRadius: 8,
                    pointBackgroundColor: '#7C3AED',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    tension: 0.35,
                    order: 4,
                    hidden: !datasetVisibility[3]
                },
                {
                    label: 'Rujukan RS',
                    data: rawRujuk,
                    borderColor: '#DC2626',
                    backgroundColor: 'transparent',
                    borderDash: [8, 3, 2, 3],
                    borderWidth: 2.5,
                    pointStyle: 'crossRot',
                    pointRadius: initRadius ? initRadius + 2.5 : 0,
                    pointHoverRadius: 9,
                    pointBackgroundColor: '#DC2626',
                    pointBorderColor: '#DC2626',
                    pointBorderWidth: 2.5,
                    tension: 0.35,
                    order: 5,
                    hidden: !datasetVisibility[4]
                }
            ];
        } else {
            // Grouped Bar Mode: eliminates overlapping lines entirely
            datasets = [
                {
                    label: 'Total Kunjungan',
                    data: data.dataTotal,
                    backgroundColor: 'rgba(16, 185, 129, 0.85)',
                    borderColor: '#10B981',
                    borderWidth: 1.5,
                    borderRadius: 4,
                    hidden: !datasetVisibility[0]
                },
                {
                    label: 'Rawat Jalan Murni',
                    data: rawRJ,
                    backgroundColor: 'rgba(37, 99, 235, 0.85)',
                    borderColor: '#2563EB',
                    borderWidth: 1.5,
                    borderRadius: 4,
                    hidden: !datasetVisibility[1]
                },
                {
                    label: 'Alih Rawat Inap',
                    data: rawInap,
                    backgroundColor: 'rgba(217, 119, 6, 0.85)',
                    borderColor: '#D97706',
                    borderWidth: 1.5,
                    borderRadius: 4,
                    hidden: !datasetVisibility[2]
                },
                {
                    label: 'Izin Pulang ke Rumah',
                    data: rawPulang,
                    backgroundColor: 'rgba(124, 58, 237, 0.85)',
                    borderColor: '#7C3AED',
                    borderWidth: 1.5,
                    borderRadius: 4,
                    hidden: !datasetVisibility[3]
                },
                {
                    label: 'Rujukan RS',
                    data: rawRujuk,
                    backgroundColor: 'rgba(220, 38, 38, 0.85)',
                    borderColor: '#DC2626',
                    borderWidth: 1.5,
                    borderRadius: 4,
                    hidden: !datasetVisibility[4]
                }
            ];
        }

        chartTrend = new Chart(ctx, {
            type: currentChartType,
            data: {
                labels: data.labels,
                datasets: datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#ffffff',
                        bodyColor: '#f8fafc',
                        borderColor: '#334155',
                        borderWidth: 1,
                        usePointStyle: true,
                        titleFont: {
                            family: 'Plus Jakarta Sans, sans-serif',
                            size: 12,
                            weight: 'bold'
                        },
                        bodyFont: {
                            family: 'Plus Jakarta Sans, sans-serif',
                            size: 11
                        },
                        padding: 10,
                        cornerRadius: 8,
                        boxPadding: 4,
                        callbacks: {
                            title: function(items) {
                                if (items.length > 0) {
                                    const idx = items[0].dataIndex;
                                    return (data.fullDates && data.fullDates[idx]) ? data.fullDates[idx] : items[0].label;
                                }
                                return '';
                            },
                            label: function(context) {
                                const datasetLabel = context.dataset.label || '';
                                const value = context.parsed.y !== undefined ? context.parsed.y : (context.parsed || 0);
                                return ` ${datasetLabel}: ${value} pasien`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false
                        },
                        ticks: {
                            font: {
                                family: 'Plus Jakarta Sans, sans-serif',
                                size: 11
                            },
                            color: '#64748b'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax: 5,
                        grid: {
                            color: 'rgba(226, 232, 240, 0.8)',
                            drawBorder: false
                        },
                        ticks: {
                            precision: 0,
                            font: {
                                family: 'Plus Jakarta Sans, sans-serif',
                                size: 11
                            },
                            color: '#64748b'
                        }
                    }
                }
            }
        });
    }

    function toggleCustomDateForm() {
        const formContainer = document.getElementById('containerCustomDate');
        if (formContainer.classList.contains('hidden')) {
            formContainer.classList.remove('hidden');
            setActiveButton('custom');
        } else {
            formContainer.classList.add('hidden');
        }
    }

    function setActiveButton(periode) {
        document.querySelectorAll('.btn-filter-periode').forEach(btn => {
            btn.classList.remove('bg-white', 'text-blue-700', 'shadow-sm');
            btn.classList.add('text-slate-600');
        });
        const mappedPeriode = (periode === 'mingguan') ? 'minggu_ini' : ((periode === 'bulanan') ? 'bulan_ini' : periode);
        const activeBtn = document.getElementById('btn-periode-' + mappedPeriode);
        if (activeBtn) {
            activeBtn.classList.add('bg-white', 'text-blue-700', 'shadow-sm');
            activeBtn.classList.remove('text-slate-600');
        }
    }

    function gantiPeriode(periode) {
        document.getElementById('containerCustomDate').classList.add('hidden');
        setActiveButton(periode);
        fetchTrendData(`periode=${periode}`);
    }

    function submitCustomDate(e) {
        e.preventDefault();
        const start = document.getElementById('inputTanggalAwal').value;
        const end = document.getElementById('inputTanggalAkhir').value;
        if (!start || !end) return;
        setActiveButton('custom');
        fetchTrendData(`periode=custom&tanggal_awal=${start}&tanggal_akhir=${end}`);
    }

    function fetchTrendData(queryString) {
        const overlay = document.getElementById('chartLoadingOverlay');
        if (overlay) overlay.classList.remove('hidden');

        fetch(`{{ route('dashboard') }}?${queryString}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(res => {
            if (res.success && res.data) {
                updateChartAndUI(res.data);
                const newUrl = `{{ route('dashboard') }}?${queryString}`;
                window.history.pushState({ path: newUrl }, '', newUrl);
            }
        })
        .catch(err => {
            console.error('Gagal memuat data tren:', err);
        })
        .finally(() => {
            if (overlay) overlay.classList.add('hidden');
        });
    }

    function updateChartAndUI(d) {
        currentTrendData = d;
        renderChart(d);

        // Update Dynamic Role Chart Header & UI if provided
        if (d.chartConfig) {
            const titleEl = document.getElementById('roleChartTitle');
            const subtitleEl = document.getElementById('roleChartSubtitle');
            const labelEl = document.getElementById('roleChartActionLabel');
            const linkEl = document.getElementById('roleChartActionLink');
            const emptyTitleEl = document.getElementById('roleChartEmptyTitle');
            const emptyDescEl = document.getElementById('roleChartEmptyDesc');

            if (titleEl && d.chartConfig.title) titleEl.innerText = d.chartConfig.title;
            if (subtitleEl && d.chartConfig.subtitle) subtitleEl.innerText = d.chartConfig.subtitle;
            if (labelEl && d.chartConfig.action_label) labelEl.innerText = d.chartConfig.action_label;
            if (linkEl && d.chartConfig.action_url) linkEl.href = d.chartConfig.action_url;
            if (emptyTitleEl && d.chartConfig.empty_title) emptyTitleEl.innerText = d.chartConfig.empty_title;
            if (emptyDescEl && d.chartConfig.empty_desc) emptyDescEl.innerText = d.chartConfig.empty_desc;
        }

        // Update Pie/Doughnut Chart
        if (d.topDiagnosa || (d.chartConfig && d.chartConfig.items)) {
            renderPieChart(getActiveDiagnosaList(), currentPieChartType);
        }
        if (d.secondaryChartConfig && d.secondaryChartConfig.items) {
            renderSecondaryPieChart(d.secondaryChartConfig.items, d.secondaryChartConfig.topTindakan || []);
        }

        // Update Date range label
        const labelPeriode = document.getElementById('labelPeriodeTerpilih');
        if (labelPeriode) {
            labelPeriode.innerText = `${d.startDateFormatted} - ${d.endDateFormatted}`;
        }

        // Update KPI summary cards
        if (document.getElementById('kpiTotalKunjungan')) document.getElementById('kpiTotalKunjungan').innerText = Number(d.summary.total_kunjungan).toLocaleString('id-ID');

        // Rawat Jalan Murni
        const valRJMurni = d.summary.total_rawat_jalan_murni ?? d.summary.total_pulang_asrama ?? 0;
        const pctRJMurni = d.summary.persen_rawat_jalan_murni ?? d.summary.persen_pulang_asrama ?? 0;
        if (document.getElementById('kpiRawatJalanMurni')) document.getElementById('kpiRawatJalanMurni').innerText = Number(valRJMurni).toLocaleString('id-ID');
        if (document.getElementById('kpiPersenRawatJalanMurni')) document.getElementById('kpiPersenRawatJalanMurni').innerText = `${pctRJMurni}%`;
        if (document.getElementById('kpiPulangAsrama')) document.getElementById('kpiPulangAsrama').innerText = Number(valRJMurni).toLocaleString('id-ID');
        if (document.getElementById('kpiPersenPulangAsrama')) document.getElementById('kpiPersenPulangAsrama').innerText = `${pctRJMurni}%`;
        if (document.getElementById('kpiRawatJalan')) document.getElementById('kpiRawatJalan').innerText = Number(valRJMurni).toLocaleString('id-ID');
        if (document.getElementById('kpiPersenRJ')) document.getElementById('kpiPersenRJ').innerText = `${pctRJMurni}%`;

        // Alih Rawat Inap
        const valInap = d.summary.total_alih_rawat_inap ?? d.summary.total_rawat_inap ?? 0;
        const pctInap = d.summary.persen_alih_rawat_inap ?? d.summary.persen_ri ?? 0;
        if (document.getElementById('kpiAlihRawatInap')) document.getElementById('kpiAlihRawatInap').innerText = Number(valInap).toLocaleString('id-ID');
        if (document.getElementById('kpiPersenAlihRawatInap')) document.getElementById('kpiPersenAlihRawatInap').innerText = `${pctInap}%`;
        if (document.getElementById('kpiRawatInap')) document.getElementById('kpiRawatInap').innerText = Number(valInap).toLocaleString('id-ID');
        if (document.getElementById('kpiPersenRI')) document.getElementById('kpiPersenRI').innerText = `${pctInap}%`;

        // Izin Pulang ke Rumah
        const valPulang = d.summary.total_izin_pulang ?? d.summary.total_pulang ?? 0;
        const pctPulang = d.summary.persen_izin_pulang ?? d.summary.persen_pulang ?? 0;
        if (document.getElementById('kpiIzinPulang')) document.getElementById('kpiIzinPulang').innerText = Number(valPulang).toLocaleString('id-ID');
        if (document.getElementById('kpiPersenIzinPulang')) document.getElementById('kpiPersenIzinPulang').innerText = `${pctPulang}%`;
        if (document.getElementById('kpiPulang')) document.getElementById('kpiPulang').innerText = Number(valPulang).toLocaleString('id-ID');
        if (document.getElementById('kpiPersenPulang')) document.getElementById('kpiPersenPulang').innerText = `${pctPulang}%`;

        // Rujukan RS / Faskes Luar
        const valRujuk = d.summary.total_rujukan ?? d.summary.total_pulang_rujuk ?? 0;
        const pctRujuk = d.summary.persen_rujukan ?? d.summary.persen_pulang_rujuk ?? 0;
        if (document.getElementById('kpiRujukanRS')) document.getElementById('kpiRujukanRS').innerText = Number(valRujuk).toLocaleString('id-ID');
        if (document.getElementById('kpiPersenRujukanRS')) document.getElementById('kpiPersenRujukanRS').innerText = `${pctRujuk}%`;
        if (document.getElementById('kpiPulangRujuk')) document.getElementById('kpiPulangRujuk').innerText = Number(valRujuk).toLocaleString('id-ID');
        if (document.getElementById('kpiPersenPulangRujuk')) document.getElementById('kpiPersenPulangRujuk').innerText = `${pctRujuk}%`;

        // Rata-rata & Puncak
        if (document.getElementById('kpiRataRata')) document.getElementById('kpiRataRata').innerText = d.summary.rata_rata_harian;
        if (document.getElementById('kpiPuncak')) document.getElementById('kpiPuncak').innerText = d.summary.puncak_kunjungan;
        if (document.getElementById('kpiHariPuncak')) document.getElementById('kpiHariPuncak').innerText = d.summary.hari_puncak;
        if (document.getElementById('kpiKeteranganPeriode')) document.getElementById('kpiKeteranganPeriode').innerText = d.summary.keterangan_periode || `Dalam ${d.summary.jumlah_hari} hari terpilih`;
        if (document.getElementById('kpiSatuanRataRata')) document.getElementById('kpiSatuanRataRata').innerText = (d.periode === 'tahun_ini') ? 'Pasien / bln' : 'Pasien / hr';

        // Update Top Asrama list
        const asramaContainer = document.getElementById('containerTopAsrama');
        if (asramaContainer && d.topAsrama) {
            if (d.topAsrama.length === 0) {
                asramaContainer.innerHTML = '<div class="py-4 text-center text-slate-400 text-xs">Belum ada catatan kunjungan asrama.</div>';
            } else {
                asramaContainer.innerHTML = d.topAsrama.map(asr => {
                    const pct = d.summary.total_kunjungan > 0 
                        ? Math.round((Number(asr.jumlah) / d.summary.total_kunjungan) * 1000) / 10 
                        : 0;
                    return `
                        <div>
                            <div class="flex justify-between text-[11px] mb-1">
                                <span class="font-bold text-slate-800 truncate max-w-[120px]">${asr.asrama}</span>
                                <span class="font-mono text-slate-600">${asr.jumlah} (${pct}%)</span>
                            </div>
                            <div class="w-full bg-slate-200/80 rounded-full h-1.5 overflow-hidden">
                                <div class="bg-blue-600 h-1.5 rounded-full" style="width: ${pct}%"></div>
                            </div>
                        </div>
                    `;
                }).join('');
            }
        }
    }
</script>
@endpush
