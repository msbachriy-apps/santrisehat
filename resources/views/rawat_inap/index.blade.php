@extends('layouts.app')

@section('title', 'Pelayanan Rawat Inap')

@section('content')
<div class="space-y-6">

    <!-- Header Section (Clean without decorative SVG in h1 per CODE_STYLE.md) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Pelayanan Klinis</span>
                <span>/</span>
                <span class="text-blue-600 font-medium">Rawat Inap</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pelayanan Rawat Inap</h1>
            <p class="text-sm text-slate-500 mt-1">Daftar pasien aktif dirawat, observasi harian bangsal, dan manajemen tempat tidur poskestren</p>
        </div>

        <div class="flex items-center gap-3">
            <!-- Tombol Tambah Data Admisi Rawat Inap (Modal Pop-up) -->
            <button type="button" 
                    onclick="bukaModalAdmisiCepat('', '')" 
                    class="bg-blue-600 hover:bg-blue-700 text-white rounded-xl px-4 py-2.5 text-xs font-semibold shadow-sm shadow-blue-500/20 transition-all inline-flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Admisi Pasien Baru</span>
            </button>

            <!-- Tombol Utilitas: Pengaturan Bangsal & Kamar -->
            <button type="button" 
                    onclick="bukaModalAturKamar('peta')" 
                    class="border border-slate-300 text-slate-700 bg-white hover:bg-slate-50 rounded-xl px-4 py-2.5 text-xs font-semibold shadow-sm transition-all inline-flex items-center gap-2 group">
                <span>Pengaturan Bangsal &amp; Kamar</span>
                <span class="sr-only">Atur Bangsal &amp; Kamar</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 group-hover:bg-blue-100 group-hover:text-blue-700 transition-colors">
                    {{ $allKamars->count() }} Ruang
                </span>
            </button>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between shadow-sm">
        <span class="font-medium">{{ session('success') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center justify-between shadow-sm">
        <span class="font-medium">{{ session('error') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700">&times;</button>
    </div>
    @endif

    @if($errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs shadow-sm space-y-1">
        <div class="font-bold">Terjadi kesalahan validasi:</div>
        <ul class="list-disc list-inside pl-1 text-[11px]">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- 4 Metrik Ringkas Kapasitas Bangsal (Minimalist Overview) -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
        <div class="sr-only">
            <span>Ringkasan Kapasitas Bangsal &amp; Kamar</span>
            <span>Total Kamar Aktif</span>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 divide-y lg:divide-y-0 lg:divide-x divide-slate-100">
            <!-- Total Kapasitas Bed -->
            <div class="pt-2 lg:pt-0 lg:px-4 first:pl-0">
                <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                    Total Kapasitas
                    <span class="sr-only">Total Bed</span>
                </div>
                <div class="mt-1.5 flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-slate-900">{{ $summary['total_bed'] }}</span>
                    <span class="text-xs text-slate-500">Tempat Tidur</span>
                </div>
                <p class="text-[11px] text-slate-400 mt-0.5">{{ $summary['total_kamar_aktif'] ?? count($bedLayout) }} Ruang Bangsal Aktif</p>
            </div>

            <!-- Pasien Dirawat -->
            <div class="pt-3 sm:pt-2 lg:pt-0 lg:px-4">
                <div class="text-[11px] font-semibold text-rose-600 uppercase tracking-wider">
                    Pasien Dirawat
                    <span class="sr-only">Bed Terisi</span>
                </div>
                <div class="mt-1.5 flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-rose-600">{{ $summary['terisi'] }}</span>
                    <span class="text-xs text-rose-600 font-medium">Santri Aktif</span>
                </div>
                <p class="text-[11px] text-slate-400 mt-0.5">Sedang dalam perawatan medis</p>
            </div>

            <!-- Bed Kosong / Siap Pakai -->
            <div class="pt-3 lg:pt-0 lg:px-4">
                <div class="text-[11px] font-semibold text-emerald-600 uppercase tracking-wider">
                    Bed Kosong
                    <span class="sr-only">Bed Kosong / Tersedia</span>
                </div>
                <div class="mt-1.5 flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-emerald-600">{{ $summary['tersedia'] }}</span>
                    <span class="text-xs text-emerald-600 font-medium">Siap Pakai</span>
                </div>
                <p class="text-[11px] text-slate-400 mt-0.5">Tersedia untuk pasien baru</p>
            </div>

            <!-- Tingkat Okupansi (BOR %) -->
            @php
                $bor = $summary['total_bed'] > 0 ? round(($summary['terisi'] / $summary['total_bed']) * 100, 1) : 0;
            @endphp
            <div class="pt-3 lg:pt-0 lg:px-4">
                <div class="text-[11px] font-semibold text-blue-600 uppercase tracking-wider">Tingkat Okupansi (BOR)</div>
                <div class="mt-1.5 flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-blue-700">{{ $bor }}%</span>
                    <span class="text-xs text-slate-500">Bed Occupancy Rate</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-1.5 mt-2 overflow-hidden">
                    <div class="bg-blue-600 h-1.5 rounded-full transition-all duration-500" style="width: {{ min(100, $bor) }}%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- TABEL UTAMA: DAFTAR PASIEN RAWAT INAP (MINIMALIST SINGLE-VIEW) -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <!-- Sub-Tabs Navigasi & Pencarian Cepat -->
        <div class="border-b border-slate-200 bg-slate-50/50 px-4 pt-3 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex items-center gap-2 overflow-x-auto">
                <a href="{{ route('rawat-inap.index', ['tab' => 'aktif', 'q' => $searchQuery]) }}" 
                   class="px-4 py-2.5 text-xs font-semibold rounded-t-lg transition-all {{ $activeTab !== 'history' ? 'bg-white text-blue-600 border-t-2 border-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                    Pasien Sedang Dirawat ({{ $activePatients->count() }})
                </a>
                <a href="{{ route('rawat-inap.index', ['tab' => 'history', 'q' => $searchQuery]) }}" 
                   class="px-4 py-2.5 text-xs font-semibold rounded-t-lg transition-all {{ $activeTab === 'history' ? 'bg-white text-blue-600 border-t-2 border-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                    Riwayat Checkout Selesai
                </a>
            </div>

            <!-- Form Pencarian Santri -->
            <form method="GET" action="{{ route('rawat-inap.index') }}" class="pb-3 md:pb-2 flex items-center gap-2 w-full md:w-auto">
                <input type="hidden" name="tab" value="{{ $activeTab === 'history' ? 'history' : 'aktif' }}">
                <div class="relative flex-1 sm:w-64">
                    <input type="text" name="q" id="rawat-inap-search" value="{{ $searchQuery }}" autocomplete="off" placeholder="Cari santri, no RM, kamar..." 
                           class="w-full pl-8 pr-8 py-1.5 text-xs bg-white border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <div id="rawat-inap-search-spinner" class="hidden absolute right-2.5 top-2">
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

        <div id="rawat-inap-table-container">
        @if($activeTab !== 'history')
            <!-- TAB 1: DAFTAR PASIEN SEDANG DIRAWAT (ACTIVE INPATIENTS) -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4 w-px whitespace-nowrap">No. Bed / Kamar</th>
                            <th class="py-3 px-4 min-w-[200px]">No. RM &amp; Nama Santri</th>
                            <th class="py-3 px-4 min-w-[130px]">Asrama &amp; Kamar</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap">Tgl Masuk (Lama Rawat)</th>
                            <th class="py-3 px-4 min-w-[160px]">Diagnosa Utama (ICD-10)</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap">Status Observasi Terakhir</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                        @forelse($activePatients as $pt)
                        @php
                            $latestObs = $pt->observasis->sortByDesc('id_observasi')->first();
                            $diagnosa = $pt->diagnosa_awal ?: ($pt->pemeriksaan?->diagnosa ?: ($pt->keluhan_masuk ?: 'Observasi Klinis'));
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <!-- No Bed / Kamar -->
                            <td class="py-3.5 px-4 w-px whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-800 font-bold text-xs border border-blue-200">
                                    <span>{{ $pt->kamar }}</span>
                                    <span class="text-blue-400">&bull;</span>
                                    <span>{{ $pt->tempat_tidur }}</span>
                                </div>
                            </td>

                            <!-- No RM & Nama Santri -->
                            <td class="py-3.5 px-4 min-w-[200px]">
                                <a href="{{ route('rawat-inap.show', $pt->id_rawat_inap) }}" class="font-bold text-slate-900 hover:text-blue-600 transition-colors block">
                                    {{ $pt->santri->nama ?? '-' }}
                                </a>
                                <div class="text-[11px] text-slate-400 font-mono mt-0.5">
                                    RM: {{ $pt->santri->no_rm ?? '-' }} &bull; NIS: {{ $pt->santri?->nis_label ?? '-' }}
                                </div>
                            </td>

                            <!-- Asrama -->
                            <td class="py-3.5 px-4 min-w-[130px] text-slate-600">
                                <div class="font-medium text-slate-800">{{ $pt->santri->asrama ?: '-' }}</div>
                                <div class="text-[11px] text-slate-400">Kamar: {{ $pt->santri->kamar ?: '-' }}</div>
                            </td>

                            <!-- Tgl Masuk (Lama Rawat) -->
                            <td class="py-3.5 px-4 w-px whitespace-nowrap text-slate-600">
                                <div class="font-medium">{{ $pt->tanggal_masuk ? \Carbon\Carbon::parse($pt->tanggal_masuk)->format('d/m/Y H:i') : '-' }}</div>
                                <div class="text-[10px] text-blue-600 font-semibold mt-0.5">
                                    {{ $pt->durasi_rawat }}
                                </div>
                            </td>

                            <!-- Diagnosa Utama (ICD-10) -->
                            <td class="py-3.5 px-4 min-w-[160px] text-slate-700">
                                <span class="font-medium">{{ $diagnosa }}</span>
                                @if($pt->pemeriksaan && $pt->pemeriksaan->penyakitPrimary)
                                    <div class="text-[10px] text-slate-400 font-mono">ICD: {{ $pt->pemeriksaan->penyakitPrimary->kode_icd }}</div>
                                @endif
                            </td>

                            <!-- Status Observasi Terakhir -->
                            <td class="py-3.5 px-4 w-px whitespace-nowrap">
                                @if($latestObs)
                                    <div class="text-xs font-semibold text-slate-800">
                                        {{ \Carbon\Carbon::parse($latestObs->created_at)->format('d/m H:i') }}
                                    </div>
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 mt-0.5">
                                        {{ $latestObs->kondisi_pasien ?: 'Stabil' }}
                                    </span>
                                @else
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                        Belum diobservasi
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi Per Pasien -->
                            <td class="py-3.5 px-4 w-px whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" 
                                            onclick="bukaModalObservasi({{ $pt->id_rawat_inap }}, '{{ addslashes($pt->santri->nama ?? '-') }}', '{{ addslashes($pt->kamar) }} - {{ addslashes($pt->tempat_tidur) }}')" 
                                            class="px-3 py-2 min-h-[44px] sm:min-h-0 sm:py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold rounded-lg text-xs transition-all border border-blue-200">
                                        Observasi <span class="sr-only">SOAP/TTV</span>
                                    </button>

                                    <button type="button" 
                                            onclick="bukaModalCheckout({{ $pt->id_rawat_inap }}, '{{ addslashes($pt->santri->nama ?? '-') }}', '{{ addslashes($pt->kamar) }} - {{ addslashes($pt->tempat_tidur) }}')" 
                                            class="px-3 py-2 min-h-[44px] sm:min-h-0 sm:py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold rounded-lg text-xs transition-all border border-rose-200">
                                        Checkout
                                    </button>

                                    <a href="{{ route('rawat-inap.show', $pt->id_rawat_inap) }}" 
                                       class="inline-flex items-center px-3 py-2 min-h-[44px] sm:min-h-0 sm:py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium rounded-lg text-xs transition-all">
                                        Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400 text-xs">
                                Tidak ada santri yang sedang dirawat inap saat ini. Seluruh tempat tidur tersedia.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @else
            <!-- TAB 2: RIWAYAT CHECKOUT SELESAI -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4 w-px whitespace-nowrap">No. Rawat Inap</th>
                            <th class="py-3 px-4 min-w-[180px]">Santri Pasien</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap">Kamar &amp; Bed</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap">Tgl Masuk - Keluar</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap text-center">Hasil Akhir</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap">Petugas DPJP</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($history as $h)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 w-px whitespace-nowrap font-mono font-bold text-slate-900">
                                {{ $h->no_rawat_inap }}
                            </td>
                            <td class="py-3.5 px-4 min-w-[180px]">
                                <div class="font-semibold text-slate-800">{{ $h->santri->nama ?? '-' }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">RM: {{ $h->santri->no_rm ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 w-px whitespace-nowrap text-slate-600 font-medium">
                                {{ $h->kamar }} - {{ $h->tempat_tidur }}
                            </td>
                            <td class="py-3.5 px-4 w-px whitespace-nowrap text-slate-600">
                                <div>{{ $h->tanggal_masuk ? \Carbon\Carbon::parse($h->tanggal_masuk)->format('d/m/Y') : '-' }} s/d {{ $h->tanggal_keluar ? \Carbon\Carbon::parse($h->tanggal_keluar)->format('d/m/Y') : '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 w-px whitespace-nowrap text-center">
                                @if($h->hasil_akhir === 'SEMBUH')
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold border border-emerald-200 text-[11px]">Sembuh</span>
                                @elseif($h->hasil_akhir === 'RUJUK')
                                    <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-semibold border border-amber-200 text-[11px]">Dirujuk</span>
                                @elseif($h->hasil_akhir === 'PULANG')
                                    <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold border border-indigo-200 text-[11px]">Izin Pulang</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-50 text-slate-600 font-semibold text-[11px]">{{ $h->hasil_akhir ?? '-' }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 w-px whitespace-nowrap text-slate-600">
                                {{ $h->penanggungJawab->nama_lengkap ?? 'Petugas' }}
                            </td>
                            <td class="py-3.5 px-4 w-px whitespace-nowrap text-right">
                                <a href="{{ route('rawat-inap.show', $h->id_rawat_inap) }}" 
                                   class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium rounded text-xs transition-all">
                                    Detail
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400 text-xs">
                                Tidak ada riwayat santri selesai rawat inap.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($history->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">
                {{ $history->links() }}
            </div>
            @endif
        @endif
        </div>
    </div>

</div>

<!-- ========================================================================= -->
<!-- 1. MODAL TERPADU: MANAJEMEN BANGSAL & KETERSEDIAAN TEMPAT TIDUR           -->
<!-- ========================================================================= -->
<div id="modalAturKamar" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm hidden p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-150">
        <!-- Header Modal Clean (Teks tebal tanpa SVG hiasan) -->
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <div>
                <h3 class="text-base font-bold text-slate-900">Manajemen Bangsal &amp; Ketersediaan Tempat Tidur</h3>
                
            </div>
            <button type="button" onclick="tutupModalAturKamar()" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Tab Bar Dalam Modal -->
        <div class="border-b border-slate-200 bg-white px-6 pt-3 flex items-center gap-3">
            <button type="button" 
                    id="btn-tab-peta" 
                    onclick="gantiTabModalKamar('peta')" 
                    class="px-4 py-2 text-xs font-bold rounded-t-lg border-b-2 border-blue-600 text-blue-700 transition-all">
                Peta &amp; Ketersediaan Bed <span class="sr-only">Peta Tempat Tidur Bangsal Poskestren</span>
            </button>
            <button type="button" 
                    id="btn-tab-pengaturan" 
                    onclick="gantiTabModalKamar('pengaturan')" 
                    class="px-4 py-2 text-xs font-semibold rounded-t-lg border-b-2 border-transparent text-slate-500 hover:text-slate-700 transition-all">
                Pengaturan Kamar &amp; Kapasitas (CRUD)
            </button>
        </div>

        <!-- Body Modal Content -->
        <div class="p-6 max-h-[72vh] overflow-y-auto space-y-6">

            <!-- TAB 1 CONTENT: STATUS & PETA KETERSEDIAAN BED -->
            <div id="content-tab-peta" class="space-y-4">
                <div class="flex items-center justify-between flex-wrap gap-2 pb-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200">
                           
                            Tersedia ({{ $summary['tersedia'] }})
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-full border border-blue-200">
                            Terisi ({{ $summary['terisi'] }}) <span class="sr-only">Terisi Pasien</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 bg-slate-100 px-2.5 py-1 rounded-full border border-slate-200">
                            Perbaikan/Nonaktif ({{ $summary['perbaikan'] ?? 0 }})
                        </span>
                    </div>
                </div>

                <!-- Grid Visual Bangsal & Kamar -->
                <div class="space-y-4">
                    @foreach($bedLayout as $kamarName => $beds)
                    @php
                        $countBeds = count($beds);
                        $terisiCount = collect($beds)->where('status', 'TERISI')->count();
                        $perbaikanCount = collect($beds)->where('status', 'PERBAIKAN')->count();
                        $tersediaCount = collect($beds)->where('status', 'TERSEDIA')->count();
                        $currentKamarObj = $allKamars->firstWhere('nama_kamar', $kamarName);
                        $kmId = $currentKamarObj?->id_kamar ?? ($beds[0]['id_kamar'] ?? null);
                        $bedsJson = $currentKamarObj ? json_encode($currentKamarObj->getBedLabels()) : json_encode(array_column($beds, 'tempat_tidur'));
                    @endphp
                    <div class="bg-slate-50/70 rounded-xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-200/80 flex-wrap gap-2">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h4 class="text-sm font-bold text-slate-900">{{ $kamarName }}</h4>
                                @if($currentKamarObj && $currentKamarObj->kategori === 'Putri')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-pink-50 text-pink-700 border border-pink-200">Putri</span>
                                @elseif($currentKamarObj && $currentKamarObj->kategori === 'Umum')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">Umum</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">{{ $currentKamarObj->kategori ?? 'Putra' }}</span>
                                @endif

                                @if($currentKamarObj && in_array(strtoupper((string) $currentKamarObj->status), ['NONAKTIF', 'PERBAIKAN'], true))
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">{{ $currentKamarObj->status }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                                @endif

                                <p class="text-[11px] text-slate-500 ml-1">
                                    {{ $countBeds }} Total Bed &bull; <span class="text-emerald-600 font-semibold">{{ $tersediaCount }} Tersedia</span> &bull; <span class="text-blue-600 font-semibold">{{ $terisiCount }} Terisi</span>
                                    @if($perbaikanCount > 0)
                                        &bull; <span class="text-slate-500 font-semibold">{{ $perbaikanCount }} Perbaikan</span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                @if($currentKamarObj)
                                <button type="button" 
                                        onclick="bukaModalEditKamar({{ $currentKamarObj->id_kamar }}, '{{ addslashes($currentKamarObj->nama_kamar) }}', {{ $currentKamarObj->kapasitas_bed }}, '{{ $currentKamarObj->status }}', '{{ addslashes($currentKamarObj->keterangan ?? '') }}', '{{ addslashes($currentKamarObj->fasilitas ?? '') }}', '{{ $currentKamarObj->kategori ?? 'Putra' }}', {{ $bedsJson }})" 
                                        class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 rounded text-[11px] font-semibold border border-slate-200 transition-all">
                                    Edit Bangsal
                                </button>
                                @endif
                                <button type="button" 
                                        onclick="bukaRincianKamar('{{ addslashes($kamarName) }}', {{ $countBeds }}, {{ $terisiCount }}, {{ $tersediaCount }})" 
                                        class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 rounded text-[11px] font-semibold border border-slate-200 transition-all">
                                    Rincian
                                </button>
                            </div>
                        </div>

                        <!-- Bed Items Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                            @foreach($beds as $b)
                                @php
                                    $bedIdKamar = $b['id_kamar'] ?? $kmId;
                                @endphp
                                @if($b['status'] === 'TERISI' && $b['pasien'])
                                    <!-- BED TERISI (Biru) -->
                                    <div class="p-3 rounded-xl border border-blue-300 bg-blue-50/40 shadow-xs flex flex-col justify-between">
                                        <div>
                                            <div class="flex items-center justify-between gap-1 mb-1.5">
                                                <span class="font-bold text-xs text-blue-900">{{ $b['tempat_tidur'] }}</span>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-700 border border-blue-200">Terisi <span class="sr-only">Terisi Pasien</span></span>
                                            </div>
                                            <div class="font-bold text-xs text-slate-900 truncate" title="{{ $b['pasien']->santri->nama ?? '-' }}">
                                                {{ $b['pasien']->santri->nama ?? '-' }}
                                            </div>
                                            <div class="text-[10px] text-slate-500 font-mono">
                                                RM: {{ $b['pasien']->santri->no_rm ?? '-' }}
                                            </div>
                                            <div class="text-[10px] text-slate-600 mt-1 truncate" title="{{ $b['pasien']->diagnosa_awal ?: 'Observasi' }}">
                                                {{ $b['pasien']->diagnosa_awal ?: 'Observasi' }}
                                            </div>
                                        </div>
                                        <div class="pt-2.5 mt-2.5 border-t border-blue-200/60 flex items-center justify-between gap-1 text-[10px]">
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" 
                                                        onclick="tutupModalAturKamar(); bukaModalObservasi({{ $b['pasien']->id_rawat_inap }}, '{{ addslashes($b['pasien']->santri->nama ?? '-') }}', '{{ addslashes($kamarName) }} - {{ addslashes($b['tempat_tidur']) }}')" 
                                                        class="text-blue-700 font-semibold hover:underline">
                                                    SOAP/TTV
                                                </button>
                                                <span class="text-blue-300">&bull;</span>
                                                <a href="{{ route('rawat-inap.show', $b['pasien']->id_rawat_inap) }}" class="text-slate-600 font-semibold hover:underline">
                                                    Detail
                                                </a>
                                            </div>
                                            <button type="button" 
                                                    onclick="(window.showAppAlert || alert)('Tempat tidur {{ $b['tempat_tidur'] }} sedang terisi pasien aktif dan dilarang untuk dihapus.', 'warning')" 
                                                    title="Bed sedang terisi pasien - Dilarang dihapus"
                                                    class="px-1.5 py-0.5 text-[10px] font-semibold text-slate-400 hover:text-slate-600 cursor-not-allowed">
                                                Terkunci
                                            </button>
                                        </div>
                                    </div>
                                @elseif($b['status'] === 'PERBAIKAN')
                                    <!-- BED PERBAIKAN / NONAKTIF (Abu-abu) -->
                                    <div class="p-3 rounded-xl border border-slate-300 bg-slate-100/70 shadow-xs flex flex-col justify-between">
                                        <div>
                                            <div class="flex items-center justify-between gap-1 mb-1.5">
                                                <span class="font-bold text-xs text-slate-800">{{ $b['tempat_tidur'] }}</span>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-200 text-slate-700 border border-slate-300">Perbaikan/Nonaktif</span>
                                            </div>
                                            <div class="text-xs text-slate-700 font-medium">Dalam Pemeliharaan</div>
                                            <div class="text-[10px] text-slate-500 mt-0.5">Sterilisasi / perbaikan bed</div>
                                        </div>
                                        <div class="pt-2.5 mt-2.5 border-t border-slate-200 flex items-center justify-between gap-1 text-[10px]">
                                            @if($currentKamarObj)
                                            <button type="button" 
                                                    onclick="bukaModalEditKamar({{ $currentKamarObj->id_kamar }}, '{{ addslashes($currentKamarObj->nama_kamar) }}', {{ $currentKamarObj->kapasitas_bed }}, '{{ $currentKamarObj->status }}', '{{ addslashes($currentKamarObj->keterangan ?? '') }}', '{{ addslashes($currentKamarObj->fasilitas ?? '') }}', '{{ $currentKamarObj->kategori ?? 'Putra' }}', {{ $bedsJson }}, '{{ addslashes($b['tempat_tidur']) }}')" 
                                                    class="px-2 py-1 bg-white hover:bg-slate-200 text-slate-700 rounded font-semibold border border-slate-300 transition-all">
                                                Edit / Aktifkan
                                            </button>
                                            @endif
                                            @if($bedIdKamar)
                                            <form action="{{ route('rawat-inap.kamar.destroy', $bedIdKamar) }}?bed={{ urlencode($b['tempat_tidur']) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" 
                                                        onclick="return confirm('Hapus tempat tidur {{ $b['tempat_tidur'] }} dari kamar {{ $kamarName }}?')" 
                                                        class="px-2 py-1 text-rose-600 hover:text-rose-700 hover:bg-rose-50 rounded font-semibold border border-rose-200 transition-all">
                                                    Hapus Bed
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <!-- BED TERSEDIA / KOSONG (Hijau) -->
                                    <div class="p-3 rounded-xl border border-emerald-300 bg-emerald-50/40 shadow-xs flex flex-col justify-between hover:bg-emerald-50/70 transition-all">
                                        <div>
                                            <div class="flex items-center justify-between gap-1 mb-1.5">
                                                <span class="font-bold text-xs text-emerald-900">{{ $b['tempat_tidur'] }}</span>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">Tersedia</span>
                                            </div>
                                            <div class="text-xs text-emerald-800 font-medium">Siap Digunakan</div>
                                            <div class="text-[10px] text-slate-400 mt-0.5">Kondisi siap huni</div>
                                        </div>
                                        <div class="pt-2.5 mt-2.5 border-t border-emerald-200/60 space-y-1.5">
                                            <button type="button" 
                                                    onclick="tutupModalAturKamar(); bukaModalAdmisiCepat('{{ addslashes($kamarName) }}', '{{ addslashes($b['tempat_tidur']) }}')" 
                                                    class="w-full py-1 text-center bg-emerald-600 hover:bg-emerald-700 text-white rounded font-bold text-[10px] shadow-xs transition-all">
                                                + Admisi Pasien
                                            </button>
                                            <div class="flex items-center justify-between gap-1 text-[10px]">
                                                @if($currentKamarObj)
                                                <button type="button" 
                                                        onclick="bukaModalEditKamar({{ $currentKamarObj->id_kamar }}, '{{ addslashes($currentKamarObj->nama_kamar) }}', {{ $currentKamarObj->kapasitas_bed }}, '{{ $currentKamarObj->status }}', '{{ addslashes($currentKamarObj->keterangan ?? '') }}', '{{ addslashes($currentKamarObj->fasilitas ?? '') }}', '{{ $currentKamarObj->kategori ?? 'Putra' }}', {{ $bedsJson }}, '{{ addslashes($b['tempat_tidur']) }}')" 
                                                        class="text-slate-600 hover:text-slate-900 font-semibold hover:underline">
                                                    Edit Bed
                                                </button>
                                                @endif
                                                @if($bedIdKamar)
                                                <form action="{{ route('rawat-inap.kamar.destroy', $bedIdKamar) }}?bed={{ urlencode($b['tempat_tidur']) }}" method="POST" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" 
                                                            onclick="return confirm('Hapus tempat tidur {{ $b['tempat_tidur'] }} dari kamar {{ $kamarName }}?')" 
                                                            class="text-rose-600 hover:text-rose-800 font-semibold hover:underline">
                                                        Hapus Bed
                                                    </button>
                                                </form>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- TAB 2 CONTENT: PENGATURAN KAMAR & BED (CRUD CEPAT) -->
            <div id="content-tab-pengaturan" class="space-y-5 hidden">
                <!-- Form Tambah Kamar & Bed Baru -->
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 mb-3">Tambah Kamar / Bed Baru</h4>
                    <form action="{{ route('rawat-inap.kamar.store') }}" method="POST" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                    Nama Bangsal / Kamar <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" name="nama_kamar" list="list_kamar_names" required placeholder="Pilih atau ketik kamar..." 
                                       class="w-full px-3 py-1.5 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                                <datalist id="list_kamar_names">
                                    @foreach($allKamars as $km)
                                        <option value="{{ $km->nama_kamar }}">{{ $km->nama_kamar }} ({{ $km->kategori ?? 'Putra' }})</option>
                                    @endforeach
                                </datalist>
                                <p class="text-[10px] text-slate-400 mt-0.5">Pilih kamar yang ada untuk menambah bed, atau ketik nama baru.</p>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                    Nomor / Kode Bed <span class="text-slate-400 font-normal">(Opsional)</span>
                                </label>
                                <input type="text" name="nomor_bed" placeholder="Misal: Bed 01, Bed VIP, Bed 4" 
                                       class="w-full px-3 py-1.5 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                                <p class="text-[10px] text-slate-400 mt-0.5">Nomor bed tidak boleh duplikat dalam satu bangsal.</p>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                    Kategori Bangsal <span class="text-rose-500">*</span>
                                </label>
                                <select name="kategori" required 
                                        class="w-full px-3 py-1.5 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                                    <option value="Putra">Putra (Bangsal Santri Putra)</option>
                                    <option value="Putri">Putri (Bangsal Santri Putri)</option>
                                    <option value="Umum">Umum (Bangsal Umum / Isolasi)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                    Status Operasional <span class="text-rose-500">*</span>
                                </label>
                                <select name="status" required 
                                        class="w-full px-3 py-1.5 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                                    <option value="AKTIF">AKTIF (Siap Menerima Pasien)</option>
                                    <option value="PERBAIKAN">PERBAIKAN (Pemeliharaan / Rusak)</option>
                                    <option value="NONAKTIF">NONAKTIF (Sterilisasi / Renovasi)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Fasilitas Kamar</label>
                                <input type="text" name="fasilitas" placeholder="AC, Oksigen, KM Dalam" 
                                       class="w-full px-3 py-1.5 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Keterangan / Posisi</label>
                                <input type="text" name="keterangan" placeholder="Lantai 1 Poskestren" 
                                       class="w-full px-3 py-1.5 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                            </div>
                        </div>
                        <div class="flex justify-end pt-1">
                            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm transition-all">
                                Simpan Kamar &amp; Bed Baru
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Tabel Daftar Kamar -->
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-2.5">Daftar Kamar &amp; Bangsal Terdaftar</h4>
                    <div class="border border-slate-200 rounded-xl overflow-x-auto shadow-sm">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase text-[10px] tracking-wider">
                                <tr>
                                    <th class="py-2.5 px-3">Nama Kamar &amp; Kategori</th>
                                    <th class="py-2.5 px-3">Daftar Bed (Nomor Bed)</th>
                                    <th class="py-2.5 px-3 text-center">Kapasitas</th>
                                    <th class="py-2.5 px-3 text-center">Status</th>
                                    <th class="py-2.5 px-3">Fasilitas</th>
                                    <th class="py-2.5 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($allKamars as $km)
                                @php
                                    $kmBeds = $km->getBedLabels();
                                    $kmBedsJson = json_encode($kmBeds);
                                    $hasActivePatientInRoom = \App\Models\RawatInap::where('kamar', $km->nama_kamar)->where('status', 'DIRAWAT')->exists();
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-2.5 px-3">
                                        <div class="font-bold text-slate-800">{{ $km->nama_kamar }}</div>
                                        <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-semibold mt-0.5 {{ $km->kategori === 'Putri' ? 'bg-pink-50 text-pink-700 border border-pink-200' : ($km->kategori === 'Umum' ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-sky-50 text-sky-700 border border-sky-200') }}">
                                            {{ $km->kategori ?? 'Putra' }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="flex flex-wrap gap-1 max-w-xs">
                                            @foreach($kmBeds as $bLabel)
                                                @php
                                                    $isBedOccupied = \App\Models\RawatInap::where('kamar', $km->nama_kamar)->where('tempat_tidur', $bLabel)->where('status', 'DIRAWAT')->exists();
                                                @endphp
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-medium {{ $isBedOccupied ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                                    <span>{{ $bLabel }}</span>
                                                    @if($isBedOccupied)
                                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500" title="Sedang terisi pasien"></span>
                                                    @else
                                                        <form action="{{ route('rawat-inap.kamar.destroy', $km->id_kamar) }}?bed={{ urlencode($bLabel) }}" method="POST" class="inline">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" 
                                                                    onclick="return confirm('Hapus tempat tidur {{ $bLabel }} dari kamar {{ $km->nama_kamar }}?')" 
                                                                    title="Hapus bed ini" 
                                                                    class="text-rose-400 hover:text-rose-600 font-bold ml-0.5">
                                                                &times;
                                                            </button>
                                                        </form>
                                                    @endif
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 text-center font-mono font-semibold text-blue-700">{{ $km->kapasitas_bed }} Bed</td>
                                    <td class="py-2.5 px-3 text-center">
                                        @if($km->status === 'AKTIF')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Aktif</span>
                                        @elseif($km->status === 'PERBAIKAN')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Perbaikan</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-slate-600 text-[11px]">{{ $km->fasilitas ?: '-' }}</td>
                                    <td class="py-2.5 px-3 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" 
                                                    onclick="bukaModalEditKamar({{ $km->id_kamar }}, '{{ addslashes($km->nama_kamar) }}', {{ $km->kapasitas_bed }}, '{{ $km->status }}', '{{ addslashes($km->keterangan ?? '') }}', '{{ addslashes($km->fasilitas ?? '') }}', '{{ $km->kategori ?? 'Putra' }}', {{ $kmBedsJson }})" 
                                                    class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded text-[11px] font-semibold transition-all">
                                                Edit
                                            </button>

                                            <form action="{{ route('rawat-inap.kamar.toggle', $km->id_kamar) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" 
                                                        onclick="return confirm('Ubah status operasional kamar {{ $km->nama_kamar }}?')" 
                                                        class="px-2 py-1 {{ $km->status === 'AKTIF' ? 'bg-amber-50 text-amber-700 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }} rounded text-[11px] font-semibold border transition-all">
                                                    {{ $km->status === 'AKTIF' ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>

                                            @if($hasActivePatientInRoom)
                                                <button type="button" 
                                                        onclick="(window.showAppAlert || alert)('Kamar {{ $km->nama_kamar }} tidak dapat dihapus karena masih ada santri yang sedang dirawat aktif.', 'warning')" 
                                                        title="Kamar sedang ditempati pasien aktif - Dilarang dihapus" 
                                                        class="px-2 py-1 bg-slate-100 text-slate-400 rounded text-[11px] font-semibold cursor-not-allowed">
                                                    Hapus
                                                </button>
                                            @else
                                                <form action="{{ route('rawat-inap.kamar.destroy', $km->id_kamar) }}" method="POST" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" 
                                                            onclick="return confirm('Hapus kamar {{ $km->nama_kamar }} secara permanen?')" 
                                                            class="px-2 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded text-[11px] font-semibold border border-rose-200 transition-all">
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="py-6 text-center text-slate-400">Belum ada kamar yang tersimpan di database.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 2. MODAL ADMISI PASIEN CEPAT (Quick Admission Modal)                      -->
<!-- ========================================================================= -->
<div id="modalAdmisiCepat" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm hidden p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-xl overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-150">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <div>
                <h3 class="text-base font-bold text-slate-900">Admisi Pasien Rawat Inap</h3>
                <p class="text-xs text-slate-500 mt-0.5">Pilih santri pasien dan alokasikan ke tempat tidur yang tersedia</p>
            </div>
            <button type="button" onclick="tutupModalAdmisiCepat()" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="{{ route('rawat-inap.store') }}" method="POST" class="p-6 space-y-4">
            @csrf
            
            <!-- Pilih Santri / Pendaftaran -->
            <div>
                <label for="admisi_id_pendaftaran" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Pilih Santri Pasien <span class="text-rose-500">*</span>
                </label>
                <select name="id_pendaftaran" id="admisi_id_pendaftaran" required 
                        class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-slate-50">
                    <option value="">-- Pilih Santri Pasien --</option>
                    @forelse($candidates as $cand)
                        <option value="{{ $cand->id_pendaftaran }}" data-diagnosa="{{ $cand->pemeriksaan?->diagnosa ?? ($cand->keluhan_awal ?? '') }}">
                            {{ $cand->santri->nama ?? '-' }} (RM: {{ $cand->santri->no_rm ?? '-' }}) &bull; {{ $cand->pemeriksaan?->diagnosa ?: ($cand->keluhan_awal ?: 'Instruksi Dokter') }}
                        </option>
                    @empty
                        <option value="" disabled>-- Tidak ada santri yang menunggu admisi rawat inap --</option>
                    @endforelse
                </select>
                <p class="text-[10px] text-slate-400 mt-1">Daftar memuat santri dengan instruksi rawat inap (tidak menampilkan pasien yang sedang dirawat atau sudah checkout).</p>
            </div>

            <!-- Pilih Alokasi Tempat Tidur (Hanya Menampilkan Bed Kosong) -->
            <div>
                <label for="admisi_bed_selector" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Pilih Bangsal &amp; Tempat Tidur Kosong <span class="text-rose-500">*</span>
                </label>
                <select id="admisi_bed_selector" required onchange="handleBedSelectorChange(this)"
                        class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-slate-50 font-medium">
                    <option value="">-- Pilih Tempat Tidur (Status Kosong) --</option>
                    @php $hasEmptyBed = false; @endphp
                    @foreach($bedLayout as $kamarName => $beds)
                        @php
                            $emptyInKamar = collect($beds)->where('status', 'TERSEDIA');
                        @endphp
                        @if($emptyInKamar->count() > 0)
                            @php $hasEmptyBed = true; @endphp
                            <optgroup label="{{ $kamarName }} ({{ $emptyInKamar->count() }} Bed Tersedia)">
                                @foreach($emptyInKamar as $b)
                                    <option value="{{ $kamarName }}|{{ $b['tempat_tidur'] }}">
                                        {{ $kamarName }} &bull; {{ $b['tempat_tidur'] }} (Kosong / Siap Pakai)
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>

                <!-- Hidden inputs for backend binding -->
                <input type="hidden" name="kamar" id="admisi_kamar">
                <input type="hidden" name="tempat_tidur" id="admisi_tempat_tidur">

                @if(! $hasEmptyBed)
                    <p class="text-[11px] text-rose-600 font-semibold mt-1">
                        Peringatan: Seluruh tempat tidur bangsal saat ini terisi penuh! Kelola kamar atau lakukan checkout pasien terlebih dahulu.
                    </p>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <!-- Diagnosa Awal -->
                <div>
                    <label for="admisi_diagnosa_awal" class="block text-xs font-semibold text-slate-700 mb-1">Diagnosa Masuk</label>
                    <div class="relative" id="wrapperLiveSearchDiagnosaAdmisi">
                        <input type="text" name="diagnosa_awal" id="admisi_diagnosa_awal" autocomplete="off"
                               placeholder="Ketik diagnosa masuk (gunakan ↑↓ & Enter)..." 
                               class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <div id="dropdownListDiagnosaAdmisi" class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-48 overflow-y-auto divide-y divide-slate-100 hidden"></div>
                    </div>
                </div>

                <!-- Keluhan Masuk -->
                <div>
                    <label for="admisi_keluhan_masuk" class="block text-xs font-semibold text-slate-700 mb-1">Keluhan Utama</label>
                    <input type="text" name="keluhan_masuk" id="admisi_keluhan_masuk" placeholder="Misal: Demam tinggi 3 hari, lemas" 
                           class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
            </div>

            <!-- Tindakan Awal / Infus Masuk -->
            @if(isset($masterTindakan) && $masterTindakan->count() > 0)
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tindakan Medis Awal Masuk (Opsional)</label>
                <div class="relative" id="wrapperLiveSearchTindakanAdmisi">
                    <div class="relative flex items-center">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" id="cari_tindakan_admisi" autocomplete="off"
                               placeholder="Ketik cari tindakan awal (gunakan ↑↓ & Enter)..." 
                               class="w-full pl-8 pr-7 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-800 transition">
                        <button type="button" id="btnClearTindakanAdmisi" onclick="resetLiveSearchTindakanAdmisi()" 
                                class="absolute right-2 top-2 text-slate-400 hover:text-rose-600 hidden">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div id="dropdownListTindakanAdmisi" class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-48 overflow-y-auto divide-y divide-slate-100 hidden"></div>

                    <select name="id_tindakan" id="admisi_id_tindakan" class="hidden">
                        <option value="">-- Tanpa Tindakan Medis Awal --</option>
                        @foreach($masterTindakan as $tdk)
                            <option value="{{ $tdk->id_tindakan }}" data-harga="{{ (float)$tdk->harga }}">{{ $tdk->nama_tindakan }} (Rp {{ number_format((float)$tdk->harga, 0, ',', '.') }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @endif

            <!-- Catatan Resep Awal -->
            <div>
                <label for="admisi_catatan_resep" class="block text-xs font-semibold text-slate-700 mb-1">Catatan Resep / Terapi Awal (Langsung ke Apotek)</label>
                <textarea name="catatan_resep" id="admisi_catatan_resep" rows="2" placeholder="Tulis instruksi cairan infus RL / obat bangsal..." 
                          class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none"></textarea>
            </div>

            <!-- Tombol Submit -->
            <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="tutupModalAdmisiCepat()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-all">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm shadow-blue-500/20 transition-all">
                    Simpan &amp; Alokasikan Bed
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 3. MODAL OBSERVASI & VISIT HARIAN BANGSAL (SOAP & Resep Terapi)           -->
<!-- ========================================================================= -->
<div id="modalObservasiPasien" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm hidden p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-xl overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-150">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <div>
                <h3 class="text-base font-bold text-slate-900">Catat Observasi &amp; Visit Harian</h3>
                <p class="text-xs text-slate-500 mt-0.5" id="obs_pasien_info">Pasien Rawat Inap</p>
            </div>
            <button type="button" onclick="tutupModalObservasi()" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="formObservasiPasien" method="POST" action="" class="p-6 space-y-4">
            @csrf

            <!-- Vital Signs (Tanda Vital) -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Tanda-Tanda Vital Pasien</label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div>
                        <label class="block text-[10px] text-slate-500 font-semibold mb-1">Tekanan Darah</label>
                        <input type="text" name="tekanan_darah" placeholder="120/80" 
                               class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-slate-50">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-500 font-semibold mb-1">Nadi (x/mnt)</label>
                        <input type="number" name="nadi" placeholder="80" 
                               class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-slate-50">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-500 font-semibold mb-1">Suhu (&deg;C)</label>
                        <input type="number" step="0.1" name="suhu" placeholder="36.8" 
                               class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-slate-50">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-500 font-semibold mb-1">Napas (x/mnt)</label>
                        <input type="number" name="respirasi" placeholder="20" 
                               class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-slate-50">
                    </div>
                </div>
            </div>

            <!-- Kondisi Pasien (SOAP) -->
            <div>
                <label for="obs_kondisi" class="block text-xs font-semibold text-slate-700 mb-1">
                    Catatan Perkembangan Pasien (SOAP) <span class="text-rose-500">*</span>
                </label>
                <textarea name="kondisi_pasien" id="obs_kondisi" rows="3" required placeholder="Keluhan subjektif, hasil pemeriksaan objektif, dan instruksi terapi..." 
                          class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none"></textarea>
            </div>

            <!-- Tindakan Visit Medis -->
            @if(isset($masterTindakan) && $masterTindakan->count() > 0)
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tindakan Medis Bangsal (Opsional)</label>
                <div class="relative" id="wrapperLiveSearchTindakanObsIndex">
                    <div class="relative flex items-center">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" id="cari_tindakan_obs_index" autocomplete="off"
                               placeholder="Ketik cari tindakan visit bangsal (gunakan ↑↓ & Enter)..." 
                               class="w-full pl-8 pr-7 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-800 transition">
                        <button type="button" id="btnClearTindakanObsIndex" onclick="resetLiveSearchTindakanObsIndex()" 
                                class="absolute right-2 top-2 text-slate-400 hover:text-rose-600 hidden">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div id="dropdownListTindakanObsIndex" class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-48 overflow-y-auto divide-y divide-slate-100 hidden"></div>

                    <select name="id_tindakan" id="obs_id_tindakan" class="hidden">
                        <option value="">-- Tanpa Tindakan Medis Tambahan --</option>
                        @foreach($masterTindakan as $tdk)
                            <option value="{{ $tdk->id_tindakan }}" data-harga="{{ (float)$tdk->harga }}">{{ $tdk->nama_tindakan }} (Rp {{ number_format((float)$tdk->harga, 0, ',', '.') }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @endif

            <!-- Permintaan Obat, Cairan Infus & Alkes Bangsal -->
            <div class="pt-3 border-t border-slate-100 space-y-4">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                            </svg>
                            <span>Permintaan Obat, Cairan Infus &amp; Alkes</span>
                        </h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">Pilih obat/cairan sesuai stok apotek. Data diteruskan sebagai catatan untuk Apoteker.</p>
                    </div>
                    <button type="button" onclick="tambahBarisObatObsModal()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-blue-600 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg transition shadow-xs cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Tambah Item</span>
                    </button>
                </div>

                <!-- Container Baris Obat Modal -->
                <div id="containerObatObsModal" class="space-y-3 p-4 bg-slate-50/70 border border-slate-200 rounded-xl"></div>

                <!-- Catatan Tambahan Resep / Pesan ke Apoteker -->
                <div>
                    <label for="obs_resep" class="block text-[11px] font-semibold text-slate-600 mb-1">Catatan Tambahan untuk Apoteker (Opsional)</label>
                    <textarea name="catatan_resep" id="obs_resep" rows="2" placeholder="Tulis instruksi khusus ke apoteker jika diperlukan..." 
                              class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-slate-50/50"></textarea>
                </div>

                <div class="p-2.5 bg-blue-50/80 border border-blue-200 rounded-xl text-[11px] text-blue-900 flex items-start gap-2">
                    <svg class="w-4 h-4 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Permintaan ini tersimpan sebagai catatan pesanan ke Apotek. Pengurangan stok obat/cairan otomatis dieksekusi saat <strong>Apoteker meng-ACC</strong> permintaan ini.</span>
                </div>
            </div>

            <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="tutupModalObservasi()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-all">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm shadow-blue-500/20 transition-all">
                    Simpan Catatan Observasi
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 4. MODAL CHECKOUT KEPULANGAN / RUJUKAN PASIEN                             -->
<!-- ========================================================================= -->
<div id="modalCheckoutPasien" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm hidden p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-150">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <div>
                <h3 class="text-base font-bold text-slate-900">Checkout Pasien Rawat Inap</h3>
                <p class="text-xs text-slate-500 mt-0.5" id="checkout_pasien_info">Konfirmasi kepulangan dan pelepasan bed</p>
            </div>
            <button type="button" onclick="tutupModalCheckout()" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="formCheckoutPasien" method="POST" action="" class="p-6 space-y-4">
            @csrf

            <!-- 3 Pilihan Hasil Akhir Kepulangan -->
            <div>
                <label class="block text-xs font-bold text-slate-800 mb-2">Pilih Disposisi / Hasil Akhir Rawat Inap <span class="text-rose-500">*</span></label>
                <div class="space-y-2">
                    <label class="flex items-start gap-3 p-3 rounded-xl border border-emerald-200 bg-emerald-50/40 hover:bg-emerald-50 cursor-pointer transition-all">
                        <input type="radio" name="hasil_akhir" value="SEMBUH" checked class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                        <div class="text-xs">
                            <span class="font-bold text-emerald-900 block">Sembuh &bull; Kembali ke Asrama</span>
                            <span class="text-emerald-700 text-[11px] block mt-0.5">Pasien telah sembuh dan dapat kembali beraktivitas di asrama.</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-xl border border-indigo-200 bg-indigo-50/40 hover:bg-indigo-50 cursor-pointer transition-all">
                        <input type="radio" name="hasil_akhir" value="PULANG" class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                        <div class="text-xs">
                            <span class="font-bold text-indigo-900 block">Izin Pulang &bull; Tetbitkan surat rekom</span>
                            <span class="text-indigo-700 text-[11px] block mt-0.5">Pasien dipulangkan & Istirahat di rumah.</span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-xl border border-amber-200 bg-amber-50/40 hover:bg-amber-50 cursor-pointer transition-all">
                        <input type="radio" name="hasil_akhir" value="RUJUK" class="mt-0.5 text-amber-600 focus:ring-amber-500">
                        <div class="text-xs">
                            <span class="font-bold text-amber-900 block">Rujuk ke RS Mitra &bull; Tetbitkan surat rujukan</span>
                            <span class="text-amber-700 text-[11px] block mt-0.5">Memerlukan penanganan faskes rujukan.</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Catatan Keluar / Edukasi -->
            <div>
                <label for="checkout_catatan" class="block text-xs font-semibold text-slate-700 mb-1">Catatan Keluar / Edukasi Pemulihan</label>
                <textarea name="catatan_keluar" id="checkout_catatan" rows="2" placeholder="Catatan pantangan makanan, anjuran istirahat, atau obat lanjutan..." 
                          class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none"></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="tutupModalCheckout()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-all">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-lg shadow-sm shadow-rose-500/20 transition-all">
                    Konfirmasi Checkout &amp; Bebaskan Bed
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- 5. SUB-MODAL: EDIT KAMAR & KUSTOMISASI BED                                -->
<!-- ========================================================================= -->
<div id="modalEditKamar" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm hidden p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-150">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Edit Bangsal &amp; Kustomisasi Bed</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Ubah nama kamar, alihkan status ke Perbaikan, atau kustomisasi nomor bed</p>
            </div>
            <button type="button" onclick="tutupModalEditKamar()" class="p-1 text-slate-400 hover:text-slate-600 rounded">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="formEditKamar" method="POST" action="">
            @csrf
            @method('PUT')
            <div class="p-6 space-y-3.5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kamar <span class="text-rose-500">*</span></label>
                        <input type="text" id="edit_nama_kamar" name="nama_kamar" required 
                               class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori <span class="text-rose-500">*</span></label>
                        <select id="edit_kategori" name="kategori" required 
                                class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                            <option value="Putra">Putra</option>
                            <option value="Putri">Putri</option>
                            <option value="Umum">Umum</option>
                        </select>
                    </div>
                </div>

                <!-- Kustomisasi Nomor Bed -->
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 space-y-2.5">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-700">Kustomisasi / Ubah Nomor Bed</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-600 mb-1">Pilih Bed yang Ingin Diubah</label>
                            <select id="edit_nomor_bed_lama" name="nomor_bed_lama" onchange="handlePilihBedLama(this)" 
                                    class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                                <option value="">-- Hanya Ubah Data Kamar --</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-600 mb-1">Nomor / Label Bed Baru</label>
                            <input type="text" id="edit_nomor_bed_baru" name="nomor_bed_baru" placeholder="Misal: Bed 01A" 
                                   class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status Operasional <span class="text-rose-500">*</span></label>
                        <select id="edit_status" name="status" required 
                                class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white font-medium">
                            <option value="AKTIF">AKTIF (Siap Menerima Pasien)</option>
                            <option value="PERBAIKAN">PERBAIKAN (Perbaikan / Rusak)</option>
                            <option value="NONAKTIF">NONAKTIF (Sterilisasi / Renovasi)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Total Kapasitas Bed</label>
                        <input type="number" id="edit_kapasitas_bed" name="kapasitas_bed" min="1" max="50" 
                               class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Fasilitas Kamar</label>
                    <input type="text" id="edit_fasilitas" name="fasilitas" placeholder="AC, Oksigen, KM Dalam" 
                           class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan / Posisi</label>
                    <textarea id="edit_keterangan" name="keterangan" rows="2" placeholder="Posisi kamar atau catatan khusus"
                              class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white"></textarea>
                </div>
            </div>
            <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                <button type="button" onclick="tutupModalEditKamar()" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-lg">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<div id="modalRincianKamar" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm hidden p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <div>
                <h3 class="text-sm font-bold text-slate-900" id="rincianNamaKamar">Rincian Kamar</h3>
                <p class="text-[11px] text-slate-500">Status alokasi tempat tidur dan pasien aktif</p>
            </div>
            <button type="button" onclick="tutupModalRincianKamar()" class="p-1 text-slate-400 hover:text-slate-600 rounded">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-6 space-y-4">
            <div class="grid grid-cols-3 gap-3">
                <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 text-center">
                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Total Bed</span>
                    <span class="text-lg font-bold text-slate-800" id="rincianTotalBed">0</span>
                </div>
                <div class="bg-rose-50 p-3 rounded-xl border border-rose-200 text-center">
                    <span class="text-[10px] font-bold uppercase text-rose-500 block">Terisi</span>
                    <span class="text-lg font-bold text-rose-700" id="rincianTerisiBed">0</span>
                </div>
                <div class="bg-emerald-50 p-3 rounded-xl border border-emerald-200 text-center">
                    <span class="text-[10px] font-bold uppercase text-emerald-600 block">Tersedia</span>
                    <span class="text-lg font-bold text-emerald-700" id="rincianTersediaBed">0</span>
                </div>
            </div>

            <div>
                <h4 class="text-xs font-bold text-slate-700 uppercase mb-2">Daftar Tempat Tidur:</h4>
                <div class="space-y-2 max-h-60 overflow-y-auto" id="rincianBedsContainer">
                    <!-- Populated dynamically by JS -->
                </div>
            </div>
        </div>

        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end">
            <button type="button" onclick="tutupModalRincianKamar()" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-lg">
                Tutup
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    window.bedLayoutData = @json($bedLayout);

    // Modal Atur Kamar & Peta Bed
    function bukaModalAturKamar(tab = 'peta') {
        gantiTabModalKamar(tab);
        document.getElementById('modalAturKamar').classList.remove('hidden');
    }

    function tutupModalAturKamar() {
        document.getElementById('modalAturKamar').classList.add('hidden');
    }

    function gantiTabModalKamar(tab) {
        const btnPeta = document.getElementById('btn-tab-peta');
        const btnPengaturan = document.getElementById('btn-tab-pengaturan');
        const contentPeta = document.getElementById('content-tab-peta');
        const contentPengaturan = document.getElementById('content-tab-pengaturan');

        if (tab === 'peta') {
            btnPeta.className = "px-4 py-2 text-xs font-bold rounded-t-lg border-b-2 border-blue-600 text-blue-700 transition-all";
            btnPengaturan.className = "px-4 py-2 text-xs font-semibold rounded-t-lg border-b-2 border-transparent text-slate-500 hover:text-slate-700 transition-all";
            contentPeta.classList.remove('hidden');
            contentPengaturan.classList.add('hidden');
        } else {
            btnPengaturan.className = "px-4 py-2 text-xs font-bold rounded-t-lg border-b-2 border-blue-600 text-blue-700 transition-all";
            btnPeta.className = "px-4 py-2 text-xs font-semibold rounded-t-lg border-b-2 border-transparent text-slate-500 hover:text-slate-700 transition-all";
            contentPengaturan.classList.remove('hidden');
            contentPeta.classList.add('hidden');
        }
    }

    // Modal Admisi Pasien Cepat
    function bukaModalAdmisiCepat(kamar = '', bed = '', pendaftaranId = '') {
        const modal = document.getElementById('modalAdmisiCepat');
        const selectPendaftaran = document.getElementById('admisi_id_pendaftaran');
        const selectBed = document.getElementById('admisi_bed_selector');
        const inputKamar = document.getElementById('admisi_kamar');
        const inputBed = document.getElementById('admisi_tempat_tidur');

        resetLiveSearchTindakanAdmisi();

        if (pendaftaranId && selectPendaftaran) {
            selectPendaftaran.value = pendaftaranId;
            const opt = selectPendaftaran.selectedOptions[0];
            if (opt && opt.dataset.diagnosa) {
                document.getElementById('admisi_diagnosa_awal').value = opt.dataset.diagnosa;
            }
        }

        if (kamar && bed && selectBed) {
            const combinedVal = `${kamar}|${bed}`;
            selectBed.value = combinedVal;
            inputKamar.value = kamar;
            inputBed.value = bed;
        } else if (selectBed && selectBed.value) {
            handleBedSelectorChange(selectBed);
        }

        modal.classList.remove('hidden');
    }

    function tutupModalAdmisiCepat() {
        document.getElementById('modalAdmisiCepat').classList.add('hidden');
        resetLiveSearchTindakanAdmisi();
    }

    function handleBedSelectorChange(selectEl) {
        const val = selectEl.value;
        const inputKamar = document.getElementById('admisi_kamar');
        const inputBed = document.getElementById('admisi_tempat_tidur');

        if (val && val.includes('|')) {
            const parts = val.split('|');
            inputKamar.value = parts[0];
            inputBed.value = parts[1];
        } else {
            inputKamar.value = '';
            inputBed.value = '';
        }
    }

    document.getElementById('admisi_id_pendaftaran')?.addEventListener('change', function() {
        const opt = this.selectedOptions[0];
        if (opt && opt.dataset.diagnosa) {
            document.getElementById('admisi_diagnosa_awal').value = opt.dataset.diagnosa;
        }
    });

    // Modal Observasi Pasien
    function bukaModalObservasi(idRawatInap, namaPasien, infoBed) {
        const form = document.getElementById('formObservasiPasien');
        form.action = `/rawat-inap/${idRawatInap}/visit`;
        document.getElementById('obs_pasien_info').textContent = `Pasien: ${namaPasien} • Bed: ${infoBed}`;
        resetLiveSearchTindakanObsIndex();
        const container = document.getElementById('containerObatObsModal');
        if (container) {
            container.innerHTML = '';
            if (typeof updateEmptyNoticeObsModal === 'function') updateEmptyNoticeObsModal();
        }
        const catatanResep = document.getElementById('obs_resep');
        if (catatanResep) catatanResep.value = '';
        document.getElementById('modalObservasiPasien').classList.remove('hidden');
    }

    function tutupModalObservasi() {
        document.getElementById('modalObservasiPasien').classList.add('hidden');
        resetLiveSearchTindakanObsIndex();
        const container = document.getElementById('containerObatObsModal');
        if (container) container.innerHTML = '';
    }

    // Modal Checkout Pasien
    function bukaModalCheckout(idRawatInap, namaPasien, infoBed) {
        const form = document.getElementById('formCheckoutPasien');
        form.action = `/rawat-inap/${idRawatInap}/checkout`;
        document.getElementById('checkout_pasien_info').textContent = `Pasien: ${namaPasien} • Kamar & Bed: ${infoBed}`;
        document.getElementById('modalCheckoutPasien').classList.remove('hidden');
    }

    function tutupModalCheckout() {
        document.getElementById('modalCheckoutPasien').classList.add('hidden');
    }

    // Modal Edit Kamar & Kustomisasi Bed
    function bukaModalEditKamar(id, nama, kapasitas, status, keterangan, fasilitas, kategori = 'Putra', beds = [], selectedBed = '') {
        const form = document.getElementById('formEditKamar');
        form.action = `/rawat-inap/kamar/${id}`;
        document.getElementById('edit_nama_kamar').value = nama;
        document.getElementById('edit_kapasitas_bed').value = kapasitas;
        document.getElementById('edit_status').value = status;
        document.getElementById('edit_kategori').value = kategori;
        document.getElementById('edit_keterangan').value = keterangan || '';
        document.getElementById('edit_fasilitas').value = fasilitas || '';

        const selectBed = document.getElementById('edit_nomor_bed_lama');
        const inputNewBed = document.getElementById('edit_nomor_bed_baru');
        selectBed.innerHTML = '<option value="">-- Hanya Ubah Data Bangsal (Tanpa Ubah Nomor Bed) --</option>';

        if (Array.isArray(beds) && beds.length > 0) {
            beds.forEach(b => {
                const opt = document.createElement('option');
                opt.value = b;
                opt.textContent = `Ubah: ${b}`;
                if (b === selectedBed) opt.selected = true;
                selectBed.appendChild(opt);
            });
        }

        inputNewBed.value = selectedBed || '';
        document.getElementById('modalEditKamar').classList.remove('hidden');
    }

    function handlePilihBedLama(selectEl) {
        const inputNew = document.getElementById('edit_nomor_bed_baru');
        if (selectEl.value) {
            inputNew.value = selectEl.value;
            inputNew.focus();
        } else {
            inputNew.value = '';
        }
    }

    function tutupModalEditKamar() {
        document.getElementById('modalEditKamar').classList.add('hidden');
    }

    // Modal Rincian Kamar
    function bukaRincianKamar(kamarName, total, terisi, tersedia) {
        document.getElementById('rincianNamaKamar').textContent = `Rincian ${kamarName}`;
        document.getElementById('rincianTotalBed').textContent = total;
        document.getElementById('rincianTerisiBed').textContent = terisi;
        document.getElementById('rincianTersediaBed').textContent = tersedia;

        const container = document.getElementById('rincianBedsContainer');
        container.innerHTML = '';

        if (window.bedLayoutData && window.bedLayoutData[kamarName]) {
            window.bedLayoutData[kamarName].forEach(b => {
                const isTerisi = b.status === 'TERISI';
                const row = document.createElement('div');
                row.className = `p-2.5 rounded-lg border text-xs flex items-center justify-between ${isTerisi ? 'bg-rose-50/50 border-rose-200' : 'bg-emerald-50/50 border-emerald-200'}`;

                const left = document.createElement('div');
                left.className = 'font-semibold text-slate-800';
                left.textContent = b.tempat_tidur;

                const right = document.createElement('div');
                if (isTerisi && b.pasien) {
                    right.className = 'text-right text-[11px]';
                    right.innerHTML = `<span class="font-bold text-rose-700">${b.pasien.santri ? b.pasien.santri.nama : 'Pasien'}</span> <span class="text-slate-400">(${b.pasien.diagnosa_awal || 'Dirawat'})</span>`;
                } else {
                    right.className = 'text-[11px] text-emerald-700 font-bold';
                    right.textContent = 'Kosong / Siap Pakai';
                }

                row.appendChild(left);
                row.appendChild(right);
                container.appendChild(row);
            });
        }

        document.getElementById('modalRincianKamar').classList.remove('hidden');
    }

    function tutupModalRincianKamar() {
        document.getElementById('modalRincianKamar').classList.add('hidden');
    }

    // --- Keyboard Navigation Helper (Arrow Up, Arrow Down, Enter, Escape) ---
    function handleLiveSearchKeydown(e, listEl) {
        if (!listEl) return;
        const items = listEl.querySelectorAll('.livesearch-item');
        if (items.length === 0) {
            if (e.key === 'Escape') {
                listEl.classList.add('hidden');
            }
            return;
        }

        let currentIndex = -1;
        items.forEach((item, idx) => {
            if (item.classList.contains('is-active')) currentIndex = idx;
        });

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (listEl.classList.contains('hidden')) {
                listEl.classList.remove('hidden');
                currentIndex = 0;
            } else {
                currentIndex = (currentIndex + 1) % items.length;
            }
            highlightLiveSearchItem(items, currentIndex);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (listEl.classList.contains('hidden')) {
                listEl.classList.remove('hidden');
                currentIndex = items.length - 1;
            } else {
                currentIndex = (currentIndex - 1 + items.length) % items.length;
            }
            highlightLiveSearchItem(items, currentIndex);
        } else if (e.key === 'Enter') {
            if (!listEl.classList.contains('hidden')) {
                e.preventDefault();
                if (currentIndex >= 0 && currentIndex < items.length) {
                    items[currentIndex].click();
                } else if (items.length > 0) {
                    items[0].click();
                }
            }
        } else if (e.key === 'Escape') {
            e.preventDefault();
            listEl.classList.add('hidden');
            clearLiveSearchHighlight(items);
        }
    }

    function highlightLiveSearchItem(items, index) {
        items.forEach((item, idx) => {
            if (idx === index) {
                item.classList.add('is-active', 'bg-blue-50', 'border-l-4', 'border-blue-600');
                item.classList.remove('border-transparent');
                item.scrollIntoView({ block: 'nearest' });
            } else {
                item.classList.remove('is-active', 'bg-blue-50', 'border-l-4', 'border-blue-600');
                item.classList.add('border-transparent');
            }
        });
    }

    function clearLiveSearchHighlight(items) {
        items.forEach(item => {
            item.classList.remove('is-active', 'bg-blue-50', 'border-l-4', 'border-blue-600');
            item.classList.add('border-transparent');
        });
    }

    // --- LiveSearch Diagnosa Admisi ---
    let debounceDiagnosaAdmisi = null;
    const inputDiagnosaAdmisi = document.getElementById('admisi_diagnosa_awal');
    const listDiagnosaAdmisi = document.getElementById('dropdownListDiagnosaAdmisi');

    function renderDiagnosaAdmisiList(items) {
        if (!listDiagnosaAdmisi) return;
        listDiagnosaAdmisi.innerHTML = '';
        if (!items || items.length === 0) {
            listDiagnosaAdmisi.classList.add('hidden');
            return;
        }

        items.forEach(item => {
            const row = document.createElement('div');
            row.className = 'livesearch-item p-2.5 hover:bg-blue-50/80 cursor-pointer flex items-center justify-between transition-colors text-xs border-b border-slate-100 last:border-b-0 border-l-4 border-transparent';
            row.innerHTML = `
                <div>
                    <div class="font-bold text-slate-800">${item.nama_penyakit}</div>
                    <div class="text-[10px] text-slate-500">${item.keterangan || 'Katalog Diagnosa'}</div>
                </div>
                <div class="text-right">
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold font-mono bg-blue-50 text-blue-700 border border-blue-200">
                        ${item.kode_icd || '-'}
                    </span>
                </div>
            `;
            row.onclick = () => {
                const icdText = item.kode_icd && item.kode_icd !== '-' ? `[${item.kode_icd}] ` : '';
                inputDiagnosaAdmisi.value = `${icdText}${item.nama_penyakit}`;
                listDiagnosaAdmisi.classList.add('hidden');
            };
            row.addEventListener('mouseenter', () => {
                const all = listDiagnosaAdmisi.querySelectorAll('.livesearch-item');
                highlightLiveSearchItem(all, Array.from(all).indexOf(row));
            });
            listDiagnosaAdmisi.appendChild(row);
        });
        listDiagnosaAdmisi.classList.remove('hidden');
    }

    function liveSearchDiagnosaAdmisi() {
        clearTimeout(debounceDiagnosaAdmisi);
        const q = inputDiagnosaAdmisi ? inputDiagnosaAdmisi.value.trim() : '';

        debounceDiagnosaAdmisi = setTimeout(() => {
            fetch(`{{ route('penyakit.search') }}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                renderDiagnosaAdmisiList(data);
            })
            .catch(() => {});
        }, 150);
    }

    if (inputDiagnosaAdmisi) {
        inputDiagnosaAdmisi.addEventListener('input', liveSearchDiagnosaAdmisi);
        inputDiagnosaAdmisi.addEventListener('keydown', (e) => handleLiveSearchKeydown(e, listDiagnosaAdmisi));
        inputDiagnosaAdmisi.addEventListener('focus', () => {
            if (inputDiagnosaAdmisi.value.trim() === '' || (listDiagnosaAdmisi && listDiagnosaAdmisi.children.length === 0)) {
                liveSearchDiagnosaAdmisi();
            } else if (listDiagnosaAdmisi) {
                listDiagnosaAdmisi.classList.remove('hidden');
            }
        });
    }

    // --- LiveSearch Tindakan Admisi ---
    let debounceTindakanAdmisi = null;
    const inputTindakanAdmisi = document.getElementById('cari_tindakan_admisi');
    const listTindakanAdmisi = document.getElementById('dropdownListTindakanAdmisi');
    const selectTindakanAdmisi = document.getElementById('admisi_id_tindakan');
    const btnClearTindakanAdmisi = document.getElementById('btnClearTindakanAdmisi');

    function renderTindakanAdmisiList(items) {
        if (!listTindakanAdmisi) return;
        listTindakanAdmisi.innerHTML = '';

        if (!items || items.length === 0) {
            listTindakanAdmisi.innerHTML = '<div class="p-3 text-center text-slate-400 text-xs">Tindakan tidak ditemukan</div>';
            listTindakanAdmisi.classList.remove('hidden');
            return;
        }

        items.forEach(item => {
            const row = document.createElement('div');
            row.className = 'livesearch-item p-2.5 hover:bg-blue-50/80 cursor-pointer flex items-center justify-between transition-colors text-xs border-b border-slate-100 last:border-b-0 border-l-4 border-transparent';
            row.innerHTML = `
                <div>
                    <div class="font-bold text-slate-800">${item.nama_tindakan}</div>
                    <div class="text-[10px] text-slate-500">${item.satuan || 'Tindakan'} &bull; ${item.jenis_input || 'Normal'}</div>
                </div>
                <div class="text-right">
                    <span class="font-bold text-emerald-600 font-mono">${item.harga_formatted || ('Rp ' + Number(item.harga).toLocaleString('id-ID'))}</span>
                </div>
            `;
            row.onclick = () => pilihTindakanAdmisiItem(item);
            row.addEventListener('mouseenter', () => {
                const all = listTindakanAdmisi.querySelectorAll('.livesearch-item');
                highlightLiveSearchItem(all, Array.from(all).indexOf(row));
            });
            listTindakanAdmisi.appendChild(row);
        });
        listTindakanAdmisi.classList.remove('hidden');
    }

    function liveSearchTindakanAdmisi() {
        clearTimeout(debounceTindakanAdmisi);
        const q = inputTindakanAdmisi ? inputTindakanAdmisi.value.trim() : '';

        debounceTindakanAdmisi = setTimeout(() => {
            fetch(`{{ route('tindakan.search') }}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                renderTindakanAdmisiList(data);
            })
            .catch(() => {});
        }, 150);
    }

    function pilihTindakanAdmisiItem(item) {
        if (!selectTindakanAdmisi || !inputTindakanAdmisi) return;

        let opt = selectTindakanAdmisi.querySelector(`option[value="${item.id_tindakan}"]`);
        if (!opt) {
            opt = document.createElement('option');
            opt.value = item.id_tindakan;
            selectTindakanAdmisi.appendChild(opt);
        }
        opt.innerText = `${item.nama_tindakan} (Rp ${Number(item.harga).toLocaleString('id-ID')})`;
        selectTindakanAdmisi.value = item.id_tindakan;

        inputTindakanAdmisi.value = `${item.nama_tindakan} (${item.harga_formatted || ('Rp ' + Number(item.harga).toLocaleString('id-ID'))})`;
        if (btnClearTindakanAdmisi) btnClearTindakanAdmisi.classList.remove('hidden');
        if (listTindakanAdmisi) listTindakanAdmisi.classList.add('hidden');
    }

    function resetLiveSearchTindakanAdmisi() {
        if (selectTindakanAdmisi) selectTindakanAdmisi.value = '';
        if (inputTindakanAdmisi) {
            inputTindakanAdmisi.value = '';
        }
        if (btnClearTindakanAdmisi) btnClearTindakanAdmisi.classList.add('hidden');
        if (listTindakanAdmisi) listTindakanAdmisi.classList.add('hidden');
    }

    if (inputTindakanAdmisi) {
        inputTindakanAdmisi.addEventListener('input', liveSearchTindakanAdmisi);
        inputTindakanAdmisi.addEventListener('keydown', (e) => handleLiveSearchKeydown(e, listTindakanAdmisi));
        inputTindakanAdmisi.addEventListener('focus', () => {
            if (inputTindakanAdmisi.value.trim() === '' || (listTindakanAdmisi && listTindakanAdmisi.children.length === 0)) {
                liveSearchTindakanAdmisi();
            } else if (listTindakanAdmisi) {
                listTindakanAdmisi.classList.remove('hidden');
            }
        });
    }

    // --- LiveSearch Tindakan Observasi (Index Modal) ---
    let debounceTindakanObsIndex = null;
    const inputTindakanObsIndex = document.getElementById('cari_tindakan_obs_index');
    const listTindakanObsIndex = document.getElementById('dropdownListTindakanObsIndex');
    const selectTindakanObsIndex = document.getElementById('obs_id_tindakan');
    const btnClearTindakanObsIndex = document.getElementById('btnClearTindakanObsIndex');

    function renderTindakanObsIndexList(items) {
        if (!listTindakanObsIndex) return;
        listTindakanObsIndex.innerHTML = '';

        if (!items || items.length === 0) {
            listTindakanObsIndex.innerHTML = '<div class="p-3 text-center text-slate-400 text-xs">Tindakan tidak ditemukan</div>';
            listTindakanObsIndex.classList.remove('hidden');
            return;
        }

        items.forEach(item => {
            const row = document.createElement('div');
            row.className = 'livesearch-item p-2.5 hover:bg-blue-50/80 cursor-pointer flex items-center justify-between transition-colors text-xs border-b border-slate-100 last:border-b-0 border-l-4 border-transparent';
            row.innerHTML = `
                <div>
                    <div class="font-bold text-slate-800">${item.nama_tindakan}</div>
                    <div class="text-[10px] text-slate-500">${item.satuan || 'Tindakan'} &bull; ${item.jenis_input || 'Normal'}</div>
                </div>
                <div class="text-right">
                    <span class="font-bold text-emerald-600 font-mono">${item.harga_formatted || ('Rp ' + Number(item.harga).toLocaleString('id-ID'))}</span>
                </div>
            `;
            row.onclick = () => pilihTindakanObsIndexItem(item);
            row.addEventListener('mouseenter', () => {
                const all = listTindakanObsIndex.querySelectorAll('.livesearch-item');
                highlightLiveSearchItem(all, Array.from(all).indexOf(row));
            });
            listTindakanObsIndex.appendChild(row);
        });
        listTindakanObsIndex.classList.remove('hidden');
    }

    function liveSearchTindakanObsIndex() {
        clearTimeout(debounceTindakanObsIndex);
        const q = inputTindakanObsIndex ? inputTindakanObsIndex.value.trim() : '';

        debounceTindakanObsIndex = setTimeout(() => {
            fetch(`{{ route('tindakan.search') }}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                renderTindakanObsIndexList(data);
            })
            .catch(() => {});
        }, 150);
    }

    function pilihTindakanObsIndexItem(item) {
        if (!selectTindakanObsIndex || !inputTindakanObsIndex) return;

        let opt = selectTindakanObsIndex.querySelector(`option[value="${item.id_tindakan}"]`);
        if (!opt) {
            opt = document.createElement('option');
            opt.value = item.id_tindakan;
            selectTindakanObsIndex.appendChild(opt);
        }
        opt.innerText = `${item.nama_tindakan} (Rp ${Number(item.harga).toLocaleString('id-ID')})`;
        selectTindakanObsIndex.value = item.id_tindakan;

        inputTindakanObsIndex.value = `${item.nama_tindakan} (${item.harga_formatted || ('Rp ' + Number(item.harga).toLocaleString('id-ID'))})`;
        if (btnClearTindakanObsIndex) btnClearTindakanObsIndex.classList.remove('hidden');
        if (listTindakanObsIndex) listTindakanObsIndex.classList.add('hidden');
    }

    function resetLiveSearchTindakanObsIndex() {
        if (selectTindakanObsIndex) selectTindakanObsIndex.value = '';
        if (inputTindakanObsIndex) {
            inputTindakanObsIndex.value = '';
        }
        if (btnClearTindakanObsIndex) btnClearTindakanObsIndex.classList.add('hidden');
        if (listTindakanObsIndex) listTindakanObsIndex.classList.add('hidden');
    }

    if (inputTindakanObsIndex) {
        inputTindakanObsIndex.addEventListener('input', liveSearchTindakanObsIndex);
        inputTindakanObsIndex.addEventListener('keydown', (e) => handleLiveSearchKeydown(e, listTindakanObsIndex));
        inputTindakanObsIndex.addEventListener('focus', () => {
            if (inputTindakanObsIndex.value.trim() === '' || (listTindakanObsIndex && listTindakanObsIndex.children.length === 0)) {
                liveSearchTindakanObsIndex();
            } else if (listTindakanObsIndex) {
                listTindakanObsIndex.classList.remove('hidden');
            }
        });
    }

    // Close all open dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        const wrapperDiag = document.getElementById('wrapperLiveSearchDiagnosaAdmisi');
        if (wrapperDiag && !wrapperDiag.contains(e.target)) {
            if (listDiagnosaAdmisi) listDiagnosaAdmisi.classList.add('hidden');
        }

        const wrapperAdmisi = document.getElementById('wrapperLiveSearchTindakanAdmisi');
        if (wrapperAdmisi && !wrapperAdmisi.contains(e.target)) {
            if (listTindakanAdmisi) listTindakanAdmisi.classList.add('hidden');
        }

        const wrapperObs = document.getElementById('wrapperLiveSearchTindakanObsIndex');
        if (wrapperObs && !wrapperObs.contains(e.target)) {
            if (listTindakanObsIndex) listTindakanObsIndex.classList.add('hidden');
        }

        document.querySelectorAll('.livesearch-obat-cell').forEach(cell => {
            if (!cell.contains(e.target)) {
                const listEl = cell.querySelector('.dropdown-list-obat');
                if (listEl) listEl.classList.add('hidden');
            }
        });
    });

    // --- LiveSearch Obat/Cairan di Modal Observasi Bangsal ---
    let barisObsModalIndex = 0;
    const masterObatModalOptions = `
        @if(isset($masterObat))
            @foreach($masterObat as $ob)
                <option value="{{ $ob->id_obat }}" data-nama="{{ $ob->nama_obat }}" data-satuan="{{ $ob->satuan }}" data-stok="{{ $ob->stok }}" data-lokasi="{{ $ob->lokasi_rak ?? '-' }}">{{ $ob->nama_obat }} (Stok: {{ $ob->stok }} {{ $ob->satuan }})</option>
            @endforeach
        @endif
    `;

    function updateEmptyNoticeObsModal() {
        const container = document.getElementById('containerObatObsModal');
        if (!container) return;
        const items = container.querySelectorAll('.baris-obat-item');
        let emptyNotice = container.querySelector('.empty-obat-notice');
        if (items.length === 0) {
            if (!emptyNotice) {
                emptyNotice = document.createElement('div');
                emptyNotice.className = 'empty-obat-notice text-center py-4 text-xs text-slate-400 bg-white/70 rounded-xl border border-dashed border-slate-200';
                emptyNotice.innerHTML = `Belum ada item permintaan obat/cairan. Klik <button type="button" onclick="tambahBarisObatObsModal()" class="text-blue-600 font-semibold hover:underline cursor-pointer">+ Tambah Item</button> jika diperlukan.`;
                container.appendChild(emptyNotice);
            }
        } else if (emptyNotice) {
            emptyNotice.remove();
        }
    }

    function tambahBarisObatObsModal(defaultItem = null) {
        const container = document.getElementById('containerObatObsModal');
        if (!container) return;

        const emptyNotice = container.querySelector('.empty-obat-notice');
        if (emptyNotice) emptyNotice.remove();

        const row = document.createElement('div');
        row.className = 'baris-obat-item grid grid-cols-12 gap-3 items-end bg-white p-3.5 rounded-xl border border-slate-200/80 shadow-xs transition';
        row.dataset.rowIndex = barisObsModalIndex;

        const idObat = defaultItem ? defaultItem.id_obat : '';
        const qty = defaultItem ? (defaultItem.qty || 1) : 1;
        const aturan = defaultItem ? (defaultItem.aturan_pakai || '') : '';
        const display = defaultItem ? (defaultItem.nama_display || '') : '';
        const stok = defaultItem ? (defaultItem.stok || '') : '';
        const satuan = defaultItem ? (defaultItem.satuan || '') : '';

        row.innerHTML = `
            <!-- Kolom 1: Search Nama Obat (5 Kolom) -->
            <div class="col-span-12 md:col-span-5 relative livesearch-obat-cell">
                <div class="flex items-center justify-between mb-1 min-w-0">
                    <label class="block text-[11px] font-semibold text-slate-700 truncate">Nama Obat / Cairan Infus</label>
                    <span class="stok-info text-[10px] font-medium text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200/60 ${stok ? '' : 'hidden'} shrink-0">
                        Stok: <strong class="stok-angka">${stok ? (stok + (satuan ? ' ' + satuan : '')) : '0'}</strong>
                    </span>
                </div>
                <div class="relative">
                    <input type="text" name="obat_search[]" autocomplete="off" placeholder="Cari nama obat / infus..."
                           value="${display}"
                           onfocus="bukaDropdownObatObsModal(this)" oninput="liveSearchObatObsModal(this)" onkeydown="handleObatModalKeydown(event, this)"
                           class="input-display-obat w-full pl-8 pr-8 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition text-slate-800">
                    <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <button type="button" onclick="clearObatModalPilihan(this)" class="btn-clear-obat absolute right-2.5 top-2.5 text-slate-400 hover:text-rose-600 ${display ? '' : 'hidden'}" title="Hapus pilihan">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                    <input type="hidden" name="id_obat[]" class="id-obat-hidden" value="${idObat}">
                    <select name="resep_items[${barisObsModalIndex}][id_obat]" class="select-obat hidden">
                        <option value="">-- Pilih Obat --</option>
                        ${masterObatModalOptions}
                    </select>
                    <!-- Dropdown Autocomplete Hasil Cari -->
                    <div class="dropdown-list-obat hidden absolute left-0 right-0 top-full mt-1 max-h-48 overflow-y-auto bg-white rounded-xl border border-slate-200 shadow-xl z-50 divide-y divide-slate-100"></div>
                </div>
            </div>

            <!-- Kolom 2: Jumlah (2 Kolom) -->
            <div class="col-span-4 md:col-span-2">
                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Jumlah</label>
                <input type="number" name="qty_obat[]" min="1" value="${qty}"
                       oninput="syncResepQtyModal(this, ${barisObsModalIndex})"
                       class="input-qty-obat w-full py-2 px-3 text-xs text-center font-bold text-slate-800 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
                <input type="hidden" name="resep_items[${barisObsModalIndex}][qty]" value="${qty}" class="hidden-resep-qty">
            </div>

            <!-- Kolom 3: Aturan Pakai / Keterangan (4 Kolom) -->
            <div class="col-span-7 md:col-span-4">
                <label class="block text-[11px] font-semibold text-slate-700 mb-1">Aturan Pakai / Keterangan</label>
                <input type="text" name="keterangan_obat[]" value="${aturan}" placeholder="Contoh: Infus 20 tpm / 1 ampul"
                       oninput="syncResepKetModal(this, ${barisObsModalIndex})"
                       class="input-ket-obat w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition text-slate-800">
                <input type="hidden" name="resep_items[${barisObsModalIndex}][aturan_pakai]" value="${aturan}" class="hidden-resep-ket">
            </div>

            <!-- Kolom 4: Tombol Hapus (1 Kolom) -->
            <div class="col-span-1 flex justify-center pb-0.5">
                <button type="button" onclick="hapusBarisObatModal(this)" class="p-2 text-rose-500 hover:text-rose-700 hover:bg-rose-50 border border-transparent hover:border-rose-200 rounded-lg transition cursor-pointer" title="Hapus baris obat">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
            </div>
        `;

        container.appendChild(row);
        if (idObat) {
            const select = row.querySelector('.select-obat');
            if (select) select.value = idObat;
        }
        barisObsModalIndex++;
    }

    function syncResepQtyModal(input, idx) {
        const row = input.closest('.baris-obat-item');
        if (!row) return;
        const hidden = row.querySelector('.hidden-resep-qty');
        if (hidden) hidden.value = input.value;
    }

    function syncResepKetModal(input, idx) {
        const row = input.closest('.baris-obat-item');
        if (!row) return;
        const hidden = row.querySelector('.hidden-resep-ket');
        if (hidden) hidden.value = input.value;
    }

    function hapusBarisObatModal(btn) {
        const row = btn.closest('.baris-obat-item') || btn.closest('.baris-obat-modal');
        if (row) {
            row.remove();
            updateEmptyNoticeObsModal();
        }
    }

    let debounceObatModal = {};

    function bukaDropdownObatObsModal(input) {
        liveSearchObatObsModal(input, true);
    }

    function liveSearchObatObsModal(input, immediate = false) {
        const cell = input.closest('.livesearch-obat-cell');
        if (!cell) return;
        const listEl = cell.querySelector('.dropdown-list-obat');
        const btnClear = cell.querySelector('.btn-clear-obat');
        const q = input.value.trim();
        const row = input.closest('.baris-obat-item') || input.closest('.baris-obat-modal');
        const rowId = row ? row.dataset.rowIndex : '0';

        if (btnClear) {
            if (input.value) btnClear.classList.remove('hidden');
            else btnClear.classList.add('hidden');
        }

        clearTimeout(debounceObatModal[rowId]);

        const execute = () => {
            fetch(`{{ route('obat.search') }}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                if (!listEl) return;
                listEl.innerHTML = '';
                if (!data || data.length === 0) {
                    listEl.innerHTML = '<div class="p-3 text-center text-slate-400 text-xs">Obat/Cairan tidak ditemukan</div>';
                    listEl.classList.remove('hidden');
                    return;
                }

                data.forEach((item, idx) => {
                    const div = document.createElement('div');
                    div.className = 'livesearch-item p-2.5 hover:bg-blue-50/80 cursor-pointer flex items-center justify-between text-xs transition border-b border-slate-100 last:border-b-0 border-l-4 ' + (idx === 0 ? 'is-active bg-blue-50 border-blue-600' : 'border-transparent');
                    div.innerHTML = `
                        <div class="pr-2 min-w-0">
                            <div class="font-bold text-slate-800 truncate">${item.nama_obat}</div>
                            <div class="text-[10px] text-slate-500">${item.satuan} &bull; Rak: ${item.lokasi_rak || '-'}</div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold ${item.is_low_stock ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'}">
                                Stok: ${item.stok}
                            </span>
                        </div>
                    `;
                    div.onclick = () => pilihObatObsModalItem(cell, item);
                    div.addEventListener('mouseenter', () => {
                        const all = listEl.querySelectorAll('.livesearch-item');
                        highlightLiveSearchItem(all, Array.from(all).indexOf(div));
                    });
                    listEl.appendChild(div);
                });
                listEl.classList.remove('hidden');
            })
            .catch(() => {
                if (listEl) listEl.classList.add('hidden');
            });
        };

        if (immediate) execute();
        else debounceObatModal[rowId] = setTimeout(execute, 150);
    }

    function pilihObatObsModalItem(cell, item) {
        const input = cell.querySelector('.input-display-obat');
        const select = cell.querySelector('.select-obat');
        const hiddenId = cell.querySelector('.id-obat-hidden');
        const listEl = cell.querySelector('.dropdown-list-obat');
        const btnClear = cell.querySelector('.btn-clear-obat');
        const stokBadge = cell.querySelector('.stok-info');
        const stokAngka = cell.querySelector('.stok-angka');
        const row = cell.closest('.baris-obat-item') || cell.closest('.baris-obat-modal');

        if (input) input.value = item.nama_obat;
        if (hiddenId) hiddenId.value = item.id_obat;
        if (select) {
            let opt = select.querySelector(`option[value="${item.id_obat}"]`);
            if (!opt) {
                opt = document.createElement('option');
                opt.value = item.id_obat;
                select.appendChild(opt);
            }
            opt.innerText = `${item.nama_obat} (Stok: ${item.stok} ${item.satuan})`;
            select.value = item.id_obat;
        }

        if (stokBadge && stokAngka) {
            stokAngka.innerText = `${item.stok} ${item.satuan}`;
            if (item.is_low_stock || item.stok <= 0) {
                stokBadge.className = 'stok-info text-[10px] font-medium text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded border border-rose-200/60 shrink-0';
            } else {
                stokBadge.className = 'stok-info text-[10px] font-medium text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200/60 shrink-0';
            }
            stokBadge.classList.remove('hidden');
        }

        if (btnClear) btnClear.classList.remove('hidden');
        if (listEl) listEl.classList.add('hidden');

        if (row) {
            const qtyIn = row.querySelector('.input-qty-obat') || row.querySelector('input[type="number"]');
            if (qtyIn) {
                setTimeout(() => { qtyIn.focus(); qtyIn.select(); }, 50);
            }
        }
    }

    function clearObatModalPilihan(btn) {
        const cell = btn.closest('.livesearch-obat-cell');
        if (!cell) return;
        const input = cell.querySelector('.input-display-obat');
        const select = cell.querySelector('.select-obat');
        const hiddenId = cell.querySelector('.id-obat-hidden');
        const listEl = cell.querySelector('.dropdown-list-obat');
        const stokBadge = cell.querySelector('.stok-info');

        if (input) {
            input.value = '';
            input.focus();
        }
        if (hiddenId) hiddenId.value = '';
        if (select) select.value = '';
        if (stokBadge) stokBadge.classList.add('hidden');
        btn.classList.add('hidden');
        if (listEl) listEl.classList.add('hidden');
        liveSearchObatObsModal(input);
    }

    function handleObatModalKeydown(e, input) {
        const cell = input.closest('.livesearch-obat-cell');
        if (!cell) return;
        const listEl = cell.querySelector('.dropdown-list-obat');
        if (!listEl || listEl.classList.contains('hidden')) return;

        const items = listEl.querySelectorAll('.livesearch-item');
        if (items.length === 0) return;

        let activeIdx = -1;
        items.forEach((item, idx) => {
            if (item.classList.contains('is-active')) activeIdx = idx;
        });

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            const nextIdx = (activeIdx + 1) % items.length;
            highlightLiveSearchItem(items, nextIdx);
            items[nextIdx].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            const prevIdx = (activeIdx - 1 + items.length) % items.length;
            highlightLiveSearchItem(items, prevIdx);
            items[prevIdx].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (activeIdx >= 0 && activeIdx < items.length) {
                items[activeIdx].click();
            }
        } else if (e.key === 'Escape') {
            listEl.classList.add('hidden');
        }
    }

    // --- Live Search for Rawat Inap Table (Dokter & Perawat) ---
    const searchInapInput = document.getElementById('rawat-inap-search');
    const spinnerInap = document.getElementById('rawat-inap-search-spinner');
    const tableInapContainer = document.getElementById('rawat-inap-table-container');
    const formInap = searchInapInput ? searchInapInput.closest('form') : null;
    let debounceInapTimer = null;
    let abortInapController = null;

    function performInapLiveSearch(customUrl = null) {
        if (abortInapController) abortInapController.abort();
        abortInapController = new AbortController();

        if (spinnerInap) spinnerInap.classList.remove('hidden');

        let url = customUrl;
        if (!url && formInap) {
            const formData = new FormData(formInap);
            const params = new URLSearchParams(formData);
            url = `{{ route('rawat-inap.index') }}?` + params.toString();
        }

        if (!url) return;

        fetch(url, {
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html'
            },
            signal: abortInapController.signal
        })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.text();
            })
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContainer = doc.getElementById('rawat-inap-table-container');

                if (newContainer && tableInapContainer) {
                    tableInapContainer.innerHTML = newContainer.innerHTML;
                    window.history.replaceState({}, '', url);
                    bindInapPagination();
                }
            })
            .catch(err => {
                if (err.name !== 'AbortError') {
                    console.error('Rawat inap live search error:', err);
                }
            })
            .finally(() => {
                if (spinnerInap) spinnerInap.classList.add('hidden');
            });
    }

    function bindInapPagination() {
        if (!tableInapContainer) return;
        tableInapContainer.querySelectorAll('a.page-link, nav[role="navigation"] a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                performInapLiveSearch(this.getAttribute('href'));
            });
        });
    }

    if (formInap) {
        formInap.addEventListener('submit', function(e) {
            e.preventDefault();
            clearTimeout(debounceInapTimer);
            performInapLiveSearch();
        });
    }

    if (searchInapInput) {
        searchInapInput.addEventListener('input', function() {
            clearTimeout(debounceInapTimer);
            debounceInapTimer = setTimeout(() => {
                performInapLiveSearch();
            }, 250);
        });
    }

    bindInapPagination();
</script>
@endpush
@endsection
