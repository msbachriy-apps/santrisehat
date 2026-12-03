@extends('layouts.app')

@section('title', 'Detail Pendaftaran Antrean - ' . $pendaftaran->nomor_antrean)

@section('content')
<div class="w-full space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Pelayanan Klinis</span>
                <span>/</span>
                <a href="{{ route('pendaftaran.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Pendaftaran Pasien</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Detail Antrean</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                Antrean: {{ $pendaftaran->nomor_antrean }}
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">No. Registrasi: {{ $pendaftaran->no_pendaftaran }} &bull; Tanggal: {{ \Carbon\Carbon::parse($pendaftaran->tanggal_daftar)->translatedFormat('d F Y') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" 
                class="btn-panggil-antrean inline-flex items-center gap-1.5 px-3 py-2 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold rounded-xl border border-blue-200 transition-all cursor-pointer"
                data-id="{{ $pendaftaran->id_pendaftaran }}"
                data-nomor="{{ $pendaftaran->nomor_antrean }}"
                data-nama="{{ $pendaftaran->santri->nama ?? 'Santri' }}"
                data-tujuan="Ruang Pemeriksaan"
                data-url="{{ route('pendaftaran.panggil', $pendaftaran->id_pendaftaran) }}"
                title="Panggil Antrean (Pengeras Suara)">
                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                </svg>
                <span class="btn-text">Panggil Antrean</span>
            </button>

            @if(!$pendaftaran->pemeriksaan && in_array($pendaftaran->status, [\App\Enums\PendaftaranStatus::MenungguPemeriksaan->value, \App\Enums\PendaftaranStatus::MenungguRawatInap->value, 'MENUNGGU_PEMERIKSAAN', 'MENUNGGU_RAWAT_INAP']))
            <a href="{{ route('pendaftaran.edit', $pendaftaran->id_pendaftaran) }}" class="inline-flex items-center gap-1.5 px-3 py-2 bg-amber-50 hover:bg-amber-100 text-amber-700 text-xs font-semibold rounded-xl border border-amber-200 transition-all">
                <span>Edit Data</span>
            </a>
            @endif
            <a href="{{ route('pendaftaran.cetak', $pendaftaran->id_pendaftaran) }}" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm transition-all">
                <span>Cetak Karcis</span>
            </a>
            <x-btn-back :href="route('pendaftaran.index')" />
        </div>
    </div>

    <!-- Registration Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

        <!-- Antrean Ticket Card -->
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm text-center">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Nomor Antrean</span>
            <div class="text-4xl font-black text-blue-600 my-2">
                {{ $pendaftaran->nomor_antrean }}
            </div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $pendaftaran->jenis_pelayanan === 'RAWAT_INAP' ? 'bg-rose-100 text-rose-800' : 'bg-blue-100 text-blue-800' }}">
                {{ $pendaftaran->jenis_pelayanan === 'RAWAT_INAP' ? 'Rawat Inap' : 'Rawat Jalan' }}
            </span>
            <div class="mt-4 pt-4 border-t border-slate-100 text-xs text-left space-y-2">
                <div class="flex justify-between">
                    <span class="text-slate-400">Status</span>
                    <span class="font-bold text-slate-800">{{ str_replace('_', ' ', (string)$pendaftaran->status) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Jam Masuk</span>
                    <span class="font-medium text-slate-800">{{ substr((string)$pendaftaran->jam_daftar, 0, 5) }} WIB</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Petugas FO</span>
                    <span class="font-medium text-slate-800">{{ $pendaftaran->creator?->nama_lengkap ?? 'Petugas FO' }}</span>
                </div>
            </div>
        </div>

        <!-- Pasien Info -->
        <div class="md:col-span-2 bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 border-b border-slate-100 pb-3 flex items-center justify-between">
                <span>Informasi Pasien Santri</span>
            </h3>

            <div class="grid grid-cols-2 gap-4 text-xs">
                <div>
                    <span class="text-slate-400 text-[11px]">Nama Santri</span>
                    <p class="font-bold text-slate-900 text-sm mt-0.5">{{ $pendaftaran->santri?->nama ?? '-' }}</p>
                </div>
                <div>
                    <span class="text-slate-400 text-[11px]">No. Rekam Medis (RM)</span>
                    <p class="font-semibold text-blue-700 mt-0.5">{{ $pendaftaran->santri?->no_rm ?: '-' }}</p>
                </div>
                <div>
                    <span class="text-slate-400 text-[11px]">NIS (Nomor Induk Santri)</span>
                    <p class="font-medium text-slate-700 mt-0.5">{{ $pendaftaran->santri?->nis_label ?? '-' }}</p>
                </div>
                <div>
                    <span class="text-slate-400 text-[11px]">Asrama &bull; Kamar</span>
                    <p class="font-medium text-slate-700 mt-0.5">{{ $pendaftaran->santri?->asrama ?: '-' }} / {{ $pendaftaran->santri?->kamar ?: '-' }}</p>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100">
                <span class="text-slate-400 text-[11px]">Keluhan Awal</span>
                <p class="text-xs font-medium text-slate-800 bg-slate-50 p-3 rounded-lg border border-slate-200 mt-1">
                    {{ $pendaftaran->keluhan_awal ?: 'Tidak ada catatan keluhan awal khusus.' }}
                </p>
            </div>

            @if($pendaftaran->santri?->alergi)
            <div class="p-3 bg-rose-50 border border-rose-200 rounded-lg text-xs text-rose-800">
                ⚠️ <strong>Alergi Pasien:</strong> {{ $pendaftaran->santri->alergi }}
            </div>
            @endif
        </div>
    </div>

</div>
@endsection
