@extends('layouts.app')

@section('title', 'Detail Santri: ' . $santri->nama)

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Master Data</span>
                <span>/</span>
                <a href="{{ route('santri.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Data Santri</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Profil Santri</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $santri->nama }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">NIS: {{ $santri->no_induk ?? $santri->id_santri }} &bull; No. RM: {{ $santri->no_rm ?? '-' }}</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('santri.kartu', $santri->id_santri) }}" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-sm shadow-emerald-500/20 transition-all" title="Cetak Kartu Pasien dengan QR Code">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                </svg>
                <span>Cetak Kartu QR</span>
            </a>
            @if(! $santri->isUmum())
            <a href="{{ route('santri.edit', $santri->id_santri) }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-sm transition-all">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                <span>Edit Santri</span>
            </a>
            @endif
            <a href="{{ route('santri.index') }}" class="p-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl transition-all" title="Kembali">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left Column: Profile Card -->
        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm text-center">
                <div class="w-20 h-20 rounded-full mx-auto {{ $santri->is_laki_laki ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700' }} font-bold text-2xl flex items-center justify-center border-4 border-slate-50 shadow-inner">
                    {{ strtoupper(substr($santri->nama, 0, 1)) }}
                </div>
                <h3 class="text-base font-bold text-slate-900 mt-3">{{ $santri->nama }}</h3>
                <p class="text-xs text-slate-500 font-mono mt-0.5">NIS: {{ $santri->no_induk ?? $santri->id_santri }}</p>

                <div class="mt-3 flex items-center justify-center gap-2">
                    @if($santri->status->value === 'AKTIF')
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            Aktif
                        </span>
                    @elseif($santri->status->value === 'ALUMNI')
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                            Alumni
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                            Keluar
                        </span>
                    @endif
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $santri->is_laki_laki ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-pink-50 text-pink-700 border border-pink-200' }}">
                        {{ $santri->jenis_kelamin_label }}
                    </span>
                </div>

                <div class="mt-6 pt-6 border-t border-slate-100 text-left space-y-3 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Nomor RM</span>
                        <span class="font-semibold text-slate-800">{{ $santri->no_rm ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">NIS</span>
                        <span class="font-semibold text-slate-800">{{ $santri->no_induk ?? $santri->id_santri ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Golongan Darah</span>
                        <span class="font-semibold text-slate-800">{{ $santri->golongan_darah ?: '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Tempat, Tgl Lahir</span>
                        <span class="font-semibold text-slate-800 text-right">
                            {{ $santri->tempat_lahir ?? '-' }}, {{ $santri->tanggal_lahir ? \Carbon\Carbon::parse($santri->tanggal_lahir)->translatedFormat('d F Y') : '-' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Health Alerts -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 border-b border-slate-100 pb-2">
                    Informasi Medis Penting
                </h4>

                <div class="space-y-3 text-xs">
                    <div>
                        <span class="text-[11px] font-semibold text-slate-500 uppercase">Alergi Terdata</span>
                        <p class="mt-1 font-medium {{ $santri->alergi ? 'text-rose-700 bg-rose-50 p-2 rounded-lg border border-rose-200' : 'text-slate-600 italic' }}">
                            {{ $santri->alergi ?: 'Tidak ada riwayat alergi terdata' }}
                        </p>
                    </div>

                    <div>
                        <span class="text-[11px] font-semibold text-slate-500 uppercase">Riwayat Penyakit</span>
                        <p class="mt-1 font-medium {{ $santri->riwayat_penyakit ? 'text-amber-800 bg-amber-50 p-2 rounded-lg border border-amber-200' : 'text-slate-600 italic' }}">
                            {{ $santri->riwayat_penyakit ?: 'Tidak ada catatan penyakit khusus' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Details & Registration History -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Detail Tabs / Sections -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-6">
                <!-- Asrama & Sekolah -->
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 border-b border-slate-100 pb-3">
                        Penempatan &amp; Pendidikan
                    </h4>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-4 text-xs">
                        <div>
                            <span class="text-slate-400 text-[11px]">Asrama</span>
                            <p class="font-bold text-slate-800 mt-0.5">{{ $santri->asrama ?: '-' }}</p>
                        </div>
                        <div>
                            <span class="text-slate-400 text-[11px]">Kamar</span>
                            <p class="font-bold text-slate-800 mt-0.5">{{ $santri->kamar ?: '-' }}</p>
                        </div>
                        <div>
                            <span class="text-slate-400 text-[11px]">Sekolah / Unit</span>
                            <p class="font-bold text-slate-800 mt-0.5">{{ $santri->sekolah ?: '-' }}</p>
                        </div>
                        <div>
                            <span class="text-slate-400 text-[11px]">Kelas</span>
                            <p class="font-bold text-slate-800 mt-0.5">{{ $santri->kelas ?: '-' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Kontak Orang Tua & Alamat -->
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 border-b border-slate-100 pb-3">
                        Data Orang Tua &amp; Alamat Asal
                    </h4>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4 text-xs">
                        <div>
                            <span class="text-slate-400 text-[11px]">Nama Ayah</span>
                            <p class="font-medium text-slate-800 mt-0.5">{{ $santri->nama_ayah ?: '-' }}</p>
                        </div>
                        <div>
                            <span class="text-slate-400 text-[11px]">Nama Ibu</span>
                            <p class="font-medium text-slate-800 mt-0.5">{{ $santri->nama_ibu ?: '-' }}</p>
                        </div>
                        <div>
                            <span class="text-slate-400 text-[11px]">No. HP / WhatsApp Wali</span>
                            <p class="font-medium text-slate-800 mt-0.5">{{ $santri->no_hp_wali ?: '-' }}</p>
                        </div>
                        <div class="sm:col-span-3 pt-2 border-t border-slate-100">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-slate-400 text-[11px] font-semibold uppercase tracking-wider block">Alamat Asal Lengkap</span>
                                <span class="text-[10px] text-slate-400 font-mono">(dsn, desa, kcmtn, kab/kota)</span>
                            </div>
                            <div class="p-3 bg-blue-50/60 rounded-xl border border-blue-100 mb-3">
                                <div class="text-xs font-semibold text-slate-800 flex items-center gap-2">
                                    <svg class="w-4 h-4 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span>{{ $santri->alamat_lengkap }}</span>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                                <div class="col-span-2 sm:col-span-4">
                                    <span class="text-slate-400 text-[10px] uppercase font-semibold">Dusun / Jalan / RT-RW (dsn)</span>
                                    <p class="font-medium text-slate-800 text-xs mt-0.5">{{ $santri->alamat ?: '-' }}</p>
                                </div>
                                <div>
                                    <span class="text-slate-400 text-[10px] uppercase font-semibold">Desa / Kelurahan (desa)</span>
                                    <p class="font-medium text-slate-800 text-xs mt-0.5">{{ $santri->kelurahan ?: '-' }}</p>
                                </div>
                                <div>
                                    <span class="text-slate-400 text-[10px] uppercase font-semibold">Kecamatan (kcmtn)</span>
                                    <p class="font-medium text-slate-800 text-xs mt-0.5">{{ $santri->kecamatan ?: '-' }}</p>
                                </div>
                                <div>
                                    <span class="text-slate-400 text-[10px] uppercase font-semibold">Kabupaten / Kota (kab/kota)</span>
                                    <p class="font-medium text-slate-800 text-xs mt-0.5">{{ $santri->kabupaten ?: '-' }}</p>
                                </div>
                                <div>
                                    <span class="text-slate-400 text-[10px] uppercase font-semibold">Provinsi</span>
                                    <p class="font-medium text-slate-800 text-xs mt-0.5">{{ $santri->provinsi ?: '-' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Riwayat Pendaftaran / Kunjungan -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900">
                        Riwayat Kunjungan Poskestren
                    </h4>
                    <span class="text-[11px] text-slate-400">{{ $santri->pendaftarans->count() }} Kunjungan Terakhir</span>
                </div>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($santri->pendaftarans as $reg)
                    <div class="py-3 flex items-center justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-slate-900">{{ $reg->nomor_antrean }}</span>
                                <span class="text-slate-400">&bull;</span>
                                <span class="text-slate-600">{{ $reg->no_pendaftaran }}</span>
                                <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-semibold {{ $reg->jenis_pelayanan === 'RAWAT_INAP' ? 'bg-rose-50 text-rose-700' : 'bg-blue-50 text-blue-700' }}">
                                    {{ $reg->jenis_pelayanan }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                {{ \Carbon\Carbon::parse($reg->tanggal_daftar)->translatedFormat('d M Y') }} &bull; Keluhan: {{ $reg->keluhan_awal ?: '-' }}
                            </p>
                        </div>
                        <div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700">
                                {{ (string) $reg->status }}
                            </span>
                        </div>
                    </div>
                    @empty
                    <div class="py-6 text-center text-slate-400 italic">
                        Belum ada riwayat kunjungan medis untuk santri ini.
                    </div>
                    @endforelse
                </div>
            </div>

        </div>

    </div>

</div>
@endsection
