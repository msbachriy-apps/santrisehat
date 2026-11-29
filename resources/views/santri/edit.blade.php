@extends('layouts.app')

@section('title', 'Edit Santri: ' . $santri->nama)

@section('content')
<div class="w-full space-y-6">

    <!-- Header Breadcrumb & Title -->
    <div class="flex items-center justify-between">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Master Data</span>
                <span>/</span>
                <a href="{{ route('santri.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Data Santri</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Edit Santri</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Perbarui Data Santri</h1>
            <p class="text-xs text-slate-500 mt-0.5">Memperbarui informasi santri {{ $santri->nama }} (NIS: {{ $santri->no_induk ?? $santri->id_santri }} &bull; No. RM: {{ $santri->no_rm ?? '-' }}).</p>
        </div>
        <a href="{{ route('santri.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-sm transition-all">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali</span>
        </a>
    </div>

    <!-- Form Container -->
    <form action="{{ route('santri.update', $santri->id_santri) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="id_santri_current" value="{{ $santri->id_santri }}">

        <!-- 1. Identitas Pokok Santri -->
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 border-b border-slate-100 pb-3">
                Identitas Utama
            </h3>

            <input type="hidden" name="id_santri" id="id_santri" value="{{ old('id_santri', $santri->id_santri) }}">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2">
                    <label for="nama" class="block text-xs font-semibold text-slate-700 mb-1">
                        Nama Lengkap Santri <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama" id="nama" value="{{ old('nama', $santri->nama) }}" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div>
                    <label for="no_induk" class="block text-xs font-semibold text-slate-700 mb-1">
                        NIS (Nomor Induk Santri) <span class="text-slate-400 font-normal text-[11px]">(Opsional)</span>
                    </label>
                    <input type="text" name="no_induk" id="no_induk" value="{{ old('no_induk', $santri->no_induk) }}" placeholder="Contoh: 355627" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div>
                    <label for="no_rm" class="block text-xs font-semibold text-slate-700 mb-1 flex items-center justify-between">
                        <span>Nomor RM (No. Rekam Medis)</span>
                        <span class="text-[10px] text-emerald-600 font-bold bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">Otomatis Unik</span>
                    </label>
                    <input type="text" name="no_rm" id="no_rm" value="{{ old('no_rm', $santri->no_rm ?: \App\Models\Santri::generateUniqueNoRm()) }}" readonly class="w-full px-3 py-2 text-xs bg-slate-100 text-slate-800 border border-slate-200 rounded-lg font-mono font-bold focus:outline-none cursor-not-allowed">
                </div>

                <div>
                    <label for="jenis_kelamin" class="block text-xs font-semibold text-slate-700 mb-1">
                        Jenis Kelamin <span class="text-rose-500">*</span>
                    </label>
                    @php $jkVal = is_object($santri->jenis_kelamin) ? $santri->jenis_kelamin->value : (string) $santri->jenis_kelamin; @endphp
                    <select name="jenis_kelamin" id="jenis_kelamin" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        <option value="L" {{ old('jenis_kelamin', $jkVal) == 'L' ? 'selected' : '' }}>Laki-laki (Putra)</option>
                        <option value="P" {{ old('jenis_kelamin', $jkVal) == 'P' ? 'selected' : '' }}>Perempuan (Putri)</option>
                    </select>
                </div>

                <div>
                    <label for="tempat_lahir" class="block text-xs font-semibold text-slate-700 mb-1">Tempat Lahir</label>
                    <input type="text" name="tempat_lahir" id="tempat_lahir" value="{{ old('tempat_lahir', $santri->tempat_lahir) }}" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div>
                    <label for="tanggal_lahir" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Lahir</label>
                    @php $tglLahir = $santri->tanggal_lahir ? \Carbon\Carbon::parse($santri->tanggal_lahir)->format('Y-m-d') : ''; @endphp
                    <input type="date" name="tanggal_lahir" id="tanggal_lahir" value="{{ old('tanggal_lahir', $tglLahir) }}" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div>
                    <label for="golongan_darah" class="block text-xs font-semibold text-slate-700 mb-1">Golongan Darah</label>
                    <select name="golongan_darah" id="golongan_darah" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        <option value="">- Tidak Tahu -</option>
                        <option value="A" {{ old('golongan_darah', $santri->golongan_darah) == 'A' ? 'selected' : '' }}>A</option>
                        <option value="B" {{ old('golongan_darah', $santri->golongan_darah) == 'B' ? 'selected' : '' }}>B</option>
                        <option value="AB" {{ old('golongan_darah', $santri->golongan_darah) == 'AB' ? 'selected' : '' }}>AB</option>
                        <option value="O" {{ old('golongan_darah', $santri->golongan_darah) == 'O' ? 'selected' : '' }}>O</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- 2. Penempatan Asrama & Pendidikan -->
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 border-b border-slate-100 pb-3">
                Asrama &amp; Sekolah
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Asrama -->
                <div class="space-y-1">
                    <label for="select_asrama" class="block text-xs font-semibold text-slate-700 mb-1 flex items-center justify-between">
                        <span>Asrama / Komplek</span>
                    </label>
                    @php
                        $valAsrama = old('asrama', $santri->asrama);
                        $isCustomAsrama = !empty($valAsrama) && !in_array($valAsrama, $asramaList ?? []);
                    @endphp
                    <select id="select_asrama" onchange="handleSelectPilihan(this, 'asrama')" 
                            class="w-full px-3 py-2 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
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
                    <div id="custom_box_asrama" class="{{ $isCustomAsrama ? '' : 'hidden' }} flex items-center gap-1 pt-1">
                        <input type="text" id="custom_input_asrama" value="{{ $isCustomAsrama ? $valAsrama : '' }}" 
                               placeholder="Contoh: Asrama Al-Ghazali" 
                               oninput="syncCustomValue('asrama')"
                               class="flex-1 px-2.5 py-1.5 text-xs bg-white border border-blue-400 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                        <button type="button" onclick="batalCustomOpsi('asrama')" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-md transition" title="Batal & Pilih dari daftar">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <input type="hidden" name="asrama" id="final_asrama" value="{{ $valAsrama }}">
                </div>

                <!-- Kamar -->
                <div class="space-y-1">
                    <label for="select_kamar" class="block text-xs font-semibold text-slate-700 mb-1 flex items-center justify-between">
                        <span>Kamar</span>
                    </label>
                    @php
                        $valKamar = old('kamar', $santri->kamar);
                        $isCustomKamar = !empty($valKamar) && !in_array($valKamar, $kamarList ?? []);
                    @endphp
                    <select id="select_kamar" onchange="handleSelectPilihan(this, 'kamar')" 
                            class="w-full px-3 py-2 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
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
                    <div id="custom_box_kamar" class="{{ $isCustomKamar ? '' : 'hidden' }} flex items-center gap-1 pt-1">
                        <input type="text" id="custom_input_kamar" value="{{ $isCustomKamar ? $valKamar : '' }}" 
                               placeholder="Contoh: Kamar 04" 
                               oninput="syncCustomValue('kamar')"
                               class="flex-1 px-2.5 py-1.5 text-xs bg-white border border-blue-400 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                        <button type="button" onclick="batalCustomOpsi('kamar')" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-md transition" title="Batal & Pilih dari daftar">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <input type="hidden" name="kamar" id="final_kamar" value="{{ $valKamar }}">
                </div>

                <!-- Status Keaktifan -->
                <div>
                    <label for="status" class="block text-xs font-semibold text-slate-700 mb-1">Status Keaktifan</label>
                    @php $statusVal = is_object($santri->status) ? $santri->status->value : (string) $santri->status; @endphp
                    <select name="status" id="status" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        <option value="AKTIF" {{ old('status', $statusVal) == 'AKTIF' ? 'selected' : '' }}>Aktif</option>
                        <option value="ALUMNI" {{ old('status', $statusVal) == 'ALUMNI' ? 'selected' : '' }}>Alumni</option>
                        <option value="KELUAR" {{ old('status', $statusVal) == 'KELUAR' ? 'selected' : '' }}>Keluar / Mutasi</option>
                    </select>
                </div>

                <!-- Sekolah / Unit -->
                <div class="space-y-1">
                    <label for="select_sekolah" class="block text-xs font-semibold text-slate-700 mb-1 flex items-center justify-between">
                        <span>Sekolah / Unit</span>
                    </label>
                    @php
                        $valSekolah = old('sekolah', $santri->sekolah);
                        $isCustomSekolah = !empty($valSekolah) && !in_array($valSekolah, $sekolahList ?? []);
                    @endphp
                    <select id="select_sekolah" onchange="handleSelectPilihan(this, 'sekolah')" 
                            class="w-full px-3 py-2 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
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
                    <div id="custom_box_sekolah" class="{{ $isCustomSekolah ? '' : 'hidden' }} flex items-center gap-1 pt-1">
                        <input type="text" id="custom_input_sekolah" value="{{ $isCustomSekolah ? $valSekolah : '' }}" 
                               placeholder="Contoh: SMA Tahfidz" 
                               oninput="syncCustomValue('sekolah')"
                               class="flex-1 px-2.5 py-1.5 text-xs bg-white border border-blue-400 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                        <button type="button" onclick="batalCustomOpsi('sekolah')" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-md transition" title="Batal & Pilih dari daftar">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <input type="hidden" name="sekolah" id="final_sekolah" value="{{ $valSekolah }}">
                </div>

                <!-- Kelas -->
                <div class="space-y-1">
                    <label for="select_kelas" class="block text-xs font-semibold text-slate-700 mb-1 flex items-center justify-between">
                        <span>Kelas</span>
                    </label>
                    @php
                        $valKelas = old('kelas', $santri->kelas);
                        $isCustomKelas = !empty($valKelas) && !in_array($valKelas, $kelasList ?? []);
                    @endphp
                    <select id="select_kelas" onchange="handleSelectPilihan(this, 'kelas')" 
                            class="w-full px-3 py-2 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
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
                    <div id="custom_box_kelas" class="{{ $isCustomKelas ? '' : 'hidden' }} flex items-center gap-1 pt-1">
                        <input type="text" id="custom_input_kelas" value="{{ $isCustomKelas ? $valKelas : '' }}" 
                               placeholder="Contoh: XI IPS1" 
                               oninput="syncCustomValue('kelas')"
                               class="flex-1 px-2.5 py-1.5 text-xs bg-white border border-blue-400 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-2xs">
                        <button type="button" onclick="batalCustomOpsi('kelas')" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-md transition" title="Batal & Pilih dari daftar">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <input type="hidden" name="kelas" id="final_kelas" value="{{ $valKelas }}">
                </div>
            </div>
        </div>

        <!-- 3. Riwayat Medis & Alergi -->
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 border-b border-slate-100 pb-3">
                Riwayat Medis Santri
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="alergi" class="block text-xs font-semibold text-slate-700 mb-1">Alergi Obat / Makanan</label>
                    <textarea name="alergi" id="alergi" rows="2" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">{{ old('alergi', $santri->alergi) }}</textarea>
                </div>

                <div>
                    <label for="riwayat_penyakit" class="block text-xs font-semibold text-slate-700 mb-1">Riwayat Penyakit Terdahulu</label>
                    <textarea name="riwayat_penyakit" id="riwayat_penyakit" rows="2" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">{{ old('riwayat_penyakit', $santri->riwayat_penyakit) }}</textarea>
                </div>
            </div>
        </div>

        <!-- 4. Orang Tua & Alamat -->
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 border-b border-slate-100 pb-3">
                Kontak Wali &amp; Alamat
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="nama_ayah" class="block text-xs font-semibold text-slate-700 mb-1">Nama Ayah</label>
                    <input type="text" name="nama_ayah" id="nama_ayah" value="{{ old('nama_ayah', $santri->nama_ayah) }}" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div>
                    <label for="nama_ibu" class="block text-xs font-semibold text-slate-700 mb-1">Nama Ibu</label>
                    <input type="text" name="nama_ibu" id="nama_ibu" value="{{ old('nama_ibu', $santri->nama_ibu) }}" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div>
                    <label for="no_hp_wali" class="block text-xs font-semibold text-slate-700 mb-1">No. WhatsApp / HP Wali</label>
                    <input type="text" name="no_hp_wali" id="no_hp_wali" value="{{ old('no_hp_wali', $santri->no_hp_wali) }}" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div class="md:col-span-3 pt-2 border-t border-slate-100">
                    <span class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-1.5 mb-1">
                        <span>Alamat Asal Lengkap</span>
                        <span class="text-[10px] font-normal text-slate-400 normal-case">(Dusun, Desa, Kecamatan, Kab/Kota)</span>
                    </span>
                </div>

                <div class="md:col-span-2">
                    <label for="alamat" class="block text-xs font-semibold text-slate-700 mb-1">
                        Dusun / Jalan / RT-RW <span class="text-slate-400 font-normal">(dsn)</span>
                    </label>
                    <input type="text" name="alamat" id="alamat" value="{{ old('alamat', $santri->alamat) }}" placeholder="Contoh: Dusun Krajan RT 01 RW 02 / Jl. Pesantren" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div>
                    <label for="kelurahan" class="block text-xs font-semibold text-slate-700 mb-1">
                        Desa / Kelurahan <span class="text-slate-400 font-normal">(desa)</span>
                    </label>
                    <input type="text" name="kelurahan" id="kelurahan" value="{{ old('kelurahan', $santri->kelurahan) }}" placeholder="Contoh: Sidomulyo" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div>
                    <label for="kecamatan" class="block text-xs font-semibold text-slate-700 mb-1">
                        Kecamatan <span class="text-slate-400 font-normal">(kcmtn)</span>
                    </label>
                    <input type="text" name="kecamatan" id="kecamatan" value="{{ old('kecamatan', $santri->kecamatan) }}" placeholder="Contoh: Batu" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div>
                    <label for="kabupaten" class="block text-xs font-semibold text-slate-700 mb-1">
                        Kabupaten / Kota <span class="text-slate-400 font-normal">(kab/kota)</span>
                    </label>
                    <input type="text" name="kabupaten" id="kabupaten" value="{{ old('kabupaten', $santri->kabupaten) }}" placeholder="Contoh: Kota Batu / Pamekasan" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div>
                    <label for="provinsi" class="block text-xs font-semibold text-slate-700 mb-1">Provinsi</label>
                    <input type="text" name="provinsi" id="provinsi" value="{{ old('provinsi', $santri->provinsi) }}" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>
            </div>
        </div>

        <!-- Submit Button Area -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('santri.index') }}" class="px-5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-sm transition-all">
                Batal
            </a>
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm shadow-blue-500/20 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>

</div>

<script>
    function handleSelectPilihan(selectEl, fieldName) {
        const val = selectEl.value;
        const customBox = document.getElementById('custom_box_' + fieldName);
        const customInput = document.getElementById('custom_input_' + fieldName);
        const finalInput = document.getElementById('final_' + fieldName);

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
    }

    function syncCustomValue(fieldName) {
        const customInput = document.getElementById('custom_input_' + fieldName);
        const finalInput = document.getElementById('final_' + fieldName);
        if (customInput && finalInput) {
            finalInput.value = customInput.value.trim();
        }
    }

    function batalCustomOpsi(fieldName) {
        const selectEl = document.getElementById('select_' + fieldName);
        const customBox = document.getElementById('custom_box_' + fieldName);
        const customInput = document.getElementById('custom_input_' + fieldName);
        const finalInput = document.getElementById('final_' + fieldName);

        if (selectEl) selectEl.value = '';
        if (customBox) customBox.classList.add('hidden');
        if (customInput) customInput.value = '';
        if (finalInput) finalInput.value = '';
    }

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('form[action*="santri"]');
        if (form) {
            form.addEventListener('submit', function () {
                ['asrama', 'kamar', 'sekolah', 'kelas'].forEach(field => {
                    const selectEl = document.getElementById('select_' + field);
                    const customInput = document.getElementById('custom_input_' + field);
                    const finalInput = document.getElementById('final_' + field);
                    if (selectEl && finalInput) {
                        if (selectEl.value === '__LAINNYA__' && customInput) {
                            finalInput.value = customInput.value.trim();
                        } else {
                            finalInput.value = selectEl.value;
                        }
                    }
                });
            });
        }
    });
</script>
@endsection
