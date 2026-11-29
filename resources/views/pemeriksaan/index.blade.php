@extends('layouts.app')

@section('title', 'Pemeriksaan Klinis & Poli')

@section('content')
<div class="space-y-6">
    <!-- Header Page -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Pelayanan Klinis</span>
                <span>/</span>
                <span class="text-blue-600 font-medium">Pemeriksaan Klinis</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Poli Pemeriksaan Dokter</h1>
            <p class="text-sm text-slate-500 mt-1">Antrean pemeriksaan santri sakit, pencatatan TTV, diagnosa ICD-10, tindakan medis dan resep obat</p>
        </div>

        <!-- Date & Action Filter -->
        <div class="flex flex-wrap items-center justify-start md:justify-end gap-2">
            <!-- Quick Period Filter -->
            <div class="inline-flex flex-wrap items-center bg-slate-100 p-1 rounded-xl border border-slate-200/80">
                <a href="{{ route('pemeriksaan.index', ['tab' => $activeTab, 'periode' => 'hari_ini', 'q' => $searchQuery]) }}"
                   class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ ($periode ?? 'hari_ini') === 'hari_ini' ? 'bg-white text-blue-600 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Hari Ini
                </a>
                <a href="{{ route('pemeriksaan.index', ['tab' => $activeTab, 'periode' => 'minggu_ini', 'q' => $searchQuery]) }}"
                   class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ ($periode ?? 'hari_ini') === 'minggu_ini' ? 'bg-white text-blue-600 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Minggu Ini
                </a>
                <a href="{{ route('pemeriksaan.index', ['tab' => $activeTab, 'periode' => 'bulan_ini', 'q' => $searchQuery]) }}"
                   class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ ($periode ?? 'hari_ini') === 'bulan_ini' ? 'bg-white text-blue-600 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Bulan Ini
                </a>
                <button type="button" onclick="toggleCustomDatePemeriksaan()"
                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer {{ ($periode ?? 'hari_ini') === 'custom' ? 'bg-white text-blue-600 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Custom
                </button>
            </div>

            <!-- Date Picker / Custom Range -->
            <form method="GET" action="{{ route('pemeriksaan.index') }}" id="form-filter-tanggal-pemeriksaan" class="flex flex-wrap items-center gap-1.5 m-0">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <input type="hidden" name="q" value="{{ $searchQuery }}">
                <input type="hidden" name="periode" value="custom">

                @if(($periode ?? 'hari_ini') === 'custom')
                    <input type="date" name="tanggal_mulai" value="{{ $startDate ?? $selectedDate }}"
                           class="px-2.5 py-2 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-700 shadow-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <span class="text-xs text-slate-400 font-medium">s/d</span>
                    <input type="date" name="tanggal_selesai" value="{{ $endDate ?? $selectedDate }}"
                           class="px-2.5 py-2 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-700 shadow-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <button type="submit" class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm transition cursor-pointer">
                        Terapkan
                    </button>
                @else
                    <input type="date" name="tanggal_mulai" value="{{ $selectedDate }}"
                           class="px-3 py-2 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-700 shadow-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                           onchange="this.form.submit()">
                @endif
            </form>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between shadow-sm">
        <div class="flex items-center gap-2.5">
            <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center justify-between shadow-sm">
        <div class="flex items-center gap-2.5">
            <svg class="w-4 h-4 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
            <span class="font-medium">{{ session('error') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700">&times;</button>
    </div>
    @endif

    <!-- Metric Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-lg border border-amber-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Menunggu Periksa</p>
                <p class="text-xl font-bold text-slate-800 tracking-tight">{{ $totalAntrean }} <span class="text-xs font-normal text-slate-400">santri</span></p>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg border border-emerald-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Selesai Diperiksa</p>
                <p class="text-xl font-bold text-slate-800 tracking-tight">{{ $totalSelesai }} <span class="text-xs font-normal text-slate-400">pasien</span></p>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-lg border border-indigo-100 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Dialihkan Rawat Inap</p>
                <p class="text-xl font-bold text-slate-800 tracking-tight">{{ $totalRawatInap }} <span class="text-xs font-normal text-slate-400">kasus</span></p>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-lg border border-blue-100 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Dialihkan ke Surat Medis</p>
                <p class="text-xl font-bold text-slate-800 tracking-tight">{{ $totalDialihkanSurat ?? 0 }} <span class="text-xs font-normal text-slate-400">kasus</span></p>
                <p class="text-[10px] text-slate-500 mt-0.5 truncate">Rujuk RS: {{ $totalRujuk ?? 0 }} &bull; Izin Pulang: {{ $totalPulang ?? 0 }}</p>
            </div>
        </div>
    </div>

    <!-- Tab Navigasi & Pencarian -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 bg-slate-50/50 px-4 pt-3 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <a href="{{ route('pemeriksaan.index', ['tab' => 'antrean', 'periode' => $periode ?? 'hari_ini', 'tanggal_mulai' => $startDate ?? $selectedDate, 'tanggal_selesai' => $endDate ?? $selectedDate, 'q' => $searchQuery]) }}" 
                   class="px-4 py-2.5 text-xs font-semibold rounded-t-lg transition-all {{ $activeTab === 'antrean' ? 'bg-white text-blue-600 border-t-2 border-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                    Antrean Pasien ({{ $antrean->count() }})
                </a>
                <a href="{{ route('pemeriksaan.index', ['tab' => 'riwayat', 'periode' => $periode ?? 'hari_ini', 'tanggal_mulai' => $startDate ?? $selectedDate, 'tanggal_selesai' => $endDate ?? $selectedDate, 'q' => $searchQuery]) }}" 
                   class="px-4 py-2.5 text-xs font-semibold rounded-t-lg transition-all {{ $activeTab === 'riwayat' ? 'bg-white text-blue-600 border-t-2 border-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                    Riwayat Hasil Pemeriksaan
                </a>
            </div>

            <!-- Search Form -->
            <form method="GET" action="{{ route('pemeriksaan.index') }}" class="pb-3 md:pb-2 flex items-center gap-2 w-full md:w-auto">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <input type="hidden" name="periode" value="{{ $periode ?? 'hari_ini' }}">
                <input type="hidden" name="tanggal_mulai" value="{{ $startDate ?? $selectedDate }}">
                <input type="hidden" name="tanggal_selesai" value="{{ $endDate ?? $selectedDate }}">
                <div class="relative flex-1 sm:w-64">
                    <input type="text" name="q" id="pemeriksaan-search" value="{{ $searchQuery }}" autocomplete="off" placeholder="Cari santri, no RM, keluhan..." 
                           class="w-full pl-8 pr-8 py-1.5 text-xs bg-white border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <div id="pemeriksaan-search-spinner" class="hidden absolute right-2.5 top-2">
                        <svg class="animate-spin h-3.5 w-3.5 text-blue-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                </div>
                <button type="submit" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-lg transition-all flex-shrink-0">
                    Cari
                </button>
            </form>
        </div>

        <div id="pemeriksaan-table-container">
        @if($activeTab === 'antrean')
            <!-- TAB 1: DAFTAR ANTREAN PASIEN -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4 w-px text-center whitespace-nowrap">No. Antrean</th>
                            <th class="py-3 px-4 min-w-[180px]">Santri Pasien</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap">No. RM / NIS</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap">Kamar / Asrama</th>
                            <th class="py-3 px-4 min-w-[200px]">Keluhan Awal</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap">Jam Daftar</th>
                            <th class="py-3 px-4 w-px text-center whitespace-nowrap">Aksi Medis</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($antrean as $item)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 font-bold text-slate-900 text-center whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 border border-blue-200 font-mono text-sm">
                                    {{ $item->nomor_antrean ?? '-' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $item->santri->nama ?? 'Santri' }}</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">{{ $item->santri?->jenis_kelamin_teks ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-slate-600 whitespace-nowrap">
                                <div>{{ $item->santri->no_rm ?? '-' }}</div>
                                <div class="text-[10px] text-slate-400">NIS: {{ $item->santri->no_induk ?? $item->santri->id_santri }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                <div>{{ $item->santri->asrama ?? '-' }}</div>
                                <div class="text-[10px] text-slate-400">{{ $item->santri->kamar ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-700 max-w-xs truncate" title="{{ $item->keluhan_awal }}">
                                {{ $item->keluhan_awal ?? 'Tidak ada catatan keluhan awal' }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 font-mono whitespace-nowrap">
                                {{ substr((string)$item->jam_daftar, 0, 5) }} WIB
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" 
                                        class="btn-panggil-antrean inline-flex items-center gap-1 px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold rounded-lg text-xs border border-blue-200 transition-all cursor-pointer"
                                        data-id="{{ $item->id_pendaftaran }}"
                                        data-nomor="{{ $item->nomor_antrean }}"
                                        data-nama="{{ $item->santri?->nama ?? 'Santri' }}"
                                        data-tujuan="Ruang Pemeriksaan"
                                        data-url="{{ route('pendaftaran.panggil', $item->id_pendaftaran) }}"
                                        title="Panggil Antrean Pasien">
                                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                                        </svg>
                                        <span class="btn-text">Panggil</span>
                                    </button>
                                    <a href="{{ route('pemeriksaan.create', $item->id_pendaftaran) }}" 
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg text-xs shadow-sm shadow-blue-500/20 transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <span>Periksa Pasien</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <svg class="w-12 h-12 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <p class="text-sm font-semibold text-slate-600">Tidak ada antrean pemeriksaan</p>
                                <p class="text-xs mt-1">Semua santri yang terdaftar telah selesai diperiksa oleh dokter / perawat.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @else
            <!-- TAB 2: RIWAYAT HASIL PEMERIKSAAN -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4 w-px whitespace-nowrap">No. Periksa</th>
                            <th class="py-3 px-4 min-w-[180px]">Santri Pasien</th>
                            <th class="py-3 px-4 min-w-[200px]">Diagnosa (ICD-10)</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap">Tindakan Medis</th>
                            <th class="py-3 px-4 w-px text-center whitespace-nowrap">Keputusan</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap">Pemeriksa</th>
                            <th class="py-3 px-4 w-px text-center whitespace-nowrap">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($riwayat as $p)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-800 whitespace-nowrap">
                                {{ $p->no_pemeriksaan ?? "PRX-{$p->id_pemeriksaan}" }}
                                <div class="text-[10px] text-slate-400 font-normal">
                                    {{ $p->tanggal_pemeriksaan ? \Carbon\Carbon::parse($p->tanggal_pemeriksaan)->format('d/m/Y H:i') : '-' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $p->santri->nama ?? '-' }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">RM: {{ $p->santri->no_rm ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-slate-800">{{ $p->penyakit->nama_penyakit ?? ($p->diagnosa ?? 'Observasi') }}</div>
                                @if($p->penyakit && $p->penyakit->kode_icd)
                                <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[10px] font-mono border border-blue-200">
                                    {{ $p->penyakit->kode_icd }}
                                </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                <div>{{ $p->tindakan->nama_tindakan ?? ($p->tindakan_lain ?? '-') }}</div>
                                @if((float)$p->subtotal_tindakan > 0)
                                <div class="text-[10px] text-emerald-600 font-medium">Rp {{ number_format((float)$p->subtotal_tindakan, 0, ',', '.') }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($p->keputusan_akhir === 'RAWAT_INAP')
                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-semibold">Rawat Inap</span>
                                @elseif($p->keputusan_akhir === 'RUJUK')
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-semibold">Rujuk RS</span>
                                @elseif($p->keputusan_akhir === 'PULANG')
                                    <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-semibold">Izin Pulang</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold">Rawat Jalan</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                {{ $p->dokter->nama_lengkap ?? 'Dokter' }}
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <a href="{{ route('pemeriksaan.show', $p->id_pemeriksaan) }}" 
                                   class="px-2.5 py-1 text-slate-600 hover:text-blue-600 hover:bg-blue-50 rounded-lg text-xs font-medium transition-all inline-flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>Lihat</span>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
                                Belum ada riwayat hasil pemeriksaan untuk tanggal yang dipilih.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($riwayat->hasPages())
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
                {{ $riwayat->links() }}
            </div>
            @endif
        @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('pemeriksaan-search');
    const spinner = document.getElementById('pemeriksaan-search-spinner');
    const tableContainer = document.getElementById('pemeriksaan-table-container');
    const form = searchInput ? searchInput.closest('form') : null;
    let debounceTimer = null;
    let abortController = null;

    function performLiveSearch(customUrl = null) {
        if (abortController) abortController.abort();
        abortController = new AbortController();

        if (spinner) spinner.classList.remove('hidden');

        let url = customUrl;
        if (!url && form) {
            const formData = new FormData(form);
            const params = new URLSearchParams(formData);
            url = `{{ route('pemeriksaan.index') }}?` + params.toString();
        }

        if (!url) return;

        fetch(url, { 
            credentials: 'same-origin', 
            headers: { 
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html'
            },
            signal: abortController.signal
        })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.text();
            })
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContainer = doc.getElementById('pemeriksaan-table-container');

                if (newContainer && tableContainer) {
                    tableContainer.innerHTML = newContainer.innerHTML;
                    window.history.replaceState({}, '', url);
                    bindPagination();
                }

                // Update tab counter smoothly
                const newTabAntrean = doc.querySelector('a[href*="tab=antrean"]');
                const currentTabAntrean = document.querySelector('a[href*="tab=antrean"]');
                if (newTabAntrean && currentTabAntrean) {
                    currentTabAntrean.innerHTML = newTabAntrean.innerHTML;
                }
            })
            .catch(err => {
                if (err.name !== 'AbortError') {
                    console.error('Pemeriksaan live search error:', err);
                }
            })
            .finally(() => {
                if (spinner) spinner.classList.add('hidden');
            });
    }

    function bindPagination() {
        if (!tableContainer) return;
        tableContainer.querySelectorAll('a.page-link, nav[role="navigation"] a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                performLiveSearch(this.getAttribute('href'));
            });
        });
    }

    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            clearTimeout(debounceTimer);
            performLiveSearch();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                performLiveSearch();
            }, 250);
        });
    }

    bindPagination();
});

function toggleCustomDatePemeriksaan() {
    const url = new URL(window.location.href);
    url.searchParams.set('periode', 'custom');
    if (!url.searchParams.get('tanggal_mulai')) {
        url.searchParams.set('tanggal_mulai', '{{ $startDate ?? $selectedDate }}');
    }
    if (!url.searchParams.get('tanggal_selesai')) {
        url.searchParams.set('tanggal_selesai', '{{ $endDate ?? $selectedDate }}');
    }
    window.location.href = url.toString();
}
</script>
@endpush
@endsection
