@extends('layouts.app')

@section('title', 'Koreksi Surat Medis - ' . $surat->no_surat)

@section('content')
<div class="w-full space-y-6">
    <!-- Header Page (Tanpa Icon pada Judul) -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Kasir &amp; Dokumen</span>
                <span>/</span>
                <a href="{{ route('surat.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Surat Sakit &amp; Rujukan</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Koreksi Draft Surat</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Koreksi Draft Surat Medis</h1>
            <p class="text-xs text-slate-500 mt-0.5">Perbarui rincian diagnosa, anjuran istirahat, atau tujuan rujukan (Status: {{ $surat->status }})</p>
        </div>
        <x-btn-back :href="route('surat.show', $surat->id_surat)" label="Kembali ke Detail" />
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

    <form method="POST" action="{{ route('surat.update', $surat->id_surat) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- 1. Informasi Pasien Santri -->
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">1. Data Santri Pasien</h3>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h4 class="text-base font-bold text-slate-900">{{ $santri->nama ?? '-' }}</h4>
                    <div class="text-xs text-slate-600 mt-1 flex flex-wrap gap-x-4 gap-y-1">
                        <span>No. RM: <strong>{{ $santri->no_rm ?? '-' }}</strong></span>
                        <span>NIS: <strong>{{ $santri->no_induk ?? '-' }}</strong></span>
                        <span>Asrama: <strong>{{ $santri->asrama ?? '-' }} (Kamar {{ $santri->kamar ?? '-' }})</strong></span>
                        <span>Sekolah: <strong>{{ $santri->sekolah ?? '-' }} ({{ $santri->kelas ?? '-' }})</strong></span>
                    </div>
                </div>
                <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-800 text-xs font-semibold self-start md:self-auto font-mono">
                    {{ $surat->no_surat }}
                </span>
            </div>
        </div>

        <!-- 2. Jenis Surat -->
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">2. Klasifikasi Surat Medis</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="cursor-pointer">
                    <input type="radio" name="jenis_surat" value="PULANG" {{ old('jenis_surat', $surat->jenis_surat) === 'PULANG' ? 'checked' : '' }} class="peer sr-only" onchange="toggleJenisSurat('PULANG')">
                    <div class="p-4 rounded-xl border-2 border-slate-200 peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:bg-slate-50 transition">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                            <span class="font-bold text-sm text-slate-900">Surat Izin Pulang (Sakit)</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Rekomendasi istirahat dan pemulihan santri di rumah wali.</p>
                    </div>
                </label>

                <label class="cursor-pointer">
                    <input type="radio" name="jenis_surat" value="RUJUK" {{ old('jenis_surat', $surat->jenis_surat) === 'RUJUK' ? 'checked' : '' }} class="peer sr-only" onchange="toggleJenisSurat('RUJUK')">
                    <div class="p-4 rounded-xl border-2 border-slate-200 peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:bg-slate-50 transition">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-purple-600"></span>
                            <span class="font-bold text-sm text-slate-900">Surat Rujukan Rumah Sakit</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Rujukan penanganan ke faskes / RS lanjutan.</p>
                    </div>
                </label>
            </div>
        </div>

        <!-- 3. Rincian Surat -->
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">3. Rincian Klinis & Durasi</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="diagnosis" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Diagnosa Medis <span class="text-rose-500">*</span></label>
                    <input type="text" id="diagnosis" name="diagnosis" value="{{ old('diagnosis', $surat->diagnosis ?: $surat->diagnosa) }}" required
                           class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Contoh: Febris H-3 ec Susp. Thypoid Fever">
                </div>

                <div id="field_tujuan_rujukan" class="{{ old('jenis_surat', $surat->jenis_surat) === 'RUJUK' ? '' : 'hidden' }}">
                    <label for="tujuan_rujukan" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Faskes / Rumah Sakit Tujuan <span class="text-rose-500">*</span></label>
                    <input type="text" id="tujuan_rujukan" name="tujuan_rujukan" value="{{ old('tujuan_rujukan', $surat->tujuan_rujukan ?: $surat->tujuan) }}"
                           class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Contoh: RSUD dr. H. Slamet Martodirdjo Pamekasan">
                </div>

                <div id="field_tujuan_pulang" class="{{ old('jenis_surat', $surat->jenis_surat) === 'PULANG' ? '' : 'hidden' }}">
                    <label for="tujuan" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Alamat / Lokasi Istirahat</label>
                    <input type="text" id="tujuan" name="tujuan" value="{{ old('tujuan', $surat->tujuan ?: 'Kediaman / Rumah Santri') }}"
                           class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <!-- Tanggal & Durasi -->
            <div id="section_durasi" class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 {{ old('jenis_surat', $surat->jenis_surat) === 'PULANG' ? '' : 'hidden' }}">
                <div>
                    <label for="tanggal_mulai" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                        Tanggal Mulai Izin
                    </label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', $surat->tanggal_mulai ? \Carbon\Carbon::parse($surat->tanggal_mulai)->toDateString() : date('Y-m-d')) }}"
                           class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <span class="text-[11px] text-slate-400 mt-1 block">Default hari ini, bisa memilih tanggal sebelum hari ini</span>
                </div>
                <div>
                    <label for="tanggal_selesai" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                        Tanggal Selesai Izin <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai', $surat->tanggal_selesai ? \Carbon\Carbon::parse($surat->tanggal_selesai)->toDateString() : '') }}"
                           class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500" {{ old('jenis_surat', $surat->jenis_surat) === 'PULANG' ? 'required' : '' }}>
                    <span class="text-[11px] text-slate-400 mt-1 block">Wajib dipilih</span>
                </div>
                <div>
                    <label for="lama_hari" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
                        Total Durasi (Hari)
                    </label>
                    <input type="number" id="lama_hari" name="lama_hari" value="{{ old('lama_hari', $surat->lama_hari) }}" min="1" placeholder="Pilih tgl / ketik durasi"
                           class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 font-bold">
                    <span class="text-[11px] text-slate-400 mt-1 block">Kosong hingga tgl selesai dipilih atau ketik durasi langsung</span>
                </div>
            </div>

            <!-- Isi / Catatan Khusus Surat -->
            <div>
                <label for="isi_surat" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Isi Pesan / Instruksi Dokter</label>
                <textarea id="isi_surat" name="isi_surat" rows="3"
                          class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500"
                          placeholder="Catatan anjuran klinis atau alasan rujukan spesifik...">{{ old('isi_surat', $surat->isi_surat) }}</textarea>
            </div>
        </div>

        <!-- 4. Penanggung Jawab / Kontak -->
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">4. Wali / Penanggung Jawab</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="nama_penanggung_jawab" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Nama Wali Santri</label>
                    <input type="text" id="nama_penanggung_jawab" name="nama_penanggung_jawab" value="{{ old('nama_penanggung_jawab', $surat->nama_penanggung_jawab) }}"
                           class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Nama orang tua / wali">
                </div>
                <div>
                    <label for="no_wa" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">No. WhatsApp / HP</label>
                    <input type="text" id="no_wa" name="no_wa" value="{{ old('no_wa', $surat->no_wa) }}"
                           class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="08xxxxxxxxxx">
                </div>
            </div>
        </div>

        <!-- Tombol Aksi -->
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
            <a href="{{ route('surat.show', $surat->id_surat) }}" class="px-5 py-2.5 text-xs font-bold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-md shadow-blue-500/20 transition">
                Simpan Perubahan Draft
            </button>
        </div>
    </form>
</div>

<script>
    function toggleJenisSurat(jenis) {
        const rujukField = document.getElementById('field_tujuan_rujukan');
        const pulangField = document.getElementById('field_tujuan_pulang');
        const durasiSection = document.getElementById('section_durasi');
        const tglSelesai = document.getElementById('tanggal_selesai');
        const tujuanRujukInput = document.getElementById('tujuan_rujukan');

        if (jenis === 'RUJUK') {
            rujukField.classList.remove('hidden');
            pulangField.classList.add('hidden');
            durasiSection.classList.add('hidden');
            if (tglSelesai) tglSelesai.required = false;
            if (tujuanRujukInput) tujuanRujukInput.required = true;
        } else {
            rujukField.classList.add('hidden');
            pulangField.classList.remove('hidden');
            durasiSection.classList.remove('hidden');
            if (tglSelesai) tglSelesai.required = true;
            if (tujuanRujukInput) tujuanRujukInput.required = false;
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

    document.addEventListener('DOMContentLoaded', function() {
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
    });
</script>
@endsection
