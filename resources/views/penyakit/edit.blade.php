@extends('layouts.app')

@section('title', 'Edit Penyakit: ' . $penyakit->nama_penyakit)

@section('content')
<div class="w-full space-y-6">

    <!-- Header Breadcrumb & Title -->
    <div class="flex items-center justify-between">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Master Data</span>
                <span>/</span>
                <a href="{{ route('penyakit.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Penyakit ICD-10</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Edit Diagnosa</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Perbarui Diagnosa / ICD</h1>
            <p class="text-xs text-slate-500 mt-0.5">Memperbarui informasi diagnosa {{ $penyakit->nama_penyakit }} (ID: {{ $penyakit->id_penyakit }}).</p>
        </div>
        <a href="{{ route('penyakit.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-sm transition-all">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali</span>
        </a>
    </div>

    <!-- Form Container -->
    <form action="{{ route('penyakit.update', $penyakit->id_penyakit) }}" method="POST" class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="id_penyakit" value="{{ $penyakit->id_penyakit }}">

        <div class="space-y-4">
            <div>
                <label for="nama_penyakit" class="block text-xs font-semibold text-slate-700 mb-1">
                    Nama Penyakit / Diagnosa Medis <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="nama_penyakit" id="nama_penyakit" value="{{ old('nama_penyakit', $penyakit->nama_penyakit) }}" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
            </div>

            <div>
                <label for="kode_icd" class="block text-xs font-semibold text-slate-700 mb-1">
                    Kode ICD-10 (Opsional)
                </label>
                <input type="text" name="kode_icd" id="kode_icd" value="{{ old('kode_icd', $penyakit->kode_icd) }}" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg font-mono focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
            </div>

            <div>
                <label for="keterangan" class="block text-xs font-semibold text-slate-700 mb-1">
                    Keterangan / Gejala Klinis Khas
                </label>
                <textarea name="keterangan" id="keterangan" rows="3" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">{{ old('keterangan', $penyakit->keterangan) }}</textarea>
            </div>

            <div>
                <label for="status" class="block text-xs font-semibold text-slate-700 mb-1">
                    Status Diagnosa
                </label>
                @php $statusVal = is_object($penyakit->status) ? $penyakit->status->value : (string) $penyakit->status; @endphp
                <select name="status" id="status" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <option value="AKTIF" {{ old('status', $statusVal) == 'AKTIF' ? 'selected' : '' }}>Aktif</option>
                    <option value="NONAKTIF" {{ old('status', $statusVal) == 'NONAKTIF' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>
        </div>

        <!-- Submit Button Area -->
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
            <a href="{{ route('penyakit.index') }}" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-sm transition-all">
                Batal
            </a>
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm shadow-blue-500/20 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>

</div>
@endsection
