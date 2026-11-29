@extends('layouts.app')

@section('title', 'Koreksi Pendaftaran Pasien - ' . $pendaftaran->nomor_antrean)

@section('content')
<div class="w-full space-y-6">

    <!-- Header Page (Tanpa Icon pada Judul) -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Pelayanan Klinis</span>
                <span>/</span>
                <a href="{{ route('pendaftaran.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Pendaftaran Pasien</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Koreksi Data</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Koreksi Pendaftaran Pasien</h1>
            <p class="text-xs text-slate-500 mt-0.5">Koreksi keluhan awal dan jenis pelayanan santri sebelum diperiksa dokter.</p>
        </div>
        <a href="{{ route('pendaftaran.show', $pendaftaran->id_pendaftaran) }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-sm transition-all">
            Kembali
        </a>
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

    <form action="{{ route('pendaftaran.update', $pendaftaran->id_pendaftaran) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- 1. Identitas Pasien Santri (Readonly Card) -->
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">1. Data Pasien Terdaftar</h3>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h4 class="text-base font-bold text-slate-900">{{ $santri->nama ?? '-' }}</h4>
                    <div class="text-xs text-slate-600 mt-1 flex flex-wrap gap-x-4 gap-y-1">
                        <span>No. RM: <strong>{{ $santri->no_rm ?? '-' }}</strong></span>
                        <span>NIS: <strong>{{ $santri->no_induk ?? '-' }}</strong></span>
                        <span>Asrama: <strong>{{ $santri->asrama ?? '-' }} (Kamar {{ $santri->kamar ?? '-' }})</strong></span>
                        <span>No. Pendaftaran: <strong class="font-mono">{{ $pendaftaran->no_pendaftaran }}</strong></span>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Nomor Antrean</span>
                    <span class="text-2xl font-black text-blue-600 font-mono">#{{ $pendaftaran->nomor_antrean }}</span>
                </div>
            </div>
        </div>

        <!-- 2. Jenis Pelayanan & Keluhan Awal -->
        <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">2. Jenis Pelayanan & Keluhan Awal</h3>

            <!-- Pilihan Jenis Pelayanan -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-2">Tujuan Pelayanan Klinis <span class="text-rose-500">*</span></label>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <label class="cursor-pointer">
                        <input type="radio" name="jenis_pelayanan" value="RAWAT_JALAN" {{ old('jenis_pelayanan', $pendaftaran->jenis_pelayanan) === 'RAWAT_JALAN' ? 'checked' : '' }} class="peer sr-only">
                        <div class="p-4 rounded-xl border-2 border-slate-200 peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:bg-slate-50 transition">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                                <span class="font-bold text-sm text-slate-900">Rawat Jalan (Poli Umum)</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">Pemeriksaan dokter poliklinik poskestren dan peresepan obat jalan.</p>
                        </div>
                    </label>

                    <label class="cursor-pointer">
                        <input type="radio" name="jenis_pelayanan" value="RAWAT_INAP" {{ old('jenis_pelayanan', $pendaftaran->jenis_pelayanan) === 'RAWAT_INAP' ? 'checked' : '' }} class="peer sr-only">
                        <div class="p-4 rounded-xl border-2 border-slate-200 peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:bg-slate-50 transition">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-rose-600"></span>
                                <span class="font-bold text-sm text-slate-900">Rawat Inap (Bangsal Opname)</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">Admisi langsung ke tempat tidur bangsal mondok santri.</p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Keluhan Awal -->
            <div>
                <label for="keluhan_awal" class="block text-xs font-semibold text-slate-700 mb-1">
                    Keluhan Awal / Gejala yang Dirasakan
                </label>
                <textarea id="keluhan_awal" name="keluhan_awal" rows="3" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all" placeholder="Contoh: Demam sejak kemarin malam, pusing dan mual...">{{ old('keluhan_awal', $pendaftaran->keluhan_awal) }}</textarea>
                <p class="text-[11px] text-slate-400 mt-1">Keluhan ini akan menjadi informasi anamnesis awal bagi dokter di ruang pemeriksaan.</p>
            </div>
        </div>

        <!-- Tombol Simpan -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('pendaftaran.show', $pendaftaran->id_pendaftaran) }}" class="px-5 py-2.5 text-xs font-bold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-md shadow-blue-500/20 transition">
                Simpan Perubahan Pendaftaran
            </button>
        </div>
    </form>
</div>
@endsection
