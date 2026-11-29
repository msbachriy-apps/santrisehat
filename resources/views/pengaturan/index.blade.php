@extends('layouts.app')

@section('title', 'Pengaturan Sistem & Poskestren')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Konfigurasi</span>
                <span>/</span>
                <span class="text-blue-600 font-medium">Pengaturan Sistem</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pengaturan Sistem &amp; Poskestren</h1>
            <p class="text-xs text-slate-500 mt-1">Kelola identitas resmi instansi pesantren dan poskestren, tarif layanan dasar, logo cetak, serta utilitas pembersihan database.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center px-3 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold">
                <span class="w-2 h-2 rounded-full bg-emerald-500 mr-2 animate-pulse"></span>
                Sistem Siap Operasional
            </span>
        </div>
    </div>

    <!-- Overview Branding Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="flex items-start sm:items-center gap-5">
            <div class="w-16 h-16 rounded-2xl bg-slate-100 border border-slate-200 p-1 flex items-center justify-center overflow-hidden flex-shrink-0 shadow-inner">
                @if($setting->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($setting->logo))
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($setting->logo) }}?v={{ time() }}" alt="Logo Klinik" class="max-h-full max-w-full object-contain">
                @else
                    <div class="w-full h-full rounded-xl bg-blue-600 flex items-center justify-center text-white font-black text-xl shadow-sm">
                        S+
                    </div>
                @endif
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-lg font-extrabold text-slate-900">{{ $setting->nama_klinik }}</h2>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800 uppercase tracking-wider">Poskestren Terpadu</span>
                    @if($setting->tampilkan_logo_kop)
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">Logo Kop: Aktif</span>
                    @else
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600">Logo Kop: Nonaktif</span>
                    @endif
                </div>
                @if($setting->nama_instansi)
                    <p class="text-xs font-semibold text-slate-600 mt-0.5 flex items-center gap-1.5">
                        <i class="bi bi-mortarboard-fill text-blue-600"></i>
                        <span>{{ $setting->nama_instansi }}</span>
                    </p>
                @endif
                <p class="text-xs text-slate-500 mt-1 flex items-center gap-2 flex-wrap">
                    <span><i class="text-slate-400">&bull;</i> Pimpinan: <strong>{{ $setting->pimpinan ?: '-' }}</strong></span>
                    <span><i class="text-slate-400">&bull;</i> Hotline: <strong>{{ $setting->telepon ?: '-' }}</strong></span>
                    <span><i class="text-slate-400">&bull;</i> Email: <strong>{{ $setting->email ?: '-' }}</strong></span>
                </p>
                <p class="text-xs text-slate-400 mt-0.5">
                    {{ $setting->alamat ?: 'Alamat belum diatur' }}
                    @if($setting->kecamatan || $setting->kabupaten)
                        &bull; {{ implode(', ', array_filter([$setting->kelurahan, $setting->kecamatan, $setting->kabupaten, $setting->provinsi])) }}
                    @endif
                </p>
            </div>
        </div>

        <div class="flex items-center gap-4 border-t lg:border-t-0 lg:border-l border-slate-100 pt-4 lg:pt-0 lg:pl-6 flex-shrink-0">
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Tarif Pendaftaran</span>
                <span class="text-sm font-extrabold text-blue-600 font-mono">Rp {{ number_format((float)$setting->biaya_pendaftaran, 0, ',', '.') }}</span>
            </div>
            <div class="h-8 w-px bg-slate-200"></div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Tarif Surat</span>
                <span class="text-sm font-extrabold text-emerald-600 font-mono">Rp {{ number_format((float)$setting->biaya_surat, 0, ',', '.') }}</span>
            </div>
            <div class="h-8 w-px bg-slate-200"></div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Tarif Inap / Hari</span>
                <span class="text-sm font-extrabold text-purple-600 font-mono">Rp {{ number_format((float)($setting->biaya_rawat_inap ?? 0), 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <style>
        @keyframes tvMarqueeScroll {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }
        .animate-tv-marquee {
            display: inline-block;
            white-space: nowrap;
            animation: tvMarqueeScroll 65s linear infinite;
        }
        .animate-tv-marquee:hover {
            animation-play-state: paused;
        }
    </style>

    <!-- Main Settings Container with Navigation Tabs -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        
        <!-- Navigation Tabs Bar -->
        <div class="flex border-b border-slate-200 bg-slate-50/70 px-4 sm:px-6 pt-2 overflow-x-auto gap-2">
            <!-- TAB 1: PENGATURAN UTAMA (PROFIL & TARIF) -->
            <button type="button" onclick="switchSettingTab('utama')" id="tab-btn-utama" 
                    class="tab-btn px-4 py-3 text-xs font-bold border-b-2 border-blue-600 text-blue-600 transition-all flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span>Profil &amp; Tarif Klinik</span>
            </button>

            <!-- TAB 2: PENGATURAN LAYAR TV ANTREAN -->
            <button type="button" onclick="switchSettingTab('tv')" id="tab-btn-tv" 
                    class="tab-btn px-4 py-3 text-xs font-semibold border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition-all flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                <span>Layar TV Antrean</span>
                <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-indigo-100 text-indigo-700 tracking-wide uppercase">Publik</span>
            </button>

            <!-- TAB 3: HAK AKSES PERAN -->
            <button type="button" onclick="switchSettingTab('roles')" id="tab-btn-roles" 
                    class="tab-btn px-4 py-3 text-xs font-semibold border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition-all flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                <span>Hak Akses Peran</span>
            </button>

            <!-- TAB 4: LOG PEMANTAUAN -->
            <button type="button" onclick="switchSettingTab('logs')" id="tab-btn-logs" 
                    class="tab-btn px-4 py-3 text-xs font-semibold border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition-all flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Log Aktivitas</span>
            </button>

            <!-- TAB 5: ZONA BAHAYA (RESET DATA) -->
            <button type="button" onclick="switchSettingTab('reset')" id="tab-btn-reset" 
                    class="tab-btn px-4 py-3 text-xs font-semibold border-b-2 border-transparent text-rose-600 hover:text-rose-700 hover:bg-rose-50/50 transition-all flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                <span>Zona Bahaya</span>
            </button>
        </div>

        <!-- ========================================================================= -->
        <!-- TAB 1 CONTENT: UNIFIED PENGATURAN UTAMA (PROFIL + LOGO + TARIF)            -->
        <!-- ========================================================================= -->
        <div id="tab-content-utama" class="tab-content p-6 md:p-8">
            <form action="{{ route('pengaturan.update') }}" method="POST" enctype="multipart/form-data" id="formPengaturanUtama" class="space-y-8">
                @csrf

                <!-- BAGIAN 1: IDENTITAS PROFIL & KONTAK POSKESTREN -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-6">
                    <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0 font-bold">
                            <i class="bi bi-building text-lg"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900">Bagian 1: Identitas Profil &amp; Kontak Poskestren</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Informasi resmi ini dicantumkan pada kop surat rekam medis, struk registrasi, kuitansi kasir, dan surat izin pulang.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="nama_instansi" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Nama Instansi / Pondok Pesantren
                            </label>
                            <input type="text" name="nama_instansi" id="nama_instansi" 
                                   value="{{ old('nama_instansi', $setting->nama_instansi) }}" 
                                   class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-medium">
                        </div>

                        <div>
                            <label for="nama_klinik" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Nama Fasilitas Poskestren / Klinik <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="nama_klinik" id="nama_klinik" required
                                   value="{{ old('nama_klinik', $setting->nama_klinik) }}" 
                                   class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-bold">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="pimpinan" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Nama Kepala / Pimpinan Poskestren
                            </label>
                            <input type="text" name="pimpinan" id="pimpinan" 
                                   value="{{ old('pimpinan', $setting->pimpinan) }}" 
                                   class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        </div>

                        <div>
                            <label for="alamat" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Alamat Lengkap (Jalan, Dusun, RT/RW)
                            </label>
                            <input type="text" name="alamat" id="alamat" 
                                   value="{{ old('alamat', $setting->alamat) }}" 
                                   class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        </div>
                    </div>

                    <!-- Wilayah Administratif -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 pt-2">
                        <div>
                            <label for="kelurahan" class="block text-xs font-bold text-slate-700 mb-1.5">Desa / Kelurahan</label>
                            <input type="text" name="kelurahan" id="kelurahan" 
                                   value="{{ old('kelurahan', $setting->kelurahan) }}" 
                                   class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>
                        <div>
                            <label for="kecamatan" class="block text-xs font-bold text-slate-700 mb-1.5">Kecamatan</label>
                            <input type="text" name="kecamatan" id="kecamatan" 
                                   value="{{ old('kecamatan', $setting->kecamatan) }}" 
                                   class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>
                        <div>
                            <label for="kabupaten" class="block text-xs font-bold text-slate-700 mb-1.5">Kabupaten / Kota</label>
                            <input type="text" name="kabupaten" id="kabupaten" 
                                   value="{{ old('kabupaten', $setting->kabupaten) }}" 
                                   class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>
                        <div>
                            <label for="provinsi" class="block text-xs font-bold text-slate-700 mb-1.5">Provinsi</label>
                            <input type="text" name="provinsi" id="provinsi" 
                                   value="{{ old('provinsi', $setting->provinsi) }}" 
                                   class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>
                    </div>

                    <!-- Kontak & Media -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                        <div>
                            <label for="telepon" class="block text-xs font-bold text-slate-700 mb-1.5">No. Telepon / Hotline WhatsApp</label>
                            <input type="text" name="telepon" id="telepon" 
                                   value="{{ old('telepon', $setting->telepon) }}" 
                                   class="w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>
                        <div>
                            <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">Email Resmi</label>
                            <input type="email" name="email" id="email" 
                                   value="{{ old('email', $setting->email) }}" 
                                   class="w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>
                        <div>
                            <label for="website" class="block text-xs font-bold text-slate-700 mb-1.5">Website / Portal Resmi</label>
                            <input type="text" name="website" id="website" 
                                   value="{{ old('website', $setting->website) }}" 
                                   class="w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>
                    </div>

                    <!-- Layanan Medis & Kontak Darurat TV -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 pt-2">
                        <div>
                            <label for="nomor_darurat" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                                <span>Hotline Darurat TV</span>
                                <span class="text-[10px] text-indigo-600 font-semibold">Header TV</span>
                            </label>
                            <input type="text" name="nomor_darurat" id="nomor_darurat" 
                                   value="{{ old('nomor_darurat', $setting->nomor_darurat) }}" 
                                   placeholder="Contoh: 0812-3456-7890"
                                   class="w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>
                        <div>
                            <label for="jam_layanan" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                                <span>Jam Layanan / Poli</span>
                                <span class="text-[10px] text-slate-400">Jadwal</span>
                            </label>
                            <input type="text" name="jam_layanan" id="jam_layanan" 
                                   value="{{ old('jam_layanan', $setting->jam_layanan) }}" 
                                   placeholder="07.30 - 12.00 | 16.00 - 20.30 WIB"
                                   class="w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>
                        <div>
                            <label for="dokter_pj" class="block text-xs font-bold text-slate-700 mb-1.5">Dokter Penanggung Jawab</label>
                            <input type="text" name="dokter_pj" id="dokter_pj" 
                                   value="{{ old('dokter_pj', $setting->dokter_pj) }}" 
                                   placeholder="dr. H. Nama Dokter, Sp.A"
                                   class="w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>
                        <div>
                            <label for="sip_dokter" class="block text-xs font-bold text-slate-700 mb-1.5">No. SIP Dokter PJ</label>
                            <input type="text" name="sip_dokter" id="sip_dokter" 
                                   value="{{ old('sip_dokter', $setting->sip_dokter) }}" 
                                   placeholder="SIP.446/123/432.302/2026"
                                   class="w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                        </div>
                    </div>
                </div>

                <!-- BAGIAN 2: LOGO & BRANDING CETAK -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-6">
                    <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0 font-bold">
                            <i class="bi bi-image text-lg"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900">Bagian 2: Logo &amp; Branding Cetak</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Kelola file lambang resmi dan opsi penampilannya pada header dokumen surat dan bukti pembayaran.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Uploader Logo -->
                        <div class="p-5 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-4">
                            <span class="text-xs font-bold text-slate-800 block">Logo Resmi Poskestren / Pesantren</span>
                            
                            <div class="flex items-center gap-4">
                                <div class="w-20 h-20 rounded-2xl bg-white border border-slate-200 p-2 flex items-center justify-center overflow-hidden flex-shrink-0 shadow-sm">
                                    <img id="logo-preview-img" 
                                         src="{{ $setting->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($setting->logo) ? \Illuminate\Support\Facades\Storage::url($setting->logo) : '' }}" 
                                         alt="Preview Logo" 
                                         class="max-h-full max-w-full object-contain {{ $setting->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($setting->logo) ? '' : 'hidden' }}">
                                    <div id="logo-placeholder" class="text-center text-slate-400 {{ $setting->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($setting->logo) ? 'hidden' : '' }}">
                                        <i class="bi bi-file-image text-2xl"></i>
                                        <span class="text-[9px] block font-semibold mt-0.5">No Logo</span>
                                    </div>
                                </div>
                                <div class="flex-1 space-y-2">
                                    <input type="file" name="logo" id="logo-input" accept="image/png,image/jpeg,image/jpg,image/webp,image/svg+xml"
                                           onchange="previewFile(this, 'logo-preview-img', 'logo-placeholder')"
                                           class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 file:cursor-pointer file:transition-all">
                                    <p class="text-[11px] text-slate-400">Format PNG, JPG, atau WebP (Maksimal 2MB). Disarankan berlatar belakang transparan.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Opsi Tampilan Kop & Favicon -->
                        <div class="space-y-4">
                            <!-- Toggle Checkbox Tampilkan Logo Kop -->
                            <div class="p-4 rounded-2xl border border-blue-200 bg-blue-50/40 flex items-start gap-3.5">
                                <input type="checkbox" name="tampilkan_logo_kop" id="tampilkan_logo_kop" value="1" 
                                       {{ old('tampilkan_logo_kop', $setting->tampilkan_logo_kop) ? 'checked' : '' }} 
                                       class="mt-1 w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500 cursor-pointer">
                                <div>
                                    <label for="tampilkan_logo_kop" class="text-xs font-bold text-slate-900 cursor-pointer flex items-center gap-1.5">
                                        <span>Tampilkan logo pada kop struk &amp; surat resmi</span>
                                        <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-blue-200 text-blue-800">Direkomendasikan</span>
                                    </label>
                                    <p class="text-[11px] text-slate-600 mt-1 leading-relaxed">
                                        Jika diaktifkan, logo resmi akan otomatis dicetak pada lembar nomor antrean, lembar rekam medis, surat izin rujukan/pulang sakit, dan kuitansi kasir.
                                    </p>
                                </div>
                            </div>

                            <!-- Upload Favicon (Optional) -->
                            <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/50 flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-white border border-slate-200 flex items-center justify-center overflow-hidden flex-shrink-0">
                                        @if($setting->favicon && \Illuminate\Support\Facades\Storage::disk('public')->exists($setting->favicon))
                                            <img src="{{ \Illuminate\Support\Facades\Storage::url($setting->favicon) }}" alt="Favicon" class="w-5 h-5 object-contain">
                                        @else
                                            <i class="bi bi-browser-chrome text-slate-400"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <span class="text-xs font-bold text-slate-800 block">Favicon Tab Browser</span>
                                        <span class="text-[10px] text-slate-400">File icon tab (.ico / .png maks 1MB)</span>
                                    </div>
                                </div>
                                <input type="file" name="favicon" accept=".ico,image/png,image/svg+xml,image/x-icon" 
                                       class="text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-slate-200 file:text-slate-700 hover:file:bg-slate-300 file:cursor-pointer">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BAGIAN 3: KONFIGURASI TARIF LAYANAN DASAR & CETAK -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-6">
                    <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0 font-bold">
                            <i class="bi bi-cash-stack text-lg"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900">Bagian 3: Konfigurasi Tarif Layanan Dasar &amp; Cetak</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Biaya bawaan standar yang otomatis diterapkan pada registrasi pasien baru, penerbitan surat medis, dan tarif kamar rawat inap.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <!-- Biaya Pendaftaran Default -->
                        <div class="p-5 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs">
                                    Rp
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-slate-900">Biaya Pendaftaran Default</h4>
                                    <span class="text-[10px] text-slate-400">Registrasi pasien baru</span>
                                </div>
                            </div>
                            <div class="relative">
                                <span class="absolute left-3.5 top-2.5 text-xs font-bold text-slate-400">Rp</span>
                                <input type="number" step="100" min="0" name="biaya_pendaftaran" id="biaya_pendaftaran" 
                                       value="{{ old('biaya_pendaftaran', (float)$setting->biaya_pendaftaran) }}" 
                                       class="w-full pl-10 pr-3.5 py-2.5 text-sm font-black font-mono bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-900">
                            </div>
                            <p class="text-[11px] text-slate-500">Tarif standar pendaftaran: Rp 3.000,- (Diatur 0 jika pelayanan registrasi gratis).</p>
                        </div>

                        <!-- Biaya Penerbitan Surat Mandiri -->
                        <div class="p-5 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs">
                                    Rp
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-slate-900">Biaya Penerbitan Surat Mandiri</h4>
                                    <span class="text-[10px] text-slate-400">Surat izin sakit / rujukan</span>
                                </div>
                            </div>
                            <div class="relative">
                                <span class="absolute left-3.5 top-2.5 text-xs font-bold text-slate-400">Rp</span>
                                <input type="number" step="100" min="0" name="biaya_surat" id="biaya_surat" 
                                       value="{{ old('biaya_surat', (float)$setting->biaya_surat) }}" 
                                       class="w-full pl-10 pr-3.5 py-2.5 text-sm font-black font-mono bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500 text-slate-900">
                            </div>
                            <p class="text-[11px] text-slate-500">Tarif cetak surat izin pulang santri / surat rujukan (Default: Rp 5.000,-).</p>
                        </div>

                        <!-- Tarif Dasar Rawat Inap per Hari / Malam -->
                        <div class="p-5 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center font-bold text-xs">
                                    Rp
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-slate-900">Tarif Dasar Rawat Inap / Hari</h4>
                                    <span class="text-[10px] text-slate-400">Per 24 jam perawatan</span>
                                </div>
                            </div>
                            <div class="relative">
                                <span class="absolute left-3.5 top-2.5 text-xs font-bold text-slate-400">Rp</span>
                                <input type="number" step="100" min="0" name="biaya_rawat_inap" id="biaya_rawat_inap" 
                                       value="{{ old('biaya_rawat_inap', (float)($setting->biaya_rawat_inap ?? 20000.00)) }}" 
                                       class="w-full pl-10 pr-3.5 py-2.5 text-sm font-black font-mono bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 text-slate-900">
                            </div>
                            <p class="text-[11px] text-slate-500">Tarif dasar harian kamar mondok santri di poskestren (Default: Rp 20.000,-).</p>
                        </div>
                    </div>
                </div>

                <!-- Banner Cepat ke Pengaturan TV Ruang Tunggu -->
                <div class="p-5 rounded-2xl bg-gradient-to-r from-indigo-50/80 via-blue-50/50 to-slate-50 border border-indigo-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-600 text-white flex items-center justify-center shadow-md shadow-indigo-600/20 shrink-0">
                            <i class="bi bi-tv text-xl"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h4 class="text-xs font-extrabold text-slate-900">Kelola Layar Monitor TV &amp; Display Antrean</h4>
                                <span class="px-2 py-0.5 rounded text-[9px] font-black bg-indigo-100 text-indigo-700 uppercase">Ruang Tunggu</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">Sesuaikan teks pengumuman bergerak (running text marquee), video YouTube edukasi kesehatan santri, dan kontak darurat TV.</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" onclick="switchSettingTab('tv')" class="px-4 py-2 rounded-xl bg-white border border-indigo-200 text-indigo-700 hover:bg-indigo-50 text-xs font-bold transition shadow-xs flex items-center gap-1.5 cursor-pointer">
                            <span>Buka Pengaturan TV</span>
                            <i class="bi bi-arrow-right"></i>
                        </button>
                        <a href="{{ route('display-antrean') }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition shadow-xs flex items-center gap-1.5" title="Buka Layar Monitor TV Publik">
                            <i class="bi bi-box-arrow-up-right text-[11px]"></i>
                            <span>Layar TV</span>
                        </a>
                    </div>
                </div>

                <!-- UNIFIED ACTION BUTTON (SIMPAN SEMUA PENGATURAN) -->
                <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="text-xs text-slate-500 flex items-center gap-2">
                        <i class="bi bi-shield-check text-emerald-600 text-base"></i>
                        <span>Seluruh perubahan profil, logo, dan tarif dasar akan diterapkan seketika pada sistem.</span>
                    </div>
                    <button type="submit" id="btnSimpanSemuaPengaturan" 
                            class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-lg shadow-blue-500/25 transition-all flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Simpan Semua Pengaturan</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- ========================================================================= -->
        <!-- TAB 2 CONTENT: PENGATURAN LAYAR MONITOR TV & DISPLAY ANTREAN PUBLIK       -->
        <!-- ========================================================================= -->
        <div id="tab-content-tv" class="tab-content p-6 md:p-8 space-y-8 hidden">
            
            <!-- Hero Header Pengaturan TV: Studio Kontrol Siaran Display Publik -->
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 border border-slate-800 p-6 md:p-7 text-white shadow-xl">
                <!-- Background decorative glowing shapes -->
                <div class="absolute -right-10 -top-10 w-60 h-60 bg-indigo-500/15 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -left-10 -bottom-10 w-60 h-60 bg-blue-500/15 rounded-full blur-3xl pointer-events-none"></div>
                
                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 rounded-2xl bg-indigo-600/25 border border-indigo-400/30 text-indigo-400 flex items-center justify-center flex-shrink-0 shadow-lg shadow-indigo-600/20">
                            <i class="bi bi-tv text-2xl"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <h3 class="text-lg sm:text-xl font-black tracking-tight text-white">Pusat Kendali Layar Monitor TV Ruang Tunggu</h3>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 flex items-center gap-1.5 shadow-xs">
                                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                    <span>Live Sync Publik</span>
                                </span>
                            </div>
                            <p class="text-xs text-slate-300 mt-1.5 leading-relaxed max-w-2xl">
                                Kelola siaran visual monitor TV ruang tunggu santri. Perubahan teks pengumuman berjalan (<span class="text-indigo-300 font-semibold">Warta Klinik</span>), video YouTube edukasi kesehatan, dan kontak hotline darurat langsung tersinkronisasi seketika di layar display.
                            </p>
                        </div>
                    </div>

                    <!-- Quick Action Buttons -->
                    <div class="flex items-center gap-2.5 flex-wrap flex-shrink-0">
                        <button type="button" onclick="copyTvDisplayUrl()" 
                                id="btn-copy-tv-url"
                                class="px-3.5 py-2.5 rounded-xl bg-slate-800/90 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-semibold transition-all flex items-center gap-2 shadow-sm cursor-pointer active:scale-95">
                            <i class="bi bi-clipboard text-slate-400"></i>
                            <span id="label-copy-tv-url">Salin URL TV</span>
                        </button>

                        <a href="{{ route('display-antrean') }}" target="_blank" 
                           class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white text-xs font-bold transition-all flex items-center gap-2 shadow-lg shadow-blue-600/30 active:scale-95">
                            <i class="bi bi-display"></i>
                            <span>Buka Layar Monitor TV</span>
                            <i class="bi bi-box-arrow-up-right text-[10px] opacity-80"></i>
                        </a>
                    </div>
                </div>

                <!-- Status Strip Bar -->
                <div class="mt-6 pt-4 border-t border-slate-800/80 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        <span class="text-slate-400">Display:</span>
                        <strong class="text-white font-mono">Publik &amp; Realtime</strong>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-indigo-400"></span>
                        <span class="text-slate-400">Layout:</span>
                        <strong class="text-white font-mono">4 Jalur Pelayanan</strong>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-purple-400"></span>
                        <span class="text-slate-400">Audio:</span>
                        <strong class="text-white font-mono">Bel &amp; Text-to-Speech</strong>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                        <span class="text-slate-400">Mode:</span>
                        <strong class="text-white font-mono">Smart TV / Kiosk</strong>
                    </div>
                </div>
            </div>

            <!-- Mini Visual Layout Preview Banner -->
            <div class="p-4 rounded-2xl bg-gradient-to-r from-slate-50 via-indigo-50/30 to-blue-50/20 border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold shrink-0">
                        <i class="bi bi-grid-1x2-fill text-lg"></i>
                    </div>
                    <div>
                        <h4 class="text-xs font-black uppercase tracking-wider text-slate-800">Struktur Display TV Saat Ini</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">Tampilan monitor TV tersinkronisasi otomatis dengan 4 status loket pelayanan terpadu:</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">
                        🟣 Pelayanan Apotek
                    </span>
                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                        🔵 Loket Pembayaran
                    </span>
                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                        🟢 Pemeriksaan Medis
                    </span>
                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-300">
                        ⚪ Daftar Tunggu Pasien
                    </span>
                </div>
            </div>

            <!-- Form Pengaturan TV -->
            <form action="{{ route('pengaturan.update') }}" method="POST" id="formPengaturanTv" class="space-y-8">
                @csrf
                <input type="hidden" name="tab" value="tv">
                <input type="hidden" name="nama_klinik" value="{{ $setting->nama_klinik }}">
                <input type="hidden" name="nama_instansi" value="{{ $setting->nama_instansi }}">
                <input type="hidden" name="alamat" value="{{ $setting->alamat }}">
                <input type="hidden" name="telepon" value="{{ $setting->telepon }}">
                <input type="hidden" name="email" value="{{ $setting->email }}">
                <input type="hidden" name="website" value="{{ $setting->website }}">
                <input type="hidden" name="pimpinan" value="{{ $setting->pimpinan }}">
                <input type="hidden" name="biaya_pendaftaran" value="{{ (float)$setting->biaya_pendaftaran }}">
                <input type="hidden" name="biaya_surat" value="{{ (float)$setting->biaya_surat }}">
                <input type="hidden" name="biaya_rawat_inap" value="{{ (float)$setting->biaya_rawat_inap }}">
                <input type="hidden" name="tampilkan_logo_kop" value="{{ $setting->tampilkan_logo_kop ? '1' : '0' }}">

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    
                    <!-- ========================================================================= -->
                    <!-- KOLOM KIRI (7 SPAN): RUNNING TEXT & PARAMETER KONTAK TV                   -->
                    <!-- ========================================================================= -->
                    <div class="lg:col-span-7 space-y-6">
                        
                        <!-- CARD 1: RUNNING TEXT MARQUEE (WARTA KLINIK) -->
                        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 hover:shadow-md transition">
                            <div class="flex items-center justify-between pb-3.5 border-b border-slate-100">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                                        <i class="bi bi-chat-left-text-fill text-lg"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-extrabold text-slate-900">Teks Pengumuman Berjalan (Warta Klinik)</h4>
                                        <p class="text-xs text-slate-500">Pesan teks bergerak pada bilah footer paling bawah monitor TV</p>
                                    </div>
                                </div>
                                <span id="tv-running-counter" class="text-[11px] font-bold text-slate-500 font-mono px-2.5 py-1 rounded-lg bg-slate-100 border border-slate-200 shadow-2xs">
                                    0 Karakter
                                </span>
                            </div>

                            <div>
                                <label for="running_text_tv" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                                    <span>Isi Naskah Pesan Teks TV</span>
                                    <span class="text-[10px] text-slate-400">Maks. 2000 Karakter</span>
                                </label>
                                <textarea name="running_text_tv" id="running_text_tv" rows="3" 
                                          placeholder="Contoh: ✦ Selamat datang di Poskestren {{ $setting->nama_klinik }}, Sehat Santrinya, Berkah Pesantrennya ✦ Harap tertib selama antrean..." 
                                          class="w-full px-4 py-3 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-medium leading-relaxed resize-y">{{ old('running_text_tv', $setting->running_text_tv) }}</textarea>
                                <p class="text-[11px] text-slate-400 mt-1.5 flex items-center gap-1.5">
                                    <i class="bi bi-info-circle text-blue-500"></i>
                                    <span>Gunakan simbol pemisah seperti <strong class="text-slate-600">✦</strong> atau <strong class="text-slate-600">|</strong> agar tiap butir pengumuman terbaca rapi.</span>
                                </p>
                            </div>

                            <!-- Preset Template Chips -->
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                        Klik Tambah Template Cepat:
                                    </span>
                                    <button type="button" onclick="clearTvRunningText()" 
                                            class="text-[11px] font-bold text-rose-600 hover:text-rose-700 hover:underline cursor-pointer flex items-center gap-1">
                                        <i class="bi bi-trash3 text-[10px]"></i>
                                        <span>Kosongkan Naskah</span>
                                    </button>
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <button type="button" onclick="appendTvRunningText('✦ Selamat datang di Poskestren {{ $setting->nama_klinik }}, Sehat Santrinya, Berkah Pesantrennya')" 
                                            class="px-2.5 py-1 text-[11px] font-semibold bg-slate-50 hover:bg-blue-50 hover:text-blue-700 border border-slate-200 rounded-lg transition-all cursor-pointer">
                                        🕌 Sambutan Poskestren
                                    </button>
                                    <button type="button" onclick="appendTvRunningText('✦ Harap tenang dan tertib selama menunggu giliran panggilan di ruang tunggu')" 
                                            class="px-2.5 py-1 text-[11px] font-semibold bg-slate-50 hover:bg-blue-50 hover:text-blue-700 border border-slate-200 rounded-lg transition-all cursor-pointer">
                                        ⏳ Tertib Antrean
                                    </button>
                                    <button type="button" onclick="appendTvRunningText('✦ Cuci tangan pakai sabun atau hand sanitizer sebelum dan sesudah masuk ruang periksa')" 
                                            class="px-2.5 py-1 text-[11px] font-semibold bg-slate-50 hover:bg-blue-50 hover:text-blue-700 border border-slate-200 rounded-lg transition-all cursor-pointer">
                                        🧼 PHBS Cuci Tangan
                                    </button>
                                    <button type="button" onclick="appendTvRunningText('✦ &quot;Mukmin yang kuat lebih baik dan lebih dicintai Allah daripada mukmin yang lemah&quot; (HR. Muslim)')" 
                                            class="px-2.5 py-1 text-[11px] font-semibold bg-slate-50 hover:bg-blue-50 hover:text-blue-700 border border-slate-200 rounded-lg transition-all cursor-pointer">
                                        📖 Hadits Mukmin Kuat
                                    </button>
                                    <button type="button" onclick="appendTvRunningText('✦ Jika nomor antrean Anda terlewat, silakan melapor ke meja petugas Front Office')" 
                                            class="px-2.5 py-1 text-[11px] font-semibold bg-slate-50 hover:bg-blue-50 hover:text-blue-700 border border-slate-200 rounded-lg transition-all cursor-pointer">
                                        ℹ️ Antrean Terlewat
                                    </button>
                                    <button type="button" onclick="restoreDefaultTvRunningText()" 
                                            class="px-2.5 py-1 text-[11px] font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 rounded-lg transition-all cursor-pointer">
                                        🔄 Pulihkan Standar
                                    </button>
                                </div>
                            </div>

                            <!-- Live TV Marquee Preview Box -->
                            <div class="pt-2">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                        Simulasi Tampilan Footer Marquee TV:
                                    </span>
                                    <span class="text-[10px] font-bold text-slate-500 font-mono px-2 py-0.5 rounded bg-slate-100">
                                        Kecepatan: 65 Detik / Putaran
                                    </span>
                                </div>
                                <div class="rounded-2xl border-2 border-slate-800 bg-slate-950 p-3 flex items-center gap-3 overflow-hidden shadow-md">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-[10px] font-black bg-blue-600 text-white uppercase tracking-wider shrink-0 shadow-sm">
                                        <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                                        WARTA KLINIK
                                    </span>
                                    <div class="overflow-hidden flex-1">
                                        <div id="tv-marquee-preview" class="animate-tv-marquee text-xs font-semibold text-slate-200">
                                            ✦ {{ old('running_text_tv', $setting->running_text_tv) ?: 'Selamat datang di Poskestren ' . ($setting->nama_klinik ?? 'SantriSehat') . ', Sehat Santrinya, Berkah Pesantrennya ✦ Harap tertib selama antrean' }}
                                        </div>
                                    </div>
                                    <span class="hidden sm:inline-block text-[9px] font-bold text-slate-500 font-mono px-2 py-0.5 rounded bg-slate-900 border border-slate-800 shrink-0">
                                        Footer Monitor TV
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- CARD 2: PARAMETER INFORMASI & KONTAK DARURAT TV -->
                        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 hover:shadow-md transition">
                            <div class="flex items-center gap-3 pb-3.5 border-b border-slate-100">
                                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold">
                                    <i class="bi bi-telephone-inbound-fill text-lg"></i>
                                </div>
                                <div>
                                    <h4 class="text-sm font-extrabold text-slate-900">Kontak Darurat &amp; Jadwal Pelayanan Medis</h4>
                                    <p class="text-xs text-slate-500">Informasi ini dicantumkan pada header atas dan kartu info layar monitor TV</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="tv_nomor_darurat" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                                        <span>No. Hotline Darurat</span>
                                        <span class="text-[10px] font-bold text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded">Header Kanan TV</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute left-3.5 top-2.5 text-slate-400">
                                            <i class="bi bi-telephone text-xs"></i>
                                        </span>
                                        <input type="text" name="nomor_darurat" id="tv_nomor_darurat" 
                                               value="{{ old('nomor_darurat', $setting->nomor_darurat) }}" 
                                               placeholder="Contoh: 0812-3456-7890 / 0324-123456" 
                                               class="w-full pl-9 pr-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-600 transition-all font-mono">
                                    </div>
                                    <span class="text-[11px] text-slate-400 mt-1 block">Tampil mencolok pada header TV untuk panggilan darurat santri sakit.</span>
                                </div>

                                <div>
                                    <label for="tv_jam_layanan" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                                        <span>Jam Operasional Pelayanan</span>
                                        <span class="text-[10px] text-slate-400">Jadwal Buka</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute left-3.5 top-2.5 text-slate-400">
                                            <i class="bi bi-clock text-xs"></i>
                                        </span>
                                        <input type="text" name="jam_layanan" id="tv_jam_layanan" 
                                               value="{{ old('jam_layanan', $setting->jam_layanan) }}" 
                                               placeholder="Pagi: 07.30 - 12.00 | Sore: 16.00 - 20.30 WIB" 
                                               class="w-full pl-9 pr-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-600 transition-all font-medium">
                                    </div>
                                    <span class="text-[11px] text-slate-400 mt-1 block">Jadwal buka pelayanan poskestren bagi santri pondok.</span>
                                </div>

                                <div>
                                    <label for="tv_dokter_pj" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Dokter Penanggung Jawab Medis
                                    </label>
                                    <div class="relative">
                                        <span class="absolute left-3.5 top-2.5 text-slate-400">
                                            <i class="bi bi-person-badge text-xs"></i>
                                        </span>
                                        <input type="text" name="dokter_pj" id="tv_dokter_pj" 
                                               value="{{ old('dokter_pj', $setting->dokter_pj) }}" 
                                               placeholder="dr. H. Nama Dokter, Sp.A" 
                                               class="w-full pl-9 pr-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-600 transition-all font-medium">
                                    </div>
                                </div>

                                <div>
                                    <label for="tv_sip_dokter" class="block text-xs font-bold text-slate-700 mb-1.5">
                                        Nomor SIP Dokter PJ
                                    </label>
                                    <div class="relative">
                                        <span class="absolute left-3.5 top-2.5 text-slate-400">
                                            <i class="bi bi-file-earmark-medical text-xs"></i>
                                        </span>
                                        <input type="text" name="sip_dokter" id="tv_sip_dokter" 
                                               value="{{ old('sip_dokter', $setting->sip_dokter) }}" 
                                               placeholder="SIP.446/123/432.302/2026" 
                                               class="w-full pl-9 pr-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500/20 focus:border-purple-600 transition-all font-mono">
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- ========================================================================= -->
                    <!-- KOLOM KANAN (5 SPAN): VIDEO EDUKASI & PETUNJUK KIOSK TV                   -->
                    <!-- ========================================================================= -->
                    <div class="lg:col-span-5 space-y-6">
                        
                        <!-- CARD 3: VIDEO YOUTUBE EDUKASI SANTRI -->
                        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 hover:shadow-md transition">
                            <div class="flex items-center justify-between pb-3.5 border-b border-slate-100">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold">
                                        <i class="bi bi-youtube text-lg"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-extrabold text-slate-900">Video Edukasi Santri (YouTube)</h4>
                                        <p class="text-xs text-slate-500">Diputar berulang (auto-loop &amp; mute) di panel kiri monitor TV</p>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-black bg-rose-100 text-rose-800 uppercase tracking-wider">
                                    16:9 HD
                                </span>
                            </div>

                            <div>
                                <label for="tv_video_add_input" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
                                    <span>Tambah Link Video YouTube ke Daftar Putar</span>
                                    <span class="text-[10px] text-slate-400">Auto-Next &amp; Auto-Replay</span>
                                </label>
                                <textarea name="video_url_tv" id="video_url_tv" class="hidden">{{ old('video_url_tv', $setting->video_url_tv) }}</textarea>
                                <div class="flex items-center gap-2">
                                    <div class="relative flex-1">
                                        <span class="absolute left-3.5 top-2.5 text-slate-400">
                                            <i class="bi bi-link-45deg text-base"></i>
                                        </span>
                                        <input type="text" id="tv_video_add_input"
                                               placeholder="Tempel URL YouTube atau 11 digit ID video..."
                                               onkeydown="if(event.key==='Enter'){event.preventDefault();addTvVideoLink();}"
                                               class="w-full pl-9 pr-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-600 transition-all font-mono">
                                    </div>
                                    <button type="button" onclick="addTvVideoLink()"
                                            class="px-3.5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition shrink-0 cursor-pointer inline-flex items-center gap-1.5">
                                        <i class="bi bi-plus-lg"></i>
                                        <span>Tambah</span>
                                    </button>
                                </div>
                                <p id="tv-video-error" class="hidden text-[11px] text-rose-600 font-semibold mt-1.5"></p>
                                <p class="text-[11px] text-slate-400 mt-1.5">Tambahkan satu atau beberapa link YouTube (URL lengkap / Shorts / 11 digit ID). Video diputar berurutan otomatis (<strong class="text-slate-600">Auto-Next</strong>) dan mengulang dari awal (<strong class="text-slate-600">Auto-Replay</strong>).</p>
                            </div>

                            <!-- Daftar Putar (Playlist) Video TV -->
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                        Daftar Putar Video TV (<span id="tv-playlist-count">0</span>)
                                    </span>
                                    <button type="button" onclick="clearTvPlaylist()" class="text-[10px] font-semibold text-rose-600 hover:text-rose-700 hover:underline cursor-pointer">
                                        Kosongkan Daftar
                                    </button>
                                </div>
                                <div id="tv-playlist-container" class="space-y-2 max-h-56 overflow-y-auto pr-1">
                                    <!-- Diisi otomatis oleh JavaScript -->
                                </div>
                            </div>

                            <!-- Interactive Video Player Preview -->
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                        Pratinjau Pemutar Video TV:
                                    </span>
                                    <span class="text-[10px] font-bold text-emerald-600 flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        Siaga Loop
                                    </span>
                                </div>
                                <div class="relative w-full rounded-2xl overflow-hidden bg-slate-950 aspect-video flex items-center justify-center border-2 border-slate-800 shadow-md">
                                    @php
                                        $previewUrl = $setting->video_url_tv;
                                        $previewId = 'MzuKOouEHnM';
                                        if ($previewUrl) {
                                            if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=))([\w-]{11})/', $previewUrl, $m)) {
                                                $previewId = $m[1];
                                            } elseif (strlen(trim($previewUrl)) === 11) {
                                                $previewId = trim($previewUrl);
                                            }
                                        }
                                    @endphp
                                    <iframe id="tv-video-iframe-preview" 
                                            class="w-full h-full absolute inset-0"
                                            src="https://www.youtube-nocookie.com/embed/{{ $previewId }}?autoplay=0&mute=1&controls=1&loop=1&playlist={{ $previewId }}" 
                                            title="Pratinjau Video TV Edukasi" 
                                            frameborder="0" 
                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                            allowfullscreen>
                                    </iframe>
                                    <div class="absolute bottom-2.5 right-2.5 pointer-events-none z-10 px-2.5 py-1 rounded-md bg-slate-950/85 backdrop-blur-sm text-[9px] font-bold text-white shadow-xs border border-slate-700/50">
                                        Di TV: Otomatis Mute &amp; Loop
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- CARD 4: PETUNJUK OPERASIONAL DISPLAY MONITOR TV -->
                        <div class="bg-gradient-to-br from-slate-50 via-indigo-50/30 to-slate-100 rounded-2xl border border-slate-200 p-5 space-y-4 shadow-sm">
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-2">
                                <i class="bi bi-info-circle-fill text-indigo-600"></i>
                                <span>Panduan Kiosk TV Ruang Tunggu</span>
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="p-3 bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                                    <div class="text-xs font-extrabold text-slate-900 flex items-center gap-1.5 mb-1">
                                        <i class="bi bi-arrows-fullscreen text-blue-600"></i>
                                        <span>Layar Penuh (F11)</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 leading-relaxed">
                                        Tekan <strong>F11</strong> pada keyboard TV / mini PC untuk mode fullscreen tanpa taskbar browser.
                                    </p>
                                </div>
                                <div class="p-3 bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                                    <div class="text-xs font-extrabold text-slate-900 flex items-center gap-1.5 mb-1">
                                        <i class="bi bi-volume-up-fill text-emerald-600"></i>
                                        <span>Aktifkan Suara</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 leading-relaxed">
                                        Klik sekali tombol suara pada layar TV agar nada bel ding-dong dan panggilan otomatis aktif.
                                    </p>
                                </div>
                                <div class="p-3 bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                                    <div class="text-xs font-extrabold text-slate-900 flex items-center gap-1.5 mb-1">
                                        <i class="bi bi-shield-check text-purple-600"></i>
                                        <span>Akses Publik</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 leading-relaxed">
                                        Halaman display TV dapat dibuka langsung di Smart TV tanpa memerlukan login akun staf.
                                    </p>
                                </div>
                                <div class="p-3 bg-white rounded-xl border border-slate-200/80 shadow-2xs">
                                    <div class="text-xs font-extrabold text-slate-900 flex items-center gap-1.5 mb-1">
                                        <i class="bi bi-arrow-repeat text-indigo-600"></i>
                                        <span>Auto-Sync Realtime</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 leading-relaxed">
                                        Display TV menggunakan polling real-time untuk mendeteksi panggilan antrean tanpa perlu refresh manual.
                                    </p>
                                </div>
                            </div>
                        </div>

                    </div>

                </div>

                <!-- ACTION FOOTER: SIMPAN PENGATURAN TV -->
                <div class="pt-5 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="text-xs text-slate-500 flex items-center gap-2">
                        <i class="bi bi-broadcast text-indigo-600 text-base"></i>
                        <span>Seluruh konfigurasi TV akan seketika diterapkan pada bilah marquee dan pemutar video layar TV.</span>
                    </div>

                    <div class="flex items-center gap-3">
                        <a href="{{ route('display-antrean') }}" target="_blank" 
                           class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                            <i class="bi bi-box-arrow-up-right"></i>
                            <span>Buka Layar TV</span>
                        </a>

                        <button type="submit" id="btnSimpanPengaturanTv" 
                                class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white text-xs font-bold shadow-lg shadow-indigo-500/25 transition-all flex items-center justify-center gap-2 cursor-pointer active:scale-95">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Simpan Pengaturan TV</span>
                        </button>
                    </div>
                </div>

            </form>

        </div>

        <!-- ========================================================================= -->
        <!-- TAB 3 CONTENT: HAK AKSES PERAN PENGGUNA                                    -->
        <!-- ========================================================================= -->
        <div id="tab-content-roles" class="p-6 md:p-8 tab-content space-y-6 hidden">
            <div class="p-5 md:p-6 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-white text-blue-600 flex items-center justify-center flex-shrink-0 shadow-sm border border-slate-200">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-base font-extrabold text-slate-900">Matriks Hak Akses Modul Berdasarkan Peran (Role RBAC)</h3>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800 uppercase tracking-wider">Keamanan Sistem</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Konfigurasi fleksibel untuk menentukan modul pelayanan mana saja yang dapat dibuka oleh staf sesuai perannya. 
                            <strong>Catatan:</strong> Peran <code class="text-blue-700 bg-blue-50 px-1 py-0.5 rounded font-mono font-bold">ADMIN</code> memiliki akses penuh tak terbatas secara permanen.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-shrink-0">
                    <form action="{{ route('pengaturan.update-roles') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin mengembalikan seluruh hak akses modul ke standar bawaan sistem?');">
                        @csrf
                        <input type="hidden" name="reset_defaults" value="1">
                        <button type="submit" class="px-3.5 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-white hover:bg-slate-100 border border-slate-200 rounded-xl transition-all shadow-sm flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span>Reset Bawaan Sistem</span>
                        </button>
                    </form>
                </div>
            </div>

            <form action="{{ route('pengaturan.update-roles') }}" method="POST" class="space-y-6">
                @csrf

                <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-700">
                                <th class="py-3.5 px-4 font-bold uppercase tracking-wider text-[11px] min-w-[220px]">Modul / Fitur Pelayanan</th>
                                <th class="py-3.5 px-3 font-bold uppercase tracking-wider text-[11px] text-center w-28 bg-slate-100/70 text-slate-800">
                                    <div class="flex flex-col items-center">
                                        <span>ADMIN</span>
                                        <span class="text-[9px] font-normal text-slate-400">Full Access</span>
                                    </div>
                                </th>
                                @foreach($configurableRoles as $roleKey => $roleLabel)
                                    <th class="py-3.5 px-3 font-bold uppercase tracking-wider text-[11px] text-center w-28">
                                        <div class="flex flex-col items-center">
                                            <span>{{ $roleKey }}</span>
                                            <button type="button" onclick="toggleColumnRoles('{{ $roleKey }}')" class="text-[10px] text-blue-600 hover:underline font-normal mt-0.5">
                                                Toggle Semua
                                            </button>
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($modules as $moduleKey => $module)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-900 flex items-center gap-2">
                                            <span>{{ $module['label'] }}</span>
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-slate-100 text-slate-500 uppercase">{{ $module['category'] }}</span>
                                        </div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">{{ $module['description'] }}</div>
                                    </td>
                                    <td class="py-3 px-3 text-center bg-slate-50/50">
                                        <div class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-100 text-emerald-600 font-bold" title="Admin memiliki akses penuh secara permanen">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </div>
                                    </td>
                                    @foreach($configurableRoles as $roleKey => $roleLabel)
                                        @php
                                            $allowed = in_array($roleKey, $rolePermissions[$moduleKey] ?? [], true);
                                        @endphp
                                        <td class="py-3 px-3 text-center">
                                            <label class="inline-flex items-center justify-center cursor-pointer p-1">
                                                <input type="checkbox" 
                                                       name="role_permissions[{{ $moduleKey }}][]" 
                                                       value="{{ $roleKey }}" 
                                                       data-role-col="{{ $roleKey }}"
                                                       {{ $allowed ? 'checked' : '' }}
                                                       class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500 cursor-pointer">
                                            </label>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-4 border-t border-slate-200">
                    <div class="text-xs text-slate-500">
                        <i class="bi bi-info-circle text-blue-500 mr-1"></i>
                        Perubahan hak akses peran langsung diterapkan seketika pada menu navigasi sidebar dan middleware URL.
                    </div>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition-all flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Simpan Matriks Hak Akses Role</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- ========================================================================= -->
        <!-- TAB 3 CONTENT: LOG PEMANTAUAN (AUDIT TRAIL)                                -->
        <!-- ========================================================================= -->
        <div id="tab-content-logs" class="p-6 md:p-8 tab-content space-y-6 hidden">
            <div class="p-5 md:p-6 rounded-2xl bg-slate-100/80 border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-white text-blue-600 flex items-center justify-center flex-shrink-0 shadow-sm border border-slate-200">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-base font-extrabold text-slate-900">Log Pemantauan Aktivitas Sistem (Audit Trail)</h3>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800 uppercase tracking-wider">Keamanan &amp; Audit</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Merekam jejak kronologis setiap aktivitas login, perubahan data pelayanan medis, transaksi kasir, farmasi, hingga konfigurasi pengaturan oleh seluruh pengguna sistem.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-shrink-0">
                    <button type="button" onclick="openClearLogsModal()" class="px-3.5 py-2 text-xs font-semibold text-rose-600 hover:text-rose-700 bg-white hover:bg-rose-50 border border-slate-200 hover:border-rose-300 rounded-xl transition-all shadow-sm flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        <span>Bersihkan Log</span>
                    </button>
                </div>
            </div>

            <!-- Filter & Pencarian Log -->
            <form action="{{ route('pengaturan.index') }}" method="GET" data-live-search data-live-target="#pengaturan-logs-container" class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 flex flex-wrap items-center justify-between gap-3">
                <input type="hidden" name="tab" value="logs">

                <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-[280px]">
                    <div class="relative flex-1 min-w-[200px]">
                        <span class="absolute left-3 top-2.5 text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, username, aktivitas, IP..." 
                               class="w-full pl-9 pr-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600">
                    </div>

                    <select name="modul" class="text-xs bg-white border border-slate-200 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 text-slate-700">
                        <option value="ALL">Semua Modul</option>
                        <option value="AUTH" {{ request('modul') === 'AUTH' ? 'selected' : '' }}>AUTH (Login/Logout)</option>
                        <option value="PENDAFTARAN" {{ request('modul') === 'PENDAFTARAN' ? 'selected' : '' }}>Pendaftaran Pasien</option>
                        <option value="PEMERIKSAAN" {{ request('modul') === 'PEMERIKSAAN' ? 'selected' : '' }}>Pemeriksaan Poli</option>
                        <option value="APOTEK" {{ request('modul') === 'APOTEK' ? 'selected' : '' }}>Apotek Farmasi</option>
                        <option value="KASIR" {{ request('modul') === 'KASIR' ? 'selected' : '' }}>Kasir &amp; Pembayaran</option>
                        <option value="RAWAT_INAP" {{ request('modul') === 'RAWAT_INAP' ? 'selected' : '' }}>Rawat Inap</option>
                        <option value="SURAT" {{ request('modul') === 'SURAT' ? 'selected' : '' }}>Surat Medis</option>
                        <option value="PENGATURAN" {{ request('modul') === 'PENGATURAN' ? 'selected' : '' }}>Pengaturan Sistem</option>
                        <option value="PROFIL" {{ request('modul') === 'PROFIL' ? 'selected' : '' }}>Profil &amp; Keamanan</option>
                    </select>

                    <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-all flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                        <span>Filter</span>
                    </button>

                    @if(request()->hasAny(['q', 'modul', 'aktivitas']))
                        <a href="{{ route('pengaturan.index', ['tab' => 'logs']) }}" class="px-3 py-1.5 text-xs text-slate-500 hover:text-slate-800 bg-white border border-slate-200 rounded-lg transition-all">
                            Reset
                        </a>
                    @endif
                </div>

                <div class="text-[11px] text-slate-400 font-medium">
                    Total: <strong class="text-slate-700 font-mono">{{ number_format($logs->total()) }}</strong> rekod aktivitas
                </div>
            </form>

            <!-- Tabel Log Pemantauan -->
            <div id="pengaturan-logs-container" class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-700">
                            <th class="py-3 px-4 font-bold uppercase tracking-wider text-[11px] w-px whitespace-nowrap">Waktu</th>
                            <th class="py-3 px-4 font-bold uppercase tracking-wider text-[11px] w-px whitespace-nowrap">Pengguna</th>
                            <th class="py-3 px-3 font-bold uppercase tracking-wider text-[11px] w-px whitespace-nowrap">Modul &amp; Tipe</th>
                            <th class="py-3 px-4 font-bold uppercase tracking-wider text-[11px] min-w-[280px]">Keterangan Aktivitas</th>
                            <th class="py-3 px-4 font-bold uppercase tracking-wider text-[11px] w-px whitespace-nowrap">Alamat IP &amp; Perangkat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($logs as $log)
                            @php
                                $visual = $log->visual_info;
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3 px-4 w-px whitespace-nowrap align-top">
                                    <div class="font-bold text-slate-800 font-mono text-[11px]">{{ $log->created_at->format('d/m/Y H:i:s') }}</div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">{{ $log->created_at->diffForHumans() }}</div>
                                </td>
                                <td class="py-3 px-4 w-px whitespace-nowrap align-top">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-7 h-7 rounded-full bg-slate-100 text-slate-700 font-bold text-[10px] flex items-center justify-center flex-shrink-0 border border-slate-200">
                                            {{ strtoupper(substr($log->nama_lengkap ?? $log->username ?? 'US', 0, 2)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 truncate">{{ $log->nama_lengkap ?? 'Sistem / Anonim' }}</div>
                                            <div class="flex items-center gap-1.5 mt-0.5">
                                                <span class="text-[10px] text-slate-400 font-mono">&#64;{{ $log->username ?? '-' }}</span>
                                                @if($log->role)
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-slate-100 text-slate-600 uppercase">{{ $log->role }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3 w-px whitespace-nowrap align-top">
                                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $visual['badge'] }}">
                                        <span>{{ $log->modul ?? $log->aktivitas }}</span>
                                    </div>
                                    <div class="text-[10px] text-slate-400 font-semibold mt-1 uppercase">{{ $log->aktivitas }}</div>
                                </td>
                                <td class="py-3 px-4 min-w-[280px] align-top">
                                    <p class="text-xs text-slate-800 leading-relaxed font-medium">{{ $log->deskripsi }}</p>
                                    @if($log->data_tambahan && is_array($log->data_tambahan))
                                        <div class="mt-1.5 p-2 bg-slate-50 border border-slate-200/80 rounded-lg text-[10px] font-mono text-slate-500 overflow-x-auto max-w-md">
                                            <code>{{ json_encode($log->data_tambahan, JSON_UNESCAPED_SLASHES) }}</code>
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 w-px whitespace-nowrap align-top text-slate-500">
                                    <div class="font-mono text-[11px] text-slate-700 font-semibold">{{ $log->ip_address ?? '127.0.0.1' }}</div>
                                    @if($log->user_agent)
                                        <div class="text-[10px] text-slate-400 truncate max-w-[140px] mt-0.5" title="{{ $log->user_agent }}">
                                            {{ Str::limit($log->user_agent, 28) }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 px-4 text-center">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                    <h4 class="text-xs font-bold text-slate-700">Belum Ada Rekod Log Aktivitas</h4>
                                    <p class="text-[11px] text-slate-400 mt-1">Setiap aktivitas operasional pengguna akan tercatat dan ditampilkan di sini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="pt-4 border-t border-slate-200">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>

        <!-- ========================================================================= -->
        <!-- TAB 4 CONTENT: ZONA BAHAYA (RESET DATA PELAYANAN & RESET SANTRI TERPISAH) -->
        <!-- ========================================================================= -->
        <div id="tab-content-reset" class="p-6 md:p-8 tab-content space-y-8 hidden">
            
            <!-- Danger Zone Alert Banner -->
            <div class="p-5 md:p-6 rounded-2xl bg-rose-50/70 border border-rose-200">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0 shadow-sm border border-rose-200">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-base font-extrabold text-rose-950">Zona Berbahaya: Reset Seluruh Data Transaksi Pelayanan</h3>
                            <span class="px-2 py-0.5 rounded text-[10px] font-black bg-rose-200 text-rose-800 uppercase tracking-wider">Aksi Permanen</span>
                        </div>
                        <p class="text-xs text-rose-800/90 mt-1.5 leading-relaxed">
                            Area ini berisi utilitas pembersihan database poskestren. Untuk mencegah kekeliruan data, 
                            <strong>Reset Data Transaksi Pelayanan</strong> dan <strong>Reset Data Master Santri</strong> dipisahkan menjadi dua blok independen dengan proteksi kata sandi Administrator.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Volume Statistik Basis Data -->
            <div>
                <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-3">
                    Ringkasan Volume Rekod Basis Data Saat Ini
                </h4>

                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-center">
                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Master Santri</span>
                        <span class="text-lg font-black text-slate-900 mt-1 block font-mono">{{ number_format($stats['santri'] ?? 0) }}</span>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-center">
                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Pendaftaran</span>
                        <span class="text-lg font-black text-blue-600 mt-1 block font-mono">{{ number_format($stats['pendaftaran'] ?? 0) }}</span>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-center">
                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Pemeriksaan</span>
                        <span class="text-lg font-black text-emerald-600 mt-1 block font-mono">{{ number_format($stats['pemeriksaan'] ?? 0) }}</span>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-center">
                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Rawat Inap</span>
                        <span class="text-lg font-black text-purple-600 mt-1 block font-mono">{{ number_format($stats['rawat_inap'] ?? 0) }}</span>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-center">
                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Surat Medis</span>
                        <span class="text-lg font-black text-indigo-600 mt-1 block font-mono">{{ number_format($stats['surat'] ?? 0) }}</span>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-center">
                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Kasir</span>
                        <span class="text-lg font-black text-teal-600 mt-1 block font-mono">{{ number_format($stats['pembayaran'] ?? 0) }}</span>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-center">
                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Resep Apotek</span>
                        <span class="text-lg font-black text-amber-600 mt-1 block font-mono">{{ number_format($stats['apotek'] ?? 0) }}</span>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 text-center">
                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Katalog Obat</span>
                        <span class="text-lg font-black text-slate-700 mt-1 block font-mono">{{ number_format($stats['obat'] ?? 0) }}</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- ================================================================= -->
                <!-- BLOK 1: RESET DATA TRANSAKSI PELAYANAN (SANTRI AMAN)             -->
                <!-- ================================================================= -->
                <div class="p-6 rounded-2xl border border-amber-200 bg-amber-50/20 flex flex-col justify-between space-y-5">
                    <div class="space-y-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center flex-shrink-0 font-bold">
                                <i class="bi bi-clock-history text-lg"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h4 class="text-sm font-extrabold text-slate-900">Reset Data Pelayanan</h4>
                                    <span class="px-2 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-800">Santri Aman</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">Mengosongkan antrean registrasi dan transaksi harian tanpa menghapus santri.</p>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-white border border-amber-200/80 text-xs text-slate-600 space-y-2">
                            <div class="font-bold text-slate-800 text-[11px] uppercase tracking-wider flex items-center gap-1.5 text-amber-700">
                                <i class="bi bi-check-circle-fill text-amber-600"></i>
                                <span>Cakupan Pembersihan Transaksi:</span>
                            </div>
                            <ul class="space-y-1.5 pl-5 list-disc text-[11px]">
                                <li>Seluruh antrean pendaftaran &amp; poli berobat</li>
                                <li>Rekam anamnesis medis, diagnosa &amp; terapi tindakan</li>
                                <li>Catatan kamar rawat inap &amp; lembar observasi harian</li>
                                <li>Arsip surat izin pulang sakit &amp; rujukan luar</li>
                                <li>Kuitansi kasir, penyerahan obat &amp; log resep farmasi</li>
                            </ul>
                            <div class="pt-2 border-t border-slate-100 text-[11px] text-emerald-700 font-semibold flex items-center gap-1">
                                <i class="bi bi-shield-check"></i>
                                <span>Master Santri ({{ number_format($stats['santri'] ?? 0) }}), Obat, Penyakit &amp; User Akun TETAP AMAN.</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-amber-100 flex items-center justify-between gap-3">
                        <span class="text-[11px] text-slate-400">Cocok setelah simulasi / evaluasi berkala</span>
                        <button type="button" onclick="openResetModal()" 
                                class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-md shadow-amber-600/20 transition-all flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            <span>Kosongkan Data Pelayanan</span>
                        </button>
                    </div>
                </div>

                <!-- ================================================================= -->
                <!-- BLOK 2: RESET DATA MASTER SANTRI (TERPISAH & SPESIFIK)           -->
                <!-- ================================================================= -->
                <div class="p-6 rounded-2xl border border-rose-300 bg-rose-50/30 flex flex-col justify-between space-y-5 relative overflow-hidden">
                    <div class="space-y-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center flex-shrink-0 font-bold">
                                <i class="bi bi-people-fill text-lg"></i>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h4 class="text-sm font-extrabold text-rose-950">2. Reset Data Master Santri (Khusus)</h4>
                                    <span class="px-2 py-0.5 rounded text-[9px] font-black bg-rose-200 text-rose-900 uppercase">Aksi Kritis</span>
                                </div>
                                <p class="text-xs text-rose-800/80 mt-0.5">Menghapus seluruh identitas biodata pokok master santri.</p>
                            </div>
                        </div>

                        <!-- Kotak Peringatan Spesifik Sesuai Permintaan -->
                        <div class="p-4 rounded-xl bg-rose-100/70 border border-rose-300 text-xs text-rose-950 space-y-2">
                            <div class="flex items-start gap-2">
                                <i class="bi bi-exclamation-triangle-fill text-rose-600 text-sm mt-0.5 flex-shrink-0"></i>
                                <p class="font-bold leading-relaxed">
                                    Aksi ini akan menghapus seluruh data identitas santri. Data rekam medis lama tetap diarsipkan atau dinonaktifkan.
                                </p>
                            </div>
                            <ul class="space-y-1.5 pl-6 list-disc text-[11px] text-rose-900">
                                <li>Seluruh {{ number_format($stats['santri'] ?? 0) }} biodata santri (NIS, Nama, Kamar, Asrama) dikosongkan.</li>
                                <li>Relasi operasional medis lama dibersihkan guna menjaga integritas database.</li>
                                <li>Master Obat, Master Penyakit, Master Tindakan &amp; Akun Staf Pengguna <strong>TIDAK terhapus</strong>.</li>
                            </ul>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-rose-200 flex items-center justify-between gap-3">
                        <span class="text-[11px] text-rose-600 font-medium">Verifikasi Admin dibutuhkan</span>
                        <button type="button" onclick="openResetSantriModal()" 
                                class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-lg shadow-rose-600/25 transition-all flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            <span>Kosongkan / Reset Data Santri</span>
                        </button>
                    </div>
                </div>

            </div>

        </div>

    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 1: KONFIRMASI RESET DATA TRANSAKSI PELAYANAN                        -->
    <!-- ========================================================================= -->
    <div id="modalResetData" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm hidden p-4">
        <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
            <div class="p-6">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center flex-shrink-0">
                        <i class="bi bi-clock-history text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Konfirmasi Reset Data Pelayanan</h3>
                        <p class="text-xs text-amber-700 font-semibold">Tindakan ini tidak dapat dibatalkan!</p>
                    </div>
                </div>

                <p class="text-xs text-slate-600 leading-relaxed mb-4">
                    Anda akan mengosongkan seluruh antrean pendaftaran dan rekod pelayanan klinis (Pemeriksaan Poli, Rawat Inap, Surat Medis, Kasir, dan Apotek). 
                    Master santri, obat, penyakit, tindakan medis, akun staf, dan konfigurasi klinik <strong>TIDAK akan dihapus</strong>.
                </p>

                <form action="{{ route('pengaturan.reset-data') }}" method="POST" id="formResetData">
                    @csrf
                    <div class="mb-5">
                        <label for="admin_password" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Password Akun Administrator <span class="text-rose-600">*</span>
                        </label>
                        <input type="password" name="admin_password" id="admin_password" required
                               placeholder="Ketik kata sandi akun login Anda..." 
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border @error('admin_password') border-rose-500 ring-2 ring-rose-200 @else border-slate-300 @enderror rounded-xl focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-600 transition-all font-mono">
                        @error('admin_password')
                            <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                        @else
                            <p class="text-[11px] text-slate-400 mt-1">Verifikasi keamanan kata sandi administrator saat ini.</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button type="button" onclick="closeResetModal()" 
                                class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all">
                            Batal
                        </button>
                        <button type="submit" id="btnSubmitResetConfirm" 
                                class="px-5 py-2 text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 rounded-xl shadow-lg shadow-amber-600/30 transition-all flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            <span>Ya, Kosongkan Pelayanan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 2: KONFIRMASI RESET MASTER DATA SANTRI (TERPISAH)                    -->
    <!-- ========================================================================= -->
    <div id="modalResetSantri" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm hidden p-4">
        <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
            <div class="p-6">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                        <i class="bi bi-exclamation-triangle-fill text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Konfirmasi Reset Data Santri</h3>
                        <p class="text-xs text-rose-600 font-semibold">Tindakan ini menghapus seluruh {{ number_format($stats['santri'] ?? 0) }} data santri!</p>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 mb-4 text-xs text-rose-950 font-medium leading-relaxed">
                    Aksi ini akan menghapus seluruh data identitas santri. Data rekam medis lama tetap diarsipkan atau dinonaktifkan.
                </div>

                <p class="text-xs text-slate-600 leading-relaxed mb-4">
                    Master data obat farmasi, katalog penyakit, tarif tindakan medis, akun staf pengguna, dan konfigurasi klinik <strong>TIDAK akan dihapus</strong>.
                </p>

                <form action="{{ route('pengaturan.reset-santri') }}" method="POST" id="formResetSantri">
                    @csrf
                    <div class="mb-5">
                        <label for="admin_password_santri" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Password Akun Administrator <span class="text-rose-600">*</span>
                        </label>
                        <input type="password" name="admin_password" id="admin_password_santri" required
                               placeholder="Ketik kata sandi akun login Anda..." 
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border @error('admin_password_santri') border-rose-500 ring-2 ring-rose-200 @else border-slate-300 @enderror rounded-xl focus:outline-none focus:ring-2 focus:ring-rose-500/30 focus:border-rose-600 transition-all font-mono">
                        @error('admin_password_santri')
                            <p class="text-[11px] text-rose-600 font-medium mt-1">{{ $message }}</p>
                        @else
                            <p class="text-[11px] text-slate-400 mt-1">Verifikasi kata sandi administrator untuk mengonfirmasi.</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button type="button" onclick="closeResetSantriModal()" 
                                class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all">
                            Batal
                        </button>
                        <button type="submit" id="btnSubmitResetSantriConfirm" 
                                class="px-5 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-lg shadow-rose-600/30 transition-all flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            <span>Kosongkan / Reset Data Santri</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 3: PEMBERSIHAN LOG PEMANTAUAN                                       -->
    <!-- ========================================================================= -->
    <div id="modalClearLogs" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm hidden p-4">
        <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden transform transition-all">
            <div class="p-6">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Pembersihan Arsip Log Aktivitas</h3>
                        <p class="text-xs text-slate-500">Hapus log lama untuk menghemat kapasitas database</p>
                    </div>
                </div>

                <form action="{{ route('pengaturan.clear-logs') }}" method="POST" id="formClearLogs" class="space-y-4">
                    @csrf
                    <div>
                        <label for="filter_days" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Rentang Pembersihan Log
                        </label>
                        <select name="filter_days" id="filter_days" class="w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="90">Hapus log yang lebih dari 90 hari yang lalu (Direkomendasikan)</option>
                            <option value="30">Hapus log yang lebih dari 30 hari yang lalu</option>
                            <option value="0">Hapus SELURUH catatan riwayat log aktivitas</option>
                        </select>
                    </div>

                    <div>
                        <label for="clear_admin_password" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Password Akun Administrator <span class="text-rose-600">*</span>
                        </label>
                        <input type="password" name="admin_password" id="clear_admin_password" required
                               placeholder="Ketik kata sandi akun login Anda..." 
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-rose-500 font-mono">
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button type="button" onclick="closeClearLogsModal()" 
                                class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all">
                            Batal
                        </button>
                        <button type="submit" 
                                class="px-5 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-lg shadow-rose-600/30 transition-all flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            <span>Bersihkan Log</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
    function switchSettingTab(tabId) {
        // Hide all tabs
        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('border-blue-600', 'text-blue-600', 'border-indigo-600', 'text-indigo-600', 'border-rose-600', 'text-rose-600', 'font-bold');
            if (btn.id === 'tab-btn-reset') {
                btn.classList.add('border-transparent', 'text-rose-600', 'font-semibold');
            } else {
                btn.classList.add('border-transparent', 'text-slate-500', 'font-semibold');
            }
        });

        // Show active tab
        const activeContent = document.getElementById('tab-content-' + tabId);
        const activeBtn = document.getElementById('tab-btn-' + tabId);

        if (activeContent) activeContent.classList.remove('hidden');
        if (activeBtn) {
            activeBtn.classList.remove('border-transparent', 'text-slate-500', 'font-semibold');
            if (tabId === 'reset') {
                activeBtn.classList.remove('text-rose-600');
                activeBtn.classList.add('border-rose-600', 'text-rose-600', 'font-bold');
            } else if (tabId === 'tv') {
                activeBtn.classList.add('border-indigo-600', 'text-indigo-600', 'font-bold');
            } else {
                activeBtn.classList.add('border-blue-600', 'text-blue-600', 'font-bold');
            }
        }

        // Update URL query string smoothly without reload
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tabId);
            window.history.replaceState({}, '', url.toString());
        } catch (_) {}
    }

    // =========================================================================
    // TV SETTINGS LIVE PREVIEW & INTERACTION LOGIC
    // =========================================================================
    function updateTvMarqueePreview() {
        const input = document.getElementById('running_text_tv');
        const preview = document.getElementById('tv-marquee-preview');
        const counter = document.getElementById('tv-running-counter');
        if (!input || !preview) return;

        const val = input.value.trim();
        const displayVal = val ? val : '✦ Selamat datang di Poskestren {{ $setting->nama_klinik }}, Sehat Santrinya, Berkah Pesantrennya ✦ Harap tertib selama antrean';
        preview.textContent = displayVal;

        if (counter) {
            counter.textContent = input.value.length + ' Karakter';
        }
    }

    function appendTvRunningText(text) {
        const input = document.getElementById('running_text_tv');
        if (!input) return;
        const current = input.value.trim();
        if (!current) {
            input.value = text;
        } else {
            // Append with separator if needed
            input.value = current + ' ' + text;
        }
        updateTvMarqueePreview();
        input.focus();
    }

    function clearTvRunningText() {
        const input = document.getElementById('running_text_tv');
        if (!input) return;
        input.value = '';
        updateTvMarqueePreview();
        input.focus();
    }

    function restoreDefaultTvRunningText() {
        const input = document.getElementById('running_text_tv');
        if (!input) return;
        const defaultText = '✦ Selamat datang di Poskestren {{ $setting->nama_klinik }}, Sehat Santrinya, Berkah Pesantrennya ✦ Harap tenang dan tertib selama menunggu giliran panggilan di ruang tunggu ✦ Cuci tangan pakai sabun atau hand sanitizer sebelum dan sesudah masuk ruang periksa ✦ "Mukmin yang kuat lebih baik dan lebih dicintai Allah daripada mukmin yang lemah" (HR. Muslim) ✦ Jika nomor antrean Anda terlewat, silakan melapor ke meja petugas Front Office';
        input.value = defaultText;
        updateTvMarqueePreview();
        input.focus();
    }

    const DEFAULT_TV_VIDEO_ID = 'MzuKOouEHnM';
    let tvPlaylistItems = [];
    const tvVideoTitleCache = {};

    function fetchYouTubeTitle(videoId, idx) {
        if (tvVideoTitleCache[videoId]) return;
        const oembedUrl = 'https://www.youtube.com/oembed?url=' + encodeURIComponent('https://www.youtube.com/watch?v=' + videoId) + '&format=json';
        fetch(oembedUrl)
            .then(res => res.ok ? res.json() : null)
            .then(data => {
                if (data && data.title) {
                    tvVideoTitleCache[videoId] = data.title;
                    const titleEl = document.getElementById('tv-video-title-' + idx);
                    if (titleEl) titleEl.textContent = data.title;
                }
            })
            .catch(() => {});
    }

    function escapeHtmlTv(str) {
        return String(str).replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
    }

    function extractYouTubeVideoId(url, fallbackToDefault = false) {
        if (!url) return fallbackToDefault ? DEFAULT_TV_VIDEO_ID : null;
        const trimmed = String(url).trim();
        if (/^[\w-]{11}$/.test(trimmed)) {
            return trimmed;
        }
        const regExp = /(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|shorts\/|watch\?v=|watch\?.+&v=))([\w-]{11})/;
        const match = trimmed.match(regExp);
        if (match && match[1]) {
            return match[1];
        }
        return fallbackToDefault ? DEFAULT_TV_VIDEO_ID : null;
    }

    function parseTvPlaylistFromTextarea() {
        const textarea = document.getElementById('video_url_tv');
        if (!textarea) return [];
        const raw = textarea.value || '';
        const tokens = raw.split(/[\r\n,]+/).map(s => s.trim()).filter(Boolean);
        const ids = [];
        tokens.forEach(token => {
            const id = extractYouTubeVideoId(token, false);
            if (id && !ids.includes(id)) {
                ids.push(id);
            }
        });
        return ids;
    }

    function syncTvPlaylistTextarea() {
        const textarea = document.getElementById('video_url_tv');
        if (!textarea) return;
        textarea.value = tvPlaylistItems.map(id => 'https://www.youtube.com/watch?v=' + id).join('\n');
    }

    function renderTvPlaylist(previewIndex = 0) {
        const container = document.getElementById('tv-playlist-container');
        const countEl = document.getElementById('tv-playlist-count');
        if (!container) return;

        if (countEl) countEl.textContent = String(tvPlaylistItems.length);

        if (tvPlaylistItems.length === 0) {
            container.innerHTML = '<div class="p-3 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-[11px] text-slate-400 text-center">Belum ada video ditambahkan. Sistem akan memutar video bawaan Poskestren secara otomatis.</div>';
            updateTvVideoPreview(DEFAULT_TV_VIDEO_ID);
            return;
        }

        container.innerHTML = tvPlaylistItems.map((id, idx) => {
            const cachedTitle = tvVideoTitleCache[id];
            const displayTitle = cachedTitle ? escapeHtmlTv(cachedTitle) : `Video Edukasi #${idx + 1}`;
            return `
            <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-5 h-5 rounded-md bg-rose-100 text-rose-700 font-extrabold text-[10px] flex items-center justify-center shrink-0">${idx + 1}</span>
                    <img src="https://i.ytimg.com/vi/${id}/mqdefault.jpg" alt="Thumbnail" class="w-12 h-8 rounded-md object-cover bg-slate-200 shrink-0 border border-slate-200">
                    <div class="min-w-0">
                        <span id="tv-video-title-${idx}" class="font-bold text-slate-800 block truncate">${displayTitle}</span>
                        <span class="text-[10px] text-slate-400 font-mono block truncate">https://youtu.be/${id}</span>
                    </div>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" onclick="updateTvVideoPreview('${id}')" title="Pratinjau video ini"
                            class="p-1.5 rounded-lg text-blue-600 hover:bg-blue-50 transition cursor-pointer">
                        <i class="bi bi-play-circle-fill text-sm"></i>
                    </button>
                    <button type="button" onclick="moveTvVideoItem(${idx}, -1)" ${idx === 0 ? 'disabled' : ''} title="Naikkan urutan"
                            class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-200 disabled:opacity-30 transition cursor-pointer">
                        <i class="bi bi-arrow-up text-xs"></i>
                    </button>
                    <button type="button" onclick="moveTvVideoItem(${idx}, 1)" ${idx === tvPlaylistItems.length - 1 ? 'disabled' : ''} title="Turunkan urutan"
                            class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-200 disabled:opacity-30 transition cursor-pointer">
                        <i class="bi bi-arrow-down text-xs"></i>
                    </button>
                    <button type="button" onclick="removeTvVideoItem(${idx})" title="Hapus dari daftar putar"
                            class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 transition cursor-pointer">
                        <i class="bi bi-trash text-xs"></i>
                    </button>
                </div>
            </div>
        `;}).join('');

        tvPlaylistItems.forEach((id, idx) => fetchYouTubeTitle(id, idx));

        const activeId = tvPlaylistItems[previewIndex] || tvPlaylistItems[0] || DEFAULT_TV_VIDEO_ID;
        updateTvVideoPreview(activeId);
    }

    function addTvVideoLink() {
        const input = document.getElementById('tv_video_add_input');
        const errorEl = document.getElementById('tv-video-error');
        if (!input) return;

        const id = extractYouTubeVideoId(input.value, false);
        if (!id) {
            if (errorEl) {
                errorEl.textContent = 'Link atau ID YouTube tidak valid. Contoh: https://www.youtube.com/watch?v=MzuKOouEHnM';
                errorEl.classList.remove('hidden');
            }
            input.focus();
            return;
        }

        if (errorEl) errorEl.classList.add('hidden');
        if (!tvPlaylistItems.includes(id)) {
            tvPlaylistItems.push(id);
            syncTvPlaylistTextarea();
        }
        input.value = '';
        renderTvPlaylist(tvPlaylistItems.indexOf(id));
    }

    function moveTvVideoItem(index, delta) {
        const target = index + delta;
        if (target < 0 || target >= tvPlaylistItems.length) return;
        const temp = tvPlaylistItems[index];
        tvPlaylistItems[index] = tvPlaylistItems[target];
        tvPlaylistItems[target] = temp;
        syncTvPlaylistTextarea();
        renderTvPlaylist(target);
    }

    function removeTvVideoItem(index) {
        tvPlaylistItems.splice(index, 1);
        syncTvPlaylistTextarea();
        renderTvPlaylist(0);
    }

    function clearTvPlaylist() {
        tvPlaylistItems = [];
        syncTvPlaylistTextarea();
        renderTvPlaylist(0);
    }

    function updateTvVideoPreview(focusVideoId = null) {
        const iframe = document.getElementById('tv-video-iframe-preview');
        if (!iframe) return;

        const ids = tvPlaylistItems.length > 0 ? tvPlaylistItems : [DEFAULT_TV_VIDEO_ID];
        const primaryId = focusVideoId || ids[0];
        const playlistParam = ids.join(',');
        iframe.src = 'https://www.youtube-nocookie.com/embed/' + primaryId + '?autoplay=0&mute=1&controls=1&loop=1&playlist=' + playlistParam;
    }

    function copyTvDisplayUrl() {
        const tvUrl = "{{ route('display-antrean') }}";
        const btn = document.getElementById('btn-copy-tv-url');
        const label = document.getElementById('label-copy-tv-url');

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(tvUrl).then(() => {
                if (label) label.textContent = 'URL Tersalin!';
                if (btn) {
                    btn.classList.add('bg-emerald-700', 'text-white', 'border-emerald-600');
                    setTimeout(() => {
                        if (label) label.textContent = 'Salin URL TV';
                        btn.classList.remove('bg-emerald-700', 'text-white', 'border-emerald-600');
                    }, 2500);
                }
            }).catch(() => fallbackCopy(tvUrl, label, btn));
        } else {
            fallbackCopy(tvUrl, label, btn);
        }
    }

    function fallbackCopy(text, label, btn) {
        const temp = document.createElement('textarea');
        temp.value = text;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        document.body.removeChild(temp);
        if (label) label.textContent = 'URL Tersalin!';
        if (btn) {
            btn.classList.add('bg-emerald-700', 'text-white', 'border-emerald-600');
            setTimeout(() => {
                if (label) label.textContent = 'Salin URL TV';
                btn.classList.remove('bg-emerald-700', 'text-white', 'border-emerald-600');
            }, 2500);
        }
    }

    function openResetModal() {
        const modal = document.getElementById('modalResetData');
        if (modal) {
            modal.classList.remove('hidden');
            const passInput = document.getElementById('admin_password');
            if (passInput) passInput.focus();
        }
    }

    function closeResetModal() {
        const modal = document.getElementById('modalResetData');
        if (modal) modal.classList.add('hidden');
    }

    function openResetSantriModal() {
        const modal = document.getElementById('modalResetSantri');
        if (modal) {
            modal.classList.remove('hidden');
            const passInput = document.getElementById('admin_password_santri');
            if (passInput) passInput.focus();
        }
    }

    function closeResetSantriModal() {
        const modal = document.getElementById('modalResetSantri');
        if (modal) modal.classList.add('hidden');
    }

    function openClearLogsModal() {
        const modal = document.getElementById('modalClearLogs');
        if (modal) {
            modal.classList.remove('hidden');
            const passInput = document.getElementById('clear_admin_password');
            if (passInput) passInput.focus();
        }
    }

    function closeClearLogsModal() {
        const modal = document.getElementById('modalClearLogs');
        if (modal) modal.classList.add('hidden');
    }

    function toggleColumnRoles(roleKey) {
        const checkboxes = document.querySelectorAll(`input[data-role-col="${roleKey}"]`);
        if (!checkboxes.length) return;
        const allChecked = Array.from(checkboxes).every(cb => cb.checked);
        checkboxes.forEach(cb => cb.checked = !allChecked);
    }

    function previewFile(input, previewId, placeholderId) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const previewImg = document.getElementById(previewId);
                const placeholder = document.getElementById(placeholderId);
                if (previewImg) {
                    previewImg.src = e.target.result;
                    previewImg.classList.remove('hidden');
                }
                if (placeholder) {
                    placeholder.classList.add('hidden');
                }
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        let tabParam = urlParams.get('tab') || window.location.hash.replace('#', '');
        
        // Normalize legacy tabs to unified tab
        if (['identitas', 'tarif', 'branding'].includes(tabParam)) {
            tabParam = 'utama';
        }

        if (tabParam && ['utama', 'tv', 'roles', 'logs', 'reset'].includes(tabParam)) {
            switchSettingTab(tabParam);
        }

        // Initialize TV live event listeners
        const runningInput = document.getElementById('running_text_tv');
        if (runningInput) {
            runningInput.addEventListener('input', updateTvMarqueePreview);
            updateTvMarqueePreview();
        }

        const videoInput = document.getElementById('video_url_tv');
        if (videoInput) {
            tvPlaylistItems = parseTvPlaylistFromTextarea();
            renderTvPlaylist(0);
        }

        @if($errors->has('admin_password'))
            switchSettingTab('reset');
            openResetModal();
        @endif

        @if($errors->has('admin_password_santri'))
            switchSettingTab('reset');
            openResetSantriModal();
        @endif

        // Broadcast reset antrean display bila admin mengonfirmasi reset data
        document.getElementById('formResetData')?.addEventListener('submit', function() {
            try {
                if (typeof window.BroadcastChannel !== 'undefined') {
                    const bc = new BroadcastChannel('santrisehat_antrean_call');
                    bc.postMessage({ type: 'RESET_DISPLAY', timestamp: Date.now() });
                }
                localStorage.setItem('santrisehat_display_reset_event', String(Date.now()));
                localStorage.removeItem('santrisehat_active_call_event');
            } catch (_) {}
        });

        document.getElementById('formResetSantri')?.addEventListener('submit', function() {
            try {
                if (typeof window.BroadcastChannel !== 'undefined') {
                    const bc = new BroadcastChannel('santrisehat_antrean_call');
                    bc.postMessage({ type: 'RESET_DISPLAY', timestamp: Date.now() });
                }
                localStorage.setItem('santrisehat_display_reset_event', String(Date.now()));
                localStorage.removeItem('santrisehat_active_call_event');
            } catch (_) {}
        });
    });
</script>
@endpush
@endsection
