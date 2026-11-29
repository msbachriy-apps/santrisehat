@extends('layouts.app')

@section('title', 'Laporan Morbiditas - 10 Besar Penyakit Terbanyak')

@section('content')
<div class="space-y-6">

    <!-- Official Kop Surat (Print Only) -->
    <div class="hidden print:block mb-6 border-b-2 border-slate-900 pb-4 text-center">
        <h2 class="text-xl font-black uppercase tracking-wider text-slate-900">{{ $pengaturanKlinik->nama_klinik ?? 'POSKESTREN SANTRISEHAT' }}</h2>
        <p class="text-xs text-slate-600 mt-0.5">{{ $pengaturanKlinik->alamat ?? 'Potoan Dajah, Palengaan, Pamekasan, Jawa Timur' }} | Telp: {{ $pengaturanKlinik->telepon ?? '-' }}</p>
        <p class="text-xs font-semibold text-slate-800 mt-2 uppercase tracking-wide border-t border-slate-300 pt-2">
            Laporan Morbiditas & Pola Penyakit Terbanyak (Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }})
        </p>
    </div>

    <!-- Header & Action Toolbar (Screen Only) -->
    <div class="no-print bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Laporan &amp; Audit</span>
                <span>/</span>
                <a href="{{ route('laporan.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Laporan Rekapitulasi</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Morbiditas &amp; 10 Besar Penyakit</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Laporan Morbiditas &amp; 10 Besar Penyakit</h1>
            <p class="text-xs text-slate-500 mt-0.5">Statistik tren penyakit dan diagnosa ICD-10 teratas pada santri di lingkungan pondok pesantren.</p>
        </div>

        <div class="flex items-center gap-2">
            <!-- Tombol Cetak Dokumen Resmi (New Tab) -->
            <a href="{{ route('laporan.cetak', ['start_date' => $startDate, 'end_date' => $endDate]) }}" target="_blank" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition shadow-sm flex items-center gap-1.5">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Dokumen Resmi</span>
            </a>

            <a href="{{ route('laporan.export.morbiditas', ['start_date' => $startDate, 'end_date' => $endDate, 'limit' => $limit]) }}" 
               class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition shadow-sm flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export CSV</span>
            </a>
        </div>
    </div>

    <!-- Filter Form (Screen Only) -->
    <div class="no-print bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
        <form action="{{ route('laporan.top-penyakit') }}" method="GET" class="flex flex-wrap items-center gap-4">
            
            <div class="flex items-center gap-2">
                <label class="text-xs font-bold text-slate-700">Rentang Tanggal:</label>
                <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5">
                    <input type="date" name="start_date" value="{{ $startDate }}" class="bg-transparent border-0 p-0 text-xs font-semibold focus:ring-0 text-slate-700">
                    <span class="text-slate-400 text-xs">s/d</span>
                    <input type="date" name="end_date" value="{{ $endDate }}" class="bg-transparent border-0 p-0 text-xs font-semibold focus:ring-0 text-slate-700">
                </div>
            </div>

            <div class="flex items-center gap-2">
                <label class="text-xs font-bold text-slate-700">Batas Tampilan:</label>
                <select name="limit" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs font-medium text-slate-700 focus:ring-0">
                    <option value="10" {{ $limit == 10 ? 'selected' : '' }}>10 Besar Penyakit</option>
                    <option value="20" {{ $limit == 20 ? 'selected' : '' }}>20 Besar Penyakit</option>
                    <option value="50" {{ $limit == 50 ? 'selected' : '' }}>50 Besar Penyakit</option>
                </select>
            </div>

            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 transition shadow-sm">
                Terapkan Filter
            </button>

            @if($limit != 10 || $startDate !== \Carbon\Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString())
            <a href="{{ route('laporan.top-penyakit') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 transition">
                Reset
            </a>
            @endif
        </form>
    </div>

    <!-- Summary Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-400 block">Total Kasus Terdiagnosis</span>
                <span class="text-2xl font-black text-slate-900 mt-1 block">{{ number_format($data['total_kasus_terdiagnosis'] ?? 0) }} Kasus</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Pada sesi pemeriksaan dokter</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-400 block">Diagnosa Terbanyak #1</span>
                @php
                    $topPenyakit = $data['penyakit']->first();
                @endphp
                <span class="text-base font-black text-emerald-600 mt-1 block truncate max-w-[220px]">
                    {{ $topPenyakit ? $topPenyakit->nama_penyakit : 'Tidak ada data' }}
                </span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">
                    {{ $topPenyakit ? "{$topPenyakit->total_kasus} kasus ({$topPenyakit->persentase}%)" : '-' }}
                </span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-400 block">Variasi Penyakit Muncul</span>
                <span class="text-2xl font-black text-purple-600 mt-1 block">{{ count($data['penyakit'] ?? []) }} Jenis</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Kode diagnosa berbeda</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
                </svg>
            </div>
        </div>

    </div>

    <!-- Table Morbiditas -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Peringkat 10 Besar Morbiditas Penyakit</h3>
                <p class="text-xs text-slate-500 mt-0.5">Urutan penyakit dengan insiden tertinggi di Poskestren.</p>
            </div>
            <span class="text-xs font-semibold text-slate-400">{{ count($data['penyakit'] ?? []) }} Penyakit Terdaftar</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-4 w-px whitespace-nowrap text-center">Peringkat</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Kode ICD-10</th>
                        <th class="py-3 px-4 min-w-[180px]">Nama Penyakit / Diagnosa</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-center">Jumlah Kasus</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-center">Persentase</th>
                        <th class="py-3 px-4 min-w-[140px]">Visual Proporsi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($data['penyakit'] as $idx => $row)
                    @php
                        $rank = $idx + 1;
                        $badgeColor = match($rank) {
                            1 => 'bg-rose-100 text-rose-800 border-rose-200',
                            2 => 'bg-amber-100 text-amber-800 border-amber-200',
                            3 => 'bg-blue-100 text-blue-800 border-blue-200',
                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3 px-4 w-px whitespace-nowrap text-center">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold border {{ $badgeColor }}">
                                {{ $rank }}
                            </span>
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap font-mono font-bold text-blue-700">
                            {{ $row->kode_icd ?? '-' }}
                        </td>
                        <td class="py-3 px-4 min-w-[180px] font-bold text-slate-900">
                            {{ $row->nama_penyakit }}
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-center font-extrabold text-slate-900">
                            {{ number_format($row->total_kasus) }}
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-center font-bold text-slate-700">
                            {{ $row->persentase }}%
                        </td>
                        <td class="py-3 px-4 min-w-[140px]">
                            <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                                <div class="bg-blue-600 h-2.5 rounded-full" style="width: {{ min(100, max(4, $row->persentase)) }}%"></div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400 text-xs">
                            Tidak ada data morbiditas tercatat pada periode tanggal ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Official Signature Box (Print Only) -->
    <div class="hidden print:grid grid-cols-2 gap-8 mt-12 text-center text-xs">
        <div></div>
        <div>
            <p class="text-slate-600">Pamekasan, {{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d F Y') }}</p>
            <p class="font-bold text-slate-900 mt-1">{{ $pengaturanKlinik->pimpinan ?? 'Kepala Poskestren BPMS' }}</p>
            <div class="h-20"></div>
            <p class="font-bold underline text-slate-900">( .................................................... )</p>
            <p class="text-[10px] text-slate-500">NIP / Penanggung Jawab Medis</p>
        </div>
    </div>

</div>
@endsection
