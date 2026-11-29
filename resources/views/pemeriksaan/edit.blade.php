@extends('layouts.app')

@section('title', 'Koreksi Pemeriksaan - ' . ($pemeriksaan->no_pemeriksaan ?? 'Pemeriksaan'))

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Header Clean Text (No Icon) -->
    <div class="flex items-center justify-between">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Pelayanan Klinis</span>
                <span>/</span>
                <a href="{{ route('pemeriksaan.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Pemeriksaan Klinis</a>
                <span>/</span>
                <a href="{{ route('pemeriksaan.show', $pemeriksaan->id_pemeriksaan) }}" class="hover:underline hover:text-blue-600 transition-colors">{{ $pemeriksaan->no_pemeriksaan }}</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Koreksi Data</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Koreksi Pemeriksaan Medis</h1>
            <p class="text-xs text-slate-500 mt-0.5">Perbaikan data diagnosa klinis, tindakan medis, dan peresepan obat santri</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('pemeriksaan.show', $pemeriksaan->id_pemeriksaan) }}" 
               class="px-3.5 py-2 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-semibold rounded-lg shadow-sm transition-all">
                Kembali ke Detail
            </a>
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
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Identitas Pasien</span>
            <p class="text-sm font-bold text-slate-800">{{ $pemeriksaan->santri->nama ?? '-' }}</p>
            <p class="text-xs text-slate-500 font-mono">NIS: {{ $pemeriksaan->santri->no_induk ?? $pemeriksaan->santri->id_santri ?? '-' }} &bull; {{ $pemeriksaan->santri?->jenis_kelamin_teks ?? 'Laki-laki' }}</p>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">No. Rekam Medis & Pendaftaran</span>
            <p class="text-sm font-mono font-bold text-blue-600">{{ $pemeriksaan->santri->no_rm ?? '-' }}</p>
            <p class="text-xs text-slate-500 font-mono">{{ $pemeriksaan->pendaftaran->no_pendaftaran ?? '-' }}</p>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Kamar / Asrama</span>
            <p class="text-sm font-semibold text-slate-800">{{ $pemeriksaan->santri->asrama ?? '-' }}</p>
            <p class="text-xs text-slate-500">{{ $pemeriksaan->santri->kamar ?? '-' }} &bull; {{ $pemeriksaan->santri->kelas ?? '-' }}</p>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Keputusan Layanan</span>
            <span class="inline-block px-2.5 py-1 rounded-md text-xs font-semibold {{ $pemeriksaan->keputusan_akhir === 'RAWAT_INAP' ? 'bg-rose-100 text-rose-800' : ($pemeriksaan->keputusan_akhir === 'RUJUK' ? 'bg-amber-100 text-amber-800' : ($pemeriksaan->keputusan_akhir === 'PULANG' ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800')) }}">
                {{ $pemeriksaan->keputusan_akhir }}
            </span>
        </div>
    </div>

    <!-- Edit Form -->
    <form method="POST" action="{{ route('pemeriksaan.update', $pemeriksaan->id_pemeriksaan) }}" id="formKoreksiPemeriksaan" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- 1. Tanda-tanda Vital (TTV) -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 mb-4 flex items-center gap-2">
                <span class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center text-xs font-bold">1</span>
                Tanda-tanda Vital (TTV) & Kondisi Fisik
            </h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tekanan Darah (TD)</label>
                    <div class="relative">
                        <input type="text" name="tekanan_darah" value="{{ old('tekanan_darah', $pemeriksaan->tekanan_darah) }}" placeholder="120/80" 
                               class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <span class="absolute right-3 top-2 text-[10px] text-slate-400 font-mono">mmHg</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Denyut Nadi</label>
                    <div class="relative">
                        <input type="number" name="nadi" value="{{ old('nadi', $pemeriksaan->nadi) }}" placeholder="80" min="30" max="250"
                               class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <span class="absolute right-3 top-2 text-[10px] text-slate-400 font-mono">bpm</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Frekuensi Pernapasan</label>
                    <div class="relative">
                        <input type="number" name="respirasi" value="{{ old('respirasi', $pemeriksaan->respirasi) }}" placeholder="20" min="8" max="80"
                               class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <span class="absolute right-3 top-2 text-[10px] text-slate-400 font-mono">x/mnt</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Suhu Tubuh</label>
                    <div class="relative">
                        <input type="number" step="0.1" name="suhu" value="{{ old('suhu', $pemeriksaan->suhu) }}" placeholder="36.5" min="30" max="45"
                               class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <span class="absolute right-3 top-2 text-[10px] text-slate-400 font-mono">&deg;C</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Anamnesa & Keluhan -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
            <h2 class="text-sm font-bold text-slate-900 mb-1 flex items-center gap-2">
                <span class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center text-xs font-bold">2</span>
                Anamnesa &amp; Keluhan Pasien
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Keluhan Utama <span class="text-rose-500">*</span></label>
                    <textarea name="keluhan" rows="3" required
                              class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('keluhan', $pemeriksaan->keluhan) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tambahan / Dokter</label>
                    <textarea name="catatan" rows="3"
                              class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none" 
                              placeholder="Keterangan kondisi pasien, riwayat alergi, dll">{{ old('catatan', $pemeriksaan->catatan) }}</textarea>
                </div>
            </div>
        </div>

        <!-- 3. Diagnosa Klinis (ICD-10 / Penyakit) -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
            <h2 class="text-sm font-bold text-slate-900 mb-1 flex items-center gap-2">
                <span class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center text-xs font-bold">3</span>
                Diagnosa Medis
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Master Penyakit (ICD / Standar)</label>
                    <div class="relative" id="wrapperLiveSearchPenyakit">
                        <div class="relative flex items-center">
                            <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            @php
                                $selectedPenyakit = $penyakitList->firstWhere('id_penyakit', old('id_penyakit', $pemeriksaan->id_penyakit));
                                $penyakitDisplay = $selectedPenyakit ? ($selectedPenyakit->kode_icd ? '[' . $selectedPenyakit->kode_icd . '] ' : ($selectedPenyakit->kode_penyakit ? '[' . $selectedPenyakit->kode_penyakit . '] ' : '')) . $selectedPenyakit->nama_penyakit : '';
                            @endphp
                            <input type="text" id="cari_penyakit" autocomplete="off"
                                   value="{{ $penyakitDisplay }}"
                                   placeholder="Ketik cari diagnosa penyakit / ICD (gunakan ↑↓ & Enter)..." 
                                   class="w-full pl-8 pr-7 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-800 transition">
                            <button type="button" id="btnClearPenyakit" onclick="resetLiveSearchPenyakit()" 
                                    class="absolute right-2 top-2 text-slate-400 hover:text-rose-600 {{ $selectedPenyakit ? '' : 'hidden' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <!-- Floating Dropdown List LiveSearch Penyakit -->
                        <div id="dropdownListPenyakit" class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto divide-y divide-slate-100 hidden"></div>

                        <!-- Underlying Select for Form Submit -->
                        <select name="id_penyakit" id="id_penyakit" class="hidden">
                            <option value="">-- Tanpa Diagnosa Katalog --</option>
                            @foreach($penyakitList as $penyakit)
                                <option value="{{ $penyakit->id_penyakit }}" data-nama="{{ $penyakit->nama_penyakit }}" data-icd="{{ $penyakit->kode_icd ?? ($penyakit->kode_penyakit ?? '-') }}" {{ (string) old('id_penyakit', $pemeriksaan->id_penyakit) === (string) $penyakit->id_penyakit ? 'selected' : '' }}>
                                    {{ $penyakit->nama_penyakit }} ({{ $penyakit->kode_icd ?? ($penyakit->kode_penyakit ?? '-') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Diagnosa Teks Bebas</label>
                    <input type="text" name="diagnosa" value="{{ old('diagnosa', $pemeriksaan->diagnosa) }}" placeholder="Contoh: Febris H-2 ec susp ISPA"
                           class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Diagnosa Sekunder / Lainnya</label>
                    <input type="text" name="diagnosa_lain" value="{{ old('diagnosa_lain', $pemeriksaan->diagnosa_lain) }}" placeholder="Penyakit penyerta jika ada"
                           class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
            </div>
        </div>

        <!-- 4. Tindakan Medis -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
            <h2 class="text-sm font-bold text-slate-900 mb-1 flex items-center gap-2">
                <span class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center text-xs font-bold">4</span>
                Tindakan Medis &amp; Jasa Klinis
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tindakan Medis</label>
                    <div class="relative" id="wrapperLiveSearchTindakan">
                        <div class="relative flex items-center">
                            <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            @php
                                $selectedTindakan = $tindakanList->firstWhere('id_tindakan', old('id_tindakan', $pemeriksaan->id_tindakan));
                                $tindakanDisplay = $selectedTindakan ? $selectedTindakan->nama_tindakan . ' - Rp ' . number_format((float) $selectedTindakan->harga, 0, ',', '.') : '';
                            @endphp
                            <input type="text" id="cari_tindakan" autocomplete="off"
                                   value="{{ $tindakanDisplay }}"
                                   placeholder="Ketik cari tindakan medis (gunakan ↑↓ & Enter)..." 
                                   class="w-full pl-8 pr-7 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-800 transition">
                            <button type="button" id="btnClearTindakan" onclick="resetLiveSearchTindakan()" 
                                    class="absolute right-2 top-2 text-slate-400 hover:text-rose-600 {{ $selectedTindakan ? '' : 'hidden' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <!-- Floating Dropdown List LiveSearch Tindakan -->
                        <div id="dropdownListTindakan" class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto divide-y divide-slate-100 hidden"></div>

                        <!-- Underlying Select for Form Submit -->
                        <select name="id_tindakan" id="id_tindakan" class="hidden">
                            <option value="">-- Tanpa Tindakan Khusus --</option>
                            @foreach($tindakanList as $tindakan)
                                <option value="{{ $tindakan->id_tindakan }}" 
                                        data-harga="{{ (float)$tindakan->harga }}" 
                                        {{ (string) old('id_tindakan', $pemeriksaan->id_tindakan) === (string) $tindakan->id_tindakan ? 'selected' : '' }}>
                                    {{ $tindakan->nama_tindakan }} - Rp {{ number_format((float) $tindakan->harga, 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Tindakan</label>
                    <input type="number" name="jumlah_tindakan" value="{{ old('jumlah_tindakan', $pemeriksaan->jumlah_tindakan ?? 1) }}" min="1" max="100"
                           class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tindakan Lainnya / Keterangan</label>
                    <input type="text" name="tindakan_lain" value="{{ old('tindakan_lain', $pemeriksaan->tindakan_lain) }}" placeholder="Keterangan tindakan jika ada"
                           class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
            </div>
        </div>

        <!-- 5. Resep Obat Farmasi -->
        @php
            $existingResep = [];
            if ($pemeriksaan->apoteks->isNotEmpty() && $pemeriksaan->apoteks->first()->details->isNotEmpty()) {
                foreach ($pemeriksaan->apoteks->first()->details as $det) {
                    $existingResep[] = [
                        'id_obat' => $det->id_obat,
                        'qty' => $det->qty,
                        'aturan_pakai' => $det->aturan_pakai,
                        'keterangan' => $det->keterangan,
                    ];
                }
            }
            $resepList = old('resep_items', $existingResep);
        @endphp

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <span class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center text-xs font-bold">5</span>
                    Resep Obat Farmasi
                </h2>
                <button type="button" onclick="tambahBarisObat()" 
                        class="px-3 py-1.5 bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-lg text-xs font-semibold transition-all">
                    + Tambah Obat
                </button>
            </div>

            <div id="containerResep" class="space-y-3">
                @if(empty($resepList))
                    <div class="resep-row grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end p-4 bg-slate-50/70 hover:bg-slate-50/90 rounded-xl border border-slate-200 transition-all">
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
                                <select name="resep_items[0][id_obat]" class="select-obat hidden">
                                    <option value="">-- Pilih Obat --</option>
                                    @foreach($obatList as $obat)
                                        <option value="{{ $obat->id_obat }}" data-nama="{{ $obat->nama_obat }}" data-satuan="{{ $obat->satuan }}" data-stok="{{ $obat->stok }}" data-lokasi="{{ $obat->lokasi_rak ?? '-' }}">
                                            {{ $obat->nama_obat }} (Stok: {{ $obat->stok }} {{ $obat->satuan }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jumlah (Qty)</label>
                            <input type="number" name="resep_items[0][qty]" value="1" min="1" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
                        </div>
                        <div class="md:col-span-4">
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Aturan Pakai</label>
                            <input type="text" name="resep_items[0][aturan_pakai]" placeholder="Contoh: 3x1 tablet sesudah makan" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
                        </div>
                        <div class="md:col-span-1 flex items-center justify-end pb-0.5">
                            <button type="button" onclick="hapusBarisObat(this)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" title="Hapus item obat ini">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                @else
                    @foreach($resepList as $index => $item)
                        <div class="resep-row grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end p-4 bg-slate-50/70 hover:bg-slate-50/90 rounded-xl border border-slate-200 transition-all">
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
                                        @php
                                            $currObat = $obatList->firstWhere('id_obat', $item['id_obat'] ?? null);
                                            $obatDisplay = $currObat ? $currObat->nama_obat . ' (' . $currObat->satuan . ') - Stok: ' . $currObat->stok : '';
                                        @endphp
                                        <input type="text" autocomplete="off" placeholder="Ketik nama obat (misal: Paracetamol)..." 
                                               value="{{ $obatDisplay }}"
                                               onfocus="bukaDropdownObat(this)" oninput="liveSearchObat(this)" onkeydown="handleObatKeydown(event, this)"
                                               class="input-display-obat w-full pl-9 pr-8 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
                                        <button type="button" onclick="clearObatPilihan(this)" class="btn-clear-obat absolute right-2.5 top-2 text-slate-400 hover:text-rose-600 transition-colors {{ $currObat ? '' : 'hidden' }}" title="Hapus pilihan obat">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                    <div class="dropdown-list-obat absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto divide-y divide-slate-100 hidden"></div>
                                    <select name="resep_items[{{ $index }}][id_obat]" class="select-obat hidden">
                                        <option value="">-- Pilih Obat --</option>
                                        @foreach($obatList as $obat)
                                            <option value="{{ $obat->id_obat }}" data-nama="{{ $obat->nama_obat }}" data-satuan="{{ $obat->satuan }}" data-stok="{{ $obat->stok }}" data-lokasi="{{ $obat->lokasi_rak ?? '-' }}" {{ (string) ($item['id_obat'] ?? '') === (string) $obat->id_obat ? 'selected' : '' }}>
                                                {{ $obat->nama_obat }} (Stok: {{ $obat->stok }} {{ $obat->satuan }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jumlah (Qty)</label>
                                <input type="number" name="resep_items[{{ $index }}][qty]" value="{{ $item['qty'] ?? 1 }}" min="1" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
                            </div>
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Aturan Pakai</label>
                                <input type="text" name="resep_items[{{ $index }}][aturan_pakai]" value="{{ $item['aturan_pakai'] ?? '' }}" placeholder="Contoh: 3x1 tablet sesudah makan" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
                            </div>
                            <div class="md:col-span-1 flex items-center justify-end pb-0.5">
                                <button type="button" onclick="hapusBarisObat(this)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" title="Hapus item obat ini">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Resep Bebas (Opsional)</label>
                <textarea name="resep_obat" rows="2" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none" placeholder="Teks instruksi resep non-item">{{ old('resep_obat', $pemeriksaan->resep_obat) }}</textarea>
            </div>
        </div>

        <!-- Tombol Aksi -->
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
            <a href="{{ route('pemeriksaan.show', $pemeriksaan->id_pemeriksaan) }}" 
               class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-semibold transition-all shadow-sm">
                Batal
            </a>
            <button type="submit" 
                    class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-all">
                Simpan Perubahan Pemeriksaan
            </button>
        </div>
    </form>
</div>

<script>
let rowIndex = {{ count($resepList) > 0 ? count($resepList) : 1 }};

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

function renderPenyakitList(items) {
    if (!listPenyakit) return;
    listPenyakit.innerHTML = '';

    if (!items || items.length === 0) {
        listPenyakit.innerHTML = '<div class="p-3 text-center text-slate-400 text-xs">Diagnosa penyakit tidak ditemukan</div>';
        listPenyakit.classList.remove('hidden');
        return;
    }

    items.forEach(item => {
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

    debouncePenyakit = setTimeout(() => {
        fetch(`{{ route('penyakit.search') }}?q=${encodeURIComponent(q)}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            renderPenyakitList(data);
        })
        .catch(() => {});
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
}

function resetLiveSearchPenyakit() {
    if (selectPenyakit) selectPenyakit.value = '';
    if (inputPenyakit) {
        inputPenyakit.value = '';
        inputPenyakit.focus();
    }
    if (btnClearPenyakit) btnClearPenyakit.classList.add('hidden');
    if (listPenyakit) listPenyakit.classList.add('hidden');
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

// --- LiveSearch Tindakan Medis ---
let debounceTindakan = null;
const inputTindakan = document.getElementById('cari_tindakan');
const listTindakan = document.getElementById('dropdownListTindakan');
const selectTindakan = document.getElementById('id_tindakan');
const btnClearTindakan = document.getElementById('btnClearTindakan');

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

    debounceTindakan = setTimeout(() => {
        fetch(`{{ route('tindakan.search') }}?q=${encodeURIComponent(q)}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            renderTindakanList(data);
        })
        .catch(() => {});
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
}

function resetLiveSearchTindakan() {
    if (selectTindakan) selectTindakan.value = '';
    if (inputTindakan) {
        inputTindakan.value = '';
        inputTindakan.focus();
    }
    if (btnClearTindakan) btnClearTindakan.classList.add('hidden');
    if (listTindakan) listTindakan.classList.add('hidden');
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

// --- LiveSearch Resep Obat ---
let debounceObatMap = {};

function bukaDropdownObat(input) {
    liveSearchObat(input);
}

function liveSearchObat(input, immediate = false) {
    const row = input.closest('.baris-obat') || input.closest('.resep-row') || input.closest('.livesearch-obat-cell') || input.closest('tr');
    if (!row) return;
    const listEl = row.querySelector('.dropdown-list-obat');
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

    // Auto focus to Qty input for keyboard efficiency
    const qtyInput = row.querySelector('input[type="number"]') || row.querySelector('input[name*="[qty]"]');
    if (qtyInput) {
        setTimeout(() => {
            qtyInput.focus();
            qtyInput.select();
        }, 50);
    }
}

function clearObatPilihan(btn) {
    const row = btn.closest('.resep-row');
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
    const wrapperPenyakit = document.getElementById('wrapperLiveSearchPenyakit');
    if (wrapperPenyakit && !wrapperPenyakit.contains(e.target)) {
        if (listPenyakit) listPenyakit.classList.add('hidden');
    }

    const wrapperTindakan = document.getElementById('wrapperLiveSearchTindakan');
    if (wrapperTindakan && !wrapperTindakan.contains(e.target)) {
        if (listTindakan) listTindakan.classList.add('hidden');
    }

    document.querySelectorAll('.livesearch-obat-cell').forEach(cell => {
        if (!cell.contains(e.target)) {
            const listO = cell.querySelector('.dropdown-list-obat');
            if (listO) listO.classList.add('hidden');
        }
    });
});

function tambahBarisObat() {
    const container = document.getElementById('containerResep');
    const newRow = document.createElement('div');
    newRow.className = 'resep-row grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end p-4 bg-slate-50/70 hover:bg-slate-50/90 rounded-xl border border-slate-200 transition-all';
    newRow.dataset.rowIndex = rowIndex;
    newRow.innerHTML = `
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
                <select name="resep_items[${rowIndex}][id_obat]" class="select-obat hidden">
                    <option value="">-- Pilih Obat --</option>
                    @foreach($obatList as $obat)
                        <option value="{{ $obat->id_obat }}" data-nama="{{ $obat->nama_obat }}" data-satuan="{{ $obat->satuan }}" data-stok="{{ $obat->stok }}" data-lokasi="{{ $obat->lokasi_rak ?? '-' }}">
                            {{ $obat->nama_obat }} (Stok: {{ $obat->stok }} {{ $obat->satuan }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jumlah (Qty)</label>
            <input type="number" name="resep_items[${rowIndex}][qty]" value="1" min="1" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
        </div>
        <div class="md:col-span-4">
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Aturan Pakai</label>
            <input type="text" name="resep_items[${rowIndex}][aturan_pakai]" placeholder="Contoh: 3x1 tablet sesudah makan" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
        </div>
        <div class="md:col-span-1 flex items-center justify-end pb-0.5">
            <button type="button" onclick="hapusBarisObat(this)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" title="Hapus item obat ini">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>
        </div>
    `;
    container.appendChild(newRow);
    rowIndex++;
}

function hapusBarisObat(btn) {
    const row = btn.closest('.resep-row');
    if (document.querySelectorAll('.resep-row').length > 1) {
        row.remove();
    } else {
        clearObatPilihan(row.querySelector('.btn-clear-obat'));
        row.querySelector('.select-obat').value = '';
        row.querySelector('input[type="number"]').value = '1';
        const aturan = row.querySelector('input[name*="[aturan_pakai]"]');
        if (aturan) aturan.value = '';
    }
}
</script>
@endsection
