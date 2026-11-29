@extends('layouts.app')

@section('title', 'Profil Saya & Pengaturan Akun')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Pengguna</span>
                <span>/</span>
                <span class="text-blue-600 font-medium">Profil Saya</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Profil Saya &amp; Keamanan Akun</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola identitas diri, data pelengkap dokter/perawat, tanda tangan digital, dan kata sandi.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center px-3 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold">
                <span class="w-2 h-2 rounded-full bg-emerald-500 mr-2 animate-pulse"></span>
                Sesi Aktif Terverifikasi
            </span>
        </div>
    </div>

    <!-- User Profile Hero Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="flex items-center gap-5">
            <div class="w-20 h-20 rounded-2xl bg-blue-600 text-white font-extrabold text-2xl flex items-center justify-center flex-shrink-0 shadow-md shadow-blue-500/10">
                {{ strtoupper(substr($user->nama_lengkap ?? 'US', 0, 2)) }}
            </div>
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h2 class="text-xl font-bold text-slate-900">{{ $user->nama_lengkap }}</h2>
                    @php
                        $roleVal = strtoupper(trim(is_object($user->role) ? $user->role->value : (string)$user->role));
                        $statusVal = is_object($user->status) ? $user->status->value : (string)$user->status;
                        $isMedis = in_array($roleVal, ['DOKTER', 'PERAWAT'], true);
                        $isFarmasi = $roleVal === 'APOTEKER';
                        $isProfesiKlinis = $isMedis || $isFarmasi;
                    @endphp
                    <span class="px-2.5 py-0.5 rounded text-[11px] font-bold bg-blue-100 text-blue-800 uppercase tracking-wide">
                        {{ $roleVal }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                        {{ $statusVal }}
                    </span>
                    @if($isMedis)
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-800 flex items-center gap-1">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                        </svg>
                        Tenaga Medis
                    </span>
                    @endif
                </div>

                <div class="text-xs text-slate-500 mt-1.5 flex items-center gap-3 flex-wrap">
                    <span class="flex items-center gap-1 text-slate-700 font-mono font-semibold">
                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.206"/>
                        </svg>
                        {{ '@' . $user->username }}
                    </span>
                    @if($user->sip)
                    <span>&bull;</span>
                    <span class="text-slate-700 font-medium bg-slate-100 px-2 py-0.5 rounded text-[11px]">
                        SIP/STR: <strong class="font-mono text-blue-700">{{ $user->sip }}</strong>
                    </span>
                    @endif
                    @if($user->spesialisasi)
                    <span>&bull;</span>
                    <span class="text-slate-700 font-medium">
                        Bidang: <strong class="text-emerald-700">{{ $user->spesialisasi }}</strong>
                    </span>
                    @endif
                    @if($user->no_hp)
                    <span>&bull;</span>
                    <span class="text-slate-600 flex items-center gap-1 font-mono">
                        <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                        {{ $user->no_hp }}
                    </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex items-center gap-4 border-t md:border-t-0 md:border-l border-slate-100 pt-4 md:pt-0 md:pl-6 flex-shrink-0">
            @if($user->tanda_tangan_url)
            <div class="text-center">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Paraf Digital</span>
                <img src="{{ $user->tanda_tangan_url }}" alt="Paraf" class="h-9 max-w-[90px] object-contain bg-white border border-slate-200 rounded p-0.5 mx-auto">
            </div>
            <div class="h-8 w-px bg-slate-200"></div>
            @endif
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">ID Pengguna</span>
                <span class="text-sm font-extrabold text-blue-600 font-mono">#{{ str_pad((string)$user->id_user, 4, '0', STR_PAD_LEFT) }}</span>
            </div>
            <div class="h-8 w-px bg-slate-200"></div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Hak Akses</span>
                <span class="text-sm font-extrabold text-emerald-600 font-sans">{{ $roleVal }}</span>
            </div>
        </div>
    </div>

    <!-- Main Profile Tabs Container -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        
        <!-- Navigation Tabs -->
        <div class="flex border-b border-slate-200 bg-slate-50/50 px-6 pt-2 overflow-x-auto gap-2">
            <button type="button" onclick="switchProfileTab('info')" id="tab-btn-info" 
                    class="tab-btn px-4 py-3 text-xs font-bold border-b-2 border-blue-600 text-blue-600 transition-all flex items-center gap-2 shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                <span>Informasi Akun</span>
            </button>

            <button type="button" onclick="switchProfileTab('medis')" id="tab-btn-medis" 
                    class="tab-btn px-4 py-3 text-xs font-semibold border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition-all flex items-center gap-2 shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>{{ $isMedis ? 'Data Profesi Medis' : ($isFarmasi ? 'Data Profesi Farmasi' : 'Data Petugas & Hak Akses') }}</span>
                @if($isProfesiKlinis)
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                @endif
            </button>

            <button type="button" onclick="switchProfileTab('keamanan')" id="tab-btn-keamanan" 
                    class="tab-btn px-4 py-3 text-xs font-semibold border-b-2 border-transparent text-slate-500 hover:text-slate-800 transition-all flex items-center gap-2 shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                <span>Keamanan &amp; Kata Sandi</span>
            </button>
        </div>

        <div class="p-6 md:p-8">

            <!-- TAB 1: INFORMASI AKUN -->
            <div id="tab-content-info" class="tab-content space-y-6">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Perbarui Identitas Pengguna</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Nama lengkap akan tercantum secara resmi pada riwayat tindakan, rekam medis, dan dokumen cetak klinik.</p>
                </div>

                <form action="{{ route('profil.update') }}" method="POST" class="max-w-xl space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="nama_lengkap" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap &amp; Gelar <span class="text-rose-500">*</span></label>
                        <input type="text" name="nama_lengkap" id="nama_lengkap" value="{{ old('nama_lengkap', $user->nama_lengkap) }}" required 
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-semibold">
                    </div>

                    <div>
                        <label for="username" class="block text-xs font-semibold text-slate-700 mb-1">Username Login <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-2.5 text-xs font-bold text-slate-400">@</span>
                            <input type="text" name="username" id="username" value="{{ old('username', $user->username) }}" required 
                                   class="w-full pl-8 pr-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-mono font-semibold">
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1">Username digunakan untuk masuk (login) ke aplikasi.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4 pt-2">
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Peran Sistem (Role)</span>
                            <span class="text-xs font-bold text-slate-800 mt-0.5 block">{{ $roleVal }}</span>
                            <p class="text-[10px] text-slate-400 mt-1">Hanya dapat diubah oleh Administrator Utama.</p>
                        </div>
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Status Akun</span>
                            <span class="text-xs font-bold text-emerald-600 mt-0.5 block">{{ $statusVal }}</span>
                            <p class="text-[10px] text-slate-400 mt-1">Akun aktif dan memiliki hak akses operasional.</p>
                        </div>
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm shadow-blue-500/20 transition-all">
                            Simpan Perubahan Akun
                        </button>
                    </div>
                </form>
            </div>

            <!-- TAB 2: DATA PELENGKAP SESUAI ROLE -->
            <div id="tab-content-medis" class="tab-content space-y-6 hidden">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-slate-900">
                                {{ $isMedis ? 'Data Pelengkap Tenaga Medis (Dokter & Perawat)' : ($isFarmasi ? 'Data Pelengkap Apoteker / Farmasi' : 'Data Pelengkap Petugas (' . $roleVal . ')') }}
                            </h3>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                {{ $roleVal }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            @if($isMedis)
                                Lengkapi data Surat Izin Praktik (SIP/STR), spesialisasi, kontak, dan paraf digital Anda untuk dicetak pada rekam medis &amp; surat.
                            @elseif($isFarmasi)
                                Lengkapi data SIPA/STRA, unit farmasi, jadwal shift apotek, kontak, dan paraf digital penyerahan obat.
                            @else
                                Lengkapi kontak, alamat domisili, paraf digital petugas, serta pantau daftar modul yang dapat diakses oleh peran Anda.
                            @endif
                        </p>
                    </div>
                </div>

                @if(!empty($accessibleModules))
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">
                        Hak Akses Modul Aktif ({{ $roleVal }}):
                    </span>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($accessibleModules as $mod)
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[11px] font-semibold text-slate-700">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                {{ $mod['label'] }}
                            </span>
                        @endforeach
                    </div>
                </div>
                @endif

                <form action="{{ route('profil.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @if($isProfesiKlinis)
                        <!-- Nomor SIP / STR / SIPA -->
                        <div>
                            <label for="sip" class="block text-xs font-semibold text-slate-700 mb-1">
                                {{ $isFarmasi ? 'Nomor SIPA / STRA' : 'Nomor SIP / STR' }} <span class="text-slate-400 font-normal">(Registrasi Profesi)</span>
                            </label>
                            <input type="text" name="sip" id="sip" value="{{ old('sip', $user->sip) }}" placeholder="{{ $isFarmasi ? 'Contoh: 19950101/SIPA-3528/2026' : 'Contoh: 446/092/SIP.D/432.302/2026' }}" 
                                   class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 transition-all font-mono font-medium">
                            <p class="text-[10px] text-slate-400 mt-1">{{ $isFarmasi ? 'Identitas izin praktik kefarmasian pada dokumen apotek.' : 'Dicantumkan pada lembar resep, rekam medis, dan surat keterangan resmi.' }}</p>
                        </div>

                        <!-- Spesialisasi / Bidang Keahlian -->
                        <div>
                            <label for="spesialisasi" class="block text-xs font-semibold text-slate-700 mb-1">
                                {{ $isFarmasi ? 'Unit / Bidang Kefarmasian' : 'Spesialisasi / Bidang Keahlian Medis' }}
                            </label>
                            <input type="text" name="spesialisasi" id="spesialisasi" value="{{ old('spesialisasi', $user->spesialisasi) }}" placeholder="{{ $isFarmasi ? 'Contoh: Apoteker Penanggung Jawab / Farmasi Klinis' : 'Contoh: Dokter Umum / Perawat Rawat Inap' }}" 
                                   class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 transition-all font-medium">
                            <p class="text-[10px] text-slate-400 mt-1">Divisi atau bidang tugas Anda di Poskestren.</p>
                        </div>
                        @endif

                        <!-- No. HP / WhatsApp -->
                        <div>
                            <label for="no_hp" class="block text-xs font-semibold text-slate-700 mb-1">
                                No. Telepon / WhatsApp
                            </label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-2.5 text-xs font-bold text-slate-400">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                    </svg>
                                </span>
                                <input type="text" name="no_hp" id="no_hp" value="{{ old('no_hp', $user->no_hp) }}" placeholder="081234567890" 
                                       class="w-full pl-9 pr-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 transition-all font-mono font-medium">
                            </div>
                            <p class="text-[10px] text-slate-400 mt-1">Untuk koordinasi darurat dan rujukan pasien antar-petugas.</p>
                        </div>

                        <!-- Jenis Kelamin -->
                        <div>
                            <label for="jenis_kelamin" class="block text-xs font-semibold text-slate-700 mb-1">
                                Jenis Kelamin
                            </label>
                            <select name="jenis_kelamin" id="jenis_kelamin" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 transition-all font-medium">
                                <option value="">-- Pilih Jenis Kelamin --</option>
                                <option value="L" {{ old('jenis_kelamin', $user->jenis_kelamin) === 'L' ? 'selected' : '' }}>Laki-laki</option>
                                <option value="P" {{ old('jenis_kelamin', $user->jenis_kelamin) === 'P' ? 'selected' : '' }}>Perempuan</option>
                            </select>
                        </div>

                        @if($isProfesiKlinis)
                        <!-- Jadwal Praktik / Jaga -->
                        <div class="md:col-span-2">
                            <label for="jadwal_praktik" class="block text-xs font-semibold text-slate-700 mb-1">
                                {{ $isFarmasi ? 'Jadwal Shift Pelayanan Apotek' : 'Jadwal Pelayanan / Jaga Praktik' }}
                            </label>
                            <input type="text" name="jadwal_praktik" id="jadwal_praktik" value="{{ old('jadwal_praktik', $user->jadwal_praktik) }}" placeholder="Contoh: Senin - Kamis (08:00 - 14:00 WIB)" 
                                   class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 transition-all font-medium">
                        </div>
                        @endif

                        <!-- Alamat Tempat Tinggal -->
                        <div class="md:col-span-2">
                            <label for="alamat" class="block text-xs font-semibold text-slate-700 mb-1">
                                Alamat Tempat Tinggal / Domisili
                            </label>
                            <textarea name="alamat" id="alamat" rows="2" placeholder="Alamat lengkap tempat tinggal atau domisili..." 
                                      class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 transition-all">{{ old('alamat', $user->alamat) }}</textarea>
                        </div>

                        <!-- Tanda Tangan / Paraf Digital -->
                        <div class="md:col-span-2 p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <span class="text-xs font-bold text-slate-800 block">Tanda Tangan / Paraf Digital</span>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Unggah gambar tanda tangan transparan (PNG/JPG) untuk disematkan pada dokumen rekam medis &amp; surat cetak.</p>
                                </div>
                                @if($user->tanda_tangan_url)
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 flex items-center gap-1">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Sudah Tersedia
                                </span>
                                @endif
                            </div>

                            @if($user->tanda_tangan_url)
                            <div class="flex items-center gap-4 p-3 bg-white border border-slate-200 rounded-lg">
                                <div class="p-1 bg-slate-50 rounded border border-slate-200">
                                    <img src="{{ $user->tanda_tangan_url }}" alt="Tanda Tangan" class="h-14 max-w-[140px] object-contain">
                                </div>
                                <div class="text-xs">
                                    <p class="font-semibold text-slate-800">Tanda Tangan Tersimpan</p>
                                    <label class="inline-flex items-center gap-1.5 mt-1.5 text-rose-600 cursor-pointer text-[11px] font-medium">
                                        <input type="checkbox" name="hapus_tanda_tangan" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                        <span>Centang untuk menghapus tanda tangan ini</span>
                                    </label>
                                </div>
                            </div>
                            @endif

                            <div>
                                <input type="file" name="tanda_tangan" id="tanda_tangan" accept="image/png,image/jpeg,image/webp" 
                                       class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer">
                                <p class="text-[10px] text-slate-400 mt-1">Disarankan menggunakan gambar tanda tangan berlatar belakang transparan (format PNG), maksimal 2 MB.</p>
                            </div>
                        </div>

                    </div>

                    <div class="pt-3 border-t border-slate-200 flex items-center justify-between">
                        <span class="text-[11px] text-slate-400">Data pelengkap ini tersimpan aman pada akun Anda dan dapat diperbarui kapan saja.</span>
                        <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm shadow-emerald-500/20 transition-all flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Simpan Data Pelengkap Medis</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- TAB 3: GANTI PASSWORD -->
            <div id="tab-content-keamanan" class="tab-content space-y-6 hidden">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Ubah Kata Sandi (Password)</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Untuk keamanan akun Anda, gunakan kata sandi yang kuat dan tidak digunakan di aplikasi lain.</p>
                </div>

                <form action="{{ route('profil.password') }}" method="POST" class="max-w-xl space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Saat Ini (Lama) <span class="text-rose-500">*</span></label>
                        <input type="password" name="current_password" id="current_password" required placeholder="Masukkan kata sandi lama Anda" 
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru <span class="text-rose-500">*</span></label>
                        <input type="password" name="password" id="password" required minlength="6" placeholder="Minimal 6 karakter" 
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">Ulangi Kata Sandi Baru <span class="text-rose-500">*</span></label>
                        <input type="password" name="password_confirmation" id="password_confirmation" required minlength="6" placeholder="Ketik ulang kata sandi baru" 
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm shadow-amber-500/20 transition-all">
                            Perbarui Kata Sandi
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>

</div>

@push('scripts')
<script>
    function switchProfileTab(tabName) {
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('border-blue-600', 'text-blue-600', 'font-bold');
            btn.classList.add('border-transparent', 'text-slate-500', 'font-semibold');
        });
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.add('hidden');
        });

        const activeBtn = document.getElementById(`tab-btn-${tabName}`);
        const activeContent = document.getElementById(`tab-content-${tabName}`);

        if (activeBtn && activeContent) {
            activeBtn.classList.add('border-blue-600', 'text-blue-600', 'font-bold');
            activeBtn.classList.remove('border-transparent', 'text-slate-500', 'font-semibold');
            activeContent.classList.remove('hidden');
        }
    }

    // Jika ada session tab aktif atau hash URL
    document.addEventListener('DOMContentLoaded', function() {
        if (window.location.hash) {
            const hash = window.location.hash.replace('#', '');
            if (['info', 'medis', 'keamanan'].includes(hash)) {
                switchProfileTab(hash);
            }
        }
    });
</script>
@endpush
@endsection
