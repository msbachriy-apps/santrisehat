@extends('layouts.app')

@section('title', 'Riwayat Seluruh Pendaftaran Pasien')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <a href="{{ route('pendaftaran.index') }}" class="hover:text-blue-600 transition-colors">Pelayanan Klinis</a>
                <span>/</span>
                <a href="{{ route('pendaftaran.index') }}" class="hover:text-blue-600 transition-colors">Pendaftaran Pasien</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">History Seluruh Pendaftaran</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2.5">
                <span>History Seluruh Pendaftaran</span>
                <span class="text-xs px-2.5 py-0.5 rounded-full font-bold bg-blue-100 text-blue-800 border border-blue-200">Semua Waktu</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">Arsip lengkap pendaftaran pasien dari awal operasional, pencarian menyeluruh, serta filter rentang tanggal pendaftaran</p>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap sm:flex-nowrap">
            <a href="{{ route('pendaftaran.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 hover:text-slate-900 border border-slate-200 text-xs font-semibold rounded-xl shadow-2xs transition-all cursor-pointer">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Antrean Hari Ini</span>
            </a>
            <a href="{{ route('pendaftaran.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm shadow-blue-500/20 transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Daftarkan Pasien Baru</span>
            </a>
        </div>
    </div>

    <!-- Stat Cards Riwayat Akumulasi -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Total Pendaftaran</p>
            <h3 class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($totalSemua) }}</h3>
            <p class="text-[10px] text-slate-400 mt-0.5">Semua data historis</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wider text-blue-600">Rawat Jalan (Poli)</p>
            <h3 class="text-2xl font-extrabold text-blue-700 mt-1">{{ number_format($totalRawatJalan) }}</h3>
            <span class="text-[10px] text-slate-400 mt-0.5">Pemeriksaan jalan</span>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wider text-rose-600">Rawat Inap</p>
            <h3 class="text-2xl font-extrabold text-rose-700 mt-1">{{ number_format($totalRawatInap) }}</h3>
            <span class="text-[10px] text-slate-400 mt-0.5">Admisi bangsal</span>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wider text-emerald-600">Layanan Selesai</p>
            <h3 class="text-2xl font-extrabold text-emerald-700 mt-1">{{ number_format($totalSelesai) }}</h3>
            <span class="text-[10px] text-emerald-600 font-medium mt-0.5">Pelayanan tuntas</span>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Batal / Kedaluwarsa</p>
            <h3 class="text-2xl font-extrabold text-slate-600 mt-1">{{ number_format($totalBatal) }}</h3>
            <span class="text-[10px] text-slate-400 mt-0.5">Dibatalkan sistem/user</span>
        </div>
    </div>

    <!-- Filter & Pencarian Bar -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-xs">
        <form method="GET" action="{{ route('pendaftaran.history') }}" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                
                <!-- Pencarian Keyword -->
                <div class="md:col-span-4">
                    <label for="keyword" class="block text-xs font-semibold text-slate-700 mb-1">Pencarian Pasien / Antrean</label>
                    <div class="relative">
                        <input type="text" 
                               name="keyword" 
                               id="keyword" 
                               value="{{ request('keyword') }}" 
                               autocomplete="off" 
                               placeholder="Nama, No. RM, No. Induk, A-001, REG-..." 
                               class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>

                <!-- Tanggal Mulai -->
                <div class="md:col-span-2">
                    <label for="start_date" class="block text-xs font-semibold text-slate-700 mb-1">Dari Tanggal</label>
                    <input type="date" 
                           name="start_date" 
                           id="start_date" 
                           value="{{ request('start_date') }}" 
                           class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <!-- Tanggal Sampai -->
                <div class="md:col-span-2">
                    <label for="end_date" class="block text-xs font-semibold text-slate-700 mb-1">Sampai Tanggal</label>
                    <input type="date" 
                           name="end_date" 
                           id="end_date" 
                           value="{{ request('end_date') }}" 
                           class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <!-- Jenis Pelayanan -->
                <div class="md:col-span-2">
                    <label for="jenis" class="block text-xs font-semibold text-slate-700 mb-1">Layanan</label>
                    <select name="jenis" id="jenis" class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        <option value="">Semua Layanan</option>
                        <option value="RAWAT_JALAN" {{ request('jenis') === 'RAWAT_JALAN' ? 'selected' : '' }}>Rawat Jalan (Poli)</option>
                        <option value="RAWAT_INAP" {{ request('jenis') === 'RAWAT_INAP' ? 'selected' : '' }}>Rawat Inap</option>
                    </select>
                </div>

                <!-- Status Pendaftaran -->
                <div class="md:col-span-2">
                    <label for="status" class="block text-xs font-semibold text-slate-700 mb-1">Status Pelayanan</label>
                    <select name="status" id="status" class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        <option value="">Semua Status</option>
                        <option value="MENUNGGU_PEMERIKSAAN" {{ request('status') === 'MENUNGGU_PEMERIKSAAN' ? 'selected' : '' }}>Menunggu Periksa</option>
                        <option value="DIPERIKSA" {{ request('status') === 'DIPERIKSA' ? 'selected' : '' }}>Sedang Diperiksa</option>
                        <option value="SELESAI_PEMERIKSAAN" {{ request('status') === 'SELESAI_PEMERIKSAAN' ? 'selected' : '' }}>Selesai Periksa</option>
                        <option value="MENUNGGU_RAWAT_INAP" {{ request('status') === 'MENUNGGU_RAWAT_INAP' ? 'selected' : '' }}>Menunggu Rawat Inap</option>
                        <option value="DIRAWAT" {{ request('status') === 'DIRAWAT' ? 'selected' : '' }}>Sedang Dirawat</option>
                        <option value="MENUNGGU_PEMBAYARAN" {{ request('status') === 'MENUNGGU_PEMBAYARAN' ? 'selected' : '' }}>Menunggu Pembayaran</option>
                        <option value="MENUNGGU_OBAT" {{ request('status') === 'MENUNGGU_OBAT' ? 'selected' : '' }}>Menunggu Obat</option>
                        <option value="SELESAI" {{ request('status') === 'SELESAI' ? 'selected' : '' }}>Selesai</option>
                        <option value="BATAL" {{ request('status') === 'BATAL' ? 'selected' : '' }}>Batal</option>
                        <option value="BATAL_KEDALUWARSA" {{ request('status') === 'BATAL_KEDALUWARSA' ? 'selected' : '' }}>Batal (Kedaluwarsa)</option>
                    </select>
                </div>

            </div>

            <!-- Baris Filter Tambahan: Asrama & Tombol Aksi -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2 border-t border-slate-100">
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <label for="asrama" class="text-xs font-semibold text-slate-600 whitespace-nowrap">Filter Asrama:</label>
                    <select name="asrama" id="asrama" class="py-1.5 px-3 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all max-w-[220px]">
                        <option value="">Semua Asrama</option>
                        @foreach($asramaList as $asramaItem)
                            <option value="{{ $asramaItem }}" {{ request('asrama') === $asramaItem ? 'selected' : '' }}>{{ $asramaItem }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                    <a href="{{ route('pendaftaran.history') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl transition-all text-center">
                        Reset Filter
                    </a>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs shadow-blue-500/20 transition-all flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                        <span>Terapkan Filter</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Tabel Riwayat Seluruh Pendaftaran -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Daftar Arsip Pendaftaran</h3>
                <p class="text-xs text-slate-500 mt-0.5">Diurutkan berdasarkan tanggal &amp; jam pendaftaran terbaru</p>
            </div>
            <div class="text-xs text-slate-500">
                Menampilkan <strong class="text-slate-800">{{ $pendaftarans->firstItem() ?? 0 }}</strong> - <strong class="text-slate-800">{{ $pendaftarans->lastItem() ?? 0 }}</strong> dari <strong class="text-slate-800">{{ number_format($pendaftarans->total()) }}</strong> data
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600 divide-y divide-slate-200">
                <thead class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="px-4 py-3.5">No. Antrean &amp; Reg</th>
                        <th class="px-4 py-3.5">Tgl Pendaftaran</th>
                        <th class="px-4 py-3.5">Santri (Pasien)</th>
                        <th class="px-4 py-3.5">Asrama / Kamar</th>
                        <th class="px-4 py-3.5">Layanan</th>
                        <th class="px-4 py-3.5">Keluhan Awal</th>
                        <th class="px-4 py-3.5 text-center">Status</th>
                        <th class="px-4 py-3.5">Pemeriksa</th>
                        <th class="px-4 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium">
                    @forelse($pendaftarans as $pendaftaran)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- No Antrean & Reg -->
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="font-extrabold font-mono text-sm px-2 py-0.5 rounded-lg {{ $pendaftaran->jenis_pelayanan === 'RAWAT_INAP' ? 'bg-purple-100 text-purple-800 border border-purple-200' : 'bg-blue-100 text-blue-800 border border-blue-200' }}">
                                    {{ $pendaftaran->nomor_antrean }}
                                </span>
                                <div class="text-[10px] text-slate-400 font-mono mt-1">{{ $pendaftaran->no_pendaftaran }}</div>
                            </td>

                            <!-- Tanggal & Jam Pendaftaran (Sort by) -->
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-bold text-slate-800">
                                    {{ \Carbon\Carbon::parse($pendaftaran->tanggal_daftar)->translatedFormat('d M Y') }}
                                </div>
                                <div class="text-[10px] text-slate-400 font-mono flex items-center gap-1 mt-0.5">
                                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>{{ $pendaftaran->jam_daftar ?: \Carbon\Carbon::parse($pendaftaran->created_at)->format('H:i') }} WIB</span>
                                </div>
                            </td>

                            <!-- Santri / Pasien -->
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900 flex items-center gap-1.5">
                                    <span>{{ $pendaftaran->santri?->nama ?? 'Santri Tidak Ditemukan' }}</span>
                                    @if($pendaftaran->santri?->gender)
                                        <span class="text-[10px] px-1.5 py-0.2 rounded font-bold {{ $pendaftaran->santri->gender === 'L' ? 'bg-sky-100 text-sky-700' : 'bg-pink-100 text-pink-700' }}">
                                            {{ $pendaftaran->santri->gender }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                                    No. RM: <strong class="text-slate-600">{{ $pendaftaran->santri?->no_rm ?? '-' }}</strong>
                                    @if($pendaftaran->santri?->no_induk)
                                        | NIS: {{ $pendaftaran->santri->no_induk }}
                                    @endif
                                </div>
                            </td>

                            <!-- Asrama & Kamar -->
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="text-slate-700 font-medium">{{ $pendaftaran->santri?->asrama ?: '-' }}</div>
                                <div class="text-[10px] text-slate-400">{{ $pendaftaran->santri?->kamar ? 'Kamar ' . $pendaftaran->santri->kamar : '' }}</div>
                            </td>

                            <!-- Jenis Pelayanan -->
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if($pendaftaran->jenis_pelayanan === 'RAWAT_INAP')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                                        Rawat Inap
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                        Rawat Jalan
                                    </span>
                                @endif
                            </td>

                            <!-- Keluhan Awal -->
                            <td class="px-4 py-3.5 max-w-[200px]">
                                <p class="text-slate-700 truncate text-[11px]" title="{{ $pendaftaran->keluhan_awal }}">
                                    {{ $pendaftaran->keluhan_awal ?: '-' }}
                                </p>
                            </td>

                            <!-- Status Pelayanan -->
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                @php
                                    $st = (string) $pendaftaran->status;
                                    $badgeClass = match ($st) {
                                        'SELESAI' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'SELESAI_PEMERIKSAAN' => 'bg-teal-50 text-teal-700 border-teal-200',
                                        'MENUNGGU', 'MENUNGGU_PEMERIKSAAN' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'DIPANGGIL' => 'bg-sky-50 text-sky-700 border-sky-200 animate-pulse',
                                        'DIPERIKSA', 'SEDANG_DIPERIKSA' => 'bg-blue-50 text-blue-700 border-blue-200',
                                        'MENUNGGU_RAWAT_INAP', 'DIRAWAT' => 'bg-purple-50 text-purple-700 border-purple-200',
                                        'MENUNGGU_PEMBAYARAN' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                        'MENUNGGU_OBAT' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
                                        'BATAL', 'BATAL_KEDALUWARSA' => 'bg-slate-100 text-slate-500 border-slate-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                    $label = match ($st) {
                                        'SELESAI' => 'Selesai',
                                        'SELESAI_PEMERIKSAAN' => 'Selesai Periksa',
                                        'MENUNGGU', 'MENUNGGU_PEMERIKSAAN' => 'Menunggu Periksa',
                                        'DIPANGGIL' => 'Dipanggil',
                                        'DIPERIKSA', 'SEDANG_DIPERIKSA' => 'Diperiksa',
                                        'MENUNGGU_RAWAT_INAP' => 'Antre Bangsal',
                                        'DIRAWAT' => 'Dirawat Inap',
                                        'MENUNGGU_PEMBAYARAN' => 'Kasir Bayar',
                                        'MENUNGGU_OBAT' => 'Ambil Obat',
                                        'BATAL' => 'Dibatalkan',
                                        'BATAL_KEDALUWARSA' => 'Kedaluwarsa (24j)',
                                        default => $st,
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $badgeClass }}">
                                    {{ $label }}
                                </span>
                            </td>

                            <!-- Pemeriksa / Dokter -->
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="text-slate-800 font-semibold">
                                    {{ $pendaftaran->pemeriksaan?->dokter?->nama_lengkap ?? '-' }}
                                </div>
                                @if($pendaftaran->creator)
                                    <div class="text-[9px] text-slate-400">Petugas: {{ $pendaftaran->creator->nama_lengkap }}</div>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 justify-center">
                                    <!-- Detail Pendaftaran -->
                                    <a href="{{ route('pendaftaran.show', $pendaftaran->id_pendaftaran) }}" 
                                       class="p-1.5 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-600 hover:text-blue-600 transition" 
                                       title="Lihat Detail Pendaftaran">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </a>

                                    <!-- Cetak Struk Antrean -->
                                    <a href="{{ route('pendaftaran.cetak', $pendaftaran->id_pendaftaran) }}" 
                                       target="_blank" 
                                       class="p-1.5 rounded-lg bg-slate-100 hover:bg-emerald-50 text-slate-600 hover:text-emerald-600 transition" 
                                       title="Cetak Ulang Struk Antrean">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                        </svg>
                                    </a>

                                    <!-- Rekam Medis Santri -->
                                    @if($pendaftaran->id_santri)
                                        <a href="{{ route('rekam-medis.show', $pendaftaran->id_santri) }}" 
                                           class="p-1.5 rounded-lg bg-slate-100 hover:bg-purple-50 text-slate-600 hover:text-purple-600 transition" 
                                           title="Riwayat Rekam Medis Santri">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-slate-400">
                                <div class="max-w-sm mx-auto space-y-2">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400 mx-auto">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                    </div>
                                    <p class="font-bold text-slate-700 text-sm">Tidak Ada Riwayat Pendaftaran</p>
                                    <p class="text-xs text-slate-400 leading-relaxed">
                                        Tidak ditemukan data pendaftaran yang sesuai dengan kata kunci atau filter tanggal yang dipilih.
                                    </p>
                                    @if(request()->anyFilled(['keyword', 'start_date', 'end_date', 'status', 'jenis', 'asrama']))
                                        <div class="pt-2">
                                            <a href="{{ route('pendaftaran.history') }}" class="px-3.5 py-1.5 bg-blue-50 text-blue-600 hover:bg-blue-100 font-bold rounded-lg text-xs inline-flex items-center gap-1 transition">
                                                Reset Filter Pencarian
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($pendaftarans->hasPages())
            <div class="px-5 py-4 border-t border-slate-200 bg-slate-50/50">
                {{ $pendaftarans->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
