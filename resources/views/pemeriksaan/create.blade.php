@extends('layouts.app')

@section('title', 'Pemeriksaan Pasien - ' . ($santri->nama ?? 'Santri'))

@section('content')
<div class="space-y-6">
    <!-- Header Page -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('pemeriksaan.index') }}" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                    <span>Pelayanan Klinis</span>
                    <span>/</span>
                    <a href="{{ route('pemeriksaan.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Pemeriksaan Klinis</a>
                    <span>/</span>
                    <span class="text-blue-600 font-medium">Form Pemeriksaan Medis</span>
                </nav>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Form Layanan Medis Pasien</h1>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <span class="px-3 py-1.5 rounded-lg bg-blue-50 border border-blue-200 text-blue-700 font-mono text-sm font-bold shadow-sm">
                Antrean #{{ $pendaftaran->nomor_antrean ?? '-' }}
            </span>
            @if($pendaftaran->nomor_antrean)
            <button type="button" 
                class="btn-panggil-antrean inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold rounded-lg text-xs border border-blue-200 transition-all cursor-pointer shadow-xs"
                data-id="{{ $pendaftaran->id_pendaftaran }}"
                data-nomor="{{ $pendaftaran->nomor_antrean }}"
                data-nama="{{ $santri->nama ?? 'Santri' }}"
                data-tujuan="Ruang Pemeriksaan"
                data-url="{{ route('pendaftaran.panggil', $pendaftaran->id_pendaftaran) }}"
                title="Panggil Antrean Pasien ke Ruang Pemeriksaan">
                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                </svg>
                <span class="btn-text">Panggil Pasien</span>
            </button>
            @endif
        </div>
    </div>

    <!-- Error Validation Alert -->
    @if($errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs shadow-sm">
        <p class="font-bold mb-1">Terdapat kesalahan pengisian formulir:</p>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Profile Santri Summary Card -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Identitas Santri</span>
            <p class="text-sm font-bold text-slate-800">{{ $santri->nama ?? '-' }}</p>
            <p class="text-xs text-slate-500 font-mono">NIS: {{ $santri->no_induk ?? $santri->id_santri ?? '-' }} &bull; {{ $santri->jenis_kelamin_teks }}</p>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">No. Rekam Medis (RM)</span>
            <p class="text-sm font-mono font-bold text-blue-600">{{ $santri->no_rm ?? 'Otomatis dibuat saat simpan' }}</p>
            <p class="text-xs text-slate-500">{{ $santri->tanggal_lahir ? \Carbon\Carbon::parse($santri->tanggal_lahir)->age . ' tahun' : '-' }}</p>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Domisili Pesantren</span>
            <p class="text-sm font-semibold text-slate-800">{{ $santri->asrama ?? '-' }}</p>
            <p class="text-xs text-slate-500">{{ $santri->kamar ?? '-' }} &bull; {{ $santri->kelas ?? '-' }}</p>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Alergi & Golongan Darah</span>
            <p class="text-xs font-semibold {{ !empty($santri->alergi) ? 'text-rose-600' : 'text-slate-600' }}">
                Alergi: {{ $santri->alergi ?: 'Tidak ada alergi' }}
            </p>
            <p class="text-xs text-slate-500">Gol. Darah: {{ $santri->golongan_darah ?? '-' }}</p>
        </div>
    </div>

    <!-- Main Medical Examination Form -->
    <form method="POST" action="{{ route('pemeriksaan.store') }}" id="formPemeriksaan" class="space-y-6">
        @csrf
        <input type="hidden" name="id_pendaftaran" value="{{ $pendaftaran->id_pendaftaran }}">

        <!-- 1. Tanda-tanda Vital (TTV) -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 mb-4 flex items-center gap-2">
                <span class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center text-xs">1</span>
                Tanda-tanda Vital (TTV) & Kondisi Fisik
            </h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tekanan Darah (TD)</label>
                    <div class="relative">
                        <input type="text" name="tekanan_darah" value="{{ old('tekanan_darah') }}" placeholder="120/80" 
                               class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <span class="absolute right-3 top-2 text-[10px] text-slate-400 font-mono">mmHg</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Denyut Nadi</label>
                    <div class="relative">
                        <input type="number" name="nadi" value="{{ old('nadi') }}" placeholder="80" min="30" max="250"
                               class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <span class="absolute right-3 top-2 text-[10px] text-slate-400 font-mono">bpm</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Frekuensi Pernapasan</label>
                    <div class="relative">
                        <input type="number" name="respirasi" value="{{ old('respirasi') }}" placeholder="20" min="8" max="80"
                               class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <span class="absolute right-3 top-2 text-[10px] text-slate-400 font-mono">x/mnt</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Suhu Tubuh</label>
                    <div class="relative">
                        <input type="number" step="0.1" name="suhu" value="{{ old('suhu') }}" placeholder="36.5" min="30.0" max="45.0"
                               class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <span class="absolute right-3 top-2 text-[10px] text-slate-400 font-mono">°C</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Keluhan & Anamnesa -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 mb-4 flex items-center gap-2">
                <span class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center text-xs">2</span>
                Anamnesa &amp; Keluhan Klinis
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Keluhan Utama Pasien <span class="text-rose-500">*</span></label>
                    <textarea name="keluhan" rows="3" required placeholder="Tuliskan keluhan utama pasien secara rinci..." 
                              class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('keluhan', $pendaftaran->keluhan_awal) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tambahan / Riwayat Penyakit Sekarang</label>
                    <textarea name="catatan" rows="3" placeholder="Pemeriksaan fisik tambahan, anjuran istirahat atau edukasi pasien..." 
                              class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('catatan') }}</textarea>
                </div>
            </div>
        </div>

        <!-- 3. Diagnosa ICD-10 & Tindakan Medis -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Diagnosa ICD-10 -->
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
                        <span class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center text-xs">3</span>
                        Diagnosa Penyakit (ICD-10)
                    </h2>
                    <div class="space-y-3">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-semibold text-slate-700">Katalog Diagnosa Penyakit (ICD-10)</label>
                                <span class="text-[10px] text-blue-600 font-mono" id="penyakitSearchStatus"></span>
                            </div>

                            <div class="relative" id="wrapperLiveSearchPenyakit">
                                <div class="relative flex items-center">
                                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    @php
                                        $selectedPenyakit = $masterPenyakit->firstWhere('id_penyakit', old('id_penyakit'));
                                        $penyakitDisplay = $selectedPenyakit ? ($selectedPenyakit->kode_icd ? '[' . $selectedPenyakit->kode_icd . '] ' : '') . $selectedPenyakit->nama_penyakit : '';
                                    @endphp
                                    <input type="text" id="cari_penyakit" autocomplete="off"
                                           value="{{ $penyakitDisplay }}"
                                           placeholder="Ketik cari diagnosa penyakit / ICD-10 (gunakan ↑↓ & Enter)..." 
                                           class="w-full pl-8 pr-7 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-800 transition">
                                    <button type="button" id="btnClearPenyakit" onclick="resetLiveSearchPenyakit()" 
                                            class="absolute right-2 top-2 text-slate-400 hover:text-rose-600 {{ $selectedPenyakit ? '' : 'hidden' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>

                                <!-- Floating Dropdown List LiveSearch Penyakit -->
                                <div id="dropdownListPenyakit" class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto divide-y divide-slate-100 hidden">
                                    <!-- Rendered dynamically -->
                                </div>

                                <!-- Underlying Select for Form Submit -->
                                <select name="id_penyakit" id="id_penyakit" class="hidden">
                                    <option value="">-- Tanpa Diagnosa Katalog --</option>
                                    @foreach($masterPenyakit as $penyakit)
                                        <option value="{{ $penyakit->id_penyakit }}" 
                                                data-nama="{{ $penyakit->nama_penyakit }}"
                                                data-icd="{{ $penyakit->kode_icd ?? '-' }}"
                                                {{ old('id_penyakit') == $penyakit->id_penyakit ? 'selected' : '' }}>
                                            {{ $penyakit->nama_penyakit }} ({{ $penyakit->kode_icd ?? '-' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Diagnosa Kerja / Tambahan</label>
                            <input type="text" name="diagnosa_lain" value="{{ old('diagnosa_lain') }}" placeholder="Diagnosa deskriptif tambahan bila perlu..."
                                   class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tindakan Medis -->
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
                        <span class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center text-xs">4</span>
                        Tindakan Medis &amp; Tarif
                    </h2>
                    <div class="space-y-3">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-semibold text-slate-700">Pilih Tindakan Medis</label>
                                <span class="text-[10px] text-blue-600 font-mono" id="tindakanSearchStatus"></span>
                            </div>

                            <div class="relative" id="wrapperLiveSearchTindakan">
                                <div class="relative flex items-center">
                                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    <input type="text" id="cari_tindakan" autocomplete="off"
                                           placeholder="Ketik untuk mencari tindakan medis (gunakan ↑↓ & Enter)..." 
                                           class="w-full pl-8 pr-7 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-800 transition">
                                    <button type="button" id="btnClearTindakan" onclick="resetLiveSearchTindakan()" 
                                            class="absolute right-2 top-2 text-slate-400 hover:text-rose-600 hidden">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>

                                <!-- Floating Dropdown List LiveSearch Tindakan -->
                                <div id="dropdownListTindakan" class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto divide-y divide-slate-100 hidden">
                                    <!-- Rendered dynamically -->
                                </div>

                                <!-- Underlying Select for Form Submit & hitungTindakan -->
                                <select name="id_tindakan" id="id_tindakan" onchange="hitungTindakan()" class="hidden">
                                    <option value="" data-harga="0" data-jenis="normal">-- Tanpa Tindakan Tambahan --</option>
                                    @foreach($masterTindakan as $tindakan)
                                        <option value="{{ $tindakan->id_tindakan }}" 
                                                data-harga="{{ (float)$tindakan->harga }}" 
                                                data-jenis="{{ strtolower($tindakan->jenis_input ?? 'normal') }}"
                                                {{ old('id_tindakan') == $tindakan->id_tindakan ? 'selected' : '' }}>
                                            {{ $tindakan->nama_tindakan }} - Rp {{ number_format((float)$tindakan->harga, 0, ',', '.') }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3" id="wrapperJumlahTindakan">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1" id="labelJumlahTindakan">Jumlah</label>
                                <input type="number" name="jumlah_tindakan" id="jumlah_tindakan" value="{{ old('jumlah_tindakan', 1) }}" min="1" max="100" oninput="hitungTindakan()"
                                       class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Subtotal Tindakan</label>
                                <div id="displaySubtotalTindakan" class="px-3 py-2 text-xs font-bold font-mono text-emerald-600 bg-slate-50 border border-slate-200 rounded-lg">
                                    Rp 0
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tindakan Khusus / Lainnya</label>
                            <input type="text" name="tindakan_lain" value="{{ old('tindakan_lain') }}" placeholder="Deskripsi jika tindakan khusus / lainnya..."
                                   class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Resep Obat & Multi-Item Farmasi -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/90 shadow-sm space-y-5">
            <div class="flex items-center justify-between pb-1 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xs font-bold ring-1 ring-blue-500/20">5</span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Resep Obat &amp; Terapi Farmasi</h2>
                        <p class="text-[11px] text-slate-500">Pilih obat dari master data atau tambahkan multi-item terapi obat untuk pasien.</p>
                    </div>
                </div>
                <button type="button" onclick="tambahBarisObat()" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-xl text-xs font-semibold transition-all shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Item Obat</span>
                </button>
            </div>

            <!-- List Item Resep (Card Container - No overflow scroll clipping) -->
            <div id="containerObat" class="space-y-3.5">
                @php
                    $oldResepItems = old('resep_items');
                    if (empty($oldResepItems) || !is_array($oldResepItems)) {
                        $oldResepItems = [['id_obat' => '', 'qty' => 1, 'aturan_pakai' => '']];
                    }
                @endphp

                @foreach($oldResepItems as $idx => $oldItem)
                    @php
                        $selectedOldObat = $masterObat->firstWhere('id_obat', $oldItem['id_obat'] ?? null);
                        $displayOldObat = $selectedOldObat ? $selectedOldObat->nama_obat . ' (' . $selectedOldObat->satuan . ') - Stok: ' . $selectedOldObat->stok : '';
                    @endphp
                    <div class="baris-obat bg-slate-50/70 hover:bg-slate-50/90 border border-slate-200 rounded-xl p-4 transition-all" data-row-index="{{ $idx }}">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                            <!-- Kolom Nama Obat -->
                            <div class="md:col-span-5 relative livesearch-obat-cell">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5 flex items-center justify-between">
                                    <span>Nama Obat / Alkes</span>
                                    <span class="text-[10px] text-slate-400 font-normal">Cari live &bull; ↑↓ panah</span>
                                </label>
                                <div class="relative">
                                    <div class="relative flex items-center">
                                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                        </svg>
                                        <input type="text" autocomplete="off" placeholder="Ketik nama obat (misal: Paracetamol)..." 
                                               value="{{ $displayOldObat }}"
                                               onfocus="bukaDropdownObat(this)" oninput="liveSearchObat(this)" onkeydown="handleObatKeydown(event, this)"
                                               class="input-display-obat w-full pl-9 pr-8 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
                                        <button type="button" onclick="clearObatPilihan(this)" class="btn-clear-obat absolute right-2.5 top-2 text-slate-400 hover:text-rose-600 transition-colors {{ $selectedOldObat ? '' : 'hidden' }}" title="Hapus pilihan obat">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                    <div class="dropdown-list-obat absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto divide-y divide-slate-100 hidden"></div>
                                    <select name="resep_items[{{ $idx }}][id_obat]" class="select-obat hidden">
                                        <option value="">-- Pilih Obat --</option>
                                        @foreach($masterObat as $obat)
                                            <option value="{{ $obat->id_obat }}" data-nama="{{ $obat->nama_obat }}" data-satuan="{{ $obat->satuan }}" data-stok="{{ $obat->stok }}" data-lokasi="{{ $obat->lokasi_rak ?? '-' }}" {{ (string)($oldItem['id_obat'] ?? '') === (string)$obat->id_obat ? 'selected' : '' }}>
                                                {{ $obat->nama_obat }} (Stok: {{ $obat->stok }} {{ $obat->satuan }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <!-- Kolom Jumlah (Qty) -->
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Jumlah (Qty)
                                </label>
                                <div class="relative">
                                    <input type="number" name="resep_items[{{ $idx }}][qty]" min="1" value="{{ $oldItem['qty'] ?? 1 }}" 
                                           class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
                                </div>
                            </div>

                            <!-- Kolom Aturan Pakai -->
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Aturan Pakai
                                </label>
                                <input type="text" name="resep_items[{{ $idx }}][aturan_pakai]" value="{{ $oldItem['aturan_pakai'] ?? '' }}" placeholder="Contoh: 3x1 tablet sesudah makan" 
                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
                            </div>

                            <!-- Tombol Hapus Baris -->
                            <div class="md:col-span-1 flex items-center justify-end pb-0.5">
                                <button type="button" onclick="hapusBarisObat(this)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" title="Hapus item obat ini">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Catatan Resep Teks Bebas -->
            <div class="pt-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Catatan Resep Teks Bebas <span class="text-slate-400 font-normal">(Opsional)</span>
                </label>
                <textarea name="resep_obat" rows="3" placeholder="Tuliskan instruksi atau catatan resep bebas jika diperlukan..." 
                          class="w-full p-3 text-xs font-mono border border-slate-200 rounded-xl text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-blue-500 focus:outline-none focus:border-blue-500 transition-all shadow-sm">{{ old('resep_obat') }}</textarea>
                <p class="text-[11px] text-slate-400 mt-1.5 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-blue-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Resep obat otomatis diteruskan ke modul Apotek / Farmasi untuk verifikasi &amp; dispensing.
                </p>
            </div>
        </div>

        <!-- 5. Keputusan Akhir Dokter -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 mb-3 flex items-center gap-2">
                <span class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center text-xs">6</span>
                Keputusan Akhir Dokter <span class="text-rose-500">*</span>
            </h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <label class="cursor-pointer">
                    <input type="radio" name="keputusan_akhir" value="RAWAT_JALAN" checked class="peer sr-only">
                    <div class="p-3 text-center border-2 border-slate-200 rounded-xl peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:bg-slate-50 transition-all">
                        <span class="block text-base font-bold text-slate-800 peer-checked:text-blue-700">Rawat Jalan</span>
                        <span class="text-[11px] text-slate-500">Boleh kembali ke asrama</span>
                    </div>
                </label>

                <label class="cursor-pointer">
                    <input type="radio" name="keputusan_akhir" value="RAWAT_INAP" class="peer sr-only">
                    <div class="p-3 text-center border-2 border-slate-200 rounded-xl peer-checked:border-rose-600 peer-checked:bg-rose-50/50 hover:bg-slate-50 transition-all">
                        <span class="block text-base font-bold text-slate-800 peer-checked:text-rose-700">Rawat Inap</span>
                        <span class="text-[11px] text-slate-500">Opname di Poskestren</span>
                    </div>
                </label>

                <label class="cursor-pointer">
                    <input type="radio" name="keputusan_akhir" value="RUJUK" class="peer sr-only">
                    <div class="p-3 text-center border-2 border-slate-200 rounded-xl peer-checked:border-amber-600 peer-checked:bg-amber-50/50 hover:bg-slate-50 transition-all">
                        <span class="block text-base font-bold text-slate-800 peer-checked:text-amber-700">Rujuk RS</span>
                        <span class="text-[11px] text-slate-500">Rujukan rumah sakit lanjutan</span>
                    </div>
                </label>

                <label class="cursor-pointer">
                    <input type="radio" name="keputusan_akhir" value="PULANG" class="peer sr-only">
                    <div class="p-3 text-center border-2 border-slate-200 rounded-xl peer-checked:border-indigo-600 peer-checked:bg-indigo-50/50 hover:bg-slate-50 transition-all">
                        <span class="block text-base font-bold text-slate-800 peer-checked:text-indigo-700">Izin Pulang</span>
                        <span class="text-[11px] text-slate-500">Istirahat di rumah wali</span>
                    </div>
                </label>
            </div>

            <!-- Bangsal & Bed Selector (Appears if RAWAT_INAP is selected) -->
            <div id="wrapperRawatInapSelection" class="hidden mt-4 p-4 sm:p-5 rounded-2xl border border-slate-200 bg-slate-50/70 shadow-xs space-y-4">
                <!-- Header with Icon & Availability Badges -->
                <div class="flex items-center justify-between flex-wrap gap-2 pb-3 border-b border-slate-200">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-200/60 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Sinkronisasi Alokasi Bangsal &amp; Tempat Tidur</h3>
                            <p class="text-[11px] text-slate-500">Pilih kamar dan tempat tidur kosong secara langsung untuk rawat inap santri</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>Tersedia: <strong>{{ $summaryKamar['tersedia'] ?? 0 }} Bed</strong></span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                            <span>Terisi: <strong>{{ $summaryKamar['terisi'] ?? 0 }} Pasien</strong></span>
                        </span>
                    </div>
                </div>

                @php
                    $genderRaw = $santri?->jenis_kelamin instanceof \BackedEnum ? $santri->jenis_kelamin->value : ($santri?->jenis_kelamin_value ?? (is_scalar($santri?->jenis_kelamin) ? (string)$santri->jenis_kelamin : 'L'));
                    $genderSantri = strtoupper(trim((string) $genderRaw));
                    $genderLabel = $genderSantri === 'P' ? 'Santri Putri' : 'Santri Putra';
                    $targetKategori = $genderSantri === 'P' ? 'Putri' : 'Putra';
                @endphp

                <!-- Patient & Recommendation Banner -->
                <div class="p-3 bg-white rounded-xl border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs shadow-2xs">
                    <div class="flex items-center gap-2 min-w-0">
                        <svg class="w-4 h-4 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <span class="text-slate-600 truncate">
                            Pasien: <strong class="text-slate-900">{{ $santri->nama ?? '-' }}</strong> ({{ $genderLabel }}) &bull; Rekomendasi: <span class="font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200/50">Bangsal {{ $targetKategori }} / Umum</span>
                        </span>
                    </div>
                </div>

                <!-- Form Controls: Kamar Dropdown & Bed Select fallback -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-end">
                    <div>
                        <label for="kamar_rawat" class="block text-xs font-bold text-slate-700 mb-1">
                            Pilihan Bangsal / Kamar <span class="text-rose-500">*</span>
                        </label>
                        <select name="kamar_rawat" id="kamar_rawat" onchange="updateBedOptions()" class="w-full px-3.5 py-2.5 text-xs font-semibold border border-slate-300 rounded-xl text-slate-800 bg-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none transition shadow-2xs">
                            @if(isset($bedLayout) && count($bedLayout) > 0)
                                @foreach($bedLayout as $kamarName => $beds)
                                    @php
                                        $kamarObj = isset($masterKamars) ? $masterKamars->firstWhere('nama_kamar', $kamarName) : null;
                                        $emptyCount = collect($beds)->where('status', 'TERSEDIA')->count();
                                        $kategori = $kamarObj?->kategori ?? 'Putra';
                                        $isMatchGender = in_array($kategori, [$targetKategori, 'Umum'], true);
                                    @endphp
                                    <option value="{{ $kamarName }}" {{ $isMatchGender && $emptyCount > 0 ? 'data-preferred="true"' : '' }}>
                                        {{ $kamarName }} [{{ $kategori }}] &bull; {{ $emptyCount }} Bed Kosong / {{ count($beds) }} Total {{ $emptyCount === 0 ? '(Penuh)' : '' }}
                                    </option>
                                @endforeach
                            @else
                                <option value="Kamar Shofa">Kamar Shofa [Putra]</option>
                                <option value="Kamar Marwah">Kamar Marwah [Putri]</option>
                                <option value="Kamar Arafah">Kamar Arafah [Umum]</option>
                            @endif
                            <option value="ANTREAN">-- Masuk Antrean Admisi Bangsal (Alokasikan oleh Petugas Bangsal) --</option>
                        </select>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="bed_rawat" class="text-xs font-bold text-slate-700">
                                Bed Terpilih <span class="text-rose-500">*</span>
                            </label>
                        </div>
                        <select name="bed_rawat" id="bed_rawat" onchange="selectBed(this.value)" class="w-full px-3.5 py-2.5 text-xs font-semibold border border-slate-300 rounded-xl text-slate-800 bg-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none transition shadow-2xs">
                            <!-- Populated dynamically by updateBedOptions() -->
                        </select>
                    </div>
                </div>

                <!-- Interactive Visual Bed Cards Grid -->
                <div class="space-y-2 pt-1">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <span class="text-xs font-bold text-slate-700">Pilih Langsung Tempat Tidur (Bed):</span>
                    </div>
                    <div id="bedGridContainer" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-2 sm:gap-2.5">
                        <!-- Populated dynamically as interactive clickable cards by updateBedOptions() -->
                    </div>
                </div>

                <!-- Dynamic Status / Confirmation Strip -->
                <div id="noticeBedAvailability" class="text-xs text-emerald-900 bg-emerald-50/90 p-3 rounded-xl border border-emerald-200 transition-all">
                    <!-- Updated dynamically by updateSelectedBedFeedback() -->
                </div>
            </div>
        </div>

        <!-- Tombol Aksi Simpan -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('pemeriksaan.index') }}" class="px-5 py-2.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-all">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition-all flex items-center gap-2">
                <span>Simpan Hasil Pemeriksaan</span>
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    let barisIndex = {{ max(1, count(old('resep_items', []))) }};

    function hitungTindakan() {
        const select = document.getElementById('id_tindakan');
        const selectedOption = select.options[select.selectedIndex];
        const harga = parseFloat(selectedOption?.getAttribute('data-harga') || 0);
        const jenis = selectedOption?.getAttribute('data-jenis') || 'normal';
        const inputQty = document.getElementById('jumlah_tindakan');
        const labelQty = document.getElementById('labelJumlahTindakan');

        let subtotal = 0;
        if (jenis === 'jumlah') {
            if (inputQty) {
                inputQty.removeAttribute('readonly');
                inputQty.classList.remove('bg-slate-100', 'text-slate-400', 'cursor-not-allowed');
            }
            if (labelQty) {
                labelQty.innerHTML = 'Jumlah / Qty <span class="text-blue-500 font-normal">(Per Kuantitas)</span>';
            }
            const qty = Math.max(1, parseInt(inputQty?.value || 1));
            subtotal = harga * qty;
        } else if (jenis === 'lainnya') {
            if (inputQty) {
                inputQty.value = 1;
                inputQty.setAttribute('readonly', 'readonly');
                inputQty.classList.add('bg-slate-100', 'text-slate-400', 'cursor-not-allowed');
            }
            if (labelQty) {
                labelQty.innerHTML = 'Jumlah <span class="text-slate-400 font-normal">(Tarif Khusus Kasir)</span>';
            }
            subtotal = 0;
        } else {
            // Normal (Tarif Flat 1x)
            if (inputQty) {
                inputQty.value = 1;
                inputQty.setAttribute('readonly', 'readonly');
                inputQty.classList.add('bg-slate-100', 'text-slate-400', 'cursor-not-allowed');
            }
            if (labelQty) {
                labelQty.innerHTML = 'Jumlah <span class="text-slate-400 font-normal">(Tarif Flat / 1x)</span>';
            }
            subtotal = harga;
        }

        document.getElementById('displaySubtotalTindakan').innerText = 'Rp ' + subtotal.toLocaleString('id-ID');
    }

    document.addEventListener('DOMContentLoaded', function() {
        hitungTindakan();
    });

    // --- Keyboard Navigation Helper (Arrow Up, Arrow Down, Enter, Escape) ---
    // --- Keyboard Navigation Helper (Arrow Up, Arrow Down, Enter, Escape, Tab) ---
    function handleLiveSearchKeydown(e, listEl, input = null) {
        if (!listEl) return;
        const items = listEl.querySelectorAll('.livesearch-item');
        if (items.length === 0) {
            if (e.key === 'Escape') {
                listEl.classList.add('hidden');
            } else if (e.key === 'Enter') {
                e.preventDefault();
            }
            return;
        }

        let currentIndex = -1;
        items.forEach((item, idx) => {
            if (item.classList.contains('is-active')) currentIndex = idx;
        });

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (listEl.classList.contains('hidden')) {
                listEl.classList.remove('hidden');
                currentIndex = 0;
            } else {
                currentIndex = (currentIndex + 1) % items.length;
            }
            highlightLiveSearchItem(items, currentIndex);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (listEl.classList.contains('hidden')) {
                listEl.classList.remove('hidden');
                currentIndex = items.length - 1;
            } else {
                currentIndex = (currentIndex - 1 + items.length) % items.length;
            }
            highlightLiveSearchItem(items, currentIndex);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (!listEl.classList.contains('hidden')) {
                if (currentIndex >= 0 && currentIndex < items.length) {
                    items[currentIndex].click();
                } else if (items.length > 0) {
                    items[0].click();
                }
            }
        } else if (e.key === 'Tab') {
            if (!listEl.classList.contains('hidden') && items.length > 0) {
                if (currentIndex >= 0 && currentIndex < items.length) {
                    items[currentIndex].click();
                } else {
                    items[0].click();
                }
            }
        } else if (e.key === 'Escape') {
            e.preventDefault();
            listEl.classList.add('hidden');
            clearLiveSearchHighlight(items);
        }
    }

    function highlightLiveSearchItem(items, index) {
        items.forEach((item, idx) => {
            if (idx === index) {
                item.classList.add('is-active', 'bg-blue-50', 'border-l-4', 'border-blue-600');
                item.classList.remove('border-transparent');
                item.scrollIntoView({ block: 'nearest' });
            } else {
                item.classList.remove('is-active', 'bg-blue-50', 'border-l-4', 'border-blue-600');
                item.classList.add('border-transparent');
            }
        });
    }

    function clearLiveSearchHighlight(items) {
        items.forEach(item => {
            item.classList.remove('is-active', 'bg-blue-50', 'border-l-4', 'border-blue-600');
            item.classList.add('border-transparent');
        });
    }

    function handleObatKeydown(e, input) {
        const row = input.closest('.baris-obat') || input.closest('.resep-row') || input.closest('.livesearch-obat-cell') || input.closest('tr');
        if (!row) return;
        const listEl = row.querySelector('.dropdown-list-obat');
        if (!listEl) return;

        if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && (listEl.classList.contains('hidden') || listEl.querySelectorAll('.livesearch-item').length === 0)) {
            e.preventDefault();
            liveSearchObat(input, true);
            return;
        }

        handleLiveSearchKeydown(e, listEl, input);
    }

    // --- LiveSearch Diagnosa Penyakit (ICD-10) ---
    let debouncePenyakit = null;
    const inputPenyakit = document.getElementById('cari_penyakit');
    const listPenyakit = document.getElementById('dropdownListPenyakit');
    const selectPenyakit = document.getElementById('id_penyakit');
    const btnClearPenyakit = document.getElementById('btnClearPenyakit');
    const statusPenyakit = document.getElementById('penyakitSearchStatus');

    function renderPenyakitList(items) {
        if (!listPenyakit) return;
        listPenyakit.innerHTML = '';

        if (!items || items.length === 0) {
            listPenyakit.innerHTML = '<div class="p-3 text-center text-slate-400 text-xs">Diagnosa penyakit tidak ditemukan</div>';
            listPenyakit.classList.remove('hidden');
            return;
        }

        items.forEach((item, index) => {
            const row = document.createElement('div');
            row.className = 'livesearch-item p-2.5 hover:bg-blue-50/80 cursor-pointer flex items-center justify-between transition-colors text-xs border-b border-slate-100 last:border-b-0 border-l-4 border-transparent';
            row.innerHTML = `
                <div>
                    <div class="font-bold text-slate-800">${item.nama_penyakit}</div>
                    <div class="text-[10px] text-slate-500">${item.keterangan || 'Katalog Diagnosa Medis'}</div>
                </div>
                <div class="text-right">
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold font-mono bg-blue-50 text-blue-700 border border-blue-200">
                        ${item.kode_icd || '-'}
                    </span>
                </div>
            `;
            row.onclick = () => pilihPenyakitItem(item);
            row.addEventListener('mouseenter', () => {
                const all = listPenyakit.querySelectorAll('.livesearch-item');
                highlightLiveSearchItem(all, Array.from(all).indexOf(row));
            });
            listPenyakit.appendChild(row);
        });
        listPenyakit.classList.remove('hidden');
    }

    function liveSearchPenyakit() {
        clearTimeout(debouncePenyakit);
        const q = inputPenyakit ? inputPenyakit.value.trim() : '';
        if (statusPenyakit) statusPenyakit.innerText = 'Mencari...';

        debouncePenyakit = setTimeout(() => {
            fetch(`{{ route('penyakit.search') }}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                if (statusPenyakit) statusPenyakit.innerText = `${data.length} hasil`;
                renderPenyakitList(data);
            })
            .catch(() => {
                if (statusPenyakit) statusPenyakit.innerText = '';
            });
        }, 150);
    }

    function pilihPenyakitItem(item) {
        if (!selectPenyakit || !inputPenyakit) return;

        let opt = selectPenyakit.querySelector(`option[value="${item.id_penyakit}"]`);
        if (!opt) {
            opt = document.createElement('option');
            opt.value = item.id_penyakit;
            selectPenyakit.appendChild(opt);
        }
        opt.setAttribute('data-nama', item.nama_penyakit);
        opt.setAttribute('data-icd', item.kode_icd || '-');
        opt.innerText = `${item.nama_penyakit} (${item.kode_icd || '-'})`;
        selectPenyakit.value = item.id_penyakit;

        const icdText = item.kode_icd && item.kode_icd !== '-' ? `[${item.kode_icd}] ` : '';
        inputPenyakit.value = `${icdText}${item.nama_penyakit}`;

        if (btnClearPenyakit) btnClearPenyakit.classList.remove('hidden');
        if (listPenyakit) listPenyakit.classList.add('hidden');
        if (statusPenyakit) statusPenyakit.innerText = '';
    }

    function resetLiveSearchPenyakit() {
        if (selectPenyakit) selectPenyakit.value = '';
        if (inputPenyakit) {
            inputPenyakit.value = '';
            inputPenyakit.focus();
        }
        if (btnClearPenyakit) btnClearPenyakit.classList.add('hidden');
        if (listPenyakit) listPenyakit.classList.add('hidden');
        if (statusPenyakit) statusPenyakit.innerText = '';
    }

    if (inputPenyakit) {
        inputPenyakit.addEventListener('input', liveSearchPenyakit);
        inputPenyakit.addEventListener('keydown', (e) => handleLiveSearchKeydown(e, listPenyakit));
        inputPenyakit.addEventListener('focus', () => {
            if (inputPenyakit.value.trim() === '' || (listPenyakit && listPenyakit.children.length === 0)) {
                liveSearchPenyakit();
            } else if (listPenyakit) {
                listPenyakit.classList.remove('hidden');
            }
        });
    }

    // --- LiveSearch Tindakan with Floating Dropdown List ---
    let debounceTindakan = null;
    const inputTindakan = document.getElementById('cari_tindakan');
    const listTindakan = document.getElementById('dropdownListTindakan');
    const selectTindakan = document.getElementById('id_tindakan');
    const btnClearTindakan = document.getElementById('btnClearTindakan');
    const statusTindakan = document.getElementById('tindakanSearchStatus');

    function renderTindakanList(items) {
        if (!listTindakan) return;
        listTindakan.innerHTML = '';

        if (!items || items.length === 0) {
            listTindakan.innerHTML = '<div class="p-3 text-center text-slate-400 text-xs">Tindakan tidak ditemukan</div>';
            listTindakan.classList.remove('hidden');
            return;
        }

        items.forEach(item => {
            const row = document.createElement('div');
            row.className = 'livesearch-item p-2.5 hover:bg-blue-50/80 cursor-pointer flex items-center justify-between transition-colors text-xs border-b border-slate-100 last:border-b-0 border-l-4 border-transparent';
            row.innerHTML = `
                <div>
                    <div class="font-bold text-slate-800">${item.nama_tindakan}</div>
                    <div class="text-[10px] text-slate-500">${item.satuan || 'Tindakan'} &bull; Input: ${item.jenis_input || 'Normal'}</div>
                </div>
                <div class="text-right">
                    <span class="font-bold text-emerald-600 font-mono">${item.harga_formatted || ('Rp ' + Number(item.harga).toLocaleString('id-ID'))}</span>
                </div>
            `;
            row.onclick = () => pilihTindakanItem(item);
            row.addEventListener('mouseenter', () => {
                const all = listTindakan.querySelectorAll('.livesearch-item');
                highlightLiveSearchItem(all, Array.from(all).indexOf(row));
            });
            listTindakan.appendChild(row);
        });
        listTindakan.classList.remove('hidden');
    }

    function liveSearchTindakan() {
        clearTimeout(debounceTindakan);
        const q = inputTindakan ? inputTindakan.value.trim() : '';
        if (statusTindakan) statusTindakan.innerText = 'Mencari...';

        debounceTindakan = setTimeout(() => {
            fetch(`{{ route('tindakan.search') }}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                if (statusTindakan) statusTindakan.innerText = `${data.length} hasil`;
                renderTindakanList(data);
            })
            .catch(() => {
                if (statusTindakan) statusTindakan.innerText = '';
            });
        }, 150);
    }

    function pilihTindakanItem(item) {
        if (!selectTindakan || !inputTindakan) return;
        
        let opt = selectTindakan.querySelector(`option[value="${item.id_tindakan}"]`);
        if (!opt) {
            opt = document.createElement('option');
            opt.value = item.id_tindakan;
            selectTindakan.appendChild(opt);
        }
        opt.setAttribute('data-harga', item.harga);
        opt.setAttribute('data-jenis', item.jenis_input || 'normal');
        opt.innerText = `${item.nama_tindakan} - ${item.harga_formatted}`;
        selectTindakan.value = item.id_tindakan;

        inputTindakan.value = `${item.nama_tindakan} (${item.harga_formatted || ('Rp ' + Number(item.harga).toLocaleString('id-ID'))})`;
        if (btnClearTindakan) btnClearTindakan.classList.remove('hidden');
        if (listTindakan) listTindakan.classList.add('hidden');
        if (statusTindakan) statusTindakan.innerText = '';

        hitungTindakan();
    }

    function resetLiveSearchTindakan() {
        if (selectTindakan) selectTindakan.value = '';
        if (inputTindakan) {
            inputTindakan.value = '';
            inputTindakan.focus();
        }
        if (btnClearTindakan) btnClearTindakan.classList.add('hidden');
        if (listTindakan) listTindakan.classList.add('hidden');
        if (statusTindakan) statusTindakan.innerText = '';
        hitungTindakan();
    }

    if (inputTindakan) {
        inputTindakan.addEventListener('input', liveSearchTindakan);
        inputTindakan.addEventListener('keydown', (e) => handleLiveSearchKeydown(e, listTindakan));
        inputTindakan.addEventListener('focus', () => {
            if (inputTindakan.value.trim() === '' || (listTindakan && listTindakan.children.length === 0)) {
                liveSearchTindakan();
            } else if (listTindakan) {
                listTindakan.classList.remove('hidden');
            }
        });
    }

    // --- LiveSearch Resep Obat with Floating Dropdown List ---
    let debounceObatMap = {};

    function bukaDropdownObat(input) {
        liveSearchObat(input);
    }

    function liveSearchObat(input, immediate = false) {
        const row = input.closest('.baris-obat') || input.closest('.resep-row') || input.closest('.livesearch-obat-cell') || input.closest('tr');
        if (!row) return;
        const listEl = row.querySelector('.dropdown-list-obat');
        const select = row.querySelector('.select-obat');
        const btnClear = row.querySelector('.btn-clear-obat');
        const q = input.value.trim();
        const rowId = row.dataset.rowIndex || '0';

        if (btnClear) {
            if (input.value) {
                btnClear.classList.remove('hidden');
            } else {
                btnClear.classList.add('hidden');
            }
        }

        clearTimeout(debounceObatMap[rowId]);

        const executeSearch = () => {
            fetch(`{{ route('obat.search') }}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                if (!listEl) return;
                listEl.innerHTML = '';
                if (!data || data.length === 0) {
                    listEl.innerHTML = '<div class="p-3 text-center text-slate-400 text-xs">Obat tidak ditemukan</div>';
                    listEl.classList.remove('hidden');
                    return;
                }

                data.forEach((item, idx) => {
                    const div = document.createElement('div');
                    div.className = 'livesearch-item p-2.5 hover:bg-blue-50/80 cursor-pointer flex items-center justify-between text-xs transition border-b border-slate-100 last:border-b-0 border-l-4 ' + (idx === 0 ? 'is-active bg-blue-50 border-blue-600' : 'border-transparent');
                    div.innerHTML = `
                        <div class="pr-2">
                            <div class="font-bold text-slate-800">${item.nama_obat}</div>
                            <div class="text-[10px] text-slate-500">${item.satuan} &bull; Rak: ${item.lokasi_rak || '-'}</div>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold ${item.is_low_stock ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'}">
                                Stok: ${item.stok}
                            </span>
                        </div>
                    `;
                    div.onclick = () => pilihObatItem(row, item);
                    div.addEventListener('mouseenter', () => {
                        const all = listEl.querySelectorAll('.livesearch-item');
                        highlightLiveSearchItem(all, Array.from(all).indexOf(div));
                    });
                    listEl.appendChild(div);
                });
                listEl.classList.remove('hidden');
            })
            .catch(() => {
                if (listEl) listEl.classList.add('hidden');
            });
        };

        if (immediate) {
            executeSearch();
        } else {
            debounceObatMap[rowId] = setTimeout(executeSearch, 150);
        }
    }

    function pilihObatItem(row, item) {
        const input = row.querySelector('.input-display-obat');
        const select = row.querySelector('.select-obat');
        const listEl = row.querySelector('.dropdown-list-obat');
        const btnClear = row.querySelector('.btn-clear-obat');

        if (input) {
            input.value = `${item.nama_obat} (${item.satuan}) - Stok: ${item.stok}`;
        }

        if (select) {
            let opt = select.querySelector(`option[value="${item.id_obat}"]`);
            if (!opt) {
                opt = document.createElement('option');
                opt.value = item.id_obat;
                select.appendChild(opt);
            }
            opt.setAttribute('data-nama', item.nama_obat);
            opt.setAttribute('data-satuan', item.satuan);
            opt.setAttribute('data-stok', item.stok);
            opt.setAttribute('data-lokasi', item.lokasi_rak || '-');
            opt.innerText = `${item.nama_obat} (Stok: ${item.stok} ${item.satuan})`;
            select.value = item.id_obat;
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        if (btnClear) btnClear.classList.remove('hidden');
        if (listEl) listEl.classList.add('hidden');

        // Auto focus to Qty input for seamless fast typing
        const qtyInput = row.querySelector('input[type="number"]') || row.querySelector('input[name*="[qty]"]');
        if (qtyInput) {
            setTimeout(() => {
                qtyInput.focus();
                qtyInput.select();
            }, 50);
        }
    }

    function clearObatPilihan(btn) {
        const row = btn.closest('.baris-obat') || btn.closest('tr') || btn.closest('.resep-row');
        const input = row.querySelector('.input-display-obat');
        const select = row.querySelector('.select-obat');
        const listEl = row.querySelector('.dropdown-list-obat');

        if (input) {
            input.value = '';
            input.focus();
        }
        if (select) {
            select.value = '';
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
        btn.classList.add('hidden');
        if (listEl) listEl.classList.add('hidden');
        liveSearchObat(input);
    }

    // Close all open dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        // Penyakit
        const wrapperPenyakit = document.getElementById('wrapperLiveSearchPenyakit');
        if (wrapperPenyakit && !wrapperPenyakit.contains(e.target)) {
            if (listPenyakit) listPenyakit.classList.add('hidden');
        }

        // Tindakan
        const wrapperTindakan = document.getElementById('wrapperLiveSearchTindakan');
        if (wrapperTindakan && !wrapperTindakan.contains(e.target)) {
            if (listTindakan) listTindakan.classList.add('hidden');
        }

        // Obat
        document.querySelectorAll('.livesearch-obat-cell').forEach(cell => {
            if (!cell.contains(e.target)) {
                const listO = cell.querySelector('.dropdown-list-obat');
                if (listO) listO.classList.add('hidden');
            }
        });
    });

    function tambahBarisObat() {
        const container = document.getElementById('containerObat');
        const optionsObat = `@foreach($masterObat as $obat)<option value="{{ $obat->id_obat }}" data-nama="{{ $obat->nama_obat }}" data-satuan="{{ $obat->satuan }}" data-stok="{{ $obat->stok }}" data-lokasi="{{ $obat->lokasi_rak ?? '-' }}">{{ $obat->nama_obat }} (Stok: {{ $obat->stok }} {{ $obat->satuan }})</option>@endforeach`;

        const newRow = document.createElement('div');
        newRow.className = 'baris-obat bg-slate-50/70 hover:bg-slate-50/90 border border-slate-200 rounded-xl p-4 transition-all';
        newRow.dataset.rowIndex = barisIndex;
        newRow.innerHTML = `
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                <div class="md:col-span-5 relative livesearch-obat-cell">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5 flex items-center justify-between">
                        <span>Nama Obat / Alkes</span>
                        <span class="text-[10px] text-slate-400 font-normal">Cari live &bull; ↑↓ panah</span>
                    </label>
                    <div class="relative">
                        <div class="relative flex items-center">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" autocomplete="off" placeholder="Ketik nama obat (misal: Paracetamol)..." 
                                   onfocus="bukaDropdownObat(this)" oninput="liveSearchObat(this)" onkeydown="handleObatKeydown(event, this)"
                                   class="input-display-obat w-full pl-9 pr-8 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
                            <button type="button" onclick="clearObatPilihan(this)" class="btn-clear-obat absolute right-2.5 top-2 text-slate-400 hover:text-rose-600 transition-colors hidden" title="Hapus pilihan obat">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div class="dropdown-list-obat absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto divide-y divide-slate-100 hidden"></div>
                        <select name="resep_items[${barisIndex}][id_obat]" class="select-obat hidden">
                            <option value="">-- Pilih Obat --</option>
                            ${optionsObat}
                        </select>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jumlah (Qty)</label>
                    <input type="number" name="resep_items[${barisIndex}][qty]" min="1" value="1" 
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
                </div>

                <div class="md:col-span-4">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Aturan Pakai</label>
                    <input type="text" name="resep_items[${barisIndex}][aturan_pakai]" placeholder="Contoh: 3x1 tablet sesudah makan" 
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
                </div>

                <div class="md:col-span-1 flex items-center justify-end pb-0.5">
                    <button type="button" onclick="hapusBarisObat(this)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" title="Hapus item obat ini">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </div>
            </div>
        `;
        container.appendChild(newRow);
        barisIndex++;
    }

    function hapusBarisObat(btn) {
        const rows = document.querySelectorAll('#containerObat .baris-obat');
        if (rows.length > 1) {
            btn.closest('.baris-obat').remove();
        } else {
            const row = btn.closest('.baris-obat');
            clearObatPilihan(row.querySelector('.btn-clear-obat'));
            row.querySelector('.select-obat').value = '';
            row.querySelector('input[type="number"]').value = '1';
            const aturan = row.querySelector('input[name*="[aturan_pakai]"]');
            if (aturan) aturan.value = '';
        }
    }

    const bedLayoutData = @json($bedLayoutJs ?? []);

    function toggleRawatInapSection() {
        const selected = document.querySelector('input[name="keputusan_akhir"]:checked')?.value;
        const wrapper = document.getElementById('wrapperRawatInapSelection');
        if (wrapper) {
            if (selected === 'RAWAT_INAP') {
                wrapper.classList.remove('hidden');
                
                // Auto-select preferred kamar based on gender if not already selected
                const kamarSelect = document.getElementById('kamar_rawat');
                if (kamarSelect && !kamarSelect.getAttribute('data-init-done')) {
                    const preferredOpt = kamarSelect.querySelector('option[data-preferred="true"]');
                    if (preferredOpt) {
                        kamarSelect.value = preferredOpt.value;
                    }
                    kamarSelect.setAttribute('data-init-done', 'true');
                }
                
                updateBedOptions();
            } else {
                wrapper.classList.add('hidden');
            }
        }
    }

    function selectBed(bedName) {
        const bedSelect = document.getElementById('bed_rawat');
        const kamarSelect = document.getElementById('kamar_rawat');
        if (bedSelect && bedSelect.value !== bedName) {
            bedSelect.value = bedName;
        }

        const kamar = kamarSelect ? kamarSelect.value : '';

        // Update visual card styles in bedGridContainer
        const cards = document.querySelectorAll('#bedGridContainer .bed-interactive-card');
        cards.forEach(card => {
            const isSelected = card.getAttribute('data-bed') === bedName;
            const badgeIcon = card.querySelector('.bed-status-badge');
            const stateLabel = card.querySelector('.bed-state-label');

            if (isSelected) {
                card.className = 'bed-interactive-card group relative p-3 rounded-xl border-2 border-emerald-600 bg-emerald-50 text-emerald-950 shadow-sm transition-all duration-150 text-left ring-2 ring-emerald-500/20';
                if (badgeIcon) {
                    badgeIcon.innerHTML = `
                        <span class="w-4 h-4 rounded-full bg-emerald-600 text-white flex items-center justify-center">
                            <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        </span>
                    `;
                }
                if (stateLabel) {
                    stateLabel.className = 'bed-state-label text-[10px] font-bold text-emerald-700 tracking-wide uppercase';
                    stateLabel.innerText = 'Terpilih';
                }
            } else {
                card.className = 'bed-interactive-card group relative p-3 rounded-xl border border-slate-200 bg-white hover:border-emerald-300 hover:bg-emerald-50/20 text-slate-800 shadow-2xs transition-all duration-150 text-left';
                if (badgeIcon) {
                    badgeIcon.innerHTML = `<span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>`;
                }
                if (stateLabel) {
                    stateLabel.className = 'bed-state-label text-[10px] font-medium text-emerald-600';
                    stateLabel.innerText = 'Kosong';
                }
            }
        });

        updateSelectedBedFeedback(bedName, kamar);
    }

    function updateSelectedBedFeedback(bedName, kamar) {
        const noticeEl = document.getElementById('noticeBedAvailability');
        if (!noticeEl) return;

        if (kamar === 'ANTREAN' || bedName === 'ANTREAN') {
            noticeEl.className = 'text-xs text-blue-900 bg-blue-50/90 p-3 rounded-xl border border-blue-200 transition-all flex items-start gap-2.5';
            noticeEl.innerHTML = `
                <svg class="w-4 h-4 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <span class="font-bold">Mode Antrean Admisi Aktif.</span>
                    <span class="text-blue-800"> Pasien akan dicatat pada daftar tunggu bangsal rawat inap agar petugas bangsal dapat mengalokasikan kamar saat santri tiba.</span>
                </div>
            `;
            return;
        }

        if (!bedName) {
            noticeEl.className = 'text-xs text-amber-900 bg-amber-50/90 p-3 rounded-xl border border-amber-200 transition-all flex items-start gap-2.5';
            noticeEl.innerHTML = `
                <svg class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Silakan pilih salah satu tempat tidur (Bed) yang tersedia di atas.</span>
            `;
            return;
        }

        noticeEl.className = 'text-xs text-emerald-950 bg-emerald-50/90 p-3 rounded-xl border border-emerald-200 transition-all flex items-start gap-2.5';
        noticeEl.innerHTML = `
            <svg class="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <span class="font-semibold text-emerald-900">Alokasi Terpilih: </span>
                <span class="font-bold text-emerald-950">${bedName}</span> di <span class="font-bold text-emerald-950">${kamar}</span>.
            </div>
        `;
    }

    function updateBedOptions() {
        const kamarSelect = document.getElementById('kamar_rawat');
        const bedSelect = document.getElementById('bed_rawat');
        const bedGridContainer = document.getElementById('bedGridContainer');
        const noticeEl = document.getElementById('noticeBedAvailability');
        if (!kamarSelect || !bedSelect) return;

        const kamar = kamarSelect.value;
        bedSelect.innerHTML = '';
        if (bedGridContainer) bedGridContainer.innerHTML = '';

        if (kamar === 'ANTREAN') {
            const opt = document.createElement('option');
            opt.value = 'ANTREAN';
            opt.innerText = '-- Alokasi Tempat Tidur oleh Petugas Admisi Bangsal --';
            bedSelect.appendChild(opt);
            bedSelect.value = 'ANTREAN';

            if (bedGridContainer) {
                bedGridContainer.innerHTML = `
                    <div class="col-span-full p-4 rounded-xl border border-dashed border-blue-200 bg-blue-50/50 text-center">
                        <p class="text-xs font-semibold text-blue-900">Mode Antrean Admisi Dipilih</p>
                        <p class="text-[11px] text-blue-700 mt-0.5">Penetapan kamar &amp; bed spesifik akan didelegasikan kepada perawat/petugas bangsal saat santri tiba di gedung rawat inap.</p>
                    </div>
                `;
            }

            updateSelectedBedFeedback('ANTREAN', kamar);
            return;
        }

        const beds = bedLayoutData[kamar] || [
            { tempat_tidur: 'Bed 1', status: 'TERSEDIA' },
            { tempat_tidur: 'Bed 2', status: 'TERSEDIA' }
        ];

        let hasAvailable = false;
        let firstAvailableBed = null;

        beds.forEach(b => {
            const opt = document.createElement('option');
            opt.value = b.tempat_tidur;

            if (b.status === 'TERSEDIA') {
                opt.innerText = `${b.tempat_tidur} (Tersedia / Siap Pakai)`;
                if (!firstAvailableBed) {
                    firstAvailableBed = b.tempat_tidur;
                }
                hasAvailable = true;

                if (bedGridContainer) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.setAttribute('data-bed', b.tempat_tidur);
                    btn.className = 'bed-interactive-card group relative p-3 rounded-xl border border-slate-200 bg-white hover:border-emerald-300 hover:bg-emerald-50/20 text-slate-800 shadow-2xs transition-all duration-150 text-left';
                    btn.onclick = () => selectBed(b.tempat_tidur);
                    btn.innerHTML = `
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="font-bold text-xs text-slate-900">${b.tempat_tidur}</span>
                            <span class="bed-status-badge flex items-center justify-center">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                            </span>
                        </div>
                        <span class="bed-state-label text-[10px] font-medium text-emerald-600">Kosong</span>
                    `;
                    bedGridContainer.appendChild(btn);
                }
            } else if (b.status === 'TERISI') {
                const infoPasien = b.pasien_nama ? `Terisi: ${b.pasien_nama}` : 'Terisi Pasien Lain';
                opt.innerText = `${b.tempat_tidur} (${infoPasien})`;
                opt.disabled = true;
                opt.classList.add('text-slate-400');

                if (bedGridContainer) {
                    const occupiedCard = document.createElement('div');
                    occupiedCard.className = 'p-3 rounded-xl border border-slate-200 bg-slate-100/90 text-slate-500 text-left cursor-not-allowed select-none opacity-85';
                    occupiedCard.innerHTML = `
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="font-bold text-xs text-slate-600">${b.tempat_tidur}</span>
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-400 flex-shrink-0"></span>
                        </div>
                        <div class="text-[10px] text-slate-500 truncate" title="${b.pasien_nama || 'Terisi Pasien'}">
                            ${b.pasien_nama ? b.pasien_nama : 'Terisi Pasien'}
                        </div>
                    `;
                    bedGridContainer.appendChild(occupiedCard);
                }
            } else {
                opt.innerText = `${b.tempat_tidur} (Perbaikan/Nonaktif)`;
                opt.disabled = true;
                opt.classList.add('text-slate-400');

                if (bedGridContainer) {
                    const inactiveCard = document.createElement('div');
                    inactiveCard.className = 'p-3 rounded-xl border border-dashed border-slate-200 bg-slate-50 text-slate-400 text-left cursor-not-allowed select-none opacity-60';
                    inactiveCard.innerHTML = `
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="font-bold text-xs text-slate-400">${b.tempat_tidur}</span>
                            <span class="w-2.5 h-2.5 rounded-full bg-slate-300 flex-shrink-0"></span>
                        </div>
                        <span class="text-[10px] font-medium text-slate-400">Nonaktif</span>
                    `;
                    bedGridContainer.appendChild(inactiveCard);
                }
            }

            bedSelect.appendChild(opt);
        });

        if (firstAvailableBed) {
            selectBed(firstAvailableBed);
        } else if (!hasAvailable) {
            const fullOpt = document.createElement('option');
            fullOpt.value = 'ANTREAN';
            fullOpt.innerText = '-- Bangsal Penuh (Alihkan ke Antrean Admisi) --';
            bedSelect.appendChild(fullOpt);
            bedSelect.value = 'ANTREAN';

            if (noticeEl) {
                noticeEl.className = 'text-xs text-rose-900 bg-rose-50 p-3 rounded-xl border border-rose-200 transition-all flex items-start gap-2.5';
                noticeEl.innerHTML = `
                    <svg class="w-4 h-4 text-rose-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        <span class="font-bold text-rose-900">Perhatian: Seluruh bed pada bangsal ini sedang terisi.</span>
                        <span class="text-rose-800"> Pasien dialihkan ke Antrean Admisi, atau silakan pilih bangsal lain yang masih memiliki bed kosong.</span>
                    </div>
                `;
            }
        }
    }

    document.querySelectorAll('input[name="keputusan_akhir"]').forEach(radio => {
        radio.addEventListener('change', toggleRawatInapSection);
    });

    document.addEventListener('DOMContentLoaded', () => {
        hitungTindakan();
        toggleRawatInapSection();
    });
</script>
@endpush
@endsection
