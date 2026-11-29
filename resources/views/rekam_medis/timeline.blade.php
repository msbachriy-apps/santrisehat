@extends('layouts.app')

@section('title', 'Timeline Rekam Medis - ' . $santri->nama)

@section('content')
<div class="w-full space-y-6">
    <!-- Breadcrumb & Top Navigation -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('rekam-medis.index') }}" class="p-2 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                    <span>Pelayanan Klinis</span>
                    <span>/</span>
                    <a href="{{ route('rekam-medis.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Rekam Medis (EMR)</a>
                    <span>/</span>
                    <span class="text-blue-600 font-medium">Timeline Riwayat Santri</span>
                </nav>
                <div class="flex items-center gap-2">
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Rekam Medis Santri</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-blue-100 text-blue-800">
                        RM: {{ $santri->no_rm ?: '-' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Riwayat pemeriksaan klinis, rawat inap, dan persuratan santri.</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('rekam-medis.cetak_resume', $santri->id_santri) }}" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Cetak Resume Medis
            </a>
        </div>
    </div>

    <!-- Patient Header Card -->
    <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-2xl font-extrabold text-slate-900">{{ $santri->nama }}</h2>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $santri->is_laki_laki ? 'bg-blue-50 text-blue-700' : 'bg-pink-50 text-pink-700' }}">
                        {{ $santri->jenis_kelamin_label }}
                    </span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-x-6 gap-y-2 mt-3 text-xs text-slate-600">
                    <div><span class="text-slate-400">NIS:</span> <span class="font-bold text-slate-800">{{ $santri->no_induk ?? $santri->id_santri ?? '-' }}</span></div>
                    <div><span class="text-slate-400">Asrama / Kamar:</span> <span class="font-semibold text-slate-800">{{ $santri->asrama ?? '-' }} ({{ $santri->kamar ?? '-' }})</span></div>
                    <div><span class="text-slate-400">Madrasah / Kelas:</span> <span class="font-semibold text-slate-800">{{ $santri->kelas ?? '-' }}</span></div>
                    <div><span class="text-slate-400">Golongan Darah:</span> <span class="font-bold text-rose-600">{{ $santri->golongan_darah ?? '-' }}</span></div>
                    <div><span class="text-slate-400">Wali / Ayah:</span> <span class="font-medium text-slate-800">{{ $santri->nama_ayah ?? ($santri->nama_ibu ?? '-') }}</span></div>
                    <div><span class="text-slate-400">No. HP / WA Wali:</span> <span class="font-medium text-slate-800">{{ $santri->no_hp_wali ?? '-' }}</span></div>
                    <div class="sm:col-span-2"><span class="text-slate-400">Alamat Asal:</span> <span class="text-slate-800">{{ $santri->alamat_lengkap ?? '-' }}</span></div>
                </div>
            </div>

            <div class="flex sm:flex-col items-center sm:items-end gap-2 flex-shrink-0">
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    Total {{ $totalKunjungan }} Kunjungan
                </span>
            </div>
        </div>

        <!-- Alergi Alert Banner if Present -->
        @if(!empty($santri->alergi))
        <div class="p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center gap-2">
            <svg class="w-5 h-5 text-rose-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <div>
                <strong>PERINGATAN RIWAYAT ALERGI:</strong> {{ $santri->alergi }}
            </div>
        </div>
        @endif
    </div>

    <!-- Timeline Sections -->
    <div class="space-y-6">
        <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Kronologi Rekam Medis (Terbaru &rarr; Terdahulu)
        </h3>

        <!-- Pemeriksaan List -->
        @if($pemeriksaans->isNotEmpty())
        <div class="space-y-4">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Pemeriksaan Poliklinik ({{ $pemeriksaans->count() }})</div>
            
            @foreach($pemeriksaans as $p)
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-3 relative overflow-hidden">
                <div class="absolute top-0 left-0 bottom-0 w-1.5 bg-blue-600"></div>
                
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800">POLI UMUM</span>
                        <span class="font-bold text-sm text-slate-900">{{ $p->tanggal_pemeriksaan ? \Carbon\Carbon::parse($p->tanggal_pemeriksaan)->translatedFormat('d F Y, H:i') : '-' }} WIB</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="text-slate-500">Pemeriksa:</span>
                        <span class="font-semibold text-slate-800">{{ $p->dokter->nama_lengkap ?? 'Dokter / Perawat' }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $p->keputusan_akhir === 'RAWAT_INAP' ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                            {{ $p->keputusan_akhir ?: 'RAWAT_JALAN' }}
                        </span>
                    </div>
                </div>

                <!-- Tanda-tanda Vital Bar -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 p-2.5 rounded-lg bg-slate-50 text-xs">
                    <div>
                        <span class="text-[10px] text-slate-400 block">Tekanan Darah:</span>
                        <span class="font-bold text-slate-800">{{ $p->tekanan_darah ?: '-' }} mmHg</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 block">Nadi:</span>
                        <span class="font-bold text-slate-800">{{ $p->nadi ?: '-' }} x/mnt</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 block">Suhu Tubuh:</span>
                        <span class="font-bold text-slate-800">{{ $p->suhu ? number_format((float)$p->suhu, 1) : '-' }} &deg;C</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 block">Respirasi (RR):</span>
                        <span class="font-bold text-slate-800">{{ $p->respirasi ?: '-' }} x/mnt</span>
                    </div>
                </div>

                <!-- Keluhan & Diagnosa -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="text-slate-400 block mb-0.5">Keluhan Utama & Anamnesa:</span>
                        <p class="text-slate-700 bg-slate-50/50 p-2 rounded border border-slate-100">{{ $p->keluhan_utama ?: ($p->anamnesa ?: '-') }}</p>
                    </div>
                    <div>
                        <span class="text-slate-400 block mb-0.5">Diagnosa Klinis (ICD-10):</span>
                        <div class="font-bold text-blue-700 p-2 bg-blue-50/50 rounded border border-blue-100">
                            {{ $p->penyakit->nama_penyakit ?? ($p->diagnosa ?: 'Pemeriksaan Umum') }}
                            @if($p->penyakit && $p->penyakit->kode_icd)
                                <span class="font-mono text-xs text-blue-500">({{ $p->penyakit->kode_icd }})</span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Tindakan & Resep Obat -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs pt-1">
                    <div>
                        <span class="text-slate-400 block mb-0.5">Tindakan Medis:</span>
                        <p class="text-slate-700">{{ $p->tindakan->nama_tindakan ?? ($p->tindakan_lain ?: 'Pemeriksaan Standar') }}</p>
                    </div>
                    <div>
                        <span class="text-slate-400 block mb-0.5">Resep & Aturan Obat:</span>
                        <p class="text-slate-700 font-medium">
                            @if(is_string($p->catatan_resep) && str_starts_with($p->catatan_resep, '['))
                                @php
                                    $items = json_decode($p->catatan_resep, true) ?? [];
                                @endphp
                                @foreach($items as $it)
                                    <span class="block">&bull; {{ $it['nama_obat'] ?? 'Obat' }} (x{{ $it['jumlah'] ?? 1 }}) - {{ $it['aturan_pakai'] ?? '-' }}</span>
                                @endforeach
                            @else
                                {{ $p->catatan_resep ?: 'Tidak ada resep obat tertulis' }}
                            @endif
                        </p>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <!-- Rawat Inap List -->
        @if($rawatInaps->isNotEmpty())
        <div class="space-y-4 pt-4">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Riwayat Rawat Inap Bangsal ({{ $rawatInaps->count() }})</div>

            @foreach($rawatInaps as $ri)
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-3 relative overflow-hidden">
                <div class="absolute top-0 left-0 bottom-0 w-1.5 bg-amber-500"></div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">RAWAT INAP</span>
                        <span class="font-bold text-sm text-slate-900">Kamar {{ $ri->kamar }} - Bed {{ $ri->bed }}</span>
                    </div>
                    <div class="text-xs">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $ri->status === 'SELESAI' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                            {{ $ri->status }} ({{ $ri->hasil_akhir ?: 'Dalam Perawatan' }})
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                    <div>
                        <span class="text-slate-400 block">Tgl Masuk:</span>
                        <span class="font-semibold text-slate-800">{{ $ri->tanggal_masuk ? \Carbon\Carbon::parse($ri->tanggal_masuk)->format('d/m/Y H:i') : '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Tgl Keluar:</span>
                        <span class="font-semibold text-slate-800">{{ $ri->tanggal_keluar ? \Carbon\Carbon::parse($ri->tanggal_keluar)->format('d/m/Y H:i') : '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Diagnosa:</span>
                        <span class="font-bold text-slate-800">{{ $ri->diagnosa_masuk ?: '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Observasi:</span>
                        <span class="font-semibold text-blue-600">{{ $ri->observasis->count() }} Kali Catatan</span>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <!-- Surat List -->
        @if($surats->isNotEmpty())
        <div class="space-y-4 pt-4">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Riwayat Persuratan Medis ({{ $surats->count() }})</div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach($surats as $sr)
                <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm text-xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-mono font-bold text-slate-900">{{ $sr->no_surat }}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $sr->jenis_surat === 'PULANG' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' }}">
                            {{ $sr->jenis_surat }}
                        </span>
                    </div>
                    <div class="text-slate-600">
                        Diagnosa: <strong>{{ $sr->diagnosis ?: '-' }}</strong>
                    </div>
                    <div class="text-[11px] text-slate-400 flex justify-between">
                        <span>{{ $sr->tanggal_surat ? \Carbon\Carbon::parse($sr->tanggal_surat)->format('d/m/Y') : '-' }}</span>
                        <a href="{{ route('surat.show', $sr->id_surat) }}" class="text-blue-600 font-semibold hover:underline">Lihat Surat &rarr;</a>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        @if($pemeriksaans->isEmpty() && $rawatInaps->isEmpty() && $surats->isEmpty())
        <div class="bg-white border border-slate-200 rounded-xl p-12 text-center text-slate-400">
            <svg class="w-12 h-12 mx-auto mb-3 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            Santri ini belum memiliki riwayat rekam medis (pemeriksaan poliklinik, rawat inap, atau dokumen surat).
        </div>
        @endif
    </div>
</div>
@endsection
