@extends('layouts.app')

@section('title', 'Detail Rawat Inap - ' . ($rawatInap->no_rawat_inap ?? 'Rawat Inap'))

@section('content')
<div class="space-y-6">
    <!-- Header Page -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Pelayanan Klinis</span>
                <span>/</span>
                <a href="{{ route('rawat-inap.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Rawat Inap</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Detail Perawatan &amp; Observasi</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                <span>{{ $rawatInap->no_rawat_inap }}</span>
                @if($rawatInap->status === 'DIRAWAT')
                    <span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 text-xs font-semibold border border-rose-200">Sedang Dirawat</span>
                @else
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold border border-emerald-200">Selesai Checkout ({{ $rawatInap->hasil_akhir }})</span>
                @endif
            </h1>
        </div>

        <div class="flex items-center gap-2.5 self-start md:self-center">
            <x-btn-back :href="route('rawat-inap.index')" />

            @if($rawatInap->status === 'DIRAWAT')
            <button type="button" onclick="bukaModalVisit()" 
                    class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Observasi Visit</span>
            </button>

            <button type="button" onclick="document.getElementById('modalCheckout').classList.remove('hidden')"
                    class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs rounded-xl shadow-xs transition-all flex items-center gap-1.5 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                <span>Checkout Pasien Selesai</span>
            </button>
            @endif
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between shadow-sm">
        <span class="font-medium">{{ session('success') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center justify-between shadow-sm">
        <span class="font-medium">{{ session('error') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700">&times;</button>
    </div>
    @endif

    @if($errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs shadow-sm space-y-1">
        <div class="font-bold">Terjadi kesalahan validasi:</div>
        <ul class="list-disc list-inside pl-1 text-[11px]">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Patient & Stay Info Banner (Modern Healthcare Card) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 relative overflow-hidden">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5 relative z-10">
            <!-- Left: Santri Identity -->
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-blue-600 text-white flex items-center justify-center font-bold text-base shadow-sm shrink-0">
                    {{ strtoupper(substr($rawatInap->santri->nama ?? 'S', 0, 2)) }}
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-lg font-black text-slate-900 tracking-tight">{{ $rawatInap->santri->nama ?? '-' }}</h2>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200/80">
                            {{ ($rawatInap->santri->jenis_kelamin ?? 'L') === 'P' ? 'Santri Putri' : 'Santri Putra' }}
                        </span>
                        @if(!empty($rawatInap->santri->alergi))
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 flex items-center gap-1">
                                <svg class="w-3 h-3 text-rose-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                Alergi: {{ $rawatInap->santri->alergi }}
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-500">
                                Bebas Alergi Obat
                            </span>
                        @endif
                    </div>
                    <div class="text-xs text-slate-500 mt-1 flex items-center gap-2.5 flex-wrap">
                        <span class="font-mono font-bold text-slate-700">RM: {{ $rawatInap->santri->no_rm ?? '-' }}</span>
                        <span class="text-slate-300">&bull;</span>
                        <span>NIS: <strong class="text-slate-700 font-mono">{{ $rawatInap->santri->no_induk ?? $rawatInap->id_santri }}</strong></span>
                        <span class="text-slate-300">&bull;</span>
                        <span>Asrama: <strong class="text-slate-700">{{ $rawatInap->santri->asrama ?? '-' }}</strong> ({{ $rawatInap->santri->kamar ?? '-' }})</span>
                    </div>
                </div>
            </div>

            <!-- Right: Quick Hospitalization Badges -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 shrink-0">
                <!-- Bed Box -->
                <div class="p-2.5 rounded-xl bg-slate-50/80 border border-slate-200/80 min-w-[130px]">
                    <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Bangsal &amp; Bed</span>
                    <div class="font-bold text-xs text-blue-700 flex items-center gap-1.5 truncate">
                        <svg class="w-3.5 h-3.5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span class="truncate">{{ $rawatInap->kamar }}</span>
                    </div>
                    <span class="text-[10px] text-slate-500 font-medium block truncate">{{ $rawatInap->tempat_tidur }} &bull; {{ $rawatInap->asal }}</span>
                </div>

                <!-- Duration Box -->
                <div class="p-2.5 rounded-xl bg-slate-50/80 border border-slate-200/80 min-w-[130px]">
                    <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Lama Rawat</span>
                    <div class="font-bold text-xs text-slate-800 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>{{ $rawatInap->durasi_rawat }}</span>
                    </div>
                    <span class="text-[10px] text-slate-500 block truncate">Masuk: {{ $rawatInap->tanggal_masuk ? \Carbon\Carbon::parse($rawatInap->tanggal_masuk)->format('d/m/Y H:i') : '-' }}</span>
                </div>

                <!-- Doctor / DPJP Box -->
                <div class="p-2.5 rounded-xl bg-slate-50/80 border border-slate-200/80 min-w-[140px] col-span-2 sm:col-span-1">
                    <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Penanggung Jawab</span>
                    <div class="font-bold text-xs text-slate-800 truncate" title="{{ $rawatInap->penanggungJawab->nama_lengkap ?? 'Petugas' }}">
                        {{ $rawatInap->penanggungJawab->nama_lengkap ?? 'Petugas' }}
                    </div>
                    <span class="text-[10px] text-slate-500 truncate block" title="{{ $rawatInap->diagnosa_awal ?: ($rawatInap->keluhan_masuk ?: 'Observasi') }}">
                        Dx: {{ $rawatInap->diagnosa_awal ?: ($rawatInap->keluhan_masuk ?: 'Observasi') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Observasi Harian Timeline & Riwayat Farmasi Bangsal (Modern 2-Column Responsive Grid) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start" id="observasi">
        <!-- LEFT COLUMN: Timeline Observasi SOAP (8 cols) -->
        <div class="lg:col-span-8 space-y-5 min-w-0">
            <!-- Section Header Observasi -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between flex-wrap gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">
                            Catatan Observasi &amp; Visit SOAP Harian
                        </h2>
                        <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">
                            Riwayat perkembangan tanda vital, kondisi klinis, tindakan medis &amp; alat, serta catatan obat harian pasien santri.
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold px-3 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200/70">
                        Total: {{ $rawatInap->observasis->count() }} observasi
                    </span>
                </div>
            </div>

            @if($rawatInap->status !== 'DIRAWAT')
            <div class="bg-emerald-50/80 border border-emerald-200 p-4 rounded-2xl flex items-center gap-3 text-xs text-emerald-900 shadow-xs">
                <svg class="w-6 h-6 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <span class="font-bold">Perawatan Telah Selesai:</span>
                    <span>Pasien telah keluar dari rawat inap dengan hasil akhir <strong>{{ $rawatInap->hasil_akhir }}</strong> pada {{ $rawatInap->tanggal_keluar ? \Carbon\Carbon::parse($rawatInap->tanggal_keluar)->isoFormat('dddd, D MMMM Y - HH:mm') : '-' }} WIB.</span>
                </div>
            </div>
            @endif

            <!-- Observasi Timeline Cards -->
            <div class="space-y-4">
                @forelse($rawatInap->observasis->sortByDesc('id_observasi') as $obs)
                @php
                    $namaTindakan = $obs->tindakan->nama_tindakan ?? ($obs->masterTindakan->nama_tindakan ?? ($obs->tindakan_lain ?: ($obs->getRawOriginal('tindakan') ?: null)));
                    $matchedApotek = null;
                    if (!empty($obs->catatan_resep)) {
                        $matchedApotek = $rawatInap->apoteks->first(function($apt) use ($obs) {
                            return trim((string)$apt->catatan_resep) === trim((string)$obs->catatan_resep)
                                || (abs(\Carbon\Carbon::parse($apt->created_at)->diffInMinutes(\Carbon\Carbon::parse($obs->tanggal_observasi ?? $obs->created_at))) <= 2);
                        });
                    }
                @endphp
                <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-xs hover:border-slate-300 transition-all space-y-4">

                    <!-- Observasi Header -->
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3 flex-wrap gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="px-2.5 py-0.5 rounded-lg text-xs font-extrabold bg-blue-50 text-blue-700 border border-blue-200/80">
                                Visit #{{ $rawatInap->observasis->count() - $loop->index }}
                            </span>
                            <span class="text-xs font-bold text-slate-800">
                                {{ $obs->tanggal_observasi ? \Carbon\Carbon::parse($obs->tanggal_observasi)->isoFormat('dddd, D MMMM Y • HH:mm') : '-' }} WIB
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5 text-xs text-slate-500 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-100">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>Petugas: <strong class="text-slate-700 font-semibold">{{ $obs->petugas->nama_lengkap ?? 'Perawat/Dokter' }}</strong></span>
                        </div>
                    </div>

                    <!-- Modern TTV Clinical Monitor Bar -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pl-2">
                        <!-- Tensi -->
                        <div class="p-2.5 rounded-xl bg-slate-50/90 border border-slate-100 hover:border-slate-200 transition-all">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tensi (TD)</span>
                                <span class="text-rose-500 text-[10px] font-bold">&hearts;</span>
                            </div>
                            <div class="font-mono font-bold text-sm text-slate-800">
                                {{ $obs->tekanan_darah ?: '-' }} <span class="text-[10px] font-sans font-normal text-slate-400">mmHg</span>
                            </div>
                        </div>

                        <!-- Nadi -->
                        <div class="p-2.5 rounded-xl bg-slate-50/90 border border-slate-100 hover:border-slate-200 transition-all">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Nadi</span>
                                <svg class="w-3 h-3 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            </div>
                            <div class="font-mono font-bold text-sm text-slate-800">
                                {{ $obs->nadi ? $obs->nadi . ' bpm' : '-' }}
                            </div>
                        </div>

                        <!-- Respirasi -->
                        <div class="p-2.5 rounded-xl bg-slate-50/90 border border-slate-100 hover:border-slate-200 transition-all">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Respirasi</span>
                                <svg class="w-3 h-3 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </div>
                            <div class="font-mono font-bold text-sm text-slate-800">
                                {{ $obs->respirasi ? $obs->respirasi . ' x/m' : '-' }}
                            </div>
                        </div>

                        <!-- Suhu -->
                        <div class="p-2.5 rounded-xl {{ (float)$obs->suhu >= 37.5 ? 'bg-rose-50/90 border border-rose-200' : 'bg-slate-50/90 border border-slate-100' }} hover:border-slate-200 transition-all">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider {{ (float)$obs->suhu >= 37.5 ? 'text-rose-600' : 'text-slate-400' }}">Suhu</span>
                                <span class="text-[10px] {{ (float)$obs->suhu >= 37.5 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">°C</span>
                            </div>
                            <div class="font-mono font-bold text-sm {{ (float)$obs->suhu >= 37.5 ? 'text-rose-700 font-black' : 'text-slate-800' }}">
                                {{ $obs->suhu ? $obs->suhu . ' °C' : '-' }}
                            </div>
                        </div>
                    </div>

                    <!-- 1. Kondisi Pasien (SOAP Subjective & Objective) -->
                    <div class="pl-2 space-y-1.5">
                        <span class="text-slate-400 font-bold text-[10px] uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Kondisi / Perkembangan Fisik Pasien:
                        </span>
                        <div class="text-xs text-slate-800 font-medium leading-relaxed bg-slate-50/70 p-3 rounded-xl border border-slate-100">
                            {{ $obs->kondisi_pasien }}
                        </div>
                    </div>

                    <!-- 2. Tindakan Medis / Terapi Perawatan / Alat Medis -->
                    <div class="pl-2 space-y-1.5">
                        <span class="text-slate-400 font-bold text-[10px] uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            Tindakan Medis &amp; Terapi Perawatan / Alat:
                        </span>
                        @if($namaTindakan)
                        <div class="flex items-center justify-between p-3 bg-blue-50/60 border border-blue-100 rounded-xl text-slate-800 flex-wrap gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                <span class="font-bold text-xs text-slate-800">{{ $namaTindakan }}</span>
                                @if($obs->jumlah_tindakan && $obs->jumlah_tindakan > 1)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-blue-100 text-blue-800 border border-blue-200">
                                        {{ $obs->jumlah_tindakan }}x
                                    </span>
                                @endif
                            </div>
                            @if($obs->subtotal_tindakan && (float)$obs->subtotal_tindakan > 0)
                                <span class="font-mono font-bold text-blue-700 text-xs">
                                    Rp {{ number_format((float)$obs->subtotal_tindakan, 0, ',', '.') }}
                                </span>
                            @endif
                        </div>
                        @else
                        <p class="text-slate-400 italic text-[11px] p-2.5 bg-slate-50/40 rounded-xl border border-slate-100/60">
                            Tidak ada tindakan medis invasif khusus pada visit ini.
                        </p>
                        @endif
                    </div>

                    <!-- 3. Catatan Tambahan & Instruksi Medis -->
                    @if($obs->catatan)
                    <div class="pl-2 space-y-1.5">
                        <span class="text-slate-400 font-bold text-[10px] uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                            Catatan &amp; Instruksi Medis:
                        </span>
                        <div class="text-slate-700 p-3 bg-amber-50/50 border border-amber-200/60 rounded-xl text-xs leading-relaxed">
                            {{ $obs->catatan }}
                        </div>
                    </div>
                    @endif

                    <!-- 4. Catatan Obat, Alat & Cairan Infus ke Apotek -->
                    <div class="pl-2 space-y-2 pt-2 border-t border-slate-100">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <span class="text-purple-700 font-bold text-[10px] uppercase tracking-wider flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                </svg>
                                <span>Catatan Obat, Alat &amp; Terapi Farmasi:</span>
                            </span>

                            @if($matchedApotek)
                                @if($matchedApotek->status === 'SELESAI')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        Diserahkan Apotek ({{ $matchedApotek->no_apotek }})
                                    </span>
                                @elseif($matchedApotek->status === 'MENUNGGU')
                                    <a href="{{ route('apotek.show', $matchedApotek->id_apotek) }}" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 transition shadow-xs cursor-pointer">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Menunggu ACC Apotek</span>
                                    </a>
                                @endif
                            @endif
                        </div>

                        @if(!empty($obs->catatan_resep))
                        <div class="p-3 bg-purple-50/40 border border-purple-200/60 rounded-xl text-slate-800 text-xs font-mono whitespace-pre-line leading-relaxed">
                            {{ $obs->catatan_resep }}
                        </div>
                        @else
                        <p class="text-slate-400 italic text-[11px] p-2.5 bg-slate-50/40 rounded-xl border border-slate-100/60">
                            Tidak ada order penambahan obat / alkes pada observasi ini.
                        </p>
                        @endif
                    </div>
                </div>
                @empty
                <div class="p-10 bg-white rounded-2xl border border-slate-200 text-center shadow-xs space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 mx-auto flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-slate-700">Belum Ada Catatan Observasi Visit</h3>
                    <p class="text-xs text-slate-400 max-w-sm mx-auto">
                        Pasien santri sedang dalam perawatan bangsal. Klik tombol <strong>Tambah Observasi Visit</strong> untuk mendokumentasikan SOAP dan terapi farmasi harian.
                    </p>
                    @if($rawatInap->status === 'DIRAWAT')
                    <button type="button" onclick="bukaModalVisit()" 
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-xl shadow-sm transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Observasi Pertama</span>
                    </button>
                    @endif
                </div>
                @endforelse
            </div>
        </div>

        <!-- RIGHT COLUMN: Action Center & Pharmacy Orders Tracker (4 cols) -->
        <div class="lg:col-span-4 space-y-5 min-w-0">
            <!-- 1. Panduan Perawatan Bangsal (Tanpa tombol duplikat) -->
            @if($rawatInap->status === 'DIRAWAT')
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span>Panduan Perawatan Bangsal</span>
                    </h3>
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                </div>

                <div class="p-3 bg-slate-50 rounded-xl text-[11px] text-slate-500 leading-relaxed border border-slate-100">
                    <span class="font-bold text-slate-700 block mb-0.5">Catatan Perawat:</span>
                    Input observasi SOAP, evaluasi tanda vital, dan permintaan obat/cairan infus setiap pergantian shift jaga atau visit dokter melalui tombol aksi di bagian atas halaman.
                </div>
            </div>
            @endif

            <!-- 2. Pharmacy Order Tracker Card (Daftar Permintaan Farmasi / Apotek Bangsal) -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xs sm:text-sm font-bold text-slate-900 leading-tight">Daftar Permintaan Farmasi / Apotek Bangsal</h3>
                            <p class="text-[10px] text-slate-400 mt-0.5">Status order obat, cairan infus, dan alkes dari observasi rawat inap ini.</p>
                        </div>
                    </div>
                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200/70 shrink-0">
                        {{ $rawatInap->apoteks->count() }} Order
                    </span>
                </div>

                @if($rawatInap->apoteks->count() > 0)
                <div class="space-y-3 max-h-[550px] overflow-y-auto pr-0.5">
                    @foreach($rawatInap->apoteks->sortByDesc('id_apotek') as $apt)
                    <div class="p-3.5 rounded-xl border {{ $apt->status === 'SELESAI' ? 'border-emerald-200/80 bg-emerald-50/20' : ($apt->status === 'MENUNGGU' ? 'border-amber-200/80 bg-amber-50/20' : 'border-slate-200 bg-slate-50/50') }} space-y-2.5">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <div>
                                <span class="text-xs font-bold text-slate-800 font-mono block">{{ $apt->no_apotek }}</span>
                                <span class="text-[10px] text-slate-400">
                                    {{ $apt->created_at ? \Carbon\Carbon::parse($apt->created_at)->isoFormat('D MMM Y • HH:mm') : '-' }} WIB
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if($apt->status === 'SELESAI' || $apt->status === 'DISERAHKAN')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        SUDAH DI-ACC / DISERAHKAN
                                    </span>
                                @elseif(in_array($apt->status, ['MENUNGGU', 'DIPROSES'], true))
                                    <a href="{{ route('apotek.show', $apt->id_apotek) }}" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 transition shadow-xs cursor-pointer">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>MENUNGGU ACC APOTEK</span>
                                    </a>
                                    @if($rawatInap->status === 'DIRAWAT')
                                        <form method="POST" action="{{ route('rawat-inap.permintaan-apotek.batal', [$rawatInap->id_rawat_inap, $apt->id_apotek]) }}" class="inline" onsubmit="return confirm('Batalkan permintaan obat/alkes {{ $apt->no_apotek }}? Permintaan yang dibatalkan tidak akan diproses oleh Apotek.');">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition cursor-pointer">
                                                <span>Batalkan Permintaan</span>
                                            </button>
                                        </form>
                                    @endif
                                @elseif($apt->status === 'BATAL')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        DIBATALKAN OLEH INAP
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                        {{ $apt->status }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Details / Items -->
                        @if($apt->details && $apt->details->count() > 0)
                        <div class="bg-white p-2.5 rounded-xl border border-slate-200/70 text-xs space-y-1.5 shadow-2xs">
                            <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Item Obat / Alkes:</span>
                            <ul class="divide-y divide-slate-100">
                                @foreach($apt->details as $det)
                                <li class="py-1.5 flex items-center justify-between text-slate-700">
                                    <span class="font-semibold text-slate-800 text-[11px]">{{ $det->obat->nama_obat ?? "Obat #{$det->id_obat}" }}</span>
                                    <div class="flex items-center gap-2 text-[10px]">
                                        <span class="font-mono font-bold text-slate-900 bg-slate-100 px-1.5 py-0.5 rounded">{{ $det->qty }} {{ $det->obat->satuan ?? 'item' }}</span>
                                        @if($det->aturan_pakai)
                                            <span class="text-slate-500 italic">({{ $det->aturan_pakai }})</span>
                                        @endif
                                    </div>
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @elseif(!empty($apt->catatan_resep))
                        <div class="bg-white p-2.5 rounded-xl border border-slate-200/70 text-xs font-mono text-slate-700 whitespace-pre-line leading-relaxed shadow-2xs">
                            {{ $apt->catatan_resep }}
                        </div>
                        @endif

                        @if($apt->status === 'SELESAI' && $apt->petugas)
                        <p class="text-[10px] text-slate-500 pt-1 border-t border-slate-100">
                            Diserahkan oleh: <span class="font-semibold text-slate-700">{{ $apt->petugas->nama_lengkap ?? '-' }}</span>
                            @if($apt->tanggal_penyerahan)
                                pada {{ \Carbon\Carbon::parse($apt->tanggal_penyerahan)->isoFormat('D MMM Y HH:mm') }} WIB
                            @endif
                            @if(!empty($apt->catatan_apoteker))
                                &bull; <span class="italic text-slate-600">"{{ $apt->catatan_apoteker }}"</span>
                            @endif
                        </p>
                        @endif
                    </div>
                    @endforeach
                </div>
                @else
                <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 text-center text-xs text-slate-400">
                    Belum ada permintaan obat atau alkes yang dicatat untuk rawat inap ini.
                </div>
                @endif
            </div>

            <!-- 3. Room & Stay Summary Information -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5 border-b border-slate-100 pb-2">
                    <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Informasi Kamar &amp; Admisi</span>
                </h3>
                <div class="text-xs space-y-2 text-slate-600">
                    <div class="flex justify-between py-1 border-b border-slate-100/80">
                        <span class="text-slate-400">Bangsal &amp; Bed:</span>
                        <span class="font-bold text-slate-800">{{ $rawatInap->kamar }} &bull; {{ $rawatInap->tempat_tidur }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100/80">
                        <span class="text-slate-400">Asal Masuk:</span>
                        <span class="font-semibold text-slate-700">{{ $rawatInap->asal }}</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100/80">
                        <span class="text-slate-400">Tanggal Masuk:</span>
                        <span class="font-mono text-slate-700">{{ $rawatInap->tanggal_masuk ? \Carbon\Carbon::parse($rawatInap->tanggal_masuk)->format('d/m/Y H:i') : '-' }} WIB</span>
                    </div>
                    <div class="flex justify-between py-1 border-b border-slate-100/80">
                        <span class="text-slate-400">Lama Perawatan:</span>
                        <span class="font-bold text-indigo-700">{{ $rawatInap->durasi_rawat }}</span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-slate-400">Diagnosa Awal:</span>
                        <span class="font-medium text-slate-800 text-right max-w-[180px] truncate" title="{{ $rawatInap->diagnosa_awal ?: ($rawatInap->keluhan_masuk ?: '-') }}">
                            {{ $rawatInap->diagnosa_awal ?: ($rawatInap->keluhan_masuk ?: '-') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Observasi Visit -->
@if($rawatInap->status === 'DIRAWAT')
<div id="modalVisit" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs hidden flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-5 sm:p-6 shadow-2xl space-y-4 max-h-[92vh] flex flex-col my-auto border border-slate-100">
        <!-- Header Modal -->
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 flex-shrink-0">
            <div>
                <h3 class="text-sm sm:text-base font-bold text-slate-900 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                    <span>Tambah Observasi Visit SOAP</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pasien: <strong class="text-slate-800">{{ $rawatInap->santri->nama ?? '-' }}</strong> &bull; Kamar: <strong>{{ $rawatInap->kamar }} - {{ $rawatInap->tempat_tidur }}</strong>
                </p>
            </div>
            <button type="button" onclick="tutupModalVisit()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition text-lg font-bold leading-none cursor-pointer">&times;</button>
        </div>

        <!-- Body Form (Scrollable) -->
        <div class="overflow-y-auto pr-1 flex-1">
            <form id="formTambahVisit" method="POST" action="{{ route('rawat-inap.visit', $rawatInap->id_rawat_inap) }}" class="space-y-4">
                @csrf

                <!-- TTV Inputs -->
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tanda-Tanda Vital (TTV)</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-500 uppercase mb-0.5">Tensi (TD)</label>
                            <input type="text" name="tekanan_darah" placeholder="120/80" 
                                   class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-500 uppercase mb-0.5">Suhu (°C)</label>
                            <input type="number" step="0.1" name="suhu" placeholder="36.5" 
                                   class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-500 uppercase mb-0.5">Nadi (bpm)</label>
                            <input type="number" name="nadi" placeholder="80" 
                                   class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-500 uppercase mb-0.5">Respirasi (x/m)</label>
                            <input type="number" name="respirasi" placeholder="20" 
                                   class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        </div>
                    </div>
                </div>

                <!-- Kondisi Fisik Pasien -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kondisi Fisik Pasien (Keluhan &amp; Perkembangan) <span class="text-rose-500">*</span></label>
                    <textarea name="kondisi_pasien" rows="2" required placeholder="Keluhan hari ini, perkembangan fisik, evaluasi medis..." 
                              class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none"></textarea>
                </div>

                <!-- Tindakan Medis / Perawatan -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tindakan Medis / Terapi Perawatan</label>
                    <div class="relative" id="wrapperLiveSearchTindakanObs">
                        <div class="relative flex items-center">
                            <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" id="cari_tindakan_obs" autocomplete="off"
                                   placeholder="Ketik untuk mencari tindakan medis (gunakan ↑↓ & Enter)..." 
                                   class="w-full pl-8 pr-7 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-800 transition">
                            <button type="button" id="btnClearTindakanObs" onclick="resetLiveSearchTindakanObs()" 
                                    class="absolute right-2 top-2 text-slate-400 hover:text-rose-600 hidden">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <!-- Floating Dropdown List LiveSearch Tindakan -->
                        <div id="dropdownListTindakanObs" class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-52 overflow-y-auto divide-y divide-slate-100 hidden"></div>

                        <!-- Underlying Select for Form Submit -->
                        <select name="id_tindakan" id="id_tindakan_obs" class="hidden">
                            <option value="">-- Tanpa Tindakan Medis Khusus --</option>
                            @foreach($masterTindakan as $tindakan)
                                <option value="{{ $tindakan->id_tindakan }}" data-harga="{{ (float)$tindakan->harga }}">
                                    {{ $tindakan->nama_tindakan }} (Rp {{ number_format((float)$tindakan->harga, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Catatan Tambahan & Instruksi Medis -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tambahan &amp; Instruksi Medis</label>
                    <textarea name="catatan" rows="2" placeholder="Catatan instruksi dokter atau perawat..." 
                              class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none"></textarea>
                </div>

                <!-- Permintaan Obat & Cairan Bangsal ke Apotek -->
                <div class="pt-3 border-t border-slate-100 space-y-3.5">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div>
                            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                </svg>
                                <span>Permintaan Obat, Cairan Infus &amp; Alkes</span>
                            </h4>
                            <p class="text-[11px] text-slate-500 mt-0.5">Pilih obat/cairan/alat sesuai stok apotek. Data diteruskan sebagai catatan untuk Apoteker.</p>
                        </div>
                        <button type="button" onclick="tambahBarisObatInap()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-blue-600 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg transition shadow-xs cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span>Tambah Item</span>
                        </button>
                    </div>

                    <!-- Container Baris Obat / Cairan -->
                    <div id="containerObatInap" class="space-y-3 p-3.5 bg-slate-50/70 border border-slate-200 rounded-xl">
                        <!-- Baris item dinamis akan dimuat oleh JS atau klik tombol tambah -->
                    </div>

                    <!-- Textarea Catatan Tambahan Resep / Pesan ke Apoteker -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Catatan Tambahan untuk Apoteker (Opsional)</label>
                        <textarea name="catatan_resep" rows="2" placeholder="Tulis instruksi khusus ke apoteker, misal: 'Mohon diantar ke Kamar Shofa Bed 1'..." 
                                  class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none bg-white"></textarea>
                    </div>

                    <!-- Alert Alur ke Apotek -->
                    <div class="p-2.5 bg-blue-50/80 border border-blue-200 rounded-xl text-[11px] text-blue-900 flex items-start gap-2">
                        <svg class="w-4 h-4 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div class="leading-relaxed">
                            <span class="font-bold">Alur Farmasi Rawat Inap:</span>
                            <span>Permintaan ini tersimpan sebagai catatan pesanan bangsal ke Apotek. Pengurangan stok obat/cairan otomatis dieksekusi saat <strong>Apoteker menelaah &amp; meng-ACC</strong> di menu Apotek.</span>
                        </div>
                    </div>
                </div>

                <!-- Footer Modal Buttons -->
                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="tutupModalVisit()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs rounded-lg shadow-sm transition-all cursor-pointer">
                        Simpan Catatan Observasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Modal Checkout Pasien -->
<div id="modalCheckout" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-sm font-bold text-slate-900">Checkout Selesai Rawat Inap</h3>
            <button type="button" onclick="document.getElementById('modalCheckout').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
        </div>

        @php
            $pendingApotekCount = $rawatInap->apoteks->whereIn('status', ['MENUNGGU', 'DIPROSES'])->count();
        @endphp

        @if($pendingApotekCount > 0)
        <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs space-y-1">
            <p class="font-bold">Checkout Belum Dapat Dilakukan</p>
            <p class="text-[11px] leading-relaxed">
                Masih terdapat <strong>{{ $pendingApotekCount }} permintaan obat/alkes ke Apotek</strong> yang menunggu ACC. Silakan tunggu Apotek melakukan <strong>ACC &amp; Serahkan</strong>, atau klik <strong>Batalkan Permintaan</strong> pada daftar permintaan obat di halaman ini jika tidak jadi digunakan.
            </p>
        </div>
        @endif

        <form method="POST" action="{{ route('rawat-inap.checkout', $rawatInap->id_rawat_inap) }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Hasil Akhir Perawatan <span class="text-rose-500">*</span></label>
                <select name="hasil_akhir" required class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="SEMBUH">SEMBUH (Boleh kembali ke asrama)</option>
                    <option value="RUJUK">RUJUK (Rujukan ke Rumah Sakit lanjutan)</option>
                    <option value="PULANG">PULANG (Istirahat di rumah bersama wali)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Resep Obat Pulang (ke Apotek)</label>
                <textarea name="catatan_resep" rows="2" placeholder="Nama obat dan aturan pakai obat pulang jika ada..." 
                          class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none"></textarea>
            </div>

            <p class="text-[11px] text-slate-400">
                Tempat tidur akan otomatis tersedia kembali untuk pasien lain, draft surat diterbitkan, dan biaya rawat inap disinkronkan ke tagihan kasir.
            </p>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalCheckout').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">
                    Batal
                </button>
                <button type="submit"
                        @if($pendingApotekCount > 0) disabled @endif
                        class="px-4 py-2 {{ $pendingApotekCount > 0 ? 'bg-slate-300 text-slate-500 cursor-not-allowed' : 'bg-rose-600 hover:bg-rose-700 text-white shadow-sm' }} font-semibold text-xs rounded-lg">
                    Konfirmasi Checkout Pasien
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalVisit() {
    const modal = document.getElementById('modalVisit');
    if (modal) {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        const container = document.getElementById('containerObatInap');
        if (container && container.querySelectorAll('.baris-obat-item').length === 0) {
            updateEmptyNoticeInap();
        }
    }
}

function tutupModalVisit() {
    const modal = document.getElementById('modalVisit');
    if (modal) {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modalVisit = document.getElementById('modalVisit');
        if (modalVisit && !modalVisit.classList.contains('hidden')) {
            tutupModalVisit();
        }
        const modalCheckout = document.getElementById('modalCheckout');
        if (modalCheckout && !modalCheckout.classList.contains('hidden')) {
            modalCheckout.classList.add('hidden');
        }
    }
});

@if(request('action') === 'visit' || request('action') === 'observasi')
document.addEventListener('DOMContentLoaded', function() {
    bukaModalVisit();
});
@endif

@if(request('action') === 'checkout')
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('modalCheckout')?.classList.remove('hidden');
});
@endif

// LiveSearch Tindakan Observasi Rawat Inap
let debounceTindakanObs = null;
const inputTindakanObs = document.getElementById('cari_tindakan_obs');
const listTindakanObs = document.getElementById('dropdownListTindakanObs');
const selectTindakanObs = document.getElementById('id_tindakan_obs');
const btnClearTindakanObs = document.getElementById('btnClearTindakanObs');

// --- Keyboard Navigation Helper (Arrow Up, Arrow Down, Enter, Escape) ---
function handleLiveSearchKeydown(e, listEl) {
    if (!listEl) return;
    const items = listEl.querySelectorAll('.livesearch-item');
    if (items.length === 0) {
        if (e.key === 'Escape') {
            listEl.classList.add('hidden');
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
        if (!listEl.classList.contains('hidden')) {
            e.preventDefault();
            if (currentIndex >= 0 && currentIndex < items.length) {
                items[currentIndex].click();
            } else if (items.length > 0) {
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

function renderTindakanObsList(items) {
    if (!listTindakanObs) return;
    listTindakanObs.innerHTML = '';

    if (!items || items.length === 0) {
        listTindakanObs.innerHTML = '<div class="p-3 text-center text-slate-400 text-xs">Tindakan tidak ditemukan</div>';
        listTindakanObs.classList.remove('hidden');
        return;
    }

    items.forEach(item => {
        const row = document.createElement('div');
        row.className = 'livesearch-item p-2.5 hover:bg-blue-50/80 cursor-pointer flex items-center justify-between transition-colors text-xs border-b border-slate-100 last:border-b-0 border-l-4 border-transparent';
        row.innerHTML = `
            <div>
                <div class="font-bold text-slate-800">${item.nama_tindakan}</div>
                <div class="text-[10px] text-slate-500">${item.satuan || 'Tindakan'} &bull; ${item.jenis_input || 'Normal'}</div>
            </div>
            <div class="text-right">
                <span class="font-bold text-emerald-600 font-mono">${item.harga_formatted || ('Rp ' + Number(item.harga).toLocaleString('id-ID'))}</span>
            </div>
        `;
        row.onclick = () => pilihTindakanObsItem(item);
        row.addEventListener('mouseenter', () => {
            const all = listTindakanObs.querySelectorAll('.livesearch-item');
            highlightLiveSearchItem(all, Array.from(all).indexOf(row));
        });
        listTindakanObs.appendChild(row);
    });
    listTindakanObs.classList.remove('hidden');
}

function liveSearchTindakanObs() {
    clearTimeout(debounceTindakanObs);
    const q = inputTindakanObs ? inputTindakanObs.value.trim() : '';

    debounceTindakanObs = setTimeout(() => {
        fetch(`{{ route('tindakan.search') }}?q=${encodeURIComponent(q)}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            renderTindakanObsList(data);
        })
        .catch(() => {});
    }, 150);
}

function pilihTindakanObsItem(item) {
    if (!selectTindakanObs || !inputTindakanObs) return;

    let opt = selectTindakanObs.querySelector(`option[value="${item.id_tindakan}"]`);
    if (!opt) {
        opt = document.createElement('option');
        opt.value = item.id_tindakan;
        selectTindakanObs.appendChild(opt);
    }
    opt.innerText = `${item.nama_tindakan} (Rp ${Number(item.harga).toLocaleString('id-ID')})`;
    selectTindakanObs.value = item.id_tindakan;

    inputTindakanObs.value = `${item.nama_tindakan} (${item.harga_formatted || ('Rp ' + Number(item.harga).toLocaleString('id-ID'))})`;
    if (btnClearTindakanObs) btnClearTindakanObs.classList.remove('hidden');
    if (listTindakanObs) listTindakanObs.classList.add('hidden');
}

function resetLiveSearchTindakanObs() {
    if (selectTindakanObs) selectTindakanObs.value = '';
    if (inputTindakanObs) {
        inputTindakanObs.value = '';
        inputTindakanObs.focus();
    }
    if (btnClearTindakanObs) btnClearTindakanObs.classList.add('hidden');
    if (listTindakanObs) listTindakanObs.classList.add('hidden');
}

if (inputTindakanObs) {
    inputTindakanObs.addEventListener('input', liveSearchTindakanObs);
    inputTindakanObs.addEventListener('keydown', (e) => handleLiveSearchKeydown(e, listTindakanObs));
    inputTindakanObs.addEventListener('focus', () => {
        if (inputTindakanObs.value.trim() === '' || (listTindakanObs && listTindakanObs.children.length === 0)) {
            liveSearchTindakanObs();
        } else if (listTindakanObs) {
            listTindakanObs.classList.remove('hidden');
        }
    });
}

document.addEventListener('click', function(e) {
    const wrapper = document.getElementById('wrapperLiveSearchTindakanObs');
    if (wrapper && !wrapper.contains(e.target)) {
        if (listTindakanObs) listTindakanObs.classList.add('hidden');
    }
});

// --- LiveSearch Permintaan Obat & Cairan Bangsal ke Apotek ---
let barisObatInapIndex = 0;
const masterObatOptions = `@foreach($masterObat as $ob)<option value="{{ $ob->id_obat }}" data-nama="{{ $ob->nama_obat }}" data-satuan="{{ $ob->satuan }}" data-stok="{{ $ob->stok }}" data-lokasi="{{ $ob->lokasi_rak ?? '-' }}">{{ $ob->nama_obat }} (Stok: {{ $ob->stok }} {{ $ob->satuan }})</option>@endforeach`;

function updateEmptyNoticeInap() {
    const container = document.getElementById('containerObatInap');
    if (!container) return;
    const items = container.querySelectorAll('.baris-obat-item');
    let emptyNotice = container.querySelector('.empty-obat-notice');
    if (items.length === 0) {
        if (!emptyNotice) {
            emptyNotice = document.createElement('div');
            emptyNotice.className = 'empty-obat-notice text-center py-4 text-xs text-slate-400 bg-white/70 rounded-xl border border-dashed border-slate-200';
            emptyNotice.innerHTML = `Belum ada item permintaan obat/cairan. Klik <button type="button" onclick="tambahBarisObatInap()" class="text-blue-600 font-semibold hover:underline cursor-pointer">+ Tambah Item</button> jika diperlukan.`;
            container.appendChild(emptyNotice);
        }
    } else if (emptyNotice) {
        emptyNotice.remove();
    }
}

function tambahBarisObatInap(defaultItem = null) {
    const container = document.getElementById('containerObatInap');
    if (!container) return;

    const emptyNotice = container.querySelector('.empty-obat-notice');
    if (emptyNotice) emptyNotice.remove();

    const row = document.createElement('div');
    row.className = 'baris-obat-item grid grid-cols-12 gap-3 items-end bg-white p-3.5 rounded-xl border border-slate-200/80 shadow-xs transition';
    row.dataset.rowIndex = barisObatInapIndex;

    const idObat = defaultItem ? defaultItem.id_obat : '';
    const qty = defaultItem ? (defaultItem.qty || 1) : 1;
    const aturan = defaultItem ? (defaultItem.aturan_pakai || '') : '';
    const display = defaultItem ? (defaultItem.nama_display || '') : '';
    const stok = defaultItem ? (defaultItem.stok || '') : '';
    const satuan = defaultItem ? (defaultItem.satuan || '') : '';

    row.innerHTML = `
        <!-- Kolom 1: Search Nama Obat (5 Kolom) -->
        <div class="col-span-12 md:col-span-5 relative livesearch-obat-cell">
            <div class="flex items-center justify-between mb-1 min-w-0">
                <label class="block text-[11px] font-semibold text-slate-700 truncate">Nama Obat / Cairan Infus</label>
                <span class="stok-info text-[10px] font-medium text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200/60 ${stok ? '' : 'hidden'} shrink-0">
                    Stok: <strong class="stok-angka">${stok ? (stok + (satuan ? ' ' + satuan : '')) : '0'}</strong>
                </span>
            </div>
            <div class="relative">
                <input type="text" name="obat_search[]" autocomplete="off" placeholder="Cari nama obat / infus..."
                       value="${display}"
                       onfocus="bukaDropdownObatInap(this)" oninput="liveSearchObatInap(this)" onkeydown="handleObatInapKeydown(event, this)"
                       class="input-display-obat w-full pl-8 pr-8 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition text-slate-800">
                <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <button type="button" onclick="clearObatInapPilihan(this)" class="btn-clear-obat absolute right-2.5 top-2.5 text-slate-400 hover:text-rose-600 ${display ? '' : 'hidden'}" title="Hapus pilihan">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
                <input type="hidden" name="id_obat[]" class="id-obat-hidden" value="${idObat}">
                <select name="resep_items[${barisObatInapIndex}][id_obat]" class="select-obat hidden">
                    <option value="">-- Pilih Obat --</option>
                    ${masterObatOptions}
                </select>
                <!-- Dropdown Autocomplete Hasil Cari -->
                <div class="dropdown-list-obat hidden absolute left-0 right-0 top-full mt-1 max-h-48 overflow-y-auto bg-white rounded-xl border border-slate-200 shadow-xl z-50 divide-y divide-slate-100"></div>
            </div>
        </div>

        <!-- Kolom 2: Jumlah (2 Kolom) -->
        <div class="col-span-4 md:col-span-2">
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Jumlah</label>
            <input type="number" name="qty_obat[]" min="1" value="${qty}"
                   oninput="syncResepQty(this, ${barisObatInapIndex})"
                   class="input-qty-obat w-full py-2 px-3 text-xs text-center font-bold text-slate-800 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition">
            <input type="hidden" name="resep_items[${barisObatInapIndex}][qty]" value="${qty}" class="hidden-resep-qty">
        </div>

        <!-- Kolom 3: Aturan Pakai / Keterangan (4 Kolom) -->
        <div class="col-span-7 md:col-span-4">
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Aturan Pakai / Keterangan</label>
            <input type="text" name="keterangan_obat[]" value="${aturan}" placeholder="Contoh: Infus 20 tpm / 1 ampul"
                   oninput="syncResepKet(this, ${barisObatInapIndex})"
                   class="input-ket-obat w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition text-slate-800">
            <input type="hidden" name="resep_items[${barisObatInapIndex}][aturan_pakai]" value="${aturan}" class="hidden-resep-ket">
        </div>

        <!-- Kolom 4: Tombol Hapus (1 Kolom) -->
        <div class="col-span-1 flex justify-center pb-0.5">
            <button type="button" onclick="hapusBarisObatInap(this)" class="p-2 text-rose-500 hover:text-rose-700 hover:bg-rose-50 border border-transparent hover:border-rose-200 rounded-lg transition cursor-pointer" title="Hapus baris obat">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>
        </div>
    `;

    container.appendChild(row);
    if (idObat) {
        const select = row.querySelector('.select-obat');
        if (select) select.value = idObat;
    }
    barisObatInapIndex++;
}

function syncResepQty(input, idx) {
    const row = input.closest('.baris-obat-item');
    if (!row) return;
    const hidden = row.querySelector('.hidden-resep-qty');
    if (hidden) hidden.value = input.value;
}

function syncResepKet(input, idx) {
    const row = input.closest('.baris-obat-item');
    if (!row) return;
    const hidden = row.querySelector('.hidden-resep-ket');
    if (hidden) hidden.value = input.value;
}

function hapusBarisObatInap(btn) {
    const row = btn.closest('.baris-obat-item');
    if (row) {
        row.remove();
        updateEmptyNoticeInap();
    }
}

// Global aliases for compatibility
window.tambahBarisObat = tambahBarisObatInap;
window.hapusBarisObat = hapusBarisObatInap;

let debounceObatInap = {};

function bukaDropdownObatInap(input) {
    liveSearchObatInap(input, true);
}

function liveSearchObatInap(input, immediate = false) {
    const cell = input.closest('.livesearch-obat-cell');
    if (!cell) return;
    const listEl = cell.querySelector('.dropdown-list-obat');
    const btnClear = cell.querySelector('.btn-clear-obat');
    const q = input.value.trim();
    const row = input.closest('.baris-obat-item');
    const rowId = row ? row.dataset.rowIndex : '0';

    if (btnClear) {
        if (input.value) btnClear.classList.remove('hidden');
        else btnClear.classList.add('hidden');
    }

    clearTimeout(debounceObatInap[rowId]);

    const execute = () => {
        fetch(`{{ route('obat.search') }}?q=${encodeURIComponent(q)}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if (!listEl) return;
            listEl.innerHTML = '';
            if (!data || data.length === 0) {
                listEl.innerHTML = '<div class="p-3 text-center text-slate-400 text-xs">Obat/Cairan tidak ditemukan</div>';
                listEl.classList.remove('hidden');
                return;
            }

            data.forEach((item, idx) => {
                const div = document.createElement('div');
                div.className = 'livesearch-item p-2.5 hover:bg-blue-50/80 cursor-pointer flex items-center justify-between text-xs transition border-b border-slate-100 last:border-b-0 border-l-4 ' + (idx === 0 ? 'is-active bg-blue-50 border-blue-600' : 'border-transparent');
                div.innerHTML = `
                    <div class="pr-2 min-w-0">
                        <div class="font-bold text-slate-800 truncate">${item.nama_obat}</div>
                        <div class="text-[10px] text-slate-500">${item.satuan} &bull; Rak: ${item.lokasi_rak || '-'}</div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold ${item.is_low_stock ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'}">
                            Stok: ${item.stok}
                        </span>
                    </div>
                `;
                div.onclick = () => pilihObatInapItem(cell, item);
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

    if (immediate) execute();
    else debounceObatInap[rowId] = setTimeout(execute, 150);
}

function pilihObatInapItem(cell, item) {
    const input = cell.querySelector('.input-display-obat');
    const select = cell.querySelector('.select-obat');
    const hiddenId = cell.querySelector('.id-obat-hidden');
    const listEl = cell.querySelector('.dropdown-list-obat');
    const btnClear = cell.querySelector('.btn-clear-obat');
    const stokBadge = cell.querySelector('.stok-info');
    const stokAngka = cell.querySelector('.stok-angka');
    const row = cell.closest('.baris-obat-item');

    if (input) input.value = item.nama_obat;
    if (hiddenId) hiddenId.value = item.id_obat;
    if (select) {
        let opt = select.querySelector(`option[value="${item.id_obat}"]`);
        if (!opt) {
            opt = document.createElement('option');
            opt.value = item.id_obat;
            select.appendChild(opt);
        }
        opt.innerText = `${item.nama_obat} (Stok: ${item.stok} ${item.satuan})`;
        select.value = item.id_obat;
    }

    if (stokBadge && stokAngka) {
        stokAngka.innerText = `${item.stok} ${item.satuan}`;
        if (item.is_low_stock || item.stok <= 0) {
            stokBadge.className = 'stok-info text-[10px] font-medium text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded border border-rose-200/60 shrink-0';
        } else {
            stokBadge.className = 'stok-info text-[10px] font-medium text-emerald-600 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200/60 shrink-0';
        }
        stokBadge.classList.remove('hidden');
    }

    if (btnClear) btnClear.classList.remove('hidden');
    if (listEl) listEl.classList.add('hidden');

    if (row) {
        const qtyInput = row.querySelector('.input-qty-obat') || row.querySelector('input[type="number"]');
        if (qtyInput) {
            setTimeout(() => {
                qtyInput.focus();
                qtyInput.select();
            }, 50);
        }
    }
}

function clearObatInapPilihan(btn) {
    const cell = btn.closest('.livesearch-obat-cell');
    if (!cell) return;
    const input = cell.querySelector('.input-display-obat');
    const select = cell.querySelector('.select-obat');
    const hiddenId = cell.querySelector('.id-obat-hidden');
    const listEl = cell.querySelector('.dropdown-list-obat');
    const stokBadge = cell.querySelector('.stok-info');

    if (input) {
        input.value = '';
        input.focus();
    }
    if (hiddenId) hiddenId.value = '';
    if (select) select.value = '';
    if (stokBadge) stokBadge.classList.add('hidden');
    btn.classList.add('hidden');
    if (listEl) listEl.classList.add('hidden');
    liveSearchObatInap(input);
}

function handleObatInapKeydown(e, input) {
    const cell = input.closest('.livesearch-obat-cell');
    if (!cell) return;
    const listEl = cell.querySelector('.dropdown-list-obat');
    if (!listEl || listEl.classList.contains('hidden')) return;

    const items = listEl.querySelectorAll('.livesearch-item');
    if (items.length === 0) return;

    let activeIdx = -1;
    items.forEach((item, idx) => {
        if (item.classList.contains('is-active')) activeIdx = idx;
    });

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        const nextIdx = (activeIdx + 1) % items.length;
        highlightLiveSearchItem(items, nextIdx);
        items[nextIdx].scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        const prevIdx = (activeIdx - 1 + items.length) % items.length;
        highlightLiveSearchItem(items, prevIdx);
        items[prevIdx].scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'Enter') {
        e.preventDefault();
        if (activeIdx >= 0 && activeIdx < items.length) {
            items[activeIdx].click();
        }
    } else if (e.key === 'Escape') {
        listEl.classList.add('hidden');
    }
}

document.addEventListener('click', function(e) {
    document.querySelectorAll('.livesearch-obat-cell').forEach(cell => {
        if (!cell.contains(e.target)) {
            const listEl = cell.querySelector('.dropdown-list-obat');
            if (listEl) listEl.classList.add('hidden');
        }
    });
});

document.addEventListener('DOMContentLoaded', function() {
    updateEmptyNoticeInap();
});
</script>
@endsection
