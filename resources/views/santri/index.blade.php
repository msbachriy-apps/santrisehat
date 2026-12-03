@extends('layouts.app')

@section('title', 'Master Data Santri')

@section('content')
@php
    $activeTab = $activeTab ?? 'SANTRI';
    $isUmumTab = $activeTab === 'UMUM';
@endphp

<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Master Data</span>
                <span>/</span>
                <span class="text-blue-600 font-medium">{{ $isUmumTab ? 'Pasien Umum' : 'Data Santri' }}</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                {{ $isUmumTab ? 'Data Pasien Umum' : 'Data Santri Poskestren' }}
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                {{ $isUmumTab
                    ? 'Daftar pasien non-santri (Asatidz, tamu, dan masyarakat umum) yang mendaftar melalui Kiosk'
                    : 'Kelola data induk, riwayat rekam medis, status keaktifan, dan asrama seluruh santri' }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            @if(! $isUmumTab)
                <button type="button" onclick="document.getElementById('modalImportSantri').classList.remove('hidden')" class="min-h-[40px] bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-3.5 py-2 text-sm font-medium shadow-sm transition-all cursor-pointer">
                    Import Data <span class="sr-only">Import Excel / CSV</span>
                </button>

                <button type="button" onclick="bukaModalTambahSantri()" class="min-h-[40px] inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-sm shadow-blue-500/20 transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Santri Baru</span>
                </button>
            @else
                <span class="inline-flex items-center gap-2 bg-slate-100 text-slate-600 border border-slate-200 rounded-lg px-3 py-2 text-xs font-medium">
                    Data Pasien Umum dicatat otomatis dari Kiosk (tidak dapat ditambah/diubah di sini)
                </span>
            @endif
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Total Santri</p>
                <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($totalSantri) }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-emerald-600">Santri Aktif</p>
                <h3 class="text-2xl font-bold text-emerald-700 mt-1">{{ number_format($totalAktif) }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-amber-600">Alumni</p>
                <h3 class="text-2xl font-bold text-amber-700 mt-1">{{ number_format($totalAlumni) }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Keluar / Mutasi</p>
                <h3 class="text-2xl font-bold text-slate-700 mt-1">{{ number_format($totalKeluar) }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between col-span-2 md:col-span-1">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Pasien Umum</p>
                <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($totalUmum ?? 0) }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            </div>
        </div>
    </div>

    <x-import-summary-alert />

    <!-- Tab Navigasi: Data Santri vs Pasien Umum -->
    <div class="bg-white rounded-xl border border-slate-200 p-1.5 shadow-sm inline-flex flex-wrap items-center gap-1.5 w-full sm:w-auto">
        <a href="{{ route('santri.index', ['tipe' => 'SANTRI']) }}"
           class="min-h-[44px] flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition-all {{ ! $isUmumTab ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Data Santri</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ ! $isUmumTab ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                {{ number_format($totalSantri) }}
            </span>
        </a>
        <a href="{{ route('santri.index', ['tipe' => 'UMUM']) }}"
           class="min-h-[44px] flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition-all {{ $isUmumTab ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
            <span>Pasien Umum</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isUmumTab ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                {{ number_format($totalUmum ?? 0) }}
            </span>
        </a>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <form method="GET" action="{{ route('santri.index') }}" data-no-loading="true" id="form-filter-santri" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <input type="hidden" name="tipe" value="{{ $activeTab }}">
            <!-- Search Keyword -->
            <div class="{{ $isUmumTab ? 'md:col-span-8' : 'md:col-span-4' }}">
                <label for="keyword" class="block text-xs font-semibold text-slate-700 mb-1">
                    {{ $isUmumTab ? 'Cari Pasien Umum (Live)' : 'Cari Santri (Live)' }}
                </label>
                <div class="relative">
                    <input type="text" name="keyword" id="keyword" value="{{ request('keyword') }}" autocomplete="off"
                           placeholder="{{ $isUmumTab ? 'Ketik nama, No. RM, kategori, alamat...' : 'Ketik nama, NIS, No. RM, asrama...' }}"
                           class="w-full pl-9 pr-14 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <div class="absolute right-2.5 top-2 flex items-center gap-1.5">
                        <button type="button" id="btn-clear-keyword" class="{{ request('keyword') ? '' : 'hidden' }} p-0.5 text-slate-400 hover:text-slate-600 rounded-md transition-colors" title="Hapus pencarian">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                        <div id="santri-search-spinner" class="hidden">
                            <svg class="animate-spin h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            @if(! $isUmumTab)
            <!-- Asrama Filter -->
            <div class="md:col-span-2">
                <label for="asrama" class="block text-xs font-semibold text-slate-700 mb-1">Asrama</label>
                <select name="asrama" id="asrama" class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <option value="">Semua Asrama</option>
                    @foreach($listAsrama as $as)
                        @php
                            $asStr = is_scalar($as) ? (string) $as : '';
                        @endphp
                        @if($asStr !== '')
                            <option value="{{ $asStr }}" {{ request('asrama') === $asStr ? 'selected' : '' }}>{{ $asStr }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            @endif

            <!-- Jenis Kelamin Filter -->
            <div class="md:col-span-2">
                <label for="jk" class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kelamin</label>
                <select name="jk" id="jk" class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <option value="">Semua</option>
                    <option value="L" {{ request('jk') == 'L' ? 'selected' : '' }}>Laki-laki (Putra)</option>
                    <option value="P" {{ request('jk') == 'P' ? 'selected' : '' }}>Perempuan (Putri)</option>
                </select>
            </div>

            @if(! $isUmumTab)
            <!-- Status Filter -->
            <div class="md:col-span-2">
                <label for="status" class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                <select name="status" id="status" class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <option value="">Semua Status</option>
                    <option value="AKTIF" {{ request('status') == 'AKTIF' ? 'selected' : '' }}>Aktif</option>
                    <option value="ALUMNI" {{ request('status') == 'ALUMNI' ? 'selected' : '' }}>Alumni</option>
                    <option value="KELUAR" {{ request('status') == 'KELUAR' ? 'selected' : '' }}>Keluar</option>
                </select>
            </div>
            @endif

            <!-- Action Buttons -->
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" data-no-loading="true" id="btn-filter-submit" class="flex-1 py-2 px-3 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-all text-center flex items-center justify-center gap-1.5 active:scale-95" title="Terapkan Filter">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>Filter</span>
                </button>
                <button type="button" id="btn-reset-filters" class="p-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-medium rounded-lg transition-all" title="Reset Semua Filter">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                </button>
            </div>
        </form>
    </div>

    <!-- Data Table Container -->
    <div id="santri-table-container" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden relative transition-opacity duration-150">
        @include('santri.partials.table')
    </div>

</div>

@if(! $isUmumTab)
<!-- MODAL IMPORT SANTRI -->
<div id="modalImportSantri" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm hidden p-4">
    <div class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-md w-full p-6 animate-in fade-in zoom-in-95 duration-150">
        <!-- Header Modal Clean -->
        <div class="flex items-start justify-between mb-4">
            <div>
                <h3 class="text-lg font-bold text-slate-900">Import Data Santri</h3>
                <p class="text-xs text-slate-500 mt-1">Pembaruan otomatis jika No. RM atau Nama &amp; Tanggal Lahir cocok.</p>
            </div>
            <button type="button" onclick="document.getElementById('modalImportSantri').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form action="{{ route('santri.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4" onsubmit="handleImportSubmit(this)">
            @csrf
            <input type="hidden" name="update_existing" value="1">

            <!-- Body Form: File input sederhana -->
            <div>
                <label for="import_file" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Pilih File CSV / Spreadsheet
                </label>
                <input type="file" name="file" id="import_file" required accept=".csv,.xlsx,.xls,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" 
                       class="block w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-300 rounded-lg cursor-pointer bg-white focus:outline-none focus:ring-2 focus:ring-slate-400">
                <div class="mt-2 flex items-center justify-between">
                    <a href="{{ route('santri.template') }}" class="text-xs text-blue-600 hover:underline">
                        Unduh format CSV <span class="sr-only">Format Template</span>
                    </a>
                    <span class="text-[11px] text-slate-400">Maks. 5 MB</span>
                </div>
            </div>

            <!-- Footer Action -->
            <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalImportSantri').classList.add('hidden')" class="btn-cancel text-slate-600 hover:bg-slate-100 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                    Batal
                </button>
                <button type="submit" class="btn-submit bg-slate-900 hover:bg-slate-800 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors shadow-sm inline-flex items-center gap-2">
                    <span class="submit-spinner hidden">
                        <svg class="animate-spin h-4 w-4 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    </span>
                    <span class="submit-text">Mulai Unggah</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL TAMBAH SANTRI BARU (POP-UP) -->
<div id="modalTambahSantri" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto hidden">
    <div class="bg-white rounded-2xl max-w-3xl w-full shadow-2xl border border-slate-200 overflow-hidden my-8 transform transition-all animate-in fade-in zoom-in-95 duration-150">
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Registrasi Santri Baru</h3>
                    <p class="text-[11px] text-slate-500">Penerbitan rekam medis dan data induk santri poskestren</p>
                </div>
            </div>
            <button type="button" onclick="tutupModalTambahSantri()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Form Modal -->
        <form action="{{ route('santri.store') }}" method="POST" id="form-tambah-santri">
            @csrf
            <input type="hidden" name="_form_origin" value="santri_modal">
            <input type="hidden" name="id_santri" value="{{ old('id_santri', $previewId ?? '') }}">

            <div class="p-6 space-y-5 max-h-[72vh] overflow-y-auto">
                @if($errors->any())
                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs shadow-xs">
                    <p class="font-bold mb-1">Periksa kembali data yang dimasukkan:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <!-- Bagian 1: Identitas Pokok -->
                <div class="space-y-3">
                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                        <span>Identitas Utama</span>
                    </h4>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Nama Lengkap Santri <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="nama" id="modal_santri_nama" value="{{ old('nama') }}" required placeholder="Contoh: Muhammad Ilham Pratama" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                NIS <span class="text-slate-400 font-normal text-[10px]">(Opsional)</span>
                            </label>
                            <input type="text" name="no_induk" value="{{ old('no_induk') }}" placeholder="Contoh: 355627" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1 flex items-center justify-between">
                                <span>No. Rekam Medis (RM)</span>
                                <span class="text-[9px] text-emerald-600 font-bold bg-emerald-50 px-1 py-0.2 rounded border border-emerald-200">Auto</span>
                            </label>
                            <input type="text" name="no_rm" value="{{ old('no_rm', $previewNoRm ?? '') }}" readonly class="w-full px-3 py-2 text-xs bg-slate-100 text-slate-800 border border-slate-200 rounded-lg font-mono font-bold cursor-not-allowed">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Jenis Kelamin <span class="text-rose-500">*</span>
                            </label>
                            <select name="jenis_kelamin" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                                <option value="L" {{ old('jenis_kelamin') == 'L' ? 'selected' : '' }}>Laki-laki (Putra)</option>
                                <option value="P" {{ old('jenis_kelamin') == 'P' ? 'selected' : '' }}>Perempuan (Putri)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Golongan Darah</label>
                            <select name="golongan_darah" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                                <option value="">- Tidak Tahu -</option>
                                <option value="A" {{ old('golongan_darah') == 'A' ? 'selected' : '' }}>A</option>
                                <option value="B" {{ old('golongan_darah') == 'B' ? 'selected' : '' }}>B</option>
                                <option value="AB" {{ old('golongan_darah') == 'AB' ? 'selected' : '' }}>AB</option>
                                <option value="O" {{ old('golongan_darah') == 'O' ? 'selected' : '' }}>O</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tempat Lahir</label>
                            <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir') }}" placeholder="Kota / Kabupaten" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Status Keaktifan</label>
                            <select name="status" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                                <option value="AKTIF" {{ old('status', 'AKTIF') == 'AKTIF' ? 'selected' : '' }}>Aktif</option>
                                <option value="ALUMNI" {{ old('status') == 'ALUMNI' ? 'selected' : '' }}>Alumni</option>
                                <option value="KELUAR" {{ old('status') == 'KELUAR' ? 'selected' : '' }}>Keluar / Mutasi</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Bagian 2: Asrama & Pendidikan -->
                <div class="space-y-3 pt-3 border-t border-slate-100">
                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                        <span>Asrama &amp; Sekolah</span>
                    </h4>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <!-- Asrama -->
                        <div class="space-y-1">
                            <label for="select_modal_santri_asrama" class="block text-xs font-semibold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Asrama / Komplek</span>
                            </label>
                            @php
                                $valModalAsrama = old('asrama');
                                $isCustomModalAsrama = !empty($valModalAsrama) && !in_array($valModalAsrama, $asramaList ?? []);
                            @endphp
                            <select id="select_modal_santri_asrama" onchange="handleModalSelectPilihan(this, 'asrama')" 
                                    class="w-full px-3 py-2 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                                <option value="">-- Pilih Asrama / Komplek --</option>
                                @foreach($asramaList ?? [] as $asramaItem)
                                    <option value="{{ $asramaItem }}" {{ ($valModalAsrama === $asramaItem && !$isCustomModalAsrama) ? 'selected' : '' }}>
                                        {{ $asramaItem }}
                                    </option>
                                @endforeach
                                <option value="__LAINNYA__" {{ $isCustomModalAsrama ? 'selected' : '' }}>
                                    ➕ Opsi Lainnya (Ketik Baru)...
                                </option>
                            </select>
                            <div id="modal_santri_custom_box_asrama" class="{{ $isCustomModalAsrama ? '' : 'hidden' }} flex items-center gap-1 pt-1">
                                <input type="text" id="modal_santri_custom_input_asrama" value="{{ $isCustomModalAsrama ? $valModalAsrama : '' }}" 
                                       placeholder="Contoh: Asrama Al-Ghazali" 
                                       oninput="syncModalCustomValue('asrama')"
                                       class="flex-1 px-2.5 py-1.5 text-xs bg-white border border-blue-400 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                                <button type="button" onclick="batalModalCustomOpsi('asrama')" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-md transition" title="Batal & Pilih dari daftar">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            <input type="hidden" name="asrama" id="modal_santri_final_asrama" value="{{ $valModalAsrama }}">
                        </div>

                        <!-- Kamar -->
                        <div class="space-y-1">
                            <label for="select_modal_santri_kamar" class="block text-xs font-semibold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Kamar</span>
                            </label>
                            @php
                                $valModalKamar = old('kamar');
                                $isCustomModalKamar = !empty($valModalKamar) && !in_array($valModalKamar, $kamarList ?? []);
                            @endphp
                            <select id="select_modal_santri_kamar" onchange="handleModalSelectPilihan(this, 'kamar')" 
                                    class="w-full px-3 py-2 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                                <option value="">-- Pilih Kamar --</option>
                                @foreach($kamarList ?? [] as $kamarItem)
                                    <option value="{{ $kamarItem }}" {{ ($valModalKamar === $kamarItem && !$isCustomModalKamar) ? 'selected' : '' }}>
                                        {{ $kamarItem }}
                                    </option>
                                @endforeach
                                <option value="__LAINNYA__" {{ $isCustomModalKamar ? 'selected' : '' }}>
                                    ➕ Opsi Lainnya (Ketik Baru)...
                                </option>
                            </select>
                            <div id="modal_santri_custom_box_kamar" class="{{ $isCustomModalKamar ? '' : 'hidden' }} flex items-center gap-1 pt-1">
                                <input type="text" id="modal_santri_custom_input_kamar" value="{{ $isCustomModalKamar ? $valModalKamar : '' }}" 
                                       placeholder="Contoh: Kamar 04" 
                                       oninput="syncModalCustomValue('kamar')"
                                       class="flex-1 px-2.5 py-1.5 text-xs bg-white border border-blue-400 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                                <button type="button" onclick="batalModalCustomOpsi('kamar')" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-md transition" title="Batal & Pilih dari daftar">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            <input type="hidden" name="kamar" id="modal_santri_final_kamar" value="{{ $valModalKamar }}">
                        </div>

                        <!-- Sekolah / Unit -->
                        <div class="space-y-1">
                            <label for="select_modal_santri_sekolah" class="block text-xs font-semibold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Sekolah / Unit</span>
                            </label>
                            @php
                                $valModalSekolah = old('sekolah');
                                $isCustomModalSekolah = !empty($valModalSekolah) && !in_array($valModalSekolah, $sekolahList ?? []);
                            @endphp
                            <select id="select_modal_santri_sekolah" onchange="handleModalSelectPilihan(this, 'sekolah')" 
                                    class="w-full px-3 py-2 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                                <option value="">-- Pilih Sekolah / Unit --</option>
                                @foreach($sekolahList ?? [] as $sekolahItem)
                                    <option value="{{ $sekolahItem }}" {{ ($valModalSekolah === $sekolahItem && !$isCustomModalSekolah) ? 'selected' : '' }}>
                                        {{ $sekolahItem }}
                                    </option>
                                @endforeach
                                <option value="__LAINNYA__" {{ $isCustomModalSekolah ? 'selected' : '' }}>
                                    ➕ Opsi Lainnya (Ketik Baru)...
                                </option>
                            </select>
                            <div id="modal_santri_custom_box_sekolah" class="{{ $isCustomModalSekolah ? '' : 'hidden' }} flex items-center gap-1 pt-1">
                                <input type="text" id="modal_santri_custom_input_sekolah" value="{{ $isCustomModalSekolah ? $valModalSekolah : '' }}" 
                                       placeholder="Contoh: SMA Tahfidz" 
                                       oninput="syncModalCustomValue('sekolah')"
                                       class="flex-1 px-2.5 py-1.5 text-xs bg-white border border-blue-400 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                                <button type="button" onclick="batalModalCustomOpsi('sekolah')" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-md transition" title="Batal & Pilih dari daftar">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            <input type="hidden" name="sekolah" id="modal_santri_final_sekolah" value="{{ $valModalSekolah }}">
                        </div>

                        <!-- Kelas -->
                        <div class="space-y-1">
                            <label for="select_modal_santri_kelas" class="block text-xs font-semibold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Kelas</span>
                            </label>
                            @php
                                $valModalKelas = old('kelas');
                                $isCustomModalKelas = !empty($valModalKelas) && !in_array($valModalKelas, $kelasList ?? []);
                            @endphp
                            <select id="select_modal_santri_kelas" onchange="handleModalSelectPilihan(this, 'kelas')" 
                                    class="w-full px-3 py-2 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                                <option value="">-- Pilih Kelas --</option>
                                @foreach($kelasList ?? [] as $kelasItem)
                                    <option value="{{ $kelasItem }}" {{ ($valModalKelas === $kelasItem && !$isCustomModalKelas) ? 'selected' : '' }}>
                                        {{ $kelasItem }}
                                    </option>
                                @endforeach
                                <option value="__LAINNYA__" {{ $isCustomModalKelas ? 'selected' : '' }}>
                                    ➕ Opsi Lainnya (Ketik Baru)...
                                </option>
                            </select>
                            <div id="modal_santri_custom_box_kelas" class="{{ $isCustomModalKelas ? '' : 'hidden' }} flex items-center gap-1 pt-1">
                                <input type="text" id="modal_santri_custom_input_kelas" value="{{ $isCustomModalKelas ? $valModalKelas : '' }}" 
                                       placeholder="Contoh: XI IPS1" 
                                       oninput="syncModalCustomValue('kelas')"
                                       class="flex-1 px-2.5 py-1.5 text-xs bg-white border border-blue-400 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                                <button type="button" onclick="batalModalCustomOpsi('kelas')" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-md transition" title="Batal & Pilih dari daftar">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            <input type="hidden" name="kelas" id="modal_santri_final_kelas" value="{{ $valModalKelas }}">
                        </div>
                    </div>
                </div>

                <!-- Bagian 3: Riwayat Medis -->
                <div class="space-y-3 pt-3 border-t border-slate-100">
                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                        <span>Riwayat Medis &amp; Alergi</span>
                    </h4>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Alergi Obat / Makanan</label>
                            <textarea name="alergi" rows="2" placeholder="Sebutkan jenis obat atau makanan alergi jika ada..." class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">{{ old('alergi') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Riwayat Penyakit Terdahulu</label>
                            <textarea name="riwayat_penyakit" rows="2" placeholder="Contoh: Asma, Riwayat Tipes, Maag Akut..." class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">{{ old('riwayat_penyakit') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Bagian 4: Kontak Wali & Alamat -->
                <div class="space-y-3 pt-3 border-t border-slate-100">
                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-purple-600"></span>
                        <span>Kontak Wali &amp; Alamat</span>
                    </h4>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Orang Tua / Wali</label>
                            <input type="text" name="nama_wali" value="{{ old('nama_wali') }}" placeholder="Contoh: H. Ahmad Subarjo" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">No. HP / WhatsApp Wali</label>
                            <input type="text" name="no_hp_wali" value="{{ old('no_hp_wali') }}" placeholder="Contoh: 081234567890" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        </div>

                        <!-- 5. Alamat Lengkap (Kumpulan Jalan/Dusun s.d. Kab/Kota) -->
                        <div class="sm:col-span-2 space-y-2.5 bg-slate-50/80 p-3.5 rounded-xl border border-slate-200/80">
                            <div class="flex items-center justify-between pb-1 border-b border-slate-200/60">
                                <label class="block text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span>Alamat Lengkap Asal Santri</span>
                                </label>
                                <span class="text-[10px] text-slate-400 font-normal">Diisi per komponen wilayah &bull; Terkonversi otomatis</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-2.5 pt-1">
                                <!-- Jalan / Dusun / RT-RW -->
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                        Jalan / Dusun / RT-RW
                                    </label>
                                    <input type="text" name="alamat" id="modal_santri_alamat" value="{{ old('alamat') }}" 
                                           placeholder="Contoh: Jl. Pesantren No. 12 / Dusun Krajan RT 01 RW 02" 
                                           class="w-full px-3 py-2 text-xs bg-white hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all"
                                           oninput="updateModalSantriAlamatLengkap()">
                                </div>

                                <!-- Desa / Kelurahan -->
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                        Desa / Kelurahan
                                    </label>
                                    <input type="text" name="kelurahan" id="modal_santri_kelurahan" value="{{ old('kelurahan') }}" 
                                           placeholder="Contoh: Karanganyar" 
                                           class="w-full px-3 py-2 text-xs bg-white hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all"
                                           oninput="updateModalSantriAlamatLengkap()">
                                </div>

                                <!-- Kecamatan -->
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                        Kecamatan
                                    </label>
                                    <input type="text" name="kecamatan" id="modal_santri_kecamatan" value="{{ old('kecamatan') }}" 
                                           placeholder="Contoh: Palengaan" 
                                           class="w-full px-3 py-2 text-xs bg-white hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all"
                                           oninput="updateModalSantriAlamatLengkap()">
                                </div>

                                <!-- Kabupaten / Kota -->
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                        Kabupaten / Kota
                                    </label>
                                    <input type="text" name="kabupaten" id="modal_santri_kabupaten" value="{{ old('kabupaten') }}" 
                                           placeholder="Contoh: Kab. Pamekasan / Kota Surabaya" 
                                           class="w-full px-3 py-2 text-xs bg-white hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all"
                                           oninput="updateModalSantriAlamatLengkap()">
                                </div>

                                <!-- Provinsi -->
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                        Provinsi
                                    </label>
                                    <input type="text" name="provinsi" id="modal_santri_provinsi" value="{{ old('provinsi', 'Jawa Timur') }}" 
                                           placeholder="Contoh: Jawa Timur" 
                                           class="w-full px-3 py-2 text-xs bg-white hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all"
                                           oninput="updateModalSantriAlamatLengkap()">
                                </div>
                            </div>

                            <!-- Live Preview Konversi Alamat Lengkap -->
                            <div class="mt-2 p-2.5 rounded-lg bg-blue-50/70 border border-blue-200/80 flex items-start gap-2 text-xs">
                                <div class="mt-0.5 text-blue-600 flex-shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700">Terkonversi Jadi Alamat Lengkap:</span>
                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-black bg-blue-100 text-blue-800">Otomatis</span>
                                    </div>
                                    <p id="modal_preview_alamat_lengkap" class="text-xs text-slate-700 font-medium mt-0.5 italic">
                                        Alamat lengkap akan terkonversi otomatis dari gabungan jalan/dusun s.d. kab/kota di atas...
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                <button type="button" onclick="tutupModalTambahSantri()" class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-xs transition-all cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm shadow-blue-500/20 transition-all cursor-pointer">
                    <span>Simpan Data Santri</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
window.updateModalSantriAlamatLengkap = function() {
    const jalan = document.getElementById('modal_santri_alamat')?.value.trim() || '';
    const desa = document.getElementById('modal_santri_kelurahan')?.value.trim() || '';
    const kec = document.getElementById('modal_santri_kecamatan')?.value.trim() || '';
    const kab = document.getElementById('modal_santri_kabupaten')?.value.trim() || '';
    const prov = document.getElementById('modal_santri_provinsi')?.value.trim() || '';

    const parts = [jalan, desa, kec, kab, prov].filter(p => p && p.length > 0);
    const fullText = parts.join(', ');
    const previewEl = document.getElementById('modal_preview_alamat_lengkap');

    if (previewEl) {
        if (fullText) {
            previewEl.textContent = fullText;
            previewEl.classList.remove('italic', 'text-slate-400');
            previewEl.classList.add('text-blue-900', 'font-semibold');
        } else {
            previewEl.textContent = 'Alamat lengkap akan terkonversi otomatis dari gabungan jalan/dusun s.d. kab/kota di atas...';
            previewEl.classList.add('italic', 'text-slate-400');
            previewEl.classList.remove('text-blue-900', 'font-semibold');
        }
    }
};

window.handleModalSelectPilihan = function(selectEl, fieldName) {
    const val = selectEl.value;
    const customBox = document.getElementById('modal_santri_custom_box_' + fieldName);
    const customInput = document.getElementById('modal_santri_custom_input_' + fieldName);
    const finalInput = document.getElementById('modal_santri_final_' + fieldName);

    if (val === '__LAINNYA__') {
        if (customBox) customBox.classList.remove('hidden');
        if (customInput) {
            customInput.focus();
            if (finalInput) finalInput.value = customInput.value.trim();
        }
    } else {
        if (customBox) customBox.classList.add('hidden');
        if (customInput) customInput.value = '';
        if (finalInput) finalInput.value = val;
    }
};

window.syncModalCustomValue = function(fieldName) {
    const customInput = document.getElementById('modal_santri_custom_input_' + fieldName);
    const finalInput = document.getElementById('modal_santri_final_' + fieldName);
    if (customInput && finalInput) {
        finalInput.value = customInput.value.trim();
    }
};

window.batalModalCustomOpsi = function(fieldName) {
    const selectEl = document.getElementById('select_modal_santri_' + fieldName);
    const customBox = document.getElementById('modal_santri_custom_box_' + fieldName);
    const customInput = document.getElementById('modal_santri_custom_input_' + fieldName);
    const finalInput = document.getElementById('modal_santri_final_' + fieldName);

    if (selectEl) selectEl.value = '';
    if (customBox) customBox.classList.add('hidden');
    if (customInput) customInput.value = '';
    if (finalInput) finalInput.value = '';
};

document.addEventListener('DOMContentLoaded', function() {
    const formTambahSantri = document.getElementById('form-tambah-santri');
    if (formTambahSantri) {
        formTambahSantri.addEventListener('submit', function() {
            ['asrama', 'kamar', 'sekolah', 'kelas'].forEach(field => {
                const selectEl = document.getElementById('select_modal_santri_' + field);
                const customInput = document.getElementById('modal_santri_custom_input_' + field);
                const finalInput = document.getElementById('modal_santri_final_' + field);
                if (selectEl && finalInput) {
                    if (selectEl.value === '__LAINNYA__' && customInput) {
                        finalInput.value = customInput.value.trim();
                    } else {
                        finalInput.value = selectEl.value;
                    }
                }
            });
            window.updateModalSantriAlamatLengkap();
        });
    }
});

window.bukaModalTambahSantri = function() {
    const m = document.getElementById('modalTambahSantri');
    if (m) {
        m.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        window.updateModalSantriAlamatLengkap();
        setTimeout(() => {
            const inputNama = document.getElementById('modal_santri_nama');
            if (inputNama) inputNama.focus();
        }, 100);
    }
};

window.tutupModalTambahSantri = function() {
    const m = document.getElementById('modalTambahSantri');
    if (m) {
        m.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }
};

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        window.tutupModalTambahSantri();
    }
});

@if($errors->any() && old('_form_origin') === 'santri_modal')
document.addEventListener('DOMContentLoaded', function() {
    window.bukaModalTambahSantri();
});
@endif

document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('form-filter-santri') || document.querySelector('form[action="{{ route('santri.index') }}"]');
    const keywordInput = document.getElementById('keyword');
    const asramaSelect = document.getElementById('asrama');
    const jkSelect = document.getElementById('jk');
    const statusSelect = document.getElementById('status');
    const spinner = document.getElementById('santri-search-spinner');
    const clearBtn = document.getElementById('btn-clear-keyword');
    const resetBtn = document.getElementById('btn-reset-filters');
    const tableContainer = document.getElementById('santri-table-container');
    const submitBtn = document.getElementById('btn-filter-submit');

    if (!filterForm || !tableContainer) return;

    let debounceTimer = null;
    let abortController = null;

    function toggleClearBtn() {
        if (!clearBtn || !keywordInput) return;
        if (keywordInput.value.trim().length > 0) {
            clearBtn.classList.remove('hidden');
        } else {
            clearBtn.classList.add('hidden');
        }
    }

    function doSearch(customUrl = null) {
        if (abortController) {
            abortController.abort();
        }
        abortController = new AbortController();

        if (spinner) spinner.classList.remove('hidden');
        tableContainer.classList.add('opacity-60', 'pointer-events-none');

        let url = customUrl;
        if (!url) {
            const formData = new FormData(filterForm);
            const params = new URLSearchParams(formData);
            url = `${filterForm.action}?${params.toString()}`;
        }

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: abortController.signal
        })
        .then(res => {
            if (!res.ok) throw new Error('Network error ' + res.status);
            return res.text();
        })
        .then(html => {
            if (html.includes('<html') || html.includes('<!DOCTYPE')) {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newTable = doc.getElementById('santri-table-container');
                if (newTable) {
                    tableContainer.innerHTML = newTable.innerHTML;
                }
            } else {
                tableContainer.innerHTML = html;
            }
            window.history.replaceState({}, '', url);
        })
        .catch(err => {
            if (err.name !== 'AbortError') {
                console.error('Santri search error:', err);
            }
        })
        .finally(() => {
            if (spinner) spinner.classList.add('hidden');
            tableContainer.classList.remove('opacity-60', 'pointer-events-none');
            if (submitBtn && typeof window.resetButtonLoading === 'function') {
                window.resetButtonLoading(submitBtn);
            }
        });
    }

    keywordInput?.addEventListener('input', function() {
        toggleClearBtn();
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => doSearch(), 320);
    });

    clearBtn?.addEventListener('click', function() {
        if (keywordInput) {
            keywordInput.value = '';
            toggleClearBtn();
            keywordInput.focus();
            clearTimeout(debounceTimer);
            doSearch();
        }
    });

    [asramaSelect, jkSelect, statusSelect].forEach(el => {
        el?.addEventListener('change', function() {
            clearTimeout(debounceTimer);
            doSearch();
        });
    });

    resetBtn?.addEventListener('click', function() {
        if (keywordInput) keywordInput.value = '';
        if (asramaSelect) asramaSelect.value = '';
        if (jkSelect) jkSelect.value = '';
        if (statusSelect) statusSelect.value = '';
        toggleClearBtn();
        clearTimeout(debounceTimer);
        doSearch();
    });

    filterForm.addEventListener('submit', function(e) {
        e.preventDefault();
        clearTimeout(debounceTimer);
        doSearch();
        if (submitBtn && typeof window.resetButtonLoading === 'function') {
            setTimeout(() => window.resetButtonLoading(submitBtn), 10);
        }
    });

    tableContainer.addEventListener('click', function(e) {
        const link = e.target.closest('a');
        if (link && link.href && (link.closest('nav') || link.closest('.pagination') || link.classList.contains('page-link'))) {
            e.preventDefault();
            clearTimeout(debounceTimer);
            doSearch(link.href);
            tableContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });

    toggleClearBtn();
});

function handleImportSubmit(form) {
    const btnSubmit = form.querySelector('.btn-submit');
    const btnCancel = form.querySelector('.btn-cancel');
    const spinner = form.querySelector('.submit-spinner');
    const text = form.querySelector('.submit-text');

    if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.classList.add('opacity-75', 'cursor-not-allowed');
    }
    if (btnCancel) {
        btnCancel.disabled = true;
        btnCancel.classList.add('opacity-50', 'pointer-events-none');
    }
    if (spinner) spinner.classList.remove('hidden');
    if (text) text.textContent = 'Memproses berkas...';
}
</script>
@endpush
@endsection
