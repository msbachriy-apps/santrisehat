@extends('layouts.app')

@section('title', 'Pendaftaran Antrean Pasien Baru')

@section('content')
<div class="w-full space-y-6">

    <!-- Header Breadcrumb & Title -->
    <div class="flex items-center justify-between">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Pelayanan Klinis</span>
                <span>/</span>
                <a href="{{ route('pendaftaran.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Pendaftaran Pasien</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Registrasi Antrean</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Registrasi Antrean Pasien</h1>
            <p class="text-xs text-slate-500 mt-0.5">Pilih data santri, tentukan jenis pelayanan klinis, dan terbitkan nomor antrean.</p>
        </div>
    </div>

    @php
        $isSantriBaru = old('is_santri_baru') === '1' 
            || request('tipe') === 'baru' 
            || $errors->has('nama_lengkap') 
            || $errors->has('nis') 
            || $errors->has('jenis_kelamin') 
            || $errors->has('keluhan')
            || old('nama_lengkap');
    @endphp

    <!-- Mode Selector Tabs: Pasien Terdaftar vs Pasien Baru -->
    <div class="bg-slate-100 p-1.5 rounded-2xl flex items-center gap-1.5 border border-slate-200/80 shadow-xs">
        <button type="button" id="tab-btn-terdaftar" onclick="switchRegistrationMode('terdaftar')" 
                class="flex-1 py-2.5 px-4 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-2 {{ !$isSantriBaru ? 'bg-white text-blue-600 shadow-sm border border-slate-200/60' : 'text-slate-600 hover:text-slate-900 cursor-pointer' }}">
            <svg class="w-4 h-4 {{ !$isSantriBaru ? 'text-blue-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            <span>Pasien Terdaftar (Cari Data)</span>
        </button>

        <button type="button" id="tab-btn-baru" onclick="switchRegistrationMode('baru')" 
                class="flex-1 py-2.5 px-4 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-2 {{ $isSantriBaru ? 'bg-white text-blue-600 shadow-sm border border-slate-200/60' : 'text-slate-600 hover:text-slate-900 cursor-pointer' }}">
            <svg class="w-4 h-4 {{ $isSantriBaru ? 'text-blue-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
            </svg>
            <span>Pasien Baru (Registrasi Santri Baru)</span>
            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-black bg-blue-100 text-blue-800">BARU</span>
        </button>
    </div>

    <!-- ======================================================== -->
    <!-- CONTAINER 1: PASIEN TERDAFTAR (CARI SANTRI & SCAN QR)    -->
    <!-- ======================================================== -->
    <div id="container-pasien-terdaftar" class="{{ $isSantriBaru ? 'hidden' : '' }} space-y-6">
        <!-- Main Registration Form -->
        <form action="{{ route('pendaftaran.store') }}" method="POST" id="form-pendaftaran" class="space-y-6">
            @csrf

            <!-- 1. Pencarian & Pemilihan Santri -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 border-b border-slate-100 pb-3">
                    Cari &amp; Pilih Pasien Santri
                </h3>

                <!-- Search Input with Live Dropdown & QR Scanner -->
                <div>
                    <label for="search-santri-input" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Cari Santri (Ketik Nama, No. RM, atau NIS) <span class="text-rose-500">*</span>
                    </label>

                    <div class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <div class="relative flex items-center">
                                <!-- Icon Kaca Pembesar (Kiri) -->
                                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>

                                <!-- Input Search Santri -->
                                <input type="text" id="search-santri-input" autocomplete="off" 
                                       placeholder="Ketik minimal 2 karakter (nama, No. RM, atau NIS)..." 
                                       class="w-full pl-10 pr-9 py-2.5 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-xs">

                                <!-- Loading Spinner -->
                                <div id="search-spinner" class="hidden absolute right-3">
                                    <svg class="animate-spin h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                </div>
                            </div>

                            <!-- Autocomplete Dropdown List -->
                            <div id="santri-dropdown" class="hidden absolute left-0 right-0 top-full mt-1.5 max-h-64 overflow-y-auto bg-white rounded-xl border border-slate-200 shadow-2xl z-50 divide-y divide-slate-100">
                            </div>
                        </div>

                        <!-- Tombol Scan QR Berada di Sebelah Kanan Input -->
                        <button type="button" onclick="openQrScannerModal()" 
                                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl transition-all shadow-xs shrink-0 cursor-pointer" 
                                title="Scan QR Code Santri">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                            </svg>
                            <span>Scan QR</span>
                        </button>
                    </div>
                </div>

                <!-- Hidden Selected Santri ID & Konfirmasi Alih Layanan -->
                <input type="hidden" name="id_santri" id="selected_id_santri" value="{{ old('id_santri', request('id_santri')) }}" required>
                <input type="hidden" name="konfirmasi_alih_layanan" id="konfirmasi_alih_layanan" value="{{ old('konfirmasi_alih_layanan', '0') }}">

                <!-- Selected Santri Card Preview -->
                <div id="selected-santri-card" class="{{ old('id_santri') || request('id_santri') ? '' : 'hidden' }} p-4 rounded-xl bg-blue-50/70 border border-blue-200 space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center shadow-sm">
                                <span id="preview-avatar">S</span>
                            </div>
                            <div>
                                <h4 id="preview-nama" class="font-bold text-slate-900 text-sm">-</h4>
                                <p class="text-[11px] text-slate-500">
                                    <span id="preview-id" class="hidden">-</span>
                                    NIS: <span id="preview-nis" class="font-mono font-bold text-slate-800">-</span> &bull; 
                                    No. RM: <span id="preview-no-rm" class="font-semibold text-blue-700">-</span>
                                </p>
                            </div>
                        </div>
                        <button type="button" id="btn-ganti-santri" class="text-xs font-semibold text-blue-700 hover:text-blue-900 bg-white px-2.5 py-1 rounded-lg border border-blue-200 shadow-sm transition-all cursor-pointer">
                            Ganti Pasien
                        </button>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 pt-2 border-t border-blue-100 text-[11px]">
                        <div>
                            <span class="text-slate-400">Asrama &amp; Kamar:</span>
                            <p id="preview-asrama" class="font-medium text-slate-800">-</p>
                        </div>
                        <div>
                            <span class="text-slate-400">Kelas / Sekolah:</span>
                            <p id="preview-kelas" class="font-medium text-slate-800">-</p>
                        </div>
                        <div>
                            <span class="text-slate-400">Status Santri:</span>
                            <p id="preview-status" class="font-medium text-slate-800">-</p>
                        </div>
                    </div>

                    <!-- Warning Banner for Alumni / Nonaktif Santri -->
                    <div id="preview-status-warning" class="hidden p-3 bg-amber-50 border border-amber-300 rounded-xl text-amber-900 text-xs font-semibold flex items-center gap-2.5">
                        <span class="text-lg flex-shrink-0">⚠️</span>
                        <div class="flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span id="preview-warning-badge" class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-amber-200 text-amber-900 border border-amber-400">Status Pasien: ALUMNI</span>
                                <span class="text-[11px] font-semibold text-amber-800">(Petugas Loket Diizinkan Melanjutkan Pendaftaran)</span>
                            </div>
                            <p class="text-[11px] font-normal text-amber-700 mt-1">
                                Santri berstatus nonaktif/alumni tetap dapat didaftarkan berobat di loket manual tanpa mengubah status master santri.
                            </p>
                        </div>
                    </div>

                    <!-- Alert Skenario B: Rawat Inap Aktif Lock -->
                    <div id="alert-rawat-inap-aktif" class="hidden p-3.5 bg-rose-50 border border-rose-300 rounded-xl text-rose-900 text-xs font-semibold flex items-start gap-2.5 shadow-sm">
                        <div class="p-1 bg-rose-200 rounded text-rose-700 flex-shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h5 class="text-[11px] font-bold uppercase tracking-wider text-rose-900">Pendaftaran Poliklinik Terkunci</h5>
                            <p id="pesan-rawat-inap-aktif" class="text-xs text-rose-800 mt-0.5 font-normal">
                                Santri masih berstatus pasien aktif di Rawat Inap. Selesaikan proses rawat inap terlebih dahulu.
                            </p>
                        </div>
                    </div>

                    <!-- Banner Informasi Alih Layanan (Skenario A) jika sudah dikonfirmasi -->
                    <div id="banner-alih-layanan-terkonfirmasi" class="hidden p-3 bg-blue-50 border border-blue-300 rounded-xl text-blue-900 text-xs font-semibold flex items-center gap-2.5">
                        <span class="text-base flex-shrink-0">🔄</span>
                        <div class="flex-1">
                            <span class="font-bold">Pengalihan Layanan Dikonfirmasi:</span>
                            <span class="font-normal text-blue-800">Antrean Rawat Jalan santri akan dialihkan menjadi <strong>DIRUJUK_INAP</strong> saat admisi rawat inap diproses.</span>
                        </div>
                    </div>

                    <div id="preview-alergi-container" class="hidden text-xs pt-2 border-t border-rose-200 text-rose-700 font-medium">
                        ⚠️ <strong>Perhatian Alergi:</strong> <span id="preview-alergi">-</span>
                    </div>
                </div>
            </div>

            <!-- 2. Jenis Pelayanan & Antrean -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 border-b border-slate-100 pb-3">
                    Pilih Pelayanan &amp; Antrean
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Option 1: Rawat Jalan -->
                    <label class="relative flex flex-col p-4 rounded-xl border-2 cursor-pointer transition-all border-blue-600 bg-blue-50/40" id="card-service-rj">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <input type="radio" name="jenis_pelayanan" value="RAWAT_JALAN" checked class="text-blue-600 focus:ring-blue-500" onchange="updateServiceSelection('RAWAT_JALAN')">
                                <span class="font-bold text-slate-900 text-sm">Rawat Jalan (Poli)</span>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-black bg-blue-100 text-blue-800">
                                {{ $previewAntreanRJ }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-2">Pemeriksaan umum dokter/perawat, konsultasi keluhan, dan resep obat.</p>
                    </label>

                    <!-- Option 2: Rawat Inap -->
                    <label class="relative flex flex-col p-4 rounded-xl border-2 cursor-pointer transition-all border-slate-200 hover:border-slate-300 bg-white" id="card-service-ri">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <input type="radio" name="jenis_pelayanan" value="RAWAT_INAP" class="text-rose-600 focus:ring-rose-500" onchange="updateServiceSelection('RAWAT_INAP')">
                                <span class="font-bold text-slate-900 text-sm">Rawat Inap (Bangsal)</span>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-black bg-rose-100 text-rose-800">
                                {{ $previewAntreanRI }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-2">Perawatan intensif poskestren dan observasi kamar rawat inap santri.</p>
                    </label>
                </div>

                <div>
                    <label for="keluhan_awal" class="block text-xs font-semibold text-slate-700 mb-1">
                        Keluhan Awal Pasien
                    </label>
                    <textarea name="keluhan_awal" id="keluhan_awal" rows="3" placeholder="Tuliskan keluhan atau gejala yang dirasakan santri saat mendaftar (contoh: Pusing, demam sejak kemarin, batuk berdahak)..." class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">{{ old('keluhan_awal') }}</textarea>
                </div>
            </div>

            <!-- Submit & Print Button Area -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('pendaftaran.index') }}" class="px-5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-sm transition-all">
                    Batal Daftar
                </a>
                <button type="submit" id="btn-submit-pendaftaran" class="inline-flex items-center gap-2 px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-md shadow-blue-500/20 transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Daftarkan &amp; Cetak Karcis</span>
                </button>
            </div>
        </form>
    </div>

    <!-- ======================================================== -->
    <!-- CONTAINER 2: PASIEN BARU (REGISTRASI SANTRI BARU)         -->
    <!-- ======================================================== -->
    <div id="container-pasien-baru" class="{{ !$isSantriBaru ? 'hidden' : '' }} space-y-6">
        <form action="{{ route('pendaftaran.store-baru') }}" method="POST" id="form-pendaftaran-baru" class="space-y-6">
            @csrf
            <input type="hidden" name="is_santri_baru" value="1">

            <!-- A. Seksi I: Identitas Santri -->
            <div class="bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-7 shadow-xs space-y-5">
                <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 font-black text-xs flex items-center justify-center border border-blue-200/60">
                        A
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Seksi I: Identitas Santri</h3>
                        <p class="text-xs text-slate-500">Lengkapi data pokok santri baru untuk penerbitan Nomor Rekam Medis (No. RM).</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4.5">
                    <!-- 1. Nama Lengkap -->
                    <div class="md:col-span-2">
                        <label for="baru_nama_lengkap" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Nama Lengkap Santri <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="nama_lengkap" id="baru_nama_lengkap" value="{{ old('nama_lengkap') }}" required 
                               placeholder="Contoh: Muhammad Faiz Al-Farizi" 
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50/70 hover:bg-white focus:bg-white border @error('nama_lengkap') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                        @error('nama_lengkap')
                            <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- 2. NIS -->
                    <div>
                        <label for="baru_nis" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                            <span>NIS (Nomor Induk Santri)</span>
                            <span class="text-[10px] text-slate-400 font-normal">Opsional</span>
                        </label>
                        <input type="text" name="nis" id="baru_nis" value="{{ old('nis') }}" 
                               placeholder="Contoh: 355627 (Kosongkan jika belum ada)" 
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50/70 hover:bg-white focus:bg-white border @error('nis') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror rounded-xl font-mono focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                        <p class="text-[10px] text-slate-400 mt-1">Kosongkan jika santri baru belum memiliki NIS resmi.</p>
                        @error('nis')
                            <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- 3. Jenis Kelamin -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            Jenis Kelamin <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center justify-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white has-[:checked]:bg-blue-50/80 has-[:checked]:border-blue-500 has-[:checked]:text-blue-700 cursor-pointer transition-all text-xs font-bold shadow-2xs">
                                <input type="radio" name="jenis_kelamin" value="L" {{ old('jenis_kelamin', 'L') === 'L' ? 'checked' : '' }} required class="text-blue-600 focus:ring-blue-500">
                                <span>Laki-laki</span>
                            </label>
                            <label class="flex items-center justify-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white has-[:checked]:bg-rose-50/80 has-[:checked]:border-rose-500 has-[:checked]:text-rose-700 cursor-pointer transition-all text-xs font-bold shadow-2xs">
                                <input type="radio" name="jenis_kelamin" value="P" {{ old('jenis_kelamin') === 'P' ? 'checked' : '' }} required class="text-rose-600 focus:ring-rose-500">
                                <span>Perempuan</span>
                            </label>
                        </div>
                        @error('jenis_kelamin')
                            <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- 4. Tempat Lahir -->
                    <div>
                        <label for="baru_tempat_lahir" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                            <span>Tempat Lahir</span>
                            <span class="text-[10px] text-slate-400 font-normal">Opsional</span>
                        </label>
                        <input type="text" name="tempat_lahir" id="baru_tempat_lahir" value="{{ old('tempat_lahir') }}" 
                               placeholder="Contoh: Pamekasan, Sumenep, Surabaya" 
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50/70 hover:bg-white focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                        @error('tempat_lahir')
                            <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- 4. Tanggal Lahir -->
                    <div>
                        <label for="baru_tanggal_lahir" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                            <span>Tanggal Lahir</span>
                            <span class="text-[10px] text-slate-400 font-normal">Opsional</span>
                        </label>
                        <input type="date" name="tanggal_lahir" id="baru_tanggal_lahir" value="{{ old('tanggal_lahir') }}" 
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50/70 hover:bg-white focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                        @error('tanggal_lahir')
                            <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- 5. Alamat Lengkap (Kumpulan Jalan/Dusun s.d. Kab/Kota) -->
                    <div class="md:col-span-3 space-y-2.5 bg-slate-50/80 p-4 rounded-xl border border-slate-200/80">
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

                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 pt-1">
                            <!-- Jalan / Dusun / RT-RW -->
                            <div class="sm:col-span-2">
                                <label for="baru_alamat" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                    Jalan / Dusun / RT-RW
                                </label>
                                <input type="text" name="alamat" id="baru_alamat" value="{{ old('alamat') }}" 
                                       placeholder="Contoh: Jl. Pesantren No. 12 / Dusun Krajan RT 01 RW 02" 
                                       class="w-full px-3 py-2 text-xs bg-white hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs"
                                       oninput="updateAlamatLengkapAuto()">
                                @error('alamat')
                                    <p class="text-[11px] text-rose-500 mt-0.5 font-semibold">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Desa / Kelurahan -->
                            <div>
                                <label for="baru_kelurahan" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                    Desa / Kelurahan
                                </label>
                                <input type="text" name="kelurahan" id="baru_kelurahan" value="{{ old('kelurahan') }}" 
                                       placeholder="Contoh: Karanganyar" 
                                       class="w-full px-3 py-2 text-xs bg-white hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs"
                                       oninput="updateAlamatLengkapAuto()">
                                @error('kelurahan')
                                    <p class="text-[11px] text-rose-500 mt-0.5 font-semibold">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Kecamatan -->
                            <div>
                                <label for="baru_kecamatan" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                    Kecamatan
                                </label>
                                <input type="text" name="kecamatan" id="baru_kecamatan" value="{{ old('kecamatan') }}" 
                                       placeholder="Contoh: Palengaan" 
                                       class="w-full px-3 py-2 text-xs bg-white hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs"
                                       oninput="updateAlamatLengkapAuto()">
                                @error('kecamatan')
                                    <p class="text-[11px] text-rose-500 mt-0.5 font-semibold">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Kabupaten / Kota -->
                            <div class="sm:col-span-2">
                                <label for="baru_kabupaten" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                    Kabupaten / Kota
                                </label>
                                <input type="text" name="kabupaten" id="baru_kabupaten" value="{{ old('kabupaten') }}" 
                                       placeholder="Contoh: Kab. Pamekasan / Kota Surabaya" 
                                       class="w-full px-3 py-2 text-xs bg-white hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs"
                                       oninput="updateAlamatLengkapAuto()">
                                @error('kabupaten')
                                    <p class="text-[11px] text-rose-500 mt-0.5 font-semibold">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Provinsi -->
                            <div class="sm:col-span-2">
                                <label for="baru_provinsi" class="block text-[11px] font-semibold text-slate-700 mb-1">
                                    Provinsi
                                </label>
                                <input type="text" name="provinsi" id="baru_provinsi" value="{{ old('provinsi', 'Jawa Timur') }}" 
                                       placeholder="Contoh: Jawa Timur" 
                                       class="w-full px-3 py-2 text-xs bg-white hover:bg-slate-50 focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs"
                                       oninput="updateAlamatLengkapAuto()">
                                @error('provinsi')
                                    <p class="text-[11px] text-rose-500 mt-0.5 font-semibold">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Live Preview Konversi Alamat Lengkap -->
                        <div class="mt-2.5 p-2.5 rounded-lg bg-blue-50/60 border border-blue-200/70 flex items-start gap-2.5 text-xs">
                            <div class="mt-0.5 flex-shrink-0 text-blue-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700">Terkonversi Jadi Alamat Lengkap:</span>
                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-black bg-blue-100 text-blue-800">Otomatis</span>
                                </div>
                                <p id="preview-alamat-lengkap" class="text-xs text-slate-700 font-medium mt-0.5 italic">
                                    {{ old('alamat_lengkap') ?: 'Alamat lengkap akan terkonversi otomatis dari gabungan jalan/dusun s.d. kab/kota di atas...' }}
                                </p>
                                <input type="hidden" name="alamat_lengkap" id="baru_alamat_lengkap" value="{{ old('alamat_lengkap') }}">
                            </div>
                        </div>
                    </div>

                    <!-- 6. Asrama / Komplek -->
                    <div class="md:col-span-2 space-y-1">
                        <label for="select_baru_asrama" class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Asrama / Komplek</span>
                            <span class="text-[10px] text-slate-400 font-normal">Pilih / Opsi Lain</span>
                        </label>
                        @php
                            $valAsrama = old('asrama');
                            $isCustomAsrama = !empty($valAsrama) && !in_array($valAsrama, $asramaList ?? []);
                        @endphp
                        <select id="select_baru_asrama" onchange="handleSelectPilihan(this, 'asrama', 'baru')" 
                                class="w-full px-3.5 py-2.5 text-xs bg-slate-50/70 hover:bg-white focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                            <option value="">-- Pilih Asrama / Komplek --</option>
                            @foreach($asramaList ?? [] as $asramaItem)
                                <option value="{{ $asramaItem }}" {{ ($valAsrama === $asramaItem && !$isCustomAsrama) ? 'selected' : '' }}>
                                    {{ $asramaItem }}
                                </option>
                            @endforeach
                            <option value="__LAINNYA__" {{ $isCustomAsrama ? 'selected' : '' }}>
                                ➕ Opsi Lainnya (Ketik Baru)...
                            </option>
                        </select>
                        <div id="baru_custom_box_asrama" class="{{ $isCustomAsrama ? '' : 'hidden' }} flex items-center gap-1.5 pt-1">
                            <input type="text" id="baru_custom_input_asrama" value="{{ $isCustomAsrama ? $valAsrama : '' }}" 
                                   placeholder="Contoh: Asrama Al-Ghazali" 
                                   oninput="syncCustomValue('asrama', 'baru')"
                                   class="flex-1 px-3 py-2 text-xs bg-white border border-blue-400 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                            <button type="button" onclick="batalCustomOpsi('asrama', 'baru')" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg text-xs transition" title="Batal & Pilih dari daftar">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <input type="hidden" name="asrama" id="baru_final_asrama" value="{{ $valAsrama }}">
                        @error('asrama')
                            <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- 6. Kamar -->
                    <div class="space-y-1">
                        <label for="select_baru_kamar" class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Kamar</span>
                            <span class="text-[10px] text-slate-400 font-normal">Pilih / Opsi Lain</span>
                        </label>
                        @php
                            $valKamar = old('kamar');
                            $isCustomKamar = !empty($valKamar) && !in_array($valKamar, $kamarList ?? []);
                        @endphp
                        <select id="select_baru_kamar" onchange="handleSelectPilihan(this, 'kamar', 'baru')" 
                                class="w-full px-3.5 py-2.5 text-xs bg-slate-50/70 hover:bg-white focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                            <option value="">-- Pilih Kamar --</option>
                            @foreach($kamarList ?? [] as $kamarItem)
                                <option value="{{ $kamarItem }}" {{ ($valKamar === $kamarItem && !$isCustomKamar) ? 'selected' : '' }}>
                                    {{ $kamarItem }}
                                </option>
                            @endforeach
                            <option value="__LAINNYA__" {{ $isCustomKamar ? 'selected' : '' }}>
                                ➕ Opsi Lainnya (Ketik Baru)...
                            </option>
                        </select>
                        <div id="baru_custom_box_kamar" class="{{ $isCustomKamar ? '' : 'hidden' }} flex items-center gap-1.5 pt-1">
                            <input type="text" id="baru_custom_input_kamar" value="{{ $isCustomKamar ? $valKamar : '' }}" 
                                   placeholder="Contoh: Kamar 04" 
                                   oninput="syncCustomValue('kamar', 'baru')"
                                   class="flex-1 px-3 py-2 text-xs bg-white border border-blue-400 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                            <button type="button" onclick="batalCustomOpsi('kamar', 'baru')" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg text-xs transition" title="Batal & Pilih dari daftar">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <input type="hidden" name="kamar" id="baru_final_kamar" value="{{ $valKamar }}">
                        @error('kamar')
                            <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- 7. Sekolah / Unit -->
                    <div class="md:col-span-2 space-y-1">
                        <label for="select_baru_sekolah" class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Sekolah / Unit</span>
                            <span class="text-[10px] text-slate-400 font-normal">Pilih / Opsi Lain</span>
                        </label>
                        @php
                            $valSekolah = old('sekolah');
                            $isCustomSekolah = !empty($valSekolah) && !in_array($valSekolah, $sekolahList ?? []);
                        @endphp
                        <select id="select_baru_sekolah" onchange="handleSelectPilihan(this, 'sekolah', 'baru')" 
                                class="w-full px-3.5 py-2.5 text-xs bg-slate-50/70 hover:bg-white focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                            <option value="">-- Pilih Sekolah / Unit --</option>
                            @foreach($sekolahList ?? [] as $sekolahItem)
                                <option value="{{ $sekolahItem }}" {{ ($valSekolah === $sekolahItem && !$isCustomSekolah) ? 'selected' : '' }}>
                                    {{ $sekolahItem }}
                                </option>
                            @endforeach
                            <option value="__LAINNYA__" {{ $isCustomSekolah ? 'selected' : '' }}>
                                ➕ Opsi Lainnya (Ketik Baru)...
                            </option>
                        </select>
                        <div id="baru_custom_box_sekolah" class="{{ $isCustomSekolah ? '' : 'hidden' }} flex items-center gap-1.5 pt-1">
                            <input type="text" id="baru_custom_input_sekolah" value="{{ $isCustomSekolah ? $valSekolah : '' }}" 
                                   placeholder="Contoh: SMA Tahfidz" 
                                   oninput="syncCustomValue('sekolah', 'baru')"
                                   class="flex-1 px-3 py-2 text-xs bg-white border border-blue-400 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                            <button type="button" onclick="batalCustomOpsi('sekolah', 'baru')" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg text-xs transition" title="Batal & Pilih dari daftar">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <input type="hidden" name="sekolah" id="baru_final_sekolah" value="{{ $valSekolah }}">
                        @error('sekolah')
                            <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- 7. Kelas -->
                    <div class="space-y-1">
                        <label for="select_baru_kelas" class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Kelas</span>
                            <span class="text-[10px] text-slate-400 font-normal">Pilih / Opsi Lain</span>
                        </label>
                        @php
                            $valKelas = old('kelas');
                            $isCustomKelas = !empty($valKelas) && !in_array($valKelas, $kelasList ?? []);
                        @endphp
                        <select id="select_baru_kelas" onchange="handleSelectPilihan(this, 'kelas', 'baru')" 
                                class="w-full px-3.5 py-2.5 text-xs bg-slate-50/70 hover:bg-white focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($kelasList ?? [] as $kelasItem)
                                <option value="{{ $kelasItem }}" {{ ($valKelas === $kelasItem && !$isCustomKelas) ? 'selected' : '' }}>
                                    {{ $kelasItem }}
                                </option>
                            @endforeach
                            <option value="__LAINNYA__" {{ $isCustomKelas ? 'selected' : '' }}>
                                ➕ Opsi Lainnya (Ketik Baru)...
                            </option>
                        </select>
                        <div id="baru_custom_box_kelas" class="{{ $isCustomKelas ? '' : 'hidden' }} flex items-center gap-1.5 pt-1">
                            <input type="text" id="baru_custom_input_kelas" value="{{ $isCustomKelas ? $valKelas : '' }}" 
                                   placeholder="Contoh: XI IPS1" 
                                   oninput="syncCustomValue('kelas', 'baru')"
                                   class="flex-1 px-3 py-2 text-xs bg-white border border-blue-400 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                            <button type="button" onclick="batalCustomOpsi('kelas', 'baru')" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg text-xs transition" title="Batal & Pilih dari daftar">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <input type="hidden" name="kelas" id="baru_final_kelas" value="{{ $valKelas }}">
                        @error('kelas')
                            <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- B. Seksi II: Keperluan Kunjungan Klinis -->
            <div class="bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-7 shadow-xs space-y-5">
                <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 font-black text-xs flex items-center justify-center border border-emerald-200/60">
                        B
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 tracking-tight">Seksi II: Keperluan Kunjungan Klinis</h3>
                        <p class="text-xs text-slate-500">Pilih poli tujuan dan sampaikan keluhan utama santri saat mendaftar.</p>
                    </div>
                </div>

                <!-- 9. Poli Tujuan / Jenis Layanan -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">
                        Poli Tujuan / Jenis Pelayanan <span class="text-rose-500">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <!-- Option 1: Rawat Jalan (Default) -->
                        <label class="relative flex flex-col p-4 rounded-xl border-2 cursor-pointer transition-all border-blue-600 bg-blue-50/40 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/50 shadow-2xs" id="card-baru-rj">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <input type="radio" name="poli_tujuan" value="RAWAT_JALAN" checked class="text-blue-600 focus:ring-blue-500" onchange="updateBaruServiceSelection('RAWAT_JALAN')">
                                    <span class="font-extrabold text-slate-900 text-xs sm:text-sm">Poli Umum (Rawat Jalan)</span>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-black bg-blue-100 text-blue-800 border border-blue-200">
                                    {{ $previewAntreanRJ }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-2">Pemeriksaan umum dokter/perawat poskestren, konsultasi keluhan, dan resep farmasi.</p>
                        </label>

                        <!-- Option 2: Rawat Inap -->
                        <label class="relative flex flex-col p-4 rounded-xl border-2 cursor-pointer transition-all border-slate-200 hover:border-slate-300 bg-white has-[:checked]:border-rose-600 has-[:checked]:bg-rose-50/40 shadow-2xs" id="card-baru-ri">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <input type="radio" name="poli_tujuan" value="RAWAT_INAP" class="text-rose-600 focus:ring-rose-500" onchange="updateBaruServiceSelection('RAWAT_INAP')">
                                    <span class="font-extrabold text-slate-900 text-xs sm:text-sm">Rawat Inap (Bangsal)</span>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-200">
                                    {{ $previewAntreanRI }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-2">Perawatan rawat inap intensif bagi santri yang membutuhkan mondok dan observasi bangsal.</p>
                        </label>
                    </div>
                </div>

                <!-- 8. Keluhan Utama -->
                <div>
                    <label for="baru_keluhan" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                        <span>Keluhan Utama Santri <span class="text-rose-500">*</span></span>
                        <span class="text-[10px] text-slate-400">Deskripsikan gejala yang dirasakan</span>
                    </label>
                    <textarea name="keluhan" id="baru_keluhan" rows="3" required 
                              placeholder="Tuliskan keluhan atau gejala sakit yang dirasakan santri (contoh: Demam sejak 2 hari yang lalu, pusing, mual, batuk berdahak)..." 
                              class="w-full px-3.5 py-2.5 text-xs bg-slate-50/70 hover:bg-white focus:bg-white border @error('keluhan') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">{{ old('keluhan') }}</textarea>
                    @error('keluhan')
                        <p class="text-[11px] text-rose-500 mt-1 font-semibold">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- 10. Tombol Submit: Daftarkan Pasien -->
            <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-3 pt-2">
                <a href="{{ route('pendaftaran.index') }}" class="w-full sm:w-auto px-5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-xl border border-slate-200 shadow-xs text-center transition-all">
                    Batal Daftar
                </a>
                <button type="submit" id="btn-submit-santri-baru" 
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3 bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white text-xs sm:text-sm font-bold rounded-xl shadow-lg shadow-blue-500/25 transition-all cursor-pointer">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                    <span id="btn-text-santri-baru">Daftarkan Pasien</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Modal Konfirmasi Alih Layanan (Skenario A) -->
    <div id="modal-alih-layanan" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                    </svg>
                </div>
                <div>
                    <h4 class="text-sm font-bold text-slate-900">Konfirmasi Alih Layanan</h4>
                    <p class="text-xs text-slate-500">Peringatan Lintas Layanan Klinis</p>
                </div>
            </div>
            <div class="text-xs text-slate-700 leading-relaxed bg-blue-50/60 p-3.5 rounded-xl border border-blue-200" id="pesan-modal-alih">
                Santri ini sedang terdaftar di Rawat Jalan. Lanjutkan untuk mengalihkan ke Rawat Inap?
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="batalAlihLayanan()" class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition">
                    Batal
                </button>
                <button type="button" onclick="konfirmasiAlihLayanan()" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-xs font-bold text-white shadow-sm transition">
                    Ya, Alihkan ke Rawat Inap
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    let currentSantriStatusHariIni = null;

    function updateAlamatLengkapAuto() {
        const jalan = document.getElementById('baru_alamat')?.value.trim() || '';
        const desa = document.getElementById('baru_kelurahan')?.value.trim() || '';
        const kec = document.getElementById('baru_kecamatan')?.value.trim() || '';
        const kab = document.getElementById('baru_kabupaten')?.value.trim() || '';
        const prov = document.getElementById('baru_provinsi')?.value.trim() || '';

        const parts = [];
        if (jalan) parts.push(jalan);
        if (desa) parts.push(desa);
        if (kec) parts.push(kec);
        if (kab) parts.push(kab);
        if (prov) parts.push(prov);

        const fullText = parts.join(', ');
        const previewEl = document.getElementById('preview-alamat-lengkap');
        const hiddenEl = document.getElementById('baru_alamat_lengkap');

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
        if (hiddenEl) {
            hiddenEl.value = fullText;
        }
    }

    function handleSelectPilihan(selectEl, fieldName, prefix = 'baru') {
        const pfx = prefix ? (prefix.endsWith('_') ? prefix : prefix + '_') : '';
        const customBox = document.getElementById(pfx + 'custom_box_' + fieldName);
        const customInput = document.getElementById(pfx + 'custom_input_' + fieldName);
        const finalInput = document.getElementById(pfx + 'final_' + fieldName);

        if (selectEl.value === '__LAINNYA__') {
            if (customBox) customBox.classList.remove('hidden');
            if (customInput) {
                customInput.focus();
                if (finalInput) finalInput.value = customInput.value.trim();
            }
        } else {
            if (customBox) customBox.classList.add('hidden');
            if (customInput) customInput.value = '';
            if (finalInput) finalInput.value = selectEl.value;
        }
    }

    function syncCustomValue(fieldName, prefix = 'baru') {
        const pfx = prefix ? (prefix.endsWith('_') ? prefix : prefix + '_') : '';
        const customInput = document.getElementById(pfx + 'custom_input_' + fieldName);
        const finalInput = document.getElementById(pfx + 'final_' + fieldName);
        if (customInput && finalInput) {
            finalInput.value = customInput.value.trim();
        }
    }

    function batalCustomOpsi(fieldName, prefix = 'baru') {
        const pfx = prefix ? (prefix.endsWith('_') ? prefix : prefix + '_') : '';
        const selectEl = document.getElementById('select_' + pfx + fieldName);
        const customBox = document.getElementById(pfx + 'custom_box_' + fieldName);
        const customInput = document.getElementById(pfx + 'custom_input_' + fieldName);
        const finalInput = document.getElementById(pfx + 'final_' + fieldName);

        if (selectEl) selectEl.value = '';
        if (customBox) customBox.classList.add('hidden');
        if (customInput) customInput.value = '';
        if (finalInput) finalInput.value = '';
    }

    function switchRegistrationMode(mode) {
        const containerTerdaftar = document.getElementById('container-pasien-terdaftar');
        const containerBaru = document.getElementById('container-pasien-baru');
        const btnTerdaftar = document.getElementById('tab-btn-terdaftar');
        const btnBaru = document.getElementById('tab-btn-baru');

        if (mode === 'baru') {
            containerTerdaftar.classList.add('hidden');
            containerBaru.classList.remove('hidden');

            btnBaru.className = 'flex-1 py-2.5 px-4 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-2 bg-white text-blue-600 shadow-sm border border-slate-200/60 cursor-pointer';
            const iconBaru = btnBaru.querySelector('svg');
            if (iconBaru) {
                iconBaru.classList.remove('text-slate-400');
                iconBaru.classList.add('text-blue-600');
            }

            btnTerdaftar.className = 'flex-1 py-2.5 px-4 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-2 text-slate-600 hover:text-slate-900 cursor-pointer';
            const iconTerdaftar = btnTerdaftar.querySelector('svg');
            if (iconTerdaftar) {
                iconTerdaftar.classList.remove('text-blue-600');
                iconTerdaftar.classList.add('text-slate-400');
            }

            setTimeout(() => {
                document.getElementById('baru_nama_lengkap')?.focus();
            }, 100);
        } else {
            containerBaru.classList.add('hidden');
            containerTerdaftar.classList.remove('hidden');

            btnTerdaftar.className = 'flex-1 py-2.5 px-4 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-2 bg-white text-blue-600 shadow-sm border border-slate-200/60 cursor-pointer';
            const iconTerdaftar = btnTerdaftar.querySelector('svg');
            if (iconTerdaftar) {
                iconTerdaftar.classList.remove('text-slate-400');
                iconTerdaftar.classList.add('text-blue-600');
            }

            btnBaru.className = 'flex-1 py-2.5 px-4 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-2 text-slate-600 hover:text-slate-900 cursor-pointer';
            const iconBaru = btnBaru.querySelector('svg');
            if (iconBaru) {
                iconBaru.classList.remove('text-blue-600');
                iconBaru.classList.add('text-slate-400');
            }

            setTimeout(() => {
                document.getElementById('search-santri-input')?.focus();
            }, 100);
        }
    }

    function updateBaruServiceSelection(type) {
        const cardRJ = document.getElementById('card-baru-rj');
        const cardRI = document.getElementById('card-baru-ri');
        if (!cardRJ || !cardRI) return;

        if (type === 'RAWAT_INAP') {
            cardRI.classList.remove('border-slate-200', 'bg-white');
            cardRI.classList.add('border-rose-600', 'bg-rose-50/40');
            cardRJ.classList.remove('border-blue-600', 'bg-blue-50/40');
            cardRJ.classList.add('border-slate-200', 'bg-white');
        } else {
            cardRJ.classList.remove('border-slate-200', 'bg-white');
            cardRJ.classList.add('border-blue-600', 'bg-blue-50/40');
            cardRI.classList.remove('border-rose-600', 'bg-rose-50/40');
            cardRI.classList.add('border-slate-200', 'bg-white');
        }
    }

    function updateServiceSelection(type) {
        const cardRJ = document.getElementById('card-service-rj');
        const cardRI = document.getElementById('card-service-ri');

        if (type === 'RAWAT_INAP') {
            cardRI.classList.remove('border-slate-200', 'bg-white');
            cardRI.classList.add('border-rose-600', 'bg-rose-50/40');
            cardRJ.classList.remove('border-blue-600', 'bg-blue-50/40');
            cardRJ.classList.add('border-slate-200', 'bg-white');

            if (currentSantriStatusHariIni && currentSantriStatusHariIni.is_rawat_jalan_aktif) {
                const inputKonfirmasi = document.getElementById('konfirmasi_alih_layanan');
                if (inputKonfirmasi && inputKonfirmasi.value !== '1') {
                    bukaModalAlihLayanan(currentSantriStatusHariIni);
                }
            }
        } else {
            cardRJ.classList.remove('border-slate-200', 'bg-white');
            cardRJ.classList.add('border-blue-600', 'bg-blue-50/40');
            cardRI.classList.remove('border-rose-600', 'bg-rose-50/40');
            cardRI.classList.add('border-slate-200', 'bg-white');
        }
    }

    function bukaModalAlihLayanan(statusData) {
        const modal = document.getElementById('modal-alih-layanan');
        const pesan = document.getElementById('pesan-modal-alih');
        if (pesan && statusData && statusData.rawat_jalan) {
            pesan.innerHTML = `Santri ini sedang terdaftar di Rawat Jalan (Antrean: <strong>#${escapeHtml(statusData.rawat_jalan.nomor_antrean)}</strong> - Status: <strong>${escapeHtml(statusData.rawat_jalan.status_label)}</strong>). Lanjutkan untuk mengalihkan ke Rawat Inap?`;
        }
        if (modal) modal.classList.remove('hidden');
    }

    function konfirmasiAlihLayanan() {
        const inputKonfirmasi = document.getElementById('konfirmasi_alih_layanan');
        const bannerAlih = document.getElementById('banner-alih-layanan-terkonfirmasi');
        const modal = document.getElementById('modal-alih-layanan');
        if (inputKonfirmasi) inputKonfirmasi.value = '1';
        if (bannerAlih) bannerAlih.classList.remove('hidden');
        if (modal) modal.classList.add('hidden');
    }

    function batalAlihLayanan() {
        const modal = document.getElementById('modal-alih-layanan');
        const radioRJ = document.querySelector('input[name="jenis_pelayanan"][value="RAWAT_JALAN"]');
        if (modal) modal.classList.add('hidden');
        if (radioRJ) {
            radioRJ.checked = true;
            updateServiceSelection('RAWAT_JALAN');
        }
    }

    function checkSantriStatusHariIni(idSantri) {
        const alertRi = document.getElementById('alert-rawat-inap-aktif');
        const pesanRi = document.getElementById('pesan-rawat-inap-aktif');
        const cardRJ = document.getElementById('card-service-rj');
        const radioRJ = document.querySelector('input[name="jenis_pelayanan"][value="RAWAT_JALAN"]');
        const btnSubmit = document.getElementById('btn-submit-pendaftaran');
        const bannerAlih = document.getElementById('banner-alih-layanan-terkonfirmasi');
        const inputKonfirmasi = document.getElementById('konfirmasi_alih_layanan');

        if (inputKonfirmasi) inputKonfirmasi.value = '0';
        if (bannerAlih) bannerAlih.classList.add('hidden');

        fetch(`/api/santri/${encodeURIComponent(idSantri)}/status-hari-ini`)
            .then(res => res.json())
            .then(data => {
                currentSantriStatusHariIni = data;
                if (data.is_rawat_inap_aktif) {
                    if (pesanRi) {
                        pesanRi.innerText = data.message || `Santri masih berstatus pasien aktif di Rawat Inap (Kamar: ${data.rawat_inap?.kamar} - Bed: ${data.rawat_inap?.tempat_tidur}). Selesaikan proses rawat inap terlebih dahulu.`;
                    }
                    if (alertRi) alertRi.classList.remove('hidden');
                    if (cardRJ) cardRJ.classList.add('opacity-50', 'pointer-events-none');
                    if (radioRJ) radioRJ.disabled = true;
                    if (btnSubmit) {
                        btnSubmit.disabled = true;
                        btnSubmit.classList.add('opacity-50', 'cursor-not-allowed');
                    }
                } else {
                    if (alertRi) alertRi.classList.add('hidden');
                    if (cardRJ) cardRJ.classList.remove('opacity-50', 'pointer-events-none');
                    if (radioRJ) radioRJ.disabled = false;
                    if (btnSubmit) {
                        btnSubmit.disabled = false;
                        btnSubmit.classList.remove('opacity-50', 'cursor-not-allowed');
                    }

                    const selectedService = document.querySelector('input[name="jenis_pelayanan"]:checked')?.value;
                    if (data.is_rawat_jalan_aktif && selectedService === 'RAWAT_INAP') {
                        bukaModalAlihLayanan(data);
                    }
                }
            })
            .catch(() => {
                currentSantriStatusHariIni = null;
            });
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    let currentSantriResults = [];
    let currentSantriIndex = -1;

    function renderSantriDropdown(data) {
        const dropdown = document.getElementById('santri-dropdown');
        currentSantriResults = data || [];
        currentSantriIndex = currentSantriResults.length > 0 ? 0 : -1;

        if (!currentSantriResults || currentSantriResults.length === 0) {
            dropdown.innerHTML = '<div class="p-3 text-xs text-slate-400 text-center italic">Santri tidak ditemukan</div>';
            dropdown.classList.remove('hidden');
            return;
        }

        let html = '';
        currentSantriResults.forEach((item, idx) => {
            const isFirst = (idx === 0);
            const isNonAktif = item.status && item.status !== 'AKTIF';
            const statusBadgeHtml = isNonAktif 
                ? `<span class="text-[10px] px-2 py-0.5 rounded-full font-bold bg-amber-100 text-amber-800 border border-amber-300 flex-shrink-0">Status: ${escapeHtml(item.status)}</span>`
                : '';
            html += `
                <div class="santri-item p-3 ${isFirst ? 'bg-blue-50/70 border-l-4 border-l-blue-600' : 'hover:bg-slate-50 border-l-4 border-l-transparent'} cursor-pointer transition-colors"
                     data-index="${idx}"
                     onmousedown="selectSantriByIndex(${idx})"
                     onmouseenter="highlightSantriItem(${idx})">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="font-bold text-xs text-slate-900 truncate">${escapeHtml(item.nama)}</span>
                            ${statusBadgeHtml}
                            ${isFirst ? '<span class="text-[9px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 font-semibold flex-shrink-0">Pilihan Teratas (Enter)</span>' : ''}
                        </div>
                        <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200/60 flex-shrink-0">RM: ${escapeHtml(item.no_rm || '-')}</span>
                    </div>
                    <div class="flex items-center gap-2 text-[11px] text-slate-500 mt-0.5">
                        <span>NIS: ${escapeHtml(item.nis_label || item.no_induk || (item.tipe_pasien === 'UMUM' ? 'Pasien Umum' : 'Belum ada NIS'))}</span>
                        <span>&bull;</span>
                        <span>Asrama: ${escapeHtml(item.asrama || '-')} / ${escapeHtml(item.kamar || '-')}</span>
                        <span>&bull;</span>
                        <span>Kelas: ${escapeHtml(item.kelas || '-')}</span>
                    </div>
                </div>
            `;
        });
        dropdown.innerHTML = html;
        dropdown.classList.remove('hidden');
    }

    function highlightSantriItem(idx) {
        currentSantriIndex = idx;
        const items = document.querySelectorAll('#santri-dropdown .santri-item');
        items.forEach((el, i) => {
            if (i === idx) {
                el.classList.add('bg-blue-50/70', 'border-l-4', 'border-l-blue-600');
                el.classList.remove('border-l-transparent');
                el.scrollIntoView({ block: 'nearest' });
            } else {
                el.classList.remove('bg-blue-50/70', 'border-l-blue-600');
                el.classList.add('border-l-transparent');
            }
        });
    }

    function selectSantriByIndex(idx) {
        if (currentSantriResults && currentSantriResults[idx]) {
            selectSantri(currentSantriResults[idx]);
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('search-santri-input');
        const dropdown = document.getElementById('santri-dropdown');
        const spinner = document.getElementById('search-spinner');
        const hiddenId = document.getElementById('selected_id_santri');
        const cardPreview = document.getElementById('selected-santri-card');

        let debounceTimer;

        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            const query = this.value.trim();

            if (query.length < 2) {
                dropdown.innerHTML = '';
                dropdown.classList.add('hidden');
                currentSantriResults = [];
                currentSantriIndex = -1;
                return;
            }

            spinner.classList.remove('hidden');

            debounceTimer = setTimeout(() => {
                fetch(`{{ route('santri.search') }}?q=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        spinner.classList.add('hidden');
                        renderSantriDropdown(data);
                    })
                    .catch(() => {
                        spinner.classList.add('hidden');
                    });
            }, 250);
        });

        // Keyboard navigation for live search
        searchInput.addEventListener('keydown', function(e) {
            if (dropdown.classList.contains('hidden') || currentSantriResults.length === 0) {
                if (e.key === 'Enter') {
                    e.preventDefault(); // Mencegah submit form saat santri belum dipilih
                }
                return;
            }

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                const nextIdx = (currentSantriIndex + 1) % currentSantriResults.length;
                highlightSantriItem(nextIdx);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                const prevIdx = (currentSantriIndex - 1 + currentSantriResults.length) % currentSantriResults.length;
                highlightSantriItem(prevIdx);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const targetIdx = currentSantriIndex >= 0 ? currentSantriIndex : 0;
                selectSantriByIndex(targetIdx);
            } else if (e.key === 'Escape') {
                dropdown.classList.add('hidden');
            }
        });

        searchInput.addEventListener('focus', function() {
            if (this.value.trim().length >= 2 && currentSantriResults.length > 0) {
                dropdown.classList.remove('hidden');
            }
        });

        // Close dropdown when clicked outside
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });

        document.getElementById('btn-ganti-santri').addEventListener('click', function() {
            hiddenId.value = '';
            currentSantriStatusHariIni = null;
            cardPreview.classList.add('hidden');
            const statusWarning = document.getElementById('preview-status-warning');
            if (statusWarning) statusWarning.classList.add('hidden');
            const alertRi = document.getElementById('alert-rawat-inap-aktif');
            if (alertRi) alertRi.classList.add('hidden');
            const bannerAlih = document.getElementById('banner-alih-layanan-terkonfirmasi');
            if (bannerAlih) bannerAlih.classList.add('hidden');
            const cardRJ = document.getElementById('card-service-rj');
            if (cardRJ) cardRJ.classList.remove('opacity-50', 'pointer-events-none');
            const radioRJ = document.querySelector('input[name="jenis_pelayanan"][value="RAWAT_JALAN"]');
            if (radioRJ) radioRJ.disabled = false;
            const btnSubmit = document.getElementById('btn-submit-pendaftaran');
            if (btnSubmit) {
                btnSubmit.disabled = false;
                btnSubmit.classList.remove('opacity-50', 'cursor-not-allowed');
            }
            searchInput.value = '';
            searchInput.focus();
        });

        // Intersep submit pendaftaran untuk validasi lintas layanan klinis
        document.getElementById('form-pendaftaran').addEventListener('submit', function(e) {
            const selectedService = document.querySelector('input[name="jenis_pelayanan"]:checked')?.value;
            const inputKonfirmasi = document.getElementById('konfirmasi_alih_layanan');

            if (selectedService === 'RAWAT_INAP' && currentSantriStatusHariIni && currentSantriStatusHariIni.is_rawat_jalan_aktif) {
                if (inputKonfirmasi && inputKonfirmasi.value !== '1') {
                    e.preventDefault();
                    bukaModalAlihLayanan(currentSantriStatusHariIni);
                    return false;
                }
            }

            if (selectedService === 'RAWAT_JALAN' && currentSantriStatusHariIni && currentSantriStatusHariIni.is_rawat_inap_aktif) {
                e.preventDefault();
                (window.showAppAlert || alert)(currentSantriStatusHariIni.message || 'Santri masih berstatus pasien aktif di Rawat Inap. Selesaikan proses rawat inap terlebih dahulu.', 'warning');
                return false;
            }
        });

        // Intersep submit pendaftaran santri baru untuk mencegah double submission
        const formBaru = document.getElementById('form-pendaftaran-baru');
        if (formBaru) {
            formBaru.addEventListener('submit', function() {
                // Pastikan input hidden final sinkron dengan pilihan atau input kustom
                ['asrama', 'kamar', 'sekolah', 'kelas'].forEach(field => {
                    const selectEl = document.getElementById('select_baru_' + field);
                    const customInput = document.getElementById('baru_custom_input_' + field);
                    const finalInput = document.getElementById('baru_final_' + field);
                    if (selectEl && finalInput) {
                        if (selectEl.value === '__LAINNYA__' && customInput) {
                            finalInput.value = customInput.value.trim();
                        } else {
                            finalInput.value = selectEl.value;
                        }
                    }
                });
                updateAlamatLengkapAuto();

                const btnSubmit = document.getElementById('btn-submit-santri-baru');
                const btnText = document.getElementById('btn-text-santri-baru');
                if (btnSubmit) {
                    btnSubmit.disabled = true;
                    btnSubmit.classList.add('opacity-75', 'cursor-not-allowed');
                    if (btnText) {
                        btnText.innerHTML = '<span class="inline-block animate-spin mr-1">↻</span> Mendaftarkan...';
                    }
                }
            });
        }

        // Preload if id_santri query parameter passed
        const initialSantriId = "{{ request('id_santri') }}";
        if (initialSantriId) {
            fetch(`{{ route('santri.search') }}?q=${encodeURIComponent(initialSantriId)}`)
                .then(r => r.json())
                .then(list => {
                    if (list && list.length > 0) {
                        selectSantri(list[0]);
                    }
                });
        } else if (!hiddenId.value) {
            // Autofokus input pencarian santri saat halaman registrasi dibuka
            setTimeout(() => searchInput.focus(), 150);
        }

        // Format preview alamat lengkap saat awal muat
        updateAlamatLengkapAuto();
    });

    function selectSantri(item) {
        if (!item) return;
        document.getElementById('selected_id_santri').value = item.id_santri;
        document.getElementById('preview-avatar').innerText = (item.nama || 'S').substring(0, 1).toUpperCase();
        document.getElementById('preview-nama').innerText = item.nama;
        document.getElementById('preview-id').innerText = item.id_santri;
        document.getElementById('preview-no-rm').innerText = item.no_rm || '-';
        document.getElementById('preview-nis').innerText = item.nis_label || item.no_induk || (item.tipe_pasien === 'UMUM' ? 'Pasien Umum' : 'Belum ada NIS');
        document.getElementById('preview-asrama').innerText = `${item.asrama || '-'} / ${item.kamar || '-'}`;
        document.getElementById('preview-kelas').innerText = `${item.sekolah || '-'} (${item.kelas || '-'})`;

        const isAktif = (item.status === 'AKTIF');
        const statusWarning = document.getElementById('preview-status-warning');
        const warningBadge = document.getElementById('preview-warning-badge');
        const previewStatus = document.getElementById('preview-status');

        if (!isAktif) {
            const statusLabel = item.status || 'ALUMNI';
            if (warningBadge) {
                warningBadge.innerText = 'Status Pasien: ' + statusLabel;
            }
            if (statusWarning) {
                statusWarning.classList.remove('hidden');
            }
            if (previewStatus) {
                previewStatus.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">Status Pasien: ${escapeHtml(statusLabel)}</span>`;
            }
        } else {
            if (statusWarning) {
                statusWarning.classList.add('hidden');
            }
            if (previewStatus) {
                previewStatus.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">AKTIF</span>`;
            }
        }

        const alergiContainer = document.getElementById('preview-alergi-container');
        if (item.alergi && item.alergi.trim() !== '') {
            document.getElementById('preview-alergi').innerText = item.alergi;
            alergiContainer.classList.remove('hidden');
        } else {
            alergiContainer.classList.add('hidden');
        }

        document.getElementById('santri-dropdown').classList.add('hidden');
        document.getElementById('selected-santri-card').classList.remove('hidden');
        document.getElementById('search-santri-input').value = item.nama;

        // Pengecekan status aktivitas klinis hari ini secara real-time
        checkSantriStatusHariIni(item.id_santri);
    }

    /* ── MODAL SCANNER QR CODE DENGAN AUTOFOKUS ── */
    let createScanner = null;
    let isCreateScannerActive = false;
    let modalAutofocusTimer = null;

    function openQrScannerModal() {
        const modal = document.getElementById('modalQrScanner');
        if (modal) modal.classList.remove('hidden');
        startCreateScanner();
    }

    function closeQrScannerModal() {
        const modal = document.getElementById('modalQrScanner');
        if (modal) modal.classList.add('hidden');
        stopCreateScanner();
        const searchInput = document.getElementById('search-santri-input');
        if (searchInput) {
            setTimeout(() => searchInput.focus(), 100);
        }
    }

    async function startCreateScanner() {
        if (isCreateScannerActive) return;
        const reader = document.getElementById('modalScannerReader');
        if (!reader) return;

        reader.innerHTML = '<div class="text-center py-8 text-white"><div class="inline-block animate-spin w-7 h-7 border-2 border-emerald-500 border-t-transparent rounded-full mb-2"></div><div class="text-xs text-slate-300">Menghubungkan kamera & mengaktifkan autofokus...</div></div>';

        if (typeof Html5Qrcode === 'undefined') {
            (window.showAppAlert || alert)('Modul kamera sedang dimuat, silakan coba sesaat lagi.', 'warning');
            return;
        }

        try {
            if (!createScanner) {
                createScanner = new Html5Qrcode("modalScannerReader");
            }

            isCreateScannerActive = true;
            await createScanner.start(
                { 
                    facingMode: "environment",
                    focusMode: "continuous",
                    advanced: [{ focusMode: "continuous" }]
                },
                { 
                    fps: 25, 
                    aspectRatio: 16 / 9,
                    qrbox: (w, h) => ({
                        width: Math.max(160, Math.floor(w * 0.72)),
                        height: Math.max(100, Math.floor(h * 0.72))
                    }),
                    videoConstraints: {
                        width: { ideal: 1280 },
                        height: { ideal: 720 },
                        focusMode: "continuous",
                        advanced: [{ focusMode: "continuous" }]
                    }
                },
                (decodedText) => {
                    if (decodedText) {
                        onScanSuccess(decodedText);
                    }
                },
                () => {}
            );

            initModalCameraAutofocus();
        } catch (err) {
            console.error("Camera error:", err);
            isCreateScannerActive = false;
            (window.showAppAlert || alert)("Tidak dapat mengakses kamera. Pastikan izin kamera telah diberikan.", 'error');
            closeQrScannerModal();
        }
    }

    async function stopCreateScanner() {
        if (modalAutofocusTimer) {
            clearInterval(modalAutofocusTimer);
            modalAutofocusTimer = null;
        }
        if (!isCreateScannerActive || !createScanner) return;
        try {
            await createScanner.stop();
        } catch (e) {
        } finally {
            isCreateScannerActive = false;
        }
    }

    function initModalCameraAutofocus() {
        setTimeout(async () => {
            await applyModalTrackFocus();
            pulseModalAutofocus();
        }, 350);

        clearInterval(modalAutofocusTimer);
        modalAutofocusTimer = setInterval(() => {
            if (isCreateScannerActive) {
                triggerModalAutofocus(false);
            }
        }, 6000);
    }

    async function applyModalTrackFocus() {
        try {
            const video = document.querySelector('#modalScannerReader video');
            if (!video || !video.srcObject) return;
            const track = video.srcObject.getVideoTracks()[0];
            if (!track) return;

            const capabilities = track.getCapabilities ? track.getCapabilities() : {};
            const constraints = {};
            if (capabilities.focusMode && capabilities.focusMode.includes('continuous')) {
                constraints.advanced = [{ focusMode: 'continuous' }];
            }
            if (capabilities.exposureMode && capabilities.exposureMode.includes('continuous')) {
                if (!constraints.advanced) constraints.advanced = [];
                constraints.advanced.push({ exposureMode: 'continuous' });
            }
            if (Object.keys(constraints).length > 0) {
                await track.applyConstraints(constraints);
            }
        } catch(e) {}
    }

    async function triggerModalAutofocus(userClicked = false) {
        pulseModalAutofocus();
        try {
            const video = document.querySelector('#modalScannerReader video');
            if (!video || !video.srcObject) return;
            const track = video.srcObject.getVideoTracks()[0];
            if (!track) return;
            const capabilities = track.getCapabilities ? track.getCapabilities() : {};
            if (capabilities.focusMode) {
                if (capabilities.focusMode.includes('single-shot')) {
                    await track.applyConstraints({ advanced: [{ focusMode: 'single-shot' }] });
                }
                if (capabilities.focusMode.includes('continuous')) {
                    setTimeout(async () => {
                        try {
                            await track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] });
                        } catch(e) {}
                    }, 300);
                }
            }
        } catch(e) {}
    }

    function pulseModalAutofocus() {
        const box = document.getElementById('modalAutofocusBox');
        if (!box) return;
        box.classList.remove('pulsing');
        void box.offsetWidth;
        box.classList.add('pulsing');
        box.classList.add('focused');
        setTimeout(() => box.classList.remove('focused'), 1200);
    }

    function onScanSuccess(text) {
        stopCreateScanner();
        closeQrScannerModal();

        const clean = text.trim().replace(/^NIS[-_:\s]*/i, '');
        const input = document.getElementById('search-santri-input');
        if (input) input.value = clean;

        fetch(`{{ route('santri.search') }}?q=${encodeURIComponent(clean)}`)
            .then(r => r.json())
            .then(list => {
                if (list && list.length > 0) {
                    selectSantri(list[0]);
                } else {
                    (window.showAppAlert || alert)(`Data santri dengan QR Code/NIS: ${clean} tidak ditemukan.`, 'warning');
                }
            })
            .catch(() => {
                (window.showAppAlert || alert)('Gagal mencari data santri.', 'error');
            });
    }

    /* ── USB BARCODE SCANNER LISTENER ── */
    let pendaftaranBuffer = '';
    let pendaftaranLastTime = Date.now();

    window.addEventListener('keydown', (e) => {
        if (document.activeElement && document.activeElement.tagName === 'TEXTAREA') return;
        const now = Date.now();
        if (now - pendaftaranLastTime > 120) pendaftaranBuffer = '';
        pendaftaranLastTime = now;

        if (e.key === 'Enter') {
            if (pendaftaranBuffer.length >= 3) {
                e.preventDefault();
                onScanSuccess(pendaftaranBuffer);
                pendaftaranBuffer = '';
            }
        } else if (e.key.length === 1) {
            pendaftaranBuffer += e.key;
        }
    });
</script>

<!-- Script Scanner Library -->
<script src="{{ asset('assets/js/html5-qrcode.min.js') }}"></script>
<script>
    if (typeof Html5Qrcode === 'undefined') {
        document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"><\/script>');
    }
</script>

<style>
    /* Autofokus Reticle & Animation untuk Modal Scanner */
    #modalQrScanner .scanner-autofocus-box {
        position: absolute;
        top: 50%;
        left: 50%;
        width: 76px;
        height: 76px;
        margin-top: -38px;
        margin-left: -38px;
        border: 2px dashed rgba(16, 185, 129, 0.7);
        border-radius: 12px;
        pointer-events: none;
        transition: all 0.25s ease;
        transform: scale(1);
        opacity: 0.7;
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10;
    }
    #modalQrScanner .scanner-autofocus-box::before {
        content: '';
        width: 8px;
        height: 8px;
        background: #10b981;
        border-radius: 50%;
        box-shadow: 0 0 10px #10b981;
    }
    #modalQrScanner .scanner-autofocus-box.focused {
        border-color: #10b981;
        border-style: solid;
        box-shadow: 0 0 18px rgba(16, 185, 129, 0.5);
    }
    @keyframes focusPulseModal {
        0% { transform: scale(1.35); opacity: 0.2; border-color: #3b82f6; }
        50% { transform: scale(0.92); opacity: 1; border-color: #10b981; }
        100% { transform: scale(1); opacity: 0.85; border-color: #10b981; }
    }
    #modalQrScanner .scanner-autofocus-box.pulsing {
        animation: focusPulseModal 0.7s ease-out forwards;
    }
    #modalScannerReader {
        position: relative;
        width: 100%;
        aspect-ratio: 16 / 9;
        overflow: hidden;
    }
    #modalScannerReader > div {
        width: 100% !important;
        height: 100% !important;
    }
    #modalScannerReader video {
        position: absolute !important;
        inset: 0 !important;
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        border-radius: 0.75rem;
    }
    #modalScannerReader #qr-shaded-region {
        display: none !important;
    }
    @media (max-width: 767px) {
        #modalQrScanner {
            align-items: center !important;
        }
    }
</style>

<!-- Modal QR Scanner Kamera -->
<div id="modalQrScanner" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 bg-slate-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                    </svg>
                </div>
                <h3 class="text-sm font-bold">Scan QR Code Kartu Santri</h3>
                <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-[10px] font-semibold flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> Autofokus
                </span>
            </div>
            <button type="button" onclick="closeQrScannerModal()" class="text-slate-400 hover:text-white transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="p-4 bg-black relative overflow-hidden group">
            <div id="modalScannerReader" class="w-full aspect-video rounded-xl overflow-hidden bg-slate-950 flex items-center justify-center cursor-pointer" onclick="triggerModalAutofocus(true)" title="Ketuk area kamera untuk memfokuskan lensa"></div>
            <div id="modalAutofocusBox" class="scanner-autofocus-box pointer-events-none"></div>
            <div class="absolute bottom-2.5 left-0 right-0 text-center pointer-events-none">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 sm:px-3 sm:py-1 rounded-full bg-slate-900/85 text-emerald-300 text-[10px] sm:text-[11px] font-semibold border border-emerald-500/30 backdrop-blur-sm shadow-md">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> Autofokus Aktif &bull; Arahkan Kartu
                </span>
            </div>
        </div>
        <div class="p-3 bg-slate-50 flex items-center justify-between border-t border-slate-200">
            <button type="button" onclick="triggerModalAutofocus(true)" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg transition-all active:scale-95 shadow-sm" title="Fokuskan Ulang Lensa Kamera">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                <span>Fokus Ulang</span>
            </button>
            <button type="button" onclick="closeQrScannerModal()" class="px-3 py-1.5 text-xs font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 rounded-lg transition-all">
                Tutup
            </button>
        </div>
    </div>
</div>
@endpush
