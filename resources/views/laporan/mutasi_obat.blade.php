@extends('layouts.app')

@section('title', 'Laporan Mutasi Obat & Farmasi')

@section('content')
<div class="space-y-6">

    <!-- Official Kop Surat (Print Only) -->
    <div class="hidden print:block mb-6 border-b-2 border-slate-900 pb-4 text-center">
        <h2 class="text-xl font-black uppercase tracking-wider text-slate-900">{{ $pengaturanKlinik->nama_klinik ?? 'POSKESTREN SANTRISEHAT' }}</h2>
        <p class="text-xs text-slate-600 mt-0.5">{{ $pengaturanKlinik->alamat ?? 'Potoan Dajah, Palengaan, Pamekasan, Jawa Timur' }} | Telp: {{ $pengaturanKlinik->telepon ?? '-' }}</p>
        <p class="text-xs font-semibold text-slate-800 mt-2 uppercase tracking-wide border-t border-slate-300 pt-2">
            Laporan Rekapitulasi Mutasi Stok Obat & Farmasi (Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }})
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
                <span class="text-blue-600 font-medium">Mutasi Stok Obat</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Laporan Mutasi Stok Obat &amp; Farmasi</h1>
            <p class="text-xs text-slate-500 mt-0.5">Rekapitulasi komparasi penerimaan stok masuk gudang vs pengeluaran penyerahan resep apotek.</p>
        </div>

        <div class="flex items-center gap-2">
            <!-- Tombol Cetak Dokumen Resmi (New Tab) -->
            <a href="{{ route('laporan.cetak', ['start_date' => $startDate, 'end_date' => $endDate]) }}" target="_blank" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition shadow-sm flex items-center gap-1.5">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Dokumen Resmi</span>
            </a>

            <a href="{{ route('laporan.export.obat', ['start_date' => $startDate, 'end_date' => $endDate]) }}" 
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
        <form action="{{ route('laporan.mutasi-obat') }}" method="GET" class="flex flex-wrap items-center gap-4">
            
            <div class="flex items-center gap-2">
                <label class="text-xs font-bold text-slate-700">Rentang Tanggal:</label>
                <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5">
                    <input type="date" name="start_date" value="{{ $startDate }}" class="bg-transparent border-0 p-0 text-xs font-semibold focus:ring-0 text-slate-700">
                    <span class="text-slate-400 text-xs">s/d</span>
                    <input type="date" name="end_date" value="{{ $endDate }}" class="bg-transparent border-0 p-0 text-xs font-semibold focus:ring-0 text-slate-700">
                </div>
            </div>

            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 transition shadow-sm">
                Terapkan Filter
            </button>

            @if($startDate !== \Carbon\Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString())
            <a href="{{ route('laporan.mutasi-obat') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 transition">
                Reset
            </a>
            @endif
        </form>
    </div>

    <!-- Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-emerald-600 block">Total Inbound Stok Masuk</span>
                <span class="text-2xl font-black text-emerald-700 mt-1 block">+{{ number_format($data['total_masuk'] ?? 0) }} Butir</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Penerimaan dari supplier / pengadaan</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/>
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-rose-600 block">Total Outbound Stok Keluar</span>
                <span class="text-2xl font-black text-rose-700 mt-1 block">-{{ number_format($data['total_keluar'] ?? 0) }} Butir</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Penyerahan resep apotek ke santri</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/>
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-blue-600 block">Katalog Obat Terdaftar</span>
                <span class="text-2xl font-black text-slate-900 mt-1 block">{{ count($data['obat'] ?? []) }} Item</span>
                <span class="text-[11px] text-slate-500 mt-0.5 block">Master obat berstatus aktif</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
            </div>
        </div>

    </div>

    <!-- Table Mutasi Obat -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Rekapitulasi Mutasi per Item Obat</h3>
                <p class="text-xs text-slate-500 mt-0.5">Pantau pergerakan masuk dan keluar setiap obat beserta sisa stok fisik gudang.</p>
            </div>
            <span class="text-xs font-semibold text-slate-400">{{ count($data['obat'] ?? []) }} Obat</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-4 w-px whitespace-nowrap">ID Obat</th>
                        <th class="py-3 px-4 min-w-[180px]">Nama Obat</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Satuan</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-center">Penerimaan (+)</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-center">Pengeluaran (-)</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-center">Sisa Stok</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-center">Status Mutasi</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-center no-print">Kartu Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($data['obat'] as $row)
                    @php
                        $isBergerak = $row->is_bergerak;
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3 px-4 w-px whitespace-nowrap font-mono font-bold text-slate-500">
                            #{{ $row->id_obat }}
                        </td>
                        <td class="py-3 px-4 min-w-[180px] font-bold text-slate-900">
                            {{ $row->nama_obat }}
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-slate-600">
                            {{ $row->satuan }}
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-center font-bold text-emerald-600">
                            {{ $row->total_masuk > 0 ? "+{$row->total_masuk}" : '0' }}
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-center font-bold text-rose-600">
                            {{ $row->total_keluar > 0 ? "-{$row->total_keluar}" : '0' }}
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-center font-extrabold text-slate-900">
                            {{ number_format($row->sisa_stok) }}
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-center">
                            @if($isBergerak)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">
                                Bergerak Aktif
                            </span>
                            @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">
                                Tidak Bermutasi
                            </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-center no-print">
                            <a href="{{ route('obat.kartu-stok', $row->id_obat) }}" 
                               class="text-blue-600 hover:text-blue-800 font-bold hover:underline">
                                Buka Ledger &rarr;
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-8 text-center text-slate-400 text-xs">
                            Tidak ada data obat terdaftar.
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
            <p class="text-[10px] text-slate-500">NIP / Penanggung Jawab Apotek</p>
        </div>
    </div>

</div>
@endsection
