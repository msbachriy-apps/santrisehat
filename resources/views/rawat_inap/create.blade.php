@extends('layouts.app')

@section('title', 'Admisi Masuk Rawat Inap')

@section('content')
<div class="space-y-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('rawat-inap.index') }}" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-all">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
        </a>
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Pelayanan Klinis</span>
                <span>/</span>
                <a href="{{ route('rawat-inap.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Rawat Inap</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Form Admisi Masuk</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Admisi Masuk Rawat Inap</h1>
            <p class="text-sm text-slate-500 mt-1">Alokasi tempat tidur bangsal untuk santri terdaftar dari FO atau rujukan dokter</p>
        </div>
    </div>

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

    <form method="POST" action="{{ route('rawat-inap.admisi') }}" id="form-admisi-inap" class="space-y-6">
        @csrf
        <input type="hidden" name="konfirmasi_alih_layanan" id="konfirmasi_alih_layanan" value="{{ old('konfirmasi_alih_layanan', '0') }}">

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
            <h2 class="text-sm font-bold text-slate-900 mb-2">1. Pilih Pasien Santri</h2>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Cari &amp; Pilih Santri Pasien Rawat Inap <span class="text-rose-500">*</span></label>
                <div class="relative mb-2">
                    <input type="text" id="filter-santri-inap" autocomplete="off" placeholder="Ketik nama santri atau No. RM untuk memfilter santri..." 
                           class="w-full pl-9 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <select name="id_pendaftaran" id="id_pendaftaran" required onchange="onSantriSelectChange()"
                        class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="">-- Pilih Santri Pasien --</option>
                    @forelse($candidates as $c)
                        <option value="{{ $c->id_pendaftaran }}" 
                                data-santri-id="{{ $c->id_santri }}"
                                data-is-rj="{{ $c->jenis_pelayanan === 'RAWAT_JALAN' ? '1' : '0' }}"
                                data-santri-nama="{{ $c->santri->nama }}"
                                data-text="{{ strtolower($c->santri->nama . ' ' . $c->santri->no_rm . ' ' . $c->santri->asrama . ' ' . $c->no_pendaftaran) }}"
                                {{ (old('id_pendaftaran', $selectedPendaftaran?->id_pendaftaran) == $c->id_pendaftaran) ? 'selected' : '' }}>
                            {{ $c->santri->nama }} (No. RM: {{ $c->santri->no_rm ?: '-' }}) - Asrama: {{ $c->santri->asrama ?: '-' }} - Reg: {{ $c->no_pendaftaran }}
                        </option>
                    @empty
                        <option value="" disabled>-- Tidak ada santri yang menunggu admisi rawat inap --</option>
                    @endforelse
                </select>
            </div>
            <div id="banner-alih-ri" class="hidden p-3 bg-blue-50 border border-blue-300 rounded-xl text-blue-900 text-xs font-semibold flex items-center gap-2.5">
                <span class="text-base flex-shrink-0">🔄</span>
                <div class="flex-1">
                    <span class="font-bold">Pengalihan Layanan Dikonfirmasi:</span>
                    <span class="font-normal text-blue-800">Antrean Rawat Jalan santri akan dialihkan menjadi <strong>DIRUJUK_INAP</strong> saat admisi rawat inap diproses.</span>
                </div>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
            <h2 class="text-sm font-bold text-slate-900 mb-2">2. Alokasi Kamar &amp; Tempat Tidur</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kamar / Bangsal <span class="text-rose-500">*</span></label>
                    <select name="kamar" id="kamar" required onchange="updateBeds()"
                            class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        <option value="">-- Pilih Bangsal --</option>
                        @foreach(array_keys($bedLayout) as $kamarName)
                            <option value="{{ $kamarName }}" {{ old('kamar', $selectedKamar ?? '') == $kamarName ? 'selected' : '' }}>
                                {{ $kamarName }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Tempat Tidur (Bed) <span class="text-rose-500">*</span></label>
                    <select name="tempat_tidur" id="tempat_tidur" required 
                            class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        @php
                            $curKamar = old('kamar', $selectedKamar ?? '');
                            $curBeds = $curKamar && isset($bedLayout[$curKamar]) ? $bedLayout[$curKamar] : ['Bed 1', 'Bed 2', 'Bed 3'];
                        @endphp
                        @foreach($curBeds as $bOpt)
                            <option value="{{ $bOpt }}" {{ old('tempat_tidur', $selectedBed ?? '') == $bOpt ? 'selected' : '' }}>{{ $bOpt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
            <h2 class="text-sm font-bold text-slate-900 mb-2">3. Keluhan Masuk &amp; Diagnosa Awal</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Keluhan Masuk</label>
                    <textarea name="keluhan_masuk" rows="3" placeholder="Keluhan saat pasien masuk kamar opname..." 
                              class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('keluhan_masuk', $selectedPendaftaran?->pemeriksaan?->keluhan ?? $selectedPendaftaran?->keluhan_awal) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Diagnosa Awal</label>
                    <textarea name="diagnosa_awal" rows="3" placeholder="Diagnosa dokter saat menganjurkan rawat inap..." 
                              class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('diagnosa_awal', $selectedPendaftaran?->pemeriksaan?->diagnosa) }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('rawat-inap.index') }}" class="px-5 py-2.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-all">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition-all">
                Proses Admisi Masuk Rawat Inap
            </button>
        </div>
    </form>

    <!-- Modal Konfirmasi Alih Layanan (Skenario A) -->
    <div id="modal-alih-layanan-ri" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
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
            <div class="text-xs text-slate-700 leading-relaxed bg-blue-50/60 p-3.5 rounded-xl border border-blue-200" id="pesan-modal-alih-ri">
                Santri ini sedang terdaftar di Rawat Jalan. Lanjutkan untuk mengalihkan ke Rawat Inap?
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="batalAlihLayananRi()" class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition">
                    Batal
                </button>
                <button type="button" onclick="konfirmasiAlihLayananRi()" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-xs font-bold text-white shadow-sm transition">
                    Ya, Alihkan ke Rawat Inap
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const bedConfig = @json($bedLayout);

    function updateBeds() {
        const kamarSelect = document.getElementById('kamar');
        const bedSelect = document.getElementById('tempat_tidur');
        const selectedKamar = kamarSelect.value;

        bedSelect.innerHTML = '';
        if (selectedKamar && bedConfig[selectedKamar]) {
            bedConfig[selectedKamar].forEach(bed => {
                const opt = document.createElement('option');
                opt.value = bed;
                opt.textContent = bed;
                bedSelect.appendChild(opt);
            });
        } else {
            ['Bed 1', 'Bed 2', 'Bed 3'].forEach(bed => {
                const opt = document.createElement('option');
                opt.value = bed;
                opt.textContent = bed;
                bedSelect.appendChild(opt);
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const filterInput = document.getElementById('filter-santri-inap');
        const select = document.getElementById('id_pendaftaran');

        function filterOptions() {
            if (!filterInput || !select) return;
            const val = filterInput.value.toLowerCase().trim();
            const options = select.querySelectorAll('option');
            let firstVisible = null;

            options.forEach(opt => {
                if (!opt.value) {
                    opt.style.display = '';
                    return;
                }
                const dataText = opt.getAttribute('data-text') || opt.textContent.toLowerCase();
                if (dataText.includes(val)) {
                    opt.style.display = '';
                    if (!firstVisible) firstVisible = opt;
                } else {
                    opt.style.display = 'none';
                }
            });

            return firstVisible;
        }

        if (filterInput && select) {
            filterInput.addEventListener('input', function() {
                filterOptions();
            });

            filterInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault(); // Mencegah submit form saat filter pasien
                    const firstMatch = filterOptions();
                    if (firstMatch) {
                        select.value = firstMatch.value;
                        select.focus();
                        onSantriSelectChange();
                    }
                }
            });
        }

        const formAdmisi = document.getElementById('form-admisi-inap');
        if (formAdmisi && select) {
            formAdmisi.addEventListener('submit', function(e) {
                const selectedOpt = select.options[select.selectedIndex];
                const isRj = selectedOpt?.getAttribute('data-is-rj') === '1';
                const inputKonfirmasi = document.getElementById('konfirmasi_alih_layanan');

                if (isRj && (!inputKonfirmasi || inputKonfirmasi.value !== '1')) {
                    e.preventDefault();
                    bukaModalAlihLayananRi(selectedOpt.getAttribute('data-santri-nama') || 'Santri');
                    return false;
                }
            });
        }
    });

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function onSantriSelectChange() {
        const select = document.getElementById('id_pendaftaran');
        const selectedOpt = select.options[select.selectedIndex];
        const isRj = selectedOpt?.getAttribute('data-is-rj') === '1';
        const inputKonfirmasi = document.getElementById('konfirmasi_alih_layanan');
        const bannerAlih = document.getElementById('banner-alih-ri');

        if (isRj) {
            if (inputKonfirmasi && inputKonfirmasi.value !== '1') {
                bukaModalAlihLayananRi(selectedOpt.getAttribute('data-santri-nama') || 'Santri');
            }
        } else {
            if (inputKonfirmasi) inputKonfirmasi.value = '0';
            if (bannerAlih) bannerAlih.classList.add('hidden');
        }
    }

    function bukaModalAlihLayananRi(nama) {
        const modal = document.getElementById('modal-alih-layanan-ri');
        const pesan = document.getElementById('pesan-modal-alih-ri');
        if (pesan) {
            pesan.innerHTML = `Santri <strong>${escapeHtml(nama)}</strong> sedang terdaftar di Rawat Jalan. Lanjutkan untuk mengalihkan ke Rawat Inap?`;
        }
        if (modal) modal.classList.remove('hidden');
    }

    function konfirmasiAlihLayananRi() {
        const inputKonfirmasi = document.getElementById('konfirmasi_alih_layanan');
        const bannerAlih = document.getElementById('banner-alih-ri');
        const modal = document.getElementById('modal-alih-layanan-ri');
        if (inputKonfirmasi) inputKonfirmasi.value = '1';
        if (bannerAlih) bannerAlih.classList.remove('hidden');
        if (modal) modal.classList.add('hidden');
    }

    function batalAlihLayananRi() {
        const modal = document.getElementById('modal-alih-layanan-ri');
        const select = document.getElementById('id_pendaftaran');
        const inputKonfirmasi = document.getElementById('konfirmasi_alih_layanan');
        const bannerAlih = document.getElementById('banner-alih-ri');
        if (modal) modal.classList.add('hidden');
        if (select) select.value = '';
        if (inputKonfirmasi) inputKonfirmasi.value = '0';
        if (bannerAlih) bannerAlih.classList.add('hidden');
    }
</script>
@endpush
@endsection
