@extends('layouts.app')

@section('title', 'Laporan Keuangan & Kasir')

@section('content')
<div class="space-y-6">

    <!-- Official Kop Surat (Print Only) -->
    <div class="hidden print:block mb-6 border-b-2 border-slate-900 pb-4 text-center">
        <h2 class="text-xl font-black uppercase tracking-wider text-slate-900">{{ $pengaturanKlinik->nama_klinik ?? 'POSKESTREN SANTRISEHAT' }}</h2>
        <p class="text-xs text-slate-600 mt-0.5">{{ $pengaturanKlinik->alamat ?? 'Potoan Dajah, Palengaan, Pamekasan, Jawa Timur' }} | Telp: {{ $pengaturanKlinik->telepon ?? '-' }}</p>
        <p class="text-xs font-semibold text-slate-800 mt-2 uppercase tracking-wide border-t border-slate-300 pt-2">
            Laporan Rekapitulasi Keuangan & Kasir (Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }})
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
                <span class="text-blue-600 font-medium">Keuangan &amp; Kasir</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Laporan Keuangan &amp; Kasir Klinik</h1>
            <p class="text-xs text-slate-500 mt-0.5">Laporan pembukuan kasir terintegrasi dengan pemantauan status lunas &amp; piutang.</p>
        </div>

        <div class="flex items-center gap-2">
            <!-- Tombol Cetak Dokumen Resmi (New Tab) -->
            <a href="{{ route('laporan.cetak', ['start_date' => $startDate, 'end_date' => $endDate]) }}" target="_blank" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition shadow-sm flex items-center gap-1.5">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Dokumen Resmi</span>
            </a>

            <a href="{{ route('laporan.export.keuangan', ['start_date' => $startDate, 'end_date' => $endDate, 'status' => $statusFilter]) }}" 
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
        <form action="{{ route('laporan.keuangan-kasir') }}" method="GET" class="flex flex-wrap items-center gap-4">
            
            <div class="flex items-center gap-2">
                <label class="text-xs font-bold text-slate-700">Rentang Tanggal:</label>
                <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5">
                    <input type="date" name="start_date" value="{{ $startDate }}" class="bg-transparent border-0 p-0 text-xs font-semibold focus:ring-0 text-slate-700">
                    <span class="text-slate-400 text-xs">s/d</span>
                    <input type="date" name="end_date" value="{{ $endDate }}" class="bg-transparent border-0 p-0 text-xs font-semibold focus:ring-0 text-slate-700">
                </div>
            </div>

            <div class="flex items-center gap-2">
                <label class="text-xs font-bold text-slate-700">Status Pembayaran:</label>
                <select name="status" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs font-medium text-slate-700 focus:ring-0">
                    <option value="">Semua Status</option>
                    <option value="LUNAS" {{ $statusFilter === 'LUNAS' ? 'selected' : '' }}>Lunas (Diterima)</option>
                    <option value="BELUM_LUNAS" {{ $statusFilter === 'BELUM_LUNAS' ? 'selected' : '' }}>Belum Lunas (Piutang)</option>
                </select>
            </div>

            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 transition shadow-sm">
                Terapkan Filter
            </button>

            @if($statusFilter || $startDate !== \Carbon\Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString())
            <a href="{{ route('laporan.keuangan-kasir') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 transition">
                Reset
            </a>
            @endif
        </form>
    </div>

    <!-- Financial Metric Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
        
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold text-emerald-600 block">Total Pendapatan Lunas</span>
            <span class="text-2xl font-black text-emerald-700 mt-1 block">
                Rp {{ number_format($data['summary']['total_pendapatan'] ?? 0, 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-slate-500 mt-0.5 block">Dana riil masuk kas</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold text-amber-600 block">Tagihan Belum Lunas</span>
            <span class="text-2xl font-black text-amber-700 mt-1 block">
                Rp {{ number_format($data['summary']['total_belum_lunas'] ?? 0, 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-slate-500 mt-0.5 block">Piutang menunggu pelunasan</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold text-blue-600 block">Total Transaksi Kasir</span>
            <span class="text-2xl font-black text-slate-900 mt-1 block">
                {{ number_format($data['summary']['total_transaksi'] ?? 0) }} Transaksi
            </span>
            <span class="text-[11px] text-slate-500 mt-0.5 block">Invoice pelayanan tercatat</span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold text-purple-600 block">Total Rincian Tindakan</span>
            <span class="text-2xl font-black text-purple-700 mt-1 block">
                Rp {{ number_format($data['summary']['total_tindakan'] ?? 0, 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-slate-500 mt-0.5 block">Dari tarif tindakan medis</span>
        </div>

    </div>

    <!-- Table of Transactions (from v_laporan_pembayaran) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Rincian Transaksi Pembayaran Pasien</h3>
                <p class="text-xs text-slate-500 mt-0.5">Data disajikan secara real-time dari database view <code>v_laporan_pembayaran</code>.</p>
            </div>
            <span class="text-xs font-semibold text-slate-400">{{ count($data['transaksi'] ?? []) }} Rekening Kasir</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-4 w-px whitespace-nowrap">No. Pembayaran</th>
                        <th class="py-3 px-4 min-w-[180px]">Nama Pasien / Santri</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Tanggal Pembayaran</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-right">Grand Total</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-center">Status Tagihan</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Petugas Kasir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($data['transaksi'] as $row)
                    @php
                        $isLunas = strtoupper((string) $row->status) === 'LUNAS';
                    @endphp
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3 px-4 w-px whitespace-nowrap font-mono font-bold text-blue-700">
                            {{ $row->no_pembayaran }}
                        </td>
                        <td class="py-3 px-4 min-w-[180px] font-bold text-slate-900">
                            {{ $row->nama }}
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-slate-600">
                            {{ $row->tanggal_bayar ? \Carbon\Carbon::parse($row->tanggal_bayar)->translatedFormat('d M Y H:i') : '-' }}
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-right font-extrabold text-slate-900">
                            Rp {{ number_format((float) $row->grand_total, 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-center">
                            @if($isLunas)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                LUNAS
                            </span>
                            @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                BELUM LUNAS
                            </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-slate-500">
                            {{ $row->kasir ?? 'Kasir Sistem' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400 text-xs">
                            Tidak ada transaksi kasir pada periode dan filter yang dipilih.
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
            <p class="text-[10px] text-slate-500">NIP / Bendahara Klinik</p>
        </div>
    </div>

</div>
@endsection
