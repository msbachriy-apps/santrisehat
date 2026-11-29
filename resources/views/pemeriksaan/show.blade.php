@extends('layouts.app')

@section('title', 'Detail Pemeriksaan - ' . ($pemeriksaan->no_pemeriksaan ?? 'Pemeriksaan'))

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
                    <span class="text-blue-600 font-medium">Detail Pemeriksaan Medis</span>
                </nav>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <span>{{ $pemeriksaan->no_pemeriksaan ?? "PRX-{$pemeriksaan->id_pemeriksaan}" }}</span>
                    @if($pemeriksaan->keputusan_akhir === 'RAWAT_INAP')
                        <span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 text-xs font-semibold border border-rose-200">Rawat Inap</span>
                    @elseif($pemeriksaan->keputusan_akhir === 'RUJUK')
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 text-xs font-semibold border border-amber-200">Rujuk RS</span>
                    @elseif($pemeriksaan->keputusan_akhir === 'PULANG')
                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-xs font-semibold border border-indigo-200">Izin Pulang</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold border border-emerald-200">Rawat Jalan</span>
                    @endif
                </h1>
            </div>
        </div>
        <div class="flex items-center gap-2">
            @php
                $isLunas = $pemeriksaan->pembayarans->where('status', 'LUNAS')->isNotEmpty();
                $isObatDiserahkan = $pemeriksaan->status_obat === 'SUDAH_DISERAHKAN' || $pemeriksaan->apoteks->where('status', 'SUDAH_DISERAHKAN')->isNotEmpty();
            @endphp
            @if(! $isLunas && ! $isObatDiserahkan)
            <a href="{{ route('pemeriksaan.edit', $pemeriksaan->id_pemeriksaan) }}" 
               class="px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold rounded-lg shadow-sm transition-all flex items-center gap-1.5">
                <span>Koreksi / Edit Data</span>
            </a>
            @endif
            <a href="{{ route('rekam-medis.santri', $pemeriksaan->id_santri) }}" 
               class="px-3.5 py-2 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-semibold rounded-lg shadow-sm transition-all flex items-center gap-1.5">
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span>Buka Rekam Medis (EMR)</span>
            </a>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between shadow-sm">
        <span class="font-medium">{{ session('success') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Examination Info (Left 2 cols) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- 1. TTV & Anamnesa -->
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">1. Tanda-tanda Vital &amp; Keluhan Klinis</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 bg-slate-50 p-4 rounded-lg border border-slate-100">
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase font-semibold">Tekanan Darah</span>
                        <p class="text-sm font-bold text-slate-800">{{ $pemeriksaan->tekanan_darah ?: '-' }} <span class="text-[10px] font-normal text-slate-500">mmHg</span></p>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase font-semibold">Nadi</span>
                        <p class="text-sm font-bold text-slate-800">{{ $pemeriksaan->nadi ?: '-' }} <span class="text-[10px] font-normal text-slate-500">bpm</span></p>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase font-semibold">Respirasi</span>
                        <p class="text-sm font-bold text-slate-800">{{ $pemeriksaan->respirasi ?: '-' }} <span class="text-[10px] font-normal text-slate-500">x/mnt</span></p>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase font-semibold">Suhu Tubuh</span>
                        <p class="text-sm font-bold text-slate-800">{{ $pemeriksaan->suhu ?: '-' }} <span class="text-[10px] font-normal text-slate-500">°C</span></p>
                    </div>
                </div>

                <div>
                    <span class="text-xs font-semibold text-slate-500 block mb-1">Keluhan Utama:</span>
                    <div class="p-3 bg-slate-50 rounded-lg text-xs text-slate-800 font-medium">
                        {{ $pemeriksaan->keluhan }}
                    </div>
                </div>

                @if($pemeriksaan->catatan)
                <div>
                    <span class="text-xs font-semibold text-slate-500 block mb-1">Catatan Tambahan / Edukasi:</span>
                    <p class="text-xs text-slate-700 leading-relaxed">{{ $pemeriksaan->catatan }}</p>
                </div>
                @endif
            </div>

            <!-- 2. Diagnosa & Tindakan -->
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">2. Diagnosa Medis &amp; Tindakan Terapi</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-3.5 bg-slate-50 rounded-lg border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Diagnosa Penyakit (ICD-10)</span>
                        <p class="text-sm font-bold text-slate-800">{{ $pemeriksaan->penyakit->nama_penyakit ?? ($pemeriksaan->diagnosa ?? 'Observasi Medis') }}</p>
                        @if($pemeriksaan->penyakit && $pemeriksaan->penyakit->kode_icd)
                        <span class="inline-block mt-1 px-2 py-0.5 rounded bg-blue-100 text-blue-700 text-xs font-mono font-bold">
                            Kode ICD: {{ $pemeriksaan->penyakit->kode_icd }}
                        </span>
                        @endif
                        @if($pemeriksaan->diagnosa_lain)
                        <p class="text-xs text-slate-500 mt-2">Tambahan: {{ $pemeriksaan->diagnosa_lain }}</p>
                        @endif
                    </div>

                    <div class="p-3.5 bg-slate-50 rounded-lg border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Tindakan Medis Dilakukan</span>
                        <p class="text-sm font-bold text-slate-800">{{ $pemeriksaan->tindakan->nama_tindakan ?? ($pemeriksaan->tindakan_lain ?? 'Tanpa Tindakan Khusus') }}</p>
                        @if((float)$pemeriksaan->subtotal_tindakan > 0)
                        <p class="text-xs text-emerald-600 font-bold font-mono mt-1">
                            Tarif Tindakan: Rp {{ number_format((float)$pemeriksaan->subtotal_tindakan, 0, ',', '.') }} ({{ $pemeriksaan->jumlah_tindakan }}x)
                        </p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 3. Resep & Status Farmasi -->
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">3. Resep Obat &amp; Terapi Farmasi</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $pemeriksaan->status_obat === 'SUDAH_DISERAHKAN' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                        {{ $pemeriksaan->status_obat === 'SUDAH_DISERAHKAN' ? 'Obat Sudah Diserahkan' : 'Menunggu Dispensing Apotek' }}
                    </span>
                </div>

                @if($pemeriksaan->resep_obat)
                <div class="p-4 bg-slate-50 rounded-lg border border-slate-200 font-mono text-xs text-slate-800 whitespace-pre-line leading-relaxed">
                    {{ $pemeriksaan->resep_obat }}
                </div>
                @else
                <p class="text-xs text-slate-400 italic">Tidak ada resep obat tertulis.</p>
                @endif
            </div>
        </div>

        <!-- Right Side Panel (Meta & Relasi) -->
        <div class="space-y-6">
            <!-- Pasien Card -->
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Informasi Pasien</h3>
                <div class="space-y-2.5 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Nama Pasien</span>
                        <span class="font-bold text-slate-800 text-sm">{{ $pemeriksaan->santri->nama ?? '-' }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">No. RM</span>
                            <span class="font-mono font-semibold text-blue-600">{{ $pemeriksaan->santri->no_rm ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">NIS</span>
                            <span class="font-mono text-slate-700">{{ $pemeriksaan->santri->no_induk ?? $pemeriksaan->santri->id_santri ?? '-' }}</span>
                        </div>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Kamar / Asrama</span>
                        <span class="text-slate-700">{{ $pemeriksaan->santri->asrama ?? '-' }} - {{ $pemeriksaan->santri->kamar ?? '-' }}</span>
                    </div>
                </div>
            </div>

            <!-- Petugas Pemeriksa & Tanggal -->
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Petugas Medis</h3>
                <div class="space-y-2 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Diperiksa Oleh</span>
                        <span class="font-semibold text-slate-800">{{ $pemeriksaan->dokter->nama_lengkap ?? 'Dokter' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[10px] uppercase font-semibold">Waktu Pemeriksaan</span>
                        <span class="text-slate-700">{{ $pemeriksaan->tanggal_pemeriksaan ? \Carbon\Carbon::parse($pemeriksaan->tanggal_pemeriksaan)->isoFormat('dddd, D MMMM Y - HH:mm') . ' WIB' : '-' }}</span>
                    </div>
                </div>
            </div>

            <!-- Tautan Tindak Lanjut -->
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Modul Terkait</h3>

                @if($pemeriksaan->rawatInap)
                <a href="{{ route('rawat-inap.show', $pemeriksaan->rawatInap->id_rawat_inap) }}" 
                   class="p-2.5 rounded-lg border border-slate-200 hover:border-blue-300 hover:bg-blue-50/50 flex items-center justify-between text-xs transition-all">
                    <div>
                        <span class="font-semibold text-slate-800 block">Bangsal Rawat Inap ({{ $pemeriksaan->rawatInap->no_rawat_inap }})</span>
                        <span class="text-[11px] text-slate-500">{{ $pemeriksaan->rawatInap->kamar }} &bull; {{ $pemeriksaan->rawatInap->tempat_tidur }}</span>
                    </div>
                    <span class="text-blue-600 font-bold">&rarr;</span>
                </a>
                @elseif($pemeriksaan->keputusan_akhir === 'RAWAT_INAP')
                <a href="{{ route('rawat-inap.index', ['tab' => 'antrean']) }}" 
                   class="p-2.5 rounded-lg border border-rose-200 bg-rose-50/40 hover:bg-rose-50 flex items-center justify-between text-xs transition-all">
                    <div>
                        <span class="font-semibold text-rose-800 block">Antrean Admisi Rawat Inap</span>
                        <span class="text-[11px] text-rose-600">Menunggu alokasi bed oleh petugas bangsal</span>
                    </div>
                    <span class="text-rose-600 font-bold">&rarr;</span>
                </a>
                @endif

                @if($pemeriksaan->surats->count() > 0)
                @foreach($pemeriksaan->surats as $surat)
                <a href="{{ route('surat.show', $surat->id_surat) }}" 
                   class="p-2.5 rounded-lg border border-slate-200 hover:border-blue-300 hover:bg-blue-50/50 flex items-center justify-between text-xs transition-all">
                    <span class="font-semibold text-slate-800">Surat {{ $surat->jenis_surat }} ({{ $surat->no_surat }})</span>
                    <span class="text-blue-600 font-bold">&rarr;</span>
                </a>
                @endforeach
                @endif

                @if(\App\Models\Pengaturan::canRoleAccess(auth()->user()?->role, 'kasir') && $pemeriksaan->pendaftaran && $pemeriksaan->pendaftaran->pembayarans->first())
                <a href="{{ route('pembayaran.show', $pemeriksaan->pendaftaran->pembayarans->first()->id_pembayaran) }}" 
                   class="p-2.5 rounded-lg border border-slate-200 hover:border-blue-300 hover:bg-blue-50/50 flex items-center justify-between text-xs transition-all">
                    <span class="font-semibold text-slate-800">Tagihan Pembayaran Kasir</span>
                    <span class="text-blue-600 font-bold">&rarr;</span>
                </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
