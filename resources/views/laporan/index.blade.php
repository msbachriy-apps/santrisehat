@extends('layouts.app')

@section('title', 'Laporan & Statistik Poskestren')

@section('content')
<div class="space-y-6">

    <!-- ============================================================
         1. HEADER & AKSI CEPAT
         ============================================================ -->
    <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Laporan &amp; Audit</span>
                <span>/</span>
                <span class="text-blue-600 font-medium">Laporan Rekapitulasi</span>
            </nav>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">
                Laporan &amp; Statistik Poskestren
            </h1>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('laporan.cetak', array_merge(request()->query(), ['start_date' => $startDate, 'end_date' => $endDate])) }}" target="_blank" 
               class="px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition shadow-xs flex items-center gap-2 cursor-pointer">
                <i class="bi bi-printer text-slate-600"></i>
                <span>Cetak Rekapitulasi</span>
            </a>

            <button type="button" onclick="bukaModalExportLaporan()"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/80 transition shadow-xs flex items-center gap-2 cursor-pointer">
                <i class="bi bi-file-earmark-spreadsheet text-emerald-600"></i>
                <span>Export Data CSV</span>
            </button>
        </div>
    </div>

    <!-- ============================================================
         2. FILTER PERIODE & KRITERIA
         ============================================================ -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs space-y-4">
        
        <!-- Preset Waktu Cepat -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="text-xs font-bold text-slate-700 me-2 flex items-center gap-1.5">
                    <i class="bi bi-funnel-fill text-blue-600"></i>
                    <span>Filter Periode Cepat:</span>
                </span>
                <a href="{{ route('laporan.index', array_merge(request()->except(['preset', 'start_date', 'end_date']), ['preset' => 'today'])) }}"
                   class="px-3 py-1 rounded-lg text-xs font-semibold transition-all {{ ($activePreset ?? '') === 'today' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Hari Ini
                </a>
                <a href="{{ route('laporan.index', array_merge(request()->except(['preset', 'start_date', 'end_date']), ['preset' => '7days'])) }}"
                   class="px-3 py-1 rounded-lg text-xs font-semibold transition-all {{ ($activePreset ?? '') === '7days' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    7 Hari Terakhir
                </a>
                <a href="{{ route('laporan.index', array_merge(request()->except(['preset', 'start_date', 'end_date']), ['preset' => 'this_month'])) }}"
                   class="px-3 py-1 rounded-lg text-xs font-semibold transition-all {{ ($activePreset ?? '') === 'this_month' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Bulan Ini
                </a>
                <a href="{{ route('laporan.index', array_merge(request()->except(['preset', 'start_date', 'end_date']), ['preset' => 'last_month'])) }}"
                   class="px-3 py-1 rounded-lg text-xs font-semibold transition-all {{ ($activePreset ?? '') === 'last_month' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Bulan Lalu
                </a>
                <a href="{{ route('laporan.index', array_merge(request()->except(['preset', 'start_date', 'end_date']), ['preset' => 'this_year'])) }}"
                   class="px-3 py-1 rounded-lg text-xs font-semibold transition-all {{ ($activePreset ?? '') === 'this_year' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Tahun Ini
                </a>
            </div>

            <div class="text-[11px] font-mono font-bold text-slate-600 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200/60 inline-flex items-center gap-1.5 self-start sm:self-auto">
                <i class="bi bi-calendar3 text-slate-400"></i>
                <span>{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</span>
            </div>
        </div>

        <!-- Form Filter Kriteria -->
        <form action="{{ route('laporan.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <input type="hidden" name="preset" value="custom">

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Tanggal Awal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" 
                       class="w-full px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-blue-600 outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Tanggal Akhir</label>
                <input type="date" name="end_date" value="{{ $endDate }}" 
                       class="w-full px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-blue-600 outline-none">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Asrama Santri</label>
                <select name="asrama" class="w-full px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-blue-600 outline-none">
                    <option value="">Semua Asrama</option>
                    @foreach($asramaList ?? [] as $asr)
                        <option value="{{ $asr }}" {{ ($selectedAsrama ?? '') === $asr ? 'selected' : '' }}>{{ $asr }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Layanan Medis</label>
                <select name="jenis_pelayanan" class="w-full px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-blue-600 outline-none">
                    <option value="">Semua Layanan</option>
                    <option value="RAWAT_JALAN" {{ ($selectedPelayanan ?? '') === 'RAWAT_JALAN' ? 'selected' : '' }}>Rawat Jalan</option>
                    <option value="RAWAT_INAP" {{ ($selectedPelayanan ?? '') === 'RAWAT_INAP' ? 'selected' : '' }}>Rawat Inap</option>
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Gender Pasien</label>
                <select name="gender" class="w-full px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-blue-600 outline-none">
                    <option value="">Semua</option>
                    <option value="L" {{ ($selectedGender ?? '') === 'L' ? 'selected' : '' }}>Putra (L)</option>
                    <option value="P" {{ ($selectedGender ?? '') === 'P' ? 'selected' : '' }}>Putri (P)</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Status Kasir</label>
                    <select name="status_pembayaran" class="w-full px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-blue-600 outline-none">
                        <option value="">Semua</option>
                        <option value="LUNAS" {{ ($selectedStatusPembayaran ?? '') === 'LUNAS' ? 'selected' : '' }}>Lunas</option>
                        <option value="BELUM_LUNAS" {{ ($selectedStatusPembayaran ?? '') === 'BELUM_LUNAS' ? 'selected' : '' }}>Belum Lunas</option>
                    </select>
                </div>
                <button type="submit" 
                        class="px-3 py-2 rounded-xl text-white bg-blue-600 hover:bg-blue-700 transition shadow-xs cursor-pointer flex items-center justify-center" 
                        title="Terapkan Filter">
                    <i class="bi bi-search text-xs"></i>
                </button>
                @if(!empty($selectedAsrama) || !empty($selectedPelayanan) || !empty($selectedGender) || !empty($selectedStatusPembayaran) || ($activePreset ?? '') === 'custom')
                <a href="{{ route('laporan.index') }}" 
                   class="px-3 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 transition flex items-center justify-center" 
                   title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise text-xs"></i>
                </a>
                @endif
            </div>
        </form>

        <!-- Active Filter Indicator Tags -->
        @if(!empty($selectedAsrama) || !empty($selectedPelayanan) || !empty($selectedGender) || !empty($selectedStatusPembayaran))
        <div class="flex items-center gap-2 pt-2 border-t border-slate-100 text-xs flex-wrap">
            <span class="text-slate-400 font-semibold text-[11px]">Filter Aktif:</span>
            @if(!empty($selectedAsrama))
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-blue-50 text-blue-700 font-semibold text-[11px]">
                    Asrama: {{ $selectedAsrama }}
                </span>
            @endif
            @if(!empty($selectedPelayanan))
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-semibold text-[11px]">
                    Layanan: {{ $selectedPelayanan === 'RAWAT_JALAN' ? 'Rawat Jalan' : 'Rawat Inap' }}
                </span>
            @endif
            @if(!empty($selectedGender))
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-purple-50 text-purple-700 font-semibold text-[11px]">
                    Gender: {{ $selectedGender === 'L' ? 'Putra' : 'Putri' }}
                </span>
            @endif
            @if(!empty($selectedStatusPembayaran))
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-semibold text-[11px]">
                    Status: {{ $selectedStatusPembayaran }}
                </span>
            @endif
            <a href="{{ route('laporan.index', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="text-[11px] text-rose-600 font-bold hover:underline ms-auto">
                Hapus Filter
            </a>
        </div>
        @endif
    </div>

    <!-- ============================================================
         3. 6 METRIK UTAMA (KPI CARDS)
         ============================================================ -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
        
        <!-- KPI 1: Kunjungan -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-500">Kunjungan</span>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-sm">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900 tracking-tight">{{ number_format($kunjungan['summary']['total_kunjungan'] ?? 0) }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Total Pasien</div>
            </div>
            <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500 font-medium">
                <span>RJ: <b class="text-slate-800">{{ $kunjungan['summary']['total_rawat_jalan'] ?? 0 }}</b></span>
                <span>RI: <b class="text-slate-800">{{ $kunjungan['summary']['total_rawat_inap'] ?? 0 }}</b></span>
            </div>
        </div>

        <!-- KPI 2: Diagnosa -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-500">Diagnosa</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm">
                    <i class="bi bi-activity"></i>
                </div>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900 tracking-tight">{{ number_format($morbiditas['total_kasus_terdiagnosis'] ?? 0) }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Kasus Terdiagnosis</div>
            </div>
            <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500 font-medium">
                <span>Top:</span>
                <span class="font-bold text-slate-700 truncate max-w-[95px]">{{ $morbiditas['penyakit'][0]->nama_penyakit ?? 'Nihil' }}</span>
            </div>
        </div>

        <!-- KPI 3: Rawat Inap -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-500">Rawat Inap</span>
                <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center text-sm">
                    <i class="bi bi-hospital-fill"></i>
                </div>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900 tracking-tight">{{ number_format($rawatInapStats['total_admisi'] ?? 0) }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Total Admisi</div>
            </div>
            <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500 font-medium">
                <span class="text-orange-600 font-bold">Dirawat: {{ $rawatInapStats['sedang_dirawat'] ?? 0 }}</span>
                <span>Sembuh: {{ $rawatInapStats['sembuh'] ?? 0 }}</span>
            </div>
        </div>

        <!-- KPI 4: Farmasi -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-500">Farmasi</span>
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-sm">
                    <i class="bi bi-capsule"></i>
                </div>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900 tracking-tight">{{ number_format($mutasi['total_keluar'] ?? 0) }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Obat Keluar</div>
            </div>
            <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
                <span class="text-slate-500 font-medium">Stok Menipis:</span>
                @if(count($obatAlerts['kritis'] ?? []) > 0)
                    <span class="font-bold text-rose-600 flex items-center gap-0.5">{{ count($obatAlerts['kritis']) }} Item</span>
                @else
                    <span class="font-bold text-emerald-600">Aman</span>
                @endif
            </div>
        </div>

        <!-- KPI 5: Pendapatan Kasir -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-500">Pendapatan</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center text-sm">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
            <div>
                <div class="text-lg font-black text-emerald-700 tracking-tight">Rp {{ number_format($keuangan['summary']['total_pendapatan'] ?? 0, 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Kasir Lunas</div>
            </div>
            <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500 font-medium">
                <span>{{ $keuangan['summary']['total_transaksi'] ?? 0 }} Nota</span>
                <span class="font-bold text-emerald-600">Terbayar</span>
            </div>
        </div>

        <!-- KPI 6: Piutang Kasir -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-500">Tagihan</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center text-sm">
                    <i class="bi bi-clock-history"></i>
                </div>
            </div>
            <div>
                <div class="text-lg font-black text-amber-800 tracking-tight">Rp {{ number_format($keuangan['summary']['total_belum_lunas'] ?? 0, 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Belum Lunas</div>
            </div>
            <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500 font-medium">
                <span>Piutang</span>
                <span class="font-bold text-amber-600">Tertunda</span>
            </div>
        </div>

    </div>

    <!-- ============================================================
         4. GRAFIK KUNJUNGAN & PROPORSI DIAGNOSA
         ============================================================ -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Grafik Tren Kunjungan Harian -->
        <div class="lg:col-span-2 bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i class="bi bi-graph-up text-blue-600"></i>
                        <span>Tren Kunjungan</span>
                    </h3>
                    <div class="flex items-center gap-3 text-xs font-semibold">
                        <span class="flex items-center gap-1.5 text-blue-600">
                            <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span> Rawat Jalan
                        </span>
                        <span class="flex items-center gap-1.5 text-orange-600">
                            <span class="w-2.5 h-2.5 rounded-full bg-orange-500"></span> Rawat Inap
                        </span>
                    </div>
                </div>

                <div class="h-[240px] w-full relative">
                    <canvas id="chartTrenKunjungan"></canvas>
                </div>
            </div>

            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-400">
                <span>Rata-rata: <strong class="text-slate-700">{{ count($kunjungan['harian'] ?? []) > 0 ? round(($kunjungan['summary']['total_kunjungan'] ?? 0) / count($kunjungan['harian']), 1) : 0 }}</strong> pasien/hari</span>
                <span>Demografi: <strong class="text-slate-700">{{ $kunjungan['summary']['total_putra'] ?? 0 }}</strong> Putra &bull; <strong class="text-slate-700">{{ $kunjungan['summary']['total_putri'] ?? 0 }}</strong> Putri</span>
            </div>
        </div>

        <!-- Donut Top 5 Diagnosa -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i class="bi bi-pie-chart-fill text-emerald-600"></i>
                        <span>Top Diagnosa Penyakit</span>
                    </h3>
                    <a href="{{ route('laporan.top-penyakit', array_merge(request()->query(), ['start_date' => $startDate, 'end_date' => $endDate])) }}" 
                       class="text-xs font-bold text-blue-600 hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <div class="h-[190px] w-full relative my-auto flex items-center justify-center">
                    <canvas id="chartProporsiPenyakit"></canvas>
                </div>
            </div>

            <div class="mt-3 pt-3 border-t border-slate-100 space-y-1.5">
                @forelse(collect($morbiditas['penyakit'] ?? [])->take(3) as $tp)
                <div class="flex items-center justify-between text-xs">
                    <span class="font-medium text-slate-700 truncate max-w-[170px]">{{ $tp->nama_penyakit }}</span>
                    <span class="font-bold text-slate-900 font-mono">{{ $tp->total_kasus }} <span class="text-slate-400 font-normal">({{ $tp->persentase }}%)</span></span>
                </div>
                @empty
                <div class="text-center text-xs text-slate-400 py-1">Belum ada data diagnosa</div>
                @endforelse
            </div>
        </div>

    </div>

    <!-- ============================================================
         5. REKOMENDASI INTERVENSI KESEHATAN MASYARAKAT PONDOK (SURVEILANS OUTBREAK)
         ============================================================ -->
    <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-indigo-950 rounded-2xl p-5 sm:p-6 text-white shadow-md border border-slate-700/60">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 border-b border-slate-700/80 pb-4">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-[11px] font-bold tracking-wide uppercase mb-1.5">
                    <i class="bi bi-shield-check"></i>
                    <span>Surveilans Epidemiologi Lingkungan Pesantren</span>
                </div>
                <h3 class="text-lg font-extrabold text-white tracking-tight flex items-center gap-2">
                    <span>Acuan Tindakan Pemeliharaan Kesehatan Masyarakat Pondok</span>
                </h3>
                <p class="text-xs text-slate-300 mt-0.5">Analisis deteksi dini klaster penyakit santri dan instruksi tindakan sanitasi preventif untuk asrama / pondok</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" onclick="salinRekomendasiKesehatan()" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-600 text-xs font-semibold transition cursor-pointer" title="Salin teks rekomendasi untuk koordinasi via WhatsApp">
                    <i class="bi bi-clipboard text-xs text-amber-400"></i>
                    <span>Salin Rekomendasi</span>
                </button>
                <a href="{{ route('laporan.cetak', array_merge(request()->query(), ['start_date' => $startDate, 'end_date' => $endDate, 'jenis' => 'ringkasan'])) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold shadow-sm transition">
                    <i class="bi bi-printer text-xs"></i>
                    <span>Cetak Lembar Aksi</span>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="kontainerRekomendasiKesehatan">
            @forelse($rekomendasiMasyarakat ?? [] as $rek)
            @php
                $bgBorder = match($rek['urgensi']) {
                    'KRITIS' => 'bg-rose-950/40 border-rose-500/50 hover:border-rose-400',
                    'TINGGI' => 'bg-amber-950/40 border-amber-500/50 hover:border-amber-400',
                    'SEDANG' => 'bg-blue-950/40 border-blue-500/50 hover:border-blue-400',
                    default => 'bg-emerald-950/40 border-emerald-500/50 hover:border-emerald-400',
                };
                $badgeColor = match($rek['urgensi']) {
                    'KRITIS' => 'bg-rose-500 text-white animate-pulse',
                    'TINGGI' => 'bg-amber-500 text-slate-950',
                    'SEDANG' => 'bg-blue-500 text-white',
                    default => 'bg-emerald-500 text-slate-950',
                };
                $iconColor = match($rek['urgensi']) {
                    'KRITIS' => 'text-rose-400',
                    'TINGGI' => 'text-amber-400',
                    'SEDANG' => 'text-blue-400',
                    default => 'text-emerald-400',
                };
            @endphp
            <div class="rounded-xl p-4 border transition-all flex flex-col justify-between {{ $bgBorder }}">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div class="flex items-center gap-2">
                            <i class="bi {{ $rek['icon'] }} text-lg {{ $iconColor }}"></i>
                            <span class="text-xs font-bold text-white leading-tight">{{ $rek['kategori'] }}</span>
                        </div>
                        <span class="text-[9px] px-2 py-0.5 rounded-full font-black tracking-wider uppercase shrink-0 {{ $badgeColor }}">
                            {{ $rek['urgensi'] }}
                        </span>
                    </div>

                    <div class="p-2.5 rounded-lg bg-black/25 mb-3 space-y-1 text-xs">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="text-slate-400">Diagnosa Dominan:</span>
                            <span class="font-bold text-amber-300 truncate max-w-[150px]">{{ $rek['diagnosa'] }}</span>
                        </div>
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="text-slate-400">Klaster Wilayah/Asrama:</span>
                            <span class="font-semibold text-white truncate max-w-[150px]">{{ $rek['asrama_terdampak'] }}</span>
                        </div>
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="text-slate-400">Jumlah Terpapar:</span>
                            <span class="font-bold text-rose-300 font-mono">{{ $rek['jumlah_kasus'] }} santri</span>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <span class="text-[10px] uppercase font-bold text-slate-300 tracking-wider block">Instruksi Tindakan di Lapangan:</span>
                        <ul class="text-[11px] text-slate-200 space-y-1 pl-4 list-disc marker:text-emerald-400">
                            @foreach($rek['rekomendasi'] as $act)
                            <li class="leading-relaxed">{{ $act }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <div class="mt-3 pt-2.5 border-t border-slate-700/60 text-[10px] text-slate-400 flex items-center justify-between">
                    <span>Sasaran: <b class="text-slate-300">{{ $rek['pihak_terkait'] }}</b></span>
                </div>
            </div>
            @empty
            <div class="col-span-full py-8 text-center text-xs text-slate-400">
                <i class="bi bi-shield-check text-3xl text-emerald-400 block mb-1"></i>
                Tidak ada indikasi klaster penyakit menular luar biasa pada rentang tanggal ini.
            </div>
            @endforelse
        </div>
    </div>

    <!-- ============================================================
         6. SEBARAN ASRAMA PENGUNJUNG & KEPUTUSAN TERAKHIR PASIEN
         ============================================================ -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- Panel 1: Asrama Terbanyak Periksa (Klaster Pengunjung) -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <i class="bi bi-building text-blue-600"></i>
                            <span>Surveilans Klaster Asrama Santri (Terbanyak Periksa)</span>
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">Pemetaan klaster santri berobat per asrama, kamar, dan diagnosa dominan</p>
                    </div>
                    <span class="text-xs font-bold px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 font-mono">
                        {{ $surveilansAsramaDetail['total_pasien_periode'] ?? 0 }} Pasien
                    </span>
                </div>

                @if(isset($surveilansAsramaDetail['asrama_terbanyak']) && count($surveilansAsramaDetail['asrama_terbanyak']) > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-400 uppercase text-[10px] font-bold">
                                <th class="py-2 px-1">Asrama</th>
                                <th class="py-2 px-2 text-center">Pasien</th>
                                <th class="py-2 px-2">Kamar Terbanyak</th>
                                <th class="py-2 px-2">Penyakit Dominan</th>
                                <th class="py-2 px-1 text-center">Risiko</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($surveilansAsramaDetail['asrama_terbanyak'] as $idx => $row)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-2.5 px-1 font-semibold text-slate-900 flex items-center gap-1.5">
                                    <span class="w-4 h-4 rounded-full bg-slate-100 text-slate-600 text-[10px] flex items-center justify-center font-bold">
                                        {{ $idx + 1 }}
                                    </span>
                                    <span class="truncate max-w-[130px]" title="{{ $row->asrama }}">{{ $row->asrama }}</span>
                                </td>
                                <td class="py-2.5 px-2 text-center font-mono font-bold text-slate-800">
                                    {{ $row->total_kasus }}
                                    <span class="text-[10px] text-slate-400 block font-normal">{{ $row->persentase }}%</span>
                                </td>
                                <td class="py-2.5 px-2 text-slate-600 font-medium">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[11px]">
                                        {{ $row->kamar_terbanyak }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-2 text-slate-700 font-medium truncate max-w-[140px]" title="{{ $row->penyakit_dominan }}">
                                    {{ $row->penyakit_dominan }}
                                </td>
                                <td class="py-2.5 px-1 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $row->tingkat_risiko === 'TINGGI' ? 'bg-rose-100 text-rose-700' : ($row->tingkat_risiko === 'SEDANG' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700') }}">
                                        {{ $row->tingkat_risiko }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="text-center py-8 text-xs text-slate-400">
                    <i class="bi bi-shield-check text-2xl text-emerald-500 block mb-1"></i>
                    Belum ada data kunjungan santri per asrama pada periode ini.
                </div>
                @endif
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-400 flex items-center justify-between">
                <span>Gunakan filter asrama di atas untuk menyaring diagnosa spesifik.</span>
            </div>
        </div>

        <!-- Panel 2: Keputusan Terakhir Pasien (Poli & Rawat Inap) -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <i class="bi bi-clipboard2-check text-indigo-600"></i>
                            <span>Keputusan Terakhir &amp; Disposisi Pasien</span>
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">Tindak lanjut medis akhir dari poli pemeriksaan dan bangsal rawat inap</p>
                    </div>
                    <span class="text-xs font-bold px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-mono">
                        {{ ($rekapDisposisi['pemeriksaan']['total'] ?? 0) + ($rekapDisposisi['rawat_inap']['total_admisi'] ?? 0) }} Tindakan
                    </span>
                </div>

                <!-- 1. Keputusan Dari Poli Pemeriksaan Dokter -->
                <div class="space-y-2 mt-2">
                    <div class="flex items-center justify-between text-xs font-bold text-slate-700">
                        <span class="flex items-center gap-1.5">
                            <i class="bi bi-stethoscope text-blue-600"></i>
                            <span>Poli Pemeriksaan Dokter (Total: {{ $rekapDisposisi['pemeriksaan']['total'] ?? 0 }})</span>
                        </span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                        <div class="p-2.5 bg-emerald-50/70 border border-emerald-200/70 rounded-xl text-center">
                            <span class="text-[10px] text-emerald-700 uppercase font-bold tracking-wider block">Rawat Jalan</span>
                            <span class="text-base font-extrabold text-emerald-800 font-mono block mt-0.5">{{ $rekapDisposisi['pemeriksaan']['rawat_jalan'] ?? 0 }}</span>
                            <span class="text-[10px] text-emerald-600">Kembali Majelis</span>
                        </div>
                        <div class="p-2.5 bg-indigo-50/70 border border-indigo-200/70 rounded-xl text-center">
                            <span class="text-[10px] text-indigo-700 uppercase font-bold tracking-wider block">Istirahat Asrama</span>
                            <span class="text-base font-extrabold text-indigo-800 font-mono block mt-0.5">{{ $rekapDisposisi['pemeriksaan']['istirahat_asrama'] ?? 0 }}</span>
                            <span class="text-[10px] text-indigo-600">Izin Pulang/Kamar</span>
                        </div>
                        <div class="p-2.5 bg-amber-50/70 border border-amber-200/70 rounded-xl text-center">
                            <span class="text-[10px] text-amber-700 uppercase font-bold tracking-wider block">Rawat Inap</span>
                            <span class="text-base font-extrabold text-amber-800 font-mono block mt-0.5">{{ $rekapDisposisi['pemeriksaan']['rawat_inap'] ?? 0 }}</span>
                            <span class="text-[10px] text-amber-600">Masuk Bangsal</span>
                        </div>
                        <div class="p-2.5 bg-rose-50/70 border border-rose-200/70 rounded-xl text-center">
                            <span class="text-[10px] text-rose-700 uppercase font-bold tracking-wider block">Rujuk RS Luar</span>
                            <span class="text-base font-extrabold text-rose-800 font-mono block mt-0.5">{{ $rekapDisposisi['pemeriksaan']['rujuk'] ?? 0 }}</span>
                            <span class="text-[10px] text-rose-600">Faskes Lanjutan</span>
                        </div>
                    </div>
                </div>

                <!-- 2. Hasil Akhir Dari Bangsal Rawat Inap -->
                <div class="space-y-2 mt-4 pt-3 border-t border-slate-100">
                    <div class="flex items-center justify-between text-xs font-bold text-slate-700">
                        <span class="flex items-center gap-1.5">
                            <i class="bi bi-hospital text-orange-600"></i>
                            <span>Hasil Rawat Inap Bangsal (Admisi: {{ $rekapDisposisi['rawat_inap']['total_admisi'] ?? 0 }})</span>
                        </span>
                        <span class="text-[11px] font-bold text-orange-600">Aktif Dirawat: {{ $rekapDisposisi['rawat_inap']['sedang_dirawat'] ?? 0 }}</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                        <div class="p-2 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                            <div>
                                <span class="text-[10px] text-slate-500 uppercase font-bold block">Sembuh</span>
                                <span class="text-xs text-slate-600">Pulih total</span>
                            </div>
                            <span class="text-base font-bold text-emerald-600 font-mono">{{ $rekapDisposisi['rawat_inap']['sembuh'] ?? 0 }}</span>
                        </div>
                        <div class="p-2 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                            <div>
                                <span class="text-[10px] text-slate-500 uppercase font-bold block">Pulang/Izin</span>
                                <span class="text-xs text-slate-600">Perbaikan/wali</span>
                            </div>
                            <span class="text-base font-bold text-indigo-600 font-mono">{{ $rekapDisposisi['rawat_inap']['pulang'] ?? 0 }}</span>
                        </div>
                        <div class="p-2 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                            <div>
                                <span class="text-[10px] text-slate-500 uppercase font-bold block">Rujuk RS</span>
                                <span class="text-xs text-slate-600">Kondisi khusus</span>
                            </div>
                            <span class="text-base font-bold text-rose-600 font-mono">{{ $rekapDisposisi['rawat_inap']['rujuk'] ?? 0 }}</span>
                        </div>
                    </div>
                </div>

                <!-- 3. Metrik Akumulatif Disposisi -->
                <div class="mt-3 p-3 bg-slate-50 border border-slate-200/80 rounded-xl flex items-center justify-between text-xs">
                    <span class="font-medium text-slate-600">Total Rujukan Rumah Sakit (Poli + Rawat Inap):</span>
                    <span class="font-black text-rose-700 font-mono text-sm">
                        {{ $rekapDisposisi['rekap_global']['total_rujuk_rs'] ?? 0 }} Pasien
                    </span>
                </div>

            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-400">
                Data terintegrasi otomatis dari rekam medis pemeriksaan dan resume kepulangan rawat inap.
            </div>
        </div>

    </div>

    <!-- ============================================================
         7. LOGISTIK STOK OBAT & FAST MOVING
         ============================================================ -->
    <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i class="bi bi-capsule-pill text-purple-600"></i>
                <span>Peringatan Stok Obat &amp; Fast-Moving</span>
            </h3>
            <a href="{{ route('laporan.mutasi-obat', array_merge(request()->query(), ['start_date' => $startDate, 'end_date' => $endDate])) }}" 
               class="text-xs font-bold text-purple-600 hover:underline">
                Mutasi Obat Lengkap &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Stok Kritis -->
            <div class="space-y-2">
                <div class="text-[11px] font-bold text-slate-600 flex items-center gap-1.5">
                    <i class="bi bi-exclamation-triangle text-amber-500"></i>
                    <span>Stok Menipis / Kritis Gudang:</span>
                </div>

                @if(isset($obatAlerts['kritis']) && count($obatAlerts['kritis']) > 0)
                <div class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden bg-rose-50/20">
                    @foreach(collect($obatAlerts['kritis'])->take(3) as $ok)
                    <div class="p-2.5 flex items-center justify-between text-xs">
                        <div>
                            <span class="font-bold text-slate-900">{{ $ok->nama_obat }}</span>
                            <span class="text-[10px] text-slate-400 block font-mono">Min: {{ $ok->stok_minimum ?? 10 }}</span>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold {{ $ok->stok <= 0 ? 'bg-rose-600 text-white' : 'bg-rose-100 text-rose-700' }}">
                            Sisa: {{ $ok->stok }} {{ $ok->satuan }}
                        </span>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="p-2.5 bg-emerald-50/60 border border-emerald-200/60 rounded-xl text-xs text-emerald-800 flex items-center gap-2">
                    <i class="bi bi-check-circle-fill text-emerald-600"></i>
                    <span>Semua stok obat dalam kondisi aman di atas batas minimum.</span>
                </div>
                @endif
            </div>

            <!-- Obat Fast-Moving -->
            <div class="space-y-2">
                <div class="text-[11px] font-bold text-slate-600 flex items-center gap-1.5">
                    <i class="bi bi-lightning-charge text-amber-500"></i>
                    <span>Obat Paling Banyak Diresepkan (Fast Moving):</span>
                </div>

                @if(isset($obatAlerts['fast_moving']) && count($obatAlerts['fast_moving']) > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    @foreach(collect($obatAlerts['fast_moving'])->take(4) as $fm)
                    <div class="p-2.5 bg-slate-50 border border-slate-200/70 rounded-xl flex items-center justify-between">
                        <span class="font-medium text-slate-800 truncate max-w-[120px]">{{ $fm->nama_obat }}</span>
                        <span class="font-bold text-purple-700 font-mono">{{ $fm->total_keluar }} {{ $fm->satuan }}</span>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="text-xs text-slate-400 p-2.5 bg-slate-50 rounded-xl">Belum ada resep obat pada periode ini.</div>
                @endif
            </div>
        </div>
    </div>

    <!-- ============================================================
         5B. RINGKASAN BUKU ARUS KAS & PERSURATAN MEDIS
         ============================================================ -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Ringkasan Buku Arus Kas -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="bi bi-wallet2 text-emerald-600"></i>
                    <span>Ringkasan Buku Arus Kas</span>
                </h3>
                <a href="{{ route('keuangan.index') }}" class="text-xs font-bold text-blue-600 hover:underline">
                    Buka Buku Kas &rarr;
                </a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200/70">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 block">Total Uang Masuk</span>
                    <span class="text-sm font-black text-emerald-800 font-mono mt-1 block">Rp {{ number_format((float)($arusKas['total_masuk'] ?? 0), 0, ',', '.') }}</span>
                </div>
                <div class="p-3 rounded-xl bg-rose-50/70 border border-rose-200/70">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-700 block">Pengeluaran Ops</span>
                    <span class="text-sm font-black text-rose-800 font-mono mt-1 block">Rp {{ number_format((float)($arusKas['total_keluar'] ?? 0), 0, ',', '.') }}</span>
                </div>
                <div class="p-3 rounded-xl bg-blue-50/70 border border-blue-200/70">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700 block">Saldo Kas Bersih</span>
                    <span class="text-sm font-black font-mono mt-1 block {{ ($arusKas['saldo_bersih'] ?? 0) >= 0 ? 'text-blue-800' : 'text-rose-700' }}">
                        Rp {{ number_format((float)($arusKas['saldo_bersih'] ?? 0), 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Ringkasan Penerbitan Surat Medis -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="bi bi-file-earmark-medical text-indigo-600"></i>
                    <span>Rekap Penerbitan Surat Medis</span>
                </h3>
                <a href="{{ route('surat.index') }}" class="text-xs font-bold text-blue-600 hover:underline">
                    Buka Persuratan &rarr;
                </a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Total Aktif</span>
                    <span class="text-base font-black text-slate-900 mt-0.5 block">{{ number_format($rekapSurat['total'] ?? 0) }}</span>
                </div>
                <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200/70">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700 block">Izin Sakit</span>
                    <span class="text-base font-black text-amber-800 mt-0.5 block">{{ number_format($rekapSurat['sakit'] ?? 0) }}</span>
                </div>
                <div class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-200/70">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-700 block">Izin Pulang</span>
                    <span class="text-base font-black text-indigo-800 mt-0.5 block">{{ number_format($rekapSurat['pulang'] ?? 0) }}</span>
                </div>
                <div class="p-3 rounded-xl bg-rose-50/70 border border-rose-200/70">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-rose-700 block">Rujukan RS</span>
                    <span class="text-base font-black text-rose-800 mt-0.5 block">{{ number_format($rekapSurat['rujuk'] ?? 0) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================
         6. REKAPITULASI DETAIL (4 MODUL UTAMA)
         ============================================================ -->
    <div>
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i class="bi bi-folder2-open text-blue-600"></i>
                <span>Laporan Detail &amp; Ekspor</span>
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            
            <!-- Modul 1: Kunjungan & Registrasi Pasien -->
            <a href="{{ route('laporan.kunjungan', array_merge(request()->query(), ['start_date' => $startDate, 'end_date' => $endDate])) }}" 
               class="group bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs hover:border-blue-300 hover:shadow-sm transition-all flex flex-col justify-between cursor-pointer">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center group-hover:scale-105 group-hover:bg-blue-600 group-hover:text-white transition-all">
                            <i class="bi bi-person-lines-fill text-lg"></i>
                        </div>
                        <span class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full">Kunjungan</span>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 group-hover:text-blue-600 transition">1. Kunjungan Pasien</h3>
                    <p class="text-xs text-slate-400 mt-1">Rekap harian RJ &amp; RI, demografi santri, dan status penanganan.</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-sm font-black text-slate-800">{{ number_format($kunjungan['summary']['total_kunjungan'] ?? 0) }} Pasien</span>
                    <span class="text-blue-600 text-xs font-bold flex items-center gap-1 group-hover:translate-x-1 transition">
                        Buka &rarr;
                    </span>
                </div>
            </a>

            <!-- Modul 2: 10 Besar Morbiditas Penyakit -->
            <a href="{{ route('laporan.top-penyakit', array_merge(request()->query(), ['start_date' => $startDate, 'end_date' => $endDate])) }}" 
               class="group bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs hover:border-emerald-300 hover:shadow-sm transition-all flex flex-col justify-between cursor-pointer">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:scale-105 group-hover:bg-emerald-600 group-hover:text-white transition-all">
                            <i class="bi bi-clipboard2-pulse text-lg"></i>
                        </div>
                        <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full">Morbiditas</span>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 group-hover:text-emerald-600 transition">2. Morbiditas Penyakit</h3>
                    <p class="text-xs text-slate-400 mt-1">Pola diagnosa ICD-10 teratas santri dan tren penyakit per periode.</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-sm font-black text-slate-800">{{ number_format($morbiditas['total_kasus_terdiagnosis'] ?? 0) }} Kasus</span>
                    <span class="text-emerald-600 text-xs font-bold flex items-center gap-1 group-hover:translate-x-1 transition">
                        Buka &rarr;
                    </span>
                </div>
            </a>

            <!-- Modul 3: Keuangan & Kasir -->
            <a href="{{ route('laporan.keuangan-kasir', array_merge(request()->query(), ['start_date' => $startDate, 'end_date' => $endDate])) }}" 
               class="group bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs hover:border-amber-300 hover:shadow-sm transition-all flex flex-col justify-between cursor-pointer">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:scale-105 group-hover:bg-amber-600 group-hover:text-white transition-all">
                            <i class="bi bi-wallet2 text-lg"></i>
                        </div>
                        <span class="text-[10px] font-bold text-amber-600 bg-amber-50 px-2 py-0.5 rounded-full">Keuangan</span>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 group-hover:text-amber-600 transition">3. Keuangan &amp; Kasir</h3>
                    <p class="text-xs text-slate-400 mt-1">Pendapatan operasional klinik, rincian pembayaran, dan piutang.</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-sm font-black text-slate-800">Rp {{ number_format($keuangan['summary']['total_pendapatan'] ?? 0, 0, ',', '.') }}</span>
                    <span class="text-amber-600 text-xs font-bold flex items-center gap-1 group-hover:translate-x-1 transition">
                        Buka &rarr;
                    </span>
                </div>
            </a>

            <!-- Modul 4: Mutasi Stok & Farmasi Gudang -->
            <a href="{{ route('laporan.mutasi-obat', array_merge(request()->query(), ['start_date' => $startDate, 'end_date' => $endDate])) }}" 
               class="group bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs hover:border-purple-300 hover:shadow-sm transition-all flex flex-col justify-between cursor-pointer">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center group-hover:scale-105 group-hover:bg-purple-600 group-hover:text-white transition-all">
                            <i class="bi bi-box-seam text-lg"></i>
                        </div>
                        <span class="text-[10px] font-bold text-purple-600 bg-purple-50 px-2 py-0.5 rounded-full">Farmasi</span>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 group-hover:text-purple-600 transition">4. Mutasi Stok Obat</h3>
                    <p class="text-xs text-slate-400 mt-1">Laporan pengeluaran obat resep, penerimaan stok, dan sisa gudang.</p>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-sm font-black text-slate-800">{{ number_format($mutasi['total_keluar'] ?? 0) }} Butir</span>
                    <span class="text-purple-600 text-xs font-bold flex items-center gap-1 group-hover:translate-x-1 transition">
                        Buka &rarr;
                    </span>
                </div>
            </a>

        </div>
    </div>

</div>

<!-- ============================================================
     7. MODAL EXPORT CSV
     ============================================================ -->
<div id="modalExportLaporan" style="display: none;" 
     class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full border border-slate-200 shadow-xl p-6 relative">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-base">
                    <i class="bi bi-file-earmark-spreadsheet"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Export Rekap Laporan</h3>
                    <p class="text-[11px] text-slate-400">Unduh data format CSV untuk Excel / Spreadsheet</p>
                </div>
            </div>
            <button type="button" onclick="tutupModalExportLaporan()" class="p-1 text-slate-400 hover:text-slate-700 rounded-lg">
                <i class="bi bi-x-lg text-sm"></i>
            </button>
        </div>

        <p class="text-xs text-slate-600 mb-3 font-mono">
            Periode: <strong>{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }}</strong> &ndash; <strong>{{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</strong>
        </p>

        <div class="space-y-2">
            <!-- 1. CSV Kunjungan -->
            <a href="{{ route('laporan.export.kunjungan', ['start_date' => $startDate, 'end_date' => $endDate, 'jenis_pelayanan' => $selectedPelayanan]) }}" 
               class="flex items-center justify-between p-3 rounded-xl border border-slate-200 hover:border-blue-500 hover:bg-blue-50/40 transition group">
                <div class="flex items-center gap-2.5">
                    <i class="bi bi-people text-blue-600 text-base"></i>
                    <div>
                        <div class="text-xs font-bold text-slate-800 group-hover:text-blue-700">Data Kunjungan Harian</div>
                        <div class="text-[10px] text-slate-400">Pasien RJ vs RI per tanggal</div>
                    </div>
                </div>
                <span class="text-xs font-bold text-blue-600 flex items-center gap-1"><i class="bi bi-download"></i> Unduh</span>
            </a>

            <!-- 2. CSV Morbiditas -->
            <a href="{{ route('laporan.export.morbiditas', ['start_date' => $startDate, 'end_date' => $endDate, 'limit' => 50]) }}" 
               class="flex items-center justify-between p-3 rounded-xl border border-slate-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition group">
                <div class="flex items-center gap-2.5">
                    <i class="bi bi-activity text-emerald-600 text-base"></i>
                    <div>
                        <div class="text-xs font-bold text-slate-800 group-hover:text-emerald-700">Top Morbiditas Penyakit</div>
                        <div class="text-[10px] text-slate-400">Kode ICD-10 &amp; total kasus</div>
                    </div>
                </div>
                <span class="text-xs font-bold text-emerald-600 flex items-center gap-1"><i class="bi bi-download"></i> Unduh</span>
            </a>

            <!-- 3. CSV Keuangan -->
            <a href="{{ route('laporan.export.keuangan', ['start_date' => $startDate, 'end_date' => $endDate, 'status' => $selectedStatusPembayaran]) }}" 
               class="flex items-center justify-between p-3 rounded-xl border border-slate-200 hover:border-amber-500 hover:bg-amber-50/40 transition group">
                <div class="flex items-center gap-2.5">
                    <i class="bi bi-cash-coin text-amber-600 text-base"></i>
                    <div>
                        <div class="text-xs font-bold text-slate-800 group-hover:text-amber-700">Transaksi Kasir &amp; Pendapatan</div>
                        <div class="text-[10px] text-slate-400">No nota, nominal &amp; status bayar</div>
                    </div>
                </div>
                <span class="text-xs font-bold text-amber-600 flex items-center gap-1"><i class="bi bi-download"></i> Unduh</span>
            </a>

            <!-- 4. CSV Mutasi Obat -->
            <a href="{{ route('laporan.export.obat', ['start_date' => $startDate, 'end_date' => $endDate]) }}" 
               class="flex items-center justify-between p-3 rounded-xl border border-slate-200 hover:border-purple-500 hover:bg-purple-50/40 transition group">
                <div class="flex items-center gap-2.5">
                    <i class="bi bi-capsule text-purple-600 text-base"></i>
                    <div>
                        <div class="text-xs font-bold text-slate-800 group-hover:text-purple-700">Mutasi Stok Obat Apotek</div>
                        <div class="text-[10px] text-slate-400">Stok masuk, keluar resep &amp; sisa</div>
                    </div>
                </div>
                <span class="text-xs font-bold text-purple-600 flex items-center gap-1"><i class="bi bi-download"></i> Unduh</span>
            </a>
        </div>

        <div class="mt-4 pt-3 border-t border-slate-100 flex justify-end">
            <button type="button" onclick="tutupModalExportLaporan()" class="px-4 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

@push('scripts')
<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Data Grafik Tren Kunjungan Harian
    const harianData = @json($kunjungan['harian'] ?? []);
    const labelsHarian = harianData.map(item => {
        const parts = item.tanggal_daftar.split('-');
        return parts.length === 3 ? `${parts[2]}/${parts[1]}` : item.tanggal_daftar;
    });
    const rjData = harianData.map(item => parseInt(item.rawat_jalan) || 0);
    const riData = harianData.map(item => parseInt(item.rawat_inap) || 0);

    const ctxTren = document.getElementById('chartTrenKunjungan');
    if (ctxTren) {
        new Chart(ctxTren.getContext('2d'), {
            type: 'line',
            data: {
                labels: labelsHarian.length > 0 ? labelsHarian : ['-'],
                datasets: [
                    {
                        label: 'Rawat Jalan',
                        data: rjData.length > 0 ? rjData : [0],
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.08)',
                        borderWidth: 2.5,
                        tension: 0.35,
                        fill: true,
                        pointBackgroundColor: '#2563eb',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 1.5,
                        pointRadius: labelsHarian.length > 20 ? 0 : 3.5,
                        pointHoverRadius: 6
                    },
                    {
                        label: 'Rawat Inap',
                        data: riData.length > 0 ? riData : [0],
                        borderColor: '#ea580c',
                        backgroundColor: 'rgba(234, 88, 12, 0.08)',
                        borderWidth: 2.5,
                        tension: 0.35,
                        fill: true,
                        pointBackgroundColor: '#ea580c',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 1.5,
                        pointRadius: labelsHarian.length > 20 ? 0 : 3.5,
                        pointHoverRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        padding: 10,
                        backgroundColor: '#0f172a',
                        titleFont: { size: 12, weight: 'bold' },
                        bodyFont: { size: 11 },
                        cornerRadius: 8
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 10 }, color: '#64748b' }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            font: { size: 10 },
                            color: '#64748b'
                        },
                        grid: { color: '#f1f5f9' }
                    }
                }
            }
        });
    }

    // 2. Data Grafik Donut Top 5 Diagnosa Penyakit
    const topPenyakit = @json($morbiditas['penyakit'] ?? []);
    const labelsPenyakit = topPenyakit.slice(0, 5).map(p => p.nama_penyakit);
    const dataPenyakit = topPenyakit.slice(0, 5).map(p => parseInt(p.total_kasus) || 0);

    const ctxPenyakit = document.getElementById('chartProporsiPenyakit');
    if (ctxPenyakit) {
        if (dataPenyakit.length > 0 && dataPenyakit.some(v => v > 0)) {
            new Chart(ctxPenyakit.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: labelsPenyakit,
                    datasets: [{
                        data: dataPenyakit,
                        backgroundColor: [
                            '#10b981', // emerald
                            '#3b82f6', // blue
                            '#8b5cf6', // purple
                            '#f59e0b', // amber
                            '#ef4444'  // red
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            titleFont: { size: 11 },
                            bodyFont: { size: 11 },
                            cornerRadius: 8,
                            callbacks: {
                                label: function(context) {
                                    const val = context.parsed;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const pct = Math.round((val / total) * 100);
                                    return ` ${val} kasus (${pct}%)`;
                                }
                            }
                        }
                    }
                }
            });
        } else {
            // Tampilan kosong jika belum ada data kasus
            const parent = ctxPenyakit.parentElement;
            if (parent) {
                parent.innerHTML = `
                    <div class="text-center text-slate-400 text-xs py-8">
                        <i class="bi bi-pie-chart text-3xl text-slate-300 block mb-1"></i>
                        <span>Belum ada data diagnosa pada periode ini</span>
                    </div>
                `;
            }
        }
    }
});

// Modal Handler
function bukaModalExportLaporan() {
    const m = document.getElementById('modalExportLaporan');
    if (m) m.style.display = 'flex';
}

function tutupModalExportLaporan() {
    const m = document.getElementById('modalExportLaporan');
    if (m) m.style.display = 'none';
}

// Copy Action Recommendations for Dormitory & Security/Sanitation Team
function salinRekomendasiKesehatan() {
    const list = @json($rekomendasiMasyarakat ?? []);
    if (!list || list.length === 0) {
        (window.showAppAlert || alert)('Tidak ada rekomendasi khusus untuk periode ini.', 'info');
        return;
    }
    
    let text = `*LEMBAR REKOMENDASI INTERVENSI KESEHATAN SANTRI & ASRAMA*\n`;
    text += `Periode: {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s.d. {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}\n`;
    text += `Poskestren SantriSehat V2\n\n`;
    
    list.forEach((item, idx) => {
        text += `*${idx + 1}. [${item.urgensi}] ${item.kategori}*\n`;
        text += `• Diagnosa Terdeteksi: ${item.diagnosa} (${item.jumlah_kasus} santri)\n`;
        text += `• Klaster Asrama Terdampak: ${item.asrama_terdampak}\n`;
        text += `• Instruksi Tindakan Lapangan:\n`;
        item.rekomendasi.forEach(act => {
            text += `  - ${act}\n`;
        });
        text += `• Sasaran Koordinasi: ${item.pihak_terkait}\n\n`;
    });
    
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(() => {
            (window.showToast ? window.showToast('Rekomendasi tindakan kesehatan masyarakat berhasil disalin ke clipboard.', 'success') : alert('Rekomendasi tindakan kesehatan masyarakat berhasil disalin ke clipboard! Siap diteruskan via WhatsApp kepada Pengurus/Lurah Asrama dan Bagian Kebersihan.'));
        }).catch(() => {
            prompt('Salin teks rekomendasi di bawah ini:', text);
        });
    } else {
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        (window.showToast ? window.showToast('Rekomendasi tindakan kesehatan masyarakat berhasil disalin ke clipboard.', 'success') : alert('Rekomendasi tindakan kesehatan masyarakat berhasil disalin ke clipboard!'));
    }
}
</script>
@endpush
@endsection
