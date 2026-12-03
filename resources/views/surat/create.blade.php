@extends('layouts.app')

@section('title', 'Penerbitan Surat Medis')

@section('content')
<div class="w-full space-y-6">
    <!-- Breadcrumb & Title -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Kasir &amp; Dokumen</span>
                <span>/</span>
                <a href="{{ route('surat.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Surat Sakit &amp; Rujukan</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Buat Surat Baru</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Penerbitan Surat Medis Santri</h1>
        </div>
        <x-btn-back :href="route('surat.index')" />
    </div>

    @if($errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
        <div class="font-bold">Terdapat beberapa kesalahan validasi:</div>
        <ul class="list-disc pl-5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form method="POST" action="{{ route('surat.store') }}" class="space-y-6">
        @csrf

        <!-- 1. Pilihan Santri -->
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center justify-between">
                <span class="flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-[10px]">1</span>
                    Pilih Santri Pasien
                </span>
            </h3>

            <!-- Search Input with Live Dropdown -->
            <div id="search-santri-box" class="relative {{ $selectedSantri ? 'hidden' : '' }}">
                <label for="search-santri-input" class="block text-xs font-semibold text-slate-700 mb-1">
                    Cari Santri (Ketik Nama, No. RM, atau NIS) <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input type="text" id="search-santri-input" autocomplete="off" placeholder="Ketik minimal 2 karakter untuk mencari santri..." 
                           class="w-full pl-9 pr-9 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <div id="search-spinner" class="hidden absolute right-3 top-3">
                        <svg class="animate-spin h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>

                    <!-- Autocomplete Dropdown List -->
                    <div id="santri-dropdown" class="hidden absolute left-0 right-0 top-full mt-1.5 max-h-64 overflow-y-auto bg-white rounded-xl border border-slate-200 shadow-2xl z-50 divide-y divide-slate-100">
                    </div>
                </div>
            </div>

            <!-- Hidden Selected Santri ID -->
            <input type="hidden" name="id_santri" id="selected_id_santri" value="{{ old('id_santri', $selectedSantri?->id_santri) }}" required>

            <!-- Selected Santri Card Preview -->
            <div id="selected-santri-card" class="{{ $selectedSantri ? '' : 'hidden' }} p-4 rounded-xl bg-blue-50/70 border border-blue-200 space-y-2">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center shadow-sm">
                            <span id="preview-avatar">{{ $selectedSantri ? strtoupper(substr($selectedSantri->nama, 0, 1)) : 'S' }}</span>
                        </div>
                        <div>
                            <h4 id="preview-nama" class="font-bold text-slate-900 text-sm">{{ $selectedSantri?->nama ?? '-' }}</h4>
                            <p class="text-[11px] text-slate-500">
                                <span id="preview-id" class="hidden">{{ $selectedSantri?->id_santri ?? '-' }}</span>
                                NIS: <span id="preview-nis" class="font-mono font-bold text-slate-800">{{ $selectedSantri?->nis_label ?? '-' }}</span> &bull; 
                                No. RM: <span id="preview-no-rm" class="font-semibold text-blue-700">{{ $selectedSantri?->no_rm ?? '-' }}</span>
                            </p>
                        </div>
                    </div>
                    <button type="button" id="btn-ganti-santri" class="text-xs font-semibold text-blue-700 hover:text-blue-900 bg-white px-2.5 py-1 rounded-lg border border-blue-200 shadow-sm transition-all">
                        Ganti Pasien
                    </button>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 pt-2 border-t border-blue-100 text-[11px]">
                    <div>
                        <span class="text-slate-400">Asrama &amp; Kamar:</span>
                        <p id="preview-asrama" class="font-medium text-slate-800">{{ $selectedSantri ? ($selectedSantri->asrama . ' (' . ($selectedSantri->kamar ?? '-') . ')') : '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-400">Kelas / Sekolah:</span>
                        <p id="preview-kelas" class="font-medium text-slate-800">{{ $selectedSantri ? ($selectedSantri->kelas . ' / ' . ($selectedSantri->sekolah ?? '-')) : '-' }}</p>
                    </div>
                    <div>
                        <span class="text-slate-400">Status Santri:</span>
                        <p id="preview-status" class="font-medium text-slate-800">{{ $selectedSantri?->status?->value ?? ($selectedSantri?->status ?? '-') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Jenis Surat & Diagnosa -->
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-[10px]">2</span>
                Jenis Surat & Diagnosa
            </h3>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Jenis Surat Medis <span class="text-rose-500">*</span></label>
                <div class="grid grid-cols-2 gap-4">
                    <label class="cursor-pointer">
                        <input type="radio" name="jenis_surat" value="PULANG" {{ old('jenis_surat', $jenisSuratDefault) === 'PULANG' ? 'checked' : '' }} class="peer sr-only" onchange="toggleJenisSurat('PULANG')">
                        <div class="p-4 rounded-xl border-2 border-slate-200 peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:bg-slate-50 transition">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                                <span class="font-bold text-sm text-slate-900">Surat Izin Pulang (Sakit)</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">Rekomendasi istirahat dan pemulihan santri di rumah.</p>
                        </div>
                    </label>

                    <label class="cursor-pointer">
                        <input type="radio" name="jenis_surat" value="RUJUK" {{ old('jenis_surat', $jenisSuratDefault) === 'RUJUK' ? 'checked' : '' }} class="peer sr-only" onchange="toggleJenisSurat('RUJUK')">
                        <div class="p-4 rounded-xl border-2 border-slate-200 peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:bg-slate-50 transition">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-purple-600"></span>
                                <span class="font-bold text-sm text-slate-900">Surat Rujukan Rumah Sakit</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">Rujukan penanganan ke faskes / rumah sakit lanjutan.</p>
                        </div>
                    </label>
                </div>
            </div>

            <div>
                <label for="diagnosis" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Diagnosa Medis / Masalah Kesehatan <span class="text-rose-500">*</span></label>
                <input type="text" id="diagnosis" name="diagnosis" value="{{ old('diagnosis') }}" placeholder="Contoh: Febris Typhoid, Gastroenteritis Akut..." required
                       class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- Dynamic Section: PULANG (Tanggal & Durasi) -->
            <div id="section-pulang" class="space-y-4 pt-2 border-t border-slate-100">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="tanggal_mulai" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Tanggal Mulai Istirahat
                        </label>
                        <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', date('Y-m-d')) }}"
                               class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <span class="text-[11px] text-slate-400 mt-1 block">Default hari ini, bisa memilih tanggal sebelum hari ini</span>
                    </div>
                    <div>
                        <label for="tanggal_selesai" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Tanggal Selesai <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" required
                               class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <span class="text-[11px] text-slate-400 mt-1 block">Wajib dipilih</span>
                    </div>
                    <div>
                        <label for="lama_hari" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                            Durasi (Hari)
                        </label>
                        <input type="number" id="lama_hari" name="lama_hari" value="{{ old('lama_hari') }}" min="1" placeholder="Pilih tgl / ketik durasi"
                               class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 font-bold">
                        <span class="text-[11px] text-slate-400 mt-1 block">Kosong hingga tgl selesai dipilih atau ketik durasi langsung</span>
                    </div>
                </div>
            </div>

            <!-- Dynamic Section: RUJUK (Tujuan Rujukan) -->
            <div id="section-rujuk" class="hidden space-y-4 pt-2 border-t border-slate-100">
                <div>
                    <label for="tujuan_rujukan" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Tujuan Fasilitas Rujukan <span class="text-rose-500">*</span></label>
                    <input type="text" id="tujuan_rujukan" name="tujuan_rujukan" value="{{ old('tujuan_rujukan', 'RSUD SMART Kab. Pamekasan') }}" placeholder="Nama Rumah Sakit / Klinik Rujukan..."
                           class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>
        </div>

        <!-- 3. Wali / Penjemput & Catatan Tambahan -->
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                <span class="w-5 h-5 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-[10px]">3</span>
                Penanggung Jawab & Catatan Medis
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="nama_penanggung_jawab" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Nama Wali / Penjemput</label>
                    <input type="text" id="nama_penanggung_jawab" name="nama_penanggung_jawab" value="{{ old('nama_penanggung_jawab') }}" placeholder="Nama orang tua / wali yang menjemput..."
                           class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="no_wa" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">No. WhatsApp / Kontak Wali</label>
                    <input type="text" id="no_wa" name="no_wa" value="{{ old('no_wa') }}" placeholder="08xxxxxxxxxx"
                           class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div>
                <label for="isi_surat" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Anjuran & Catatan Medis Tambahan</label>
                <textarea id="isi_surat" name="isi_surat" rows="3" placeholder="Instruksi perawatan, pantangan makanan, terapi awal..."
                          class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('isi_surat') }}</textarea>
            </div>
        </div>

        <!-- Submit & Actions -->
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('surat.index') }}" class="px-4 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition">Batal</a>
            <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                Terbitkan Surat
            </button>
        </div>
    </form>
</div>

<script>
    function toggleJenisSurat(jenis) {
        const secPulang = document.getElementById('section-pulang');
        const secRujuk = document.getElementById('section-rujuk');
        const tglSelesai = document.getElementById('tanggal_selesai');
        const tujuanRujuk = document.getElementById('tujuan_rujukan');

        if (jenis === 'PULANG') {
            secPulang.classList.remove('hidden');
            secRujuk.classList.add('hidden');
            if (tglSelesai) {
                tglSelesai.required = true;
            }
            if (tujuanRujuk) {
                tujuanRujuk.required = false;
            }
        } else {
            secPulang.classList.add('hidden');
            secRujuk.classList.remove('hidden');
            if (tglSelesai) {
                tglSelesai.required = false;
            }
            if (tujuanRujuk) {
                tujuanRujuk.required = true;
            }
        }
    }

    function syncDurasiFromSelesai() {
        const startVal = document.getElementById('tanggal_mulai').value;
        const endVal = document.getElementById('tanggal_selesai').value;
        const lamaHariEl = document.getElementById('lama_hari');

        if (!endVal) {
            lamaHariEl.value = '';
            return;
        }

        if (startVal && endVal) {
            const [y1, m1, d1] = startVal.split('-').map(Number);
            const [y2, m2, d2] = endVal.split('-').map(Number);
            const dStart = new Date(y1, m1 - 1, d1);
            const dEnd = new Date(y2, m2 - 1, d2);

            const diffTime = dEnd.getTime() - dStart.getTime();
            const diffDays = Math.round(diffTime / (1000 * 60 * 60 * 24)) + 1;

            if (diffDays >= 1) {
                lamaHariEl.value = diffDays;
            } else {
                lamaHariEl.value = '';
            }
        }
    }

    function syncSelesaiFromDurasi() {
        const startVal = document.getElementById('tanggal_mulai').value;
        const endEl = document.getElementById('tanggal_selesai');
        const durasiVal = document.getElementById('lama_hari').value.trim();

        if (!durasiVal) {
            endEl.value = '';
            return;
        }

        const durasi = parseInt(durasiVal, 10);
        if (isNaN(durasi) || durasi < 1) {
            endEl.value = '';
            return;
        }

        if (startVal) {
            const [y1, m1, d1] = startVal.split('-').map(Number);
            const dTarget = new Date(y1, m1 - 1, d1);
            dTarget.setDate(dTarget.getDate() + (durasi - 1));

            const yyyy = dTarget.getFullYear();
            const mm = String(dTarget.getMonth() + 1).padStart(2, '0');
            const dd = String(dTarget.getDate()).padStart(2, '0');
            endEl.value = `${yyyy}-${mm}-${dd}`;
            if (endEl.min && endEl.value < endEl.min) {
                endEl.min = startVal;
            }
        }
    }

    function handleTanggalMulaiChange() {
        const startVal = document.getElementById('tanggal_mulai').value;
        const endEl = document.getElementById('tanggal_selesai');
        const durasiVal = document.getElementById('lama_hari').value.trim();

        if (startVal) {
            endEl.min = startVal;
        } else {
            endEl.removeAttribute('min');
        }

        const durasi = parseInt(durasiVal, 10);
        if (!isNaN(durasi) && durasi >= 1) {
            syncSelesaiFromDurasi();
        } else if (endEl.value) {
            syncDurasiFromSelesai();
        }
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

    let currentSuratSantriResults = [];
    let currentSuratSantriIndex = -1;

    function renderSuratSantriDropdown(data) {
        const dropdown = document.getElementById('santri-dropdown');
        currentSuratSantriResults = data || [];
        currentSuratSantriIndex = currentSuratSantriResults.length > 0 ? 0 : -1;

        if (!currentSuratSantriResults || currentSuratSantriResults.length === 0) {
            dropdown.innerHTML = '<div class="p-3 text-xs text-slate-400 text-center italic">Santri tidak ditemukan</div>';
            dropdown.classList.remove('hidden');
            return;
        }

        let html = '';
        currentSuratSantriResults.forEach((item, idx) => {
            const isFirst = (idx === 0);
            html += `
                <div class="santri-item p-3 ${isFirst ? 'bg-blue-50/70 border-l-4 border-l-blue-600' : 'hover:bg-slate-50 border-l-4 border-l-transparent'} cursor-pointer transition-colors"
                     data-index="${idx}"
                     onmousedown="selectSuratSantriByIndex(${idx})"
                     onmouseenter="highlightSuratSantriItem(${idx})">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="font-bold text-xs text-slate-900 truncate">${escapeHtml(item.nama)}</span>
                            ${isFirst ? '<span class="text-[9px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 font-semibold flex-shrink-0">Pilihan Teratas (Enter)</span>' : ''}
                        </div>
                        <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200/60 flex-shrink-0">RM: ${escapeHtml(item.no_rm || '-')}</span>
                    </div>
                    <div class="flex items-center gap-2 text-[11px] text-slate-500 mt-0.5">
                        <span>NIS: ${escapeHtml(item.nis_label || item.no_induk || (item.tipe_pasien === 'UMUM' ? 'Pasien Umum' : 'Belum ada NIS'))}</span>
                        <span>&bull;</span>
                        <span>Asrama: ${escapeHtml(item.asrama || '-')} (${escapeHtml(item.kamar || '-')})</span>
                        <span>&bull;</span>
                        <span>Kelas: ${escapeHtml(item.kelas || '-')}</span>
                    </div>
                </div>
            `;
        });
        dropdown.innerHTML = html;
        dropdown.classList.remove('hidden');
    }

    function highlightSuratSantriItem(idx) {
        currentSuratSantriIndex = idx;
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

    function selectSuratSantriByIndex(idx) {
        if (currentSuratSantriResults && currentSuratSantriResults[idx]) {
            selectSuratSantri(currentSuratSantriResults[idx]);
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const checkedJenis = document.querySelector('input[name="jenis_surat"]:checked');
        if (checkedJenis) {
            toggleJenisSurat(checkedJenis.value);
        }

        const tglMulaiInput = document.getElementById('tanggal_mulai');
        const tglSelesaiInput = document.getElementById('tanggal_selesai');
        const lamaHariInput = document.getElementById('lama_hari');

        if (tglMulaiInput) {
            tglMulaiInput.addEventListener('change', handleTanggalMulaiChange);
            tglMulaiInput.addEventListener('input', handleTanggalMulaiChange);
            if (tglMulaiInput.value && tglSelesaiInput) {
                tglSelesaiInput.min = tglMulaiInput.value;
            }
        }

        if (tglSelesaiInput) {
            tglSelesaiInput.addEventListener('change', syncDurasiFromSelesai);
            tglSelesaiInput.addEventListener('input', syncDurasiFromSelesai);
        }

        if (lamaHariInput) {
            lamaHariInput.addEventListener('input', syncSelesaiFromDurasi);
            lamaHariInput.addEventListener('change', syncSelesaiFromDurasi);
        }

        if (tglSelesaiInput && tglSelesaiInput.value && (!lamaHariInput || !lamaHariInput.value)) {
            syncDurasiFromSelesai();
        } else if (lamaHariInput && lamaHariInput.value && (!tglSelesaiInput || !tglSelesaiInput.value)) {
            syncSelesaiFromDurasi();
        }

        const searchInput = document.getElementById('search-santri-input');
        const spinner = document.getElementById('search-spinner');
        const dropdown = document.getElementById('santri-dropdown');
        const btnGanti = document.getElementById('btn-ganti-santri');
        let debounceTimer;

        if (btnGanti) {
            btnGanti.addEventListener('click', function() {
                document.getElementById('selected_id_santri').value = '';
                document.getElementById('selected-santri-card').classList.add('hidden');
                const searchBox = document.getElementById('search-santri-box');
                searchBox.classList.remove('hidden');
                if (searchInput) {
                    searchInput.value = '';
                    searchInput.focus();
                }
            });
        }

        let searchAbortController = null;
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                const query = this.value.trim();

                if (query.length < 2) {
                    if (searchAbortController) searchAbortController.abort();
                    dropdown.innerHTML = '';
                    dropdown.classList.add('hidden');
                    currentSuratSantriResults = [];
                    currentSuratSantriIndex = -1;
                    if (spinner) spinner.classList.add('hidden');
                    return;
                }

                if (spinner) spinner.classList.remove('hidden');

                debounceTimer = setTimeout(() => {
                    if (searchAbortController) searchAbortController.abort();
                    searchAbortController = new AbortController();

                    fetch(`{{ route('santri.search') }}?q=${encodeURIComponent(query)}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        signal: searchAbortController.signal
                    })
                        .then(response => {
                            if (!response.ok) throw new Error('HTTP ' + response.status);
                            return response.json();
                        })
                        .then(data => {
                            if (spinner) spinner.classList.add('hidden');
                            renderSuratSantriDropdown(data);
                        })
                        .catch(err => {
                            if (err.name !== 'AbortError') {
                                if (spinner) spinner.classList.add('hidden');
                                dropdown.innerHTML = '<div class="p-3 text-xs text-rose-500 text-center">Gagal memuat data santri. Silakan coba lagi.</div>';
                                dropdown.classList.remove('hidden');
                            }
                        });
                }, 200);
            });

            // Keyboard navigation for live search
            searchInput.addEventListener('keydown', function(e) {
                if (dropdown.classList.contains('hidden') || currentSuratSantriResults.length === 0) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                    }
                    return;
                }

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    const nextIdx = (currentSuratSantriIndex + 1) % currentSuratSantriResults.length;
                    highlightSuratSantriItem(nextIdx);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    const prevIdx = (currentSuratSantriIndex - 1 + currentSuratSantriResults.length) % currentSuratSantriResults.length;
                    highlightSuratSantriItem(prevIdx);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    const targetIdx = currentSuratSantriIndex >= 0 ? currentSuratSantriIndex : 0;
                    selectSuratSantriByIndex(targetIdx);
                } else if (e.key === 'Escape') {
                    dropdown.classList.add('hidden');
                }
            });

            searchInput.addEventListener('focus', function() {
                if (this.value.trim().length >= 2 && currentSuratSantriResults.length > 0) {
                    dropdown.classList.remove('hidden');
                }
            });

            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !dropdown.contains(e.target)) {
                    dropdown.classList.add('hidden');
                }
            });
        }
    });

    function selectSuratSantri(item) {
        if (!item) return;
        document.getElementById('selected_id_santri').value = item.id_santri;
        document.getElementById('preview-avatar').innerText = (item.nama || 'S').substring(0, 1).toUpperCase();
        document.getElementById('preview-nama').innerText = item.nama;
        document.getElementById('preview-id').innerText = item.id_santri;
        document.getElementById('preview-no-rm').innerText = item.no_rm || '-';
        document.getElementById('preview-nis').innerText = item.nis_label || item.no_induk || (item.tipe_pasien === 'UMUM' ? 'Pasien Umum' : 'Belum ada NIS');
        document.getElementById('preview-asrama').innerText = `${item.asrama || '-'} (${item.kamar || '-'})`;
        document.getElementById('preview-kelas').innerText = `${item.kelas || '-'} / ${item.sekolah || '-'}`;
        document.getElementById('preview-status').innerText = item.status || 'AKTIF';

        document.getElementById('santri-dropdown').classList.add('hidden');
        document.getElementById('search-santri-box').classList.add('hidden');
        document.getElementById('selected-santri-card').classList.remove('hidden');
    }
</script>
@endsection
