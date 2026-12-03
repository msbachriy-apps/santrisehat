@extends('layouts.app')

@section('title', 'Kasir & Pembayaran Billing')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Kasir &amp; Dokumen</span>
                <span>/</span>
                <span class="text-blue-600 font-medium">Kasir &amp; Pembayaran</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Kasir &amp; Tagihan Pembayaran</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola penagihan biaya rawat jalan, tindakan medis, rawat inap, dan cetak kuitansi.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('keuangan.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[44px] rounded-xl text-xs font-bold bg-blue-600 text-white hover:bg-blue-700 shadow-sm transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Kelola Keuangan</span>
            </a>
        </div>
    </div>

    <!-- Ringkasan Kasir & Layanan Hari Ini (Dalam 1 Card Terpadu) -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-5 md:p-6 shadow-sm hover:shadow-md transition-all duration-200">
        <div class="flex flex-wrap items-center justify-between pb-4 mb-5 border-b border-slate-100 gap-2">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                <span class="text-xs font-bold text-slate-700">Ringkasan Operasional Hari Ini</span>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-500 font-medium">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span>{{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('l, d F Y') }}</span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 divide-y sm:divide-y-0 xl:divide-x divide-slate-100 gap-5 xl:gap-0">
            <!-- 1. Pendapatan Hari Ini -->
            <div class="xl:pr-5 flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold text-slate-500 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Pendapatan Hari Ini
                    </span>
                    <div class="mt-1.5 text-2xl font-black text-emerald-600 font-mono tracking-tight">
                        Rp {{ number_format($pendapatanHariIni, 0, ',', '.') }}
                    </div>
                    <p class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100">
                            {{ $transaksiHariIni }} Transaksi
                        </span>
                        <span>Lunas terbayar</span>
                    </p>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 border border-emerald-100/80">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>

            <!-- 2. Pasien Rawat Inap -->
            <div class="xl:px-5 pt-4 sm:pt-0 flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        Pasien Rawat Inap
                    </span>
                    <div class="mt-1.5 text-2xl font-black text-amber-600 font-mono tracking-tight">
                        {{ number_format($pasienInapCount, 0, ',', '.') }} <span class="text-xs font-semibold text-slate-400">Pasien</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-100">
                            Rp {{ number_format($pendapatanInapToday, 0, ',', '.') }}
                        </span>
                        <span>Billing ({{ $pasienInapAktif }} Dirawat)</span>
                    </p>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 border border-amber-100/80">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </div>
            </div>

            <!-- 3. Pasien Rawat Jalan -->
            <div class="xl:px-5 pt-4 xl:pt-0 flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                        Rawat Jalan
                    </span>
                    <div class="mt-1.5 text-2xl font-black text-blue-600 font-mono tracking-tight">
                        {{ number_format($pasienJalanCount, 0, ',', '.') }} <span class="text-xs font-semibold text-slate-400">Pasien</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-100">
                            Rp {{ number_format($pendapatanJalanToday, 0, ',', '.') }}
                        </span>
                        <span>Billing ({{ $kunjunganPoliHariIni }} Poli)</span>
                    </p>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-100/80">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
            </div>

            <!-- 4. Pendapatan Surat Medis -->
            <div class="xl:pl-5 pt-4 xl:pt-0 flex items-center justify-between">
                <div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                        Pendapatan Surat
                    </span>
                    <div class="mt-1.5 text-2xl font-black text-indigo-600 font-mono tracking-tight">
                        Rp {{ number_format($pendapatanSuratToday, 0, ',', '.') }}
                    </div>
                    <p class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100">
                            {{ $suratLunasTodayCount }} Surat
                        </span>
                        <span>Lunas terbayar</span>
                    </p>
                </div>
                <div class="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 border border-indigo-100/80">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Menunggu Pembayaran</p>
                    <h3 class="text-2xl font-extrabold text-amber-600 mt-1">{{ number_format($totalBelumLunas, 0, ',', '.') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">Tagihan aktif di kasir</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tagihan Lunas</p>
                    <h3 class="text-2xl font-extrabold text-emerald-600 mt-1">{{ number_format($totalLunas, 0, ',', '.') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">Transaksi terselesaikan</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Pendapatan Terbayar</p>
                    <h3 class="text-2xl font-extrabold text-blue-600 mt-1">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">Akumulasi penerimaan kasir</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Search Bar -->
    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
        <form method="GET" action="{{ route('pembayaran.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div>
                <label for="q" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Cari Data Pasien / No. Tagihan</label>
                <div class="relative">
                    <input type="text" id="q" name="q" value="{{ $searchQuery ?? '' }}" autocomplete="off" placeholder="No. Pembayaran, RM, atau Nama..." 
                           class="w-full pl-9 pr-9 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <div id="pembayaran-search-spinner" class="hidden absolute right-3 top-2.5">
                        <svg class="animate-spin h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div>
                <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Status Pembayaran</label>
                <select id="status" name="status" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">Semua Status</option>
                    <option value="BELUM_LUNAS" {{ ($statusFilter ?? '') === 'BELUM_LUNAS' ? 'selected' : '' }}>Belum Lunas (Menunggu)</option>
                    <option value="LUNAS" {{ ($statusFilter ?? '') === 'LUNAS' ? 'selected' : '' }}>Lunas (Terbayar)</option>
                    <option value="BATAL" {{ ($statusFilter ?? '') === 'BATAL' ? 'selected' : '' }}>Batal</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Rentang Tanggal</label>
                <div class="grid grid-cols-2 gap-2">
                    <input type="date" name="start_date" value="{{ $startDate ?? '' }}" class="w-full px-2.5 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <input type="date" name="end_date" value="{{ $endDate ?? '' }}" class="w-full px-2.5 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    Filter Tagihan
                </button>
                @if(!empty($searchQuery) || !empty($statusFilter) || !empty($startDate) || !empty($endDate))
                <a href="{{ route('pembayaran.index') }}" class="px-3 py-2 text-sm font-medium text-slate-600 bg-slate-100 rounded-lg hover:bg-slate-200 transition" title="Reset filter">
                    Reset
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Bills Table -->
    <div id="pembayaran-table-container" class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <h2 class="text-sm font-bold text-slate-800">Daftar Tagihan Pasien</h2>
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/80 shadow-2xs">
                    <i class="bi bi-arrow-down-short text-sm"></i>
                    <span>Urut Terbaru</span>
                </span>
            </div>
            <span class="text-xs text-slate-500">Total {{ $pembayarans->total() }} transaksi tercatat</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100/75 border-b border-slate-200 text-slate-600 uppercase tracking-wider font-semibold">
                        <th class="py-3 px-4 w-px whitespace-nowrap">No. Pembayaran / Tanggal</th>
                        <th class="py-3 px-4 min-w-[200px]">Pasien Santri</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Asrama / Kamar</th>
                        <th class="py-3 px-4 w-px text-right whitespace-nowrap">Rincian Tagihan</th>
                        <th class="py-3 px-4 w-px text-right whitespace-nowrap">Grand Total</th>
                        <th class="py-3 px-4 w-px text-center whitespace-nowrap">Status</th>
                        <th class="py-3 px-4 w-px text-center whitespace-nowrap">Aksi Kasir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($pembayarans as $pb)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="font-bold text-slate-900 block font-mono">{{ $pb->no_pembayaran ?: 'PAY-' . $pb->id_pembayaran }}</span>
                            <span class="text-[11px] text-slate-400">{{ $pb->created_at ? $pb->created_at->format('d/m/Y H:i') : '-' }}</span>
                            @if($pb->pendaftaran)
                            <div class="mt-0.5">
                                @if($pb->pendaftaran->jenis_pelayanan === 'SURAT' || (!empty($pb->id_surat) && empty($pb->id_pemeriksaan) && empty($pb->id_rawat_inap)))
                                <span class="inline-block px-1.5 py-0.5 bg-blue-50 text-blue-700 border border-blue-200 rounded text-[10px] font-semibold">Dokumen Surat</span>
                                @elseif($pb->pendaftaran->nomor_antrean)
                                <span class="inline-block px-1.5 py-0.5 bg-slate-100 text-slate-600 rounded text-[10px] font-mono">Antrean #{{ $pb->pendaftaran->nomor_antrean }}</span>
                                @else
                                <span class="inline-block px-1.5 py-0.5 bg-slate-100 text-slate-600 rounded text-[10px] font-mono">Registrasi</span>
                                @endif
                            </div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            @if($pb->pendaftaran && $pb->pendaftaran->santri)
                                <div class="font-semibold text-slate-900">{{ $pb->pendaftaran->santri->nama }}</div>
                                <div class="text-[11px] text-slate-500">RM: {{ $pb->pendaftaran->santri->no_rm ?? '-' }} | NIS: {{ $pb->pendaftaran->santri?->nis_label ?? '-' }}</div>
                            @else
                                <span class="text-slate-400 italic">Data pasien tidak terhubung</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            @if($pb->pendaftaran && $pb->pendaftaran->santri)
                                <span>{{ $pb->pendaftaran->santri->asrama ?? '-' }}</span>
                                <span class="text-slate-400 block text-[11px]">Kamar {{ $pb->pendaftaran->santri->kamar ?? '-' }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right text-[11px] space-y-0.5 whitespace-nowrap">
                            @if((float)$pb->biaya_pendaftaran > 0)
                            <div>Daftar: Rp {{ number_format((float)$pb->biaya_pendaftaran, 0, ',', '.') }}</div>
                            @endif
                            @if((float)$pb->biaya_surat > 0)
                            <div class="text-blue-700 font-semibold">Surat: Rp {{ number_format((float)$pb->biaya_surat, 0, ',', '.') }}</div>
                            @endif
                            @if((float)$pb->biaya_tindakan > 0)
                            <div>Tindakan: Rp {{ number_format((float)$pb->biaya_tindakan, 0, ',', '.') }}</div>
                            @endif
                            @if((float)$pb->biaya_rawat_inap > 0)
                            <div>Rawat Inap: Rp {{ number_format((float)$pb->biaya_rawat_inap, 0, ',', '.') }}</div>
                            @endif
                            @if((float)$pb->diskon > 0)
                            <div class="text-rose-600">Diskon: -Rp {{ number_format((float)$pb->diskon, 0, ',', '.') }}</div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <span class="text-sm font-extrabold text-slate-900 block font-mono">Rp {{ number_format((float)$pb->grand_total, 0, ',', '.') }}</span>
                            @if($pb->status === 'LUNAS')
                            <span class="text-[10px] text-emerald-600 block">Metode: {{ $pb->metode_pembayaran ?: 'TUNAI' }}</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            @if($pb->status === 'LUNAS')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                                    <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                    LUNAS
                                </span>
                            @elseif($pb->status === 'BELUM_LUNAS')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 animate-pulse">
                                    BELUM LUNAS
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-800">
                                    {{ $pb->status }}
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap space-x-1">
                            @if($pb->status === 'BELUM_LUNAS')
                                @if($pb->pendaftaran && $pb->pendaftaran->nomor_antrean)
                                <button type="button" 
                                    class="btn-panggil-antrean p-1.5 text-blue-600 hover:bg-blue-50 hover:text-blue-700 rounded-lg transition-all cursor-pointer inline-flex items-center gap-1"
                                    data-id="{{ $pb->pendaftaran->id_pendaftaran }}"
                                    data-nomor="{{ $pb->pendaftaran->nomor_antrean }}"
                                    data-nama="{{ $pb->pendaftaran?->santri?->nama ?? ($pb->santri?->nama ?? 'Santri') }}"
                                    data-tujuan="Loket Pembayaran Kasir"
                                    data-url="{{ route('pendaftaran.panggil', $pb->pendaftaran->id_pendaftaran) }}"
                                    title="Panggil Antrean ke Kasir">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                                    </svg>
                                    <span class="btn-text sr-only">Panggil</span>
                                </button>
                                @endif
                                <a href="{{ route('pembayaran.show', $pb->id_pembayaran) }}" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition shadow-sm">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                    </svg>
                                    Bayar
                                </a>
                            @else
                                <a href="{{ route('pembayaran.show', $pb->id_pembayaran) }}" class="inline-flex items-center px-2 py-1 text-xs font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-md transition" title="Lihat detail">
                                    Detail
                                </a>
                                <a href="{{ route('pembayaran.cetak_nota', $pb->id_pembayaran) }}" target="_blank" class="inline-flex items-center px-2 py-1 text-xs font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-md transition border border-emerald-200" title="Cetak Kuitansi Struk">
                                    <svg class="w-3.5 h-3.5 mr-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                    </svg>
                                    Struk
                                </a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400">
                            <svg class="w-10 h-10 mx-auto mb-2 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Belum ada riwayat tagihan kasir yang cocok dengan filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pembayarans->hasPages())
        <div class="p-4 border-t border-slate-200 bg-slate-50">
            {{ $pembayarans->links() }}
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('q');
    const statusSelect = document.getElementById('status');
    const startDateInput = document.querySelector('input[name="start_date"]');
    const endDateInput = document.querySelector('input[name="end_date"]');
    const spinner = document.getElementById('pembayaran-search-spinner');
    const tableContainer = document.getElementById('pembayaran-table-container');
    let debounceTimer;

    function performLiveSearch(customUrl = null) {
        if (spinner) spinner.classList.remove('hidden');

        let url = customUrl;
        if (!url) {
            const form = searchInput.closest('form');
            const formData = new FormData(form);
            const params = new URLSearchParams(formData);
            url = `{{ route('pembayaran.index') }}?` + params.toString();
        }

        fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContainer = doc.getElementById('pembayaran-table-container');

                if (newContainer && tableContainer) {
                    tableContainer.innerHTML = newContainer.innerHTML;
                    window.history.replaceState({}, '', url);
                    bindPagination();
                }
            })
            .catch(err => console.error('Pembayaran live search error:', err))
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

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                performLiveSearch();
            }, 300);
        });
    }

    if (statusSelect) statusSelect.addEventListener('change', () => performLiveSearch());
    if (startDateInput) startDateInput.addEventListener('change', () => performLiveSearch());
    if (endDateInput) endDateInput.addEventListener('change', () => performLiveSearch());

    bindPagination();
});
</script>
@endpush
@endsection
