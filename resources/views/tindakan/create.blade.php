@extends('layouts.app')

@section('title', 'Tambah Tindakan Medis')

@section('content')
<div class="w-full space-y-6">

    <!-- Header Breadcrumb & Title -->
    <div class="flex items-center justify-between">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Master Data</span>
                <span>/</span>
                <a href="{{ route('tindakan.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Tarif Tindakan Medis</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Tambah Tindakan</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Tambah Prosedur / Tindakan</h1>
            <p class="text-xs text-slate-500 mt-0.5">Daftarkan jenis tindakan medis baru dan tentukan tarif biayanya.</p>
        </div>
        <a href="{{ route('tindakan.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-sm transition-all">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali</span>
        </a>
    </div>

    <!-- Form Container -->
    <form action="{{ route('tindakan.store') }}" method="POST" class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
        @csrf

        <div class="space-y-4">
            <div>
                <label for="nama_tindakan" class="block text-xs font-semibold text-slate-700 mb-1">
                    Nama Tindakan Medis <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="nama_tindakan" id="nama_tindakan" value="{{ old('nama_tindakan') }}" required placeholder="Contoh: Pembersihan Luka Ringan (Wound Dressing)" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="harga" class="block text-xs font-semibold text-slate-700 mb-1">
                        Tarif Biaya (Rp) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="100" name="harga" id="harga" value="{{ old('harga', 0) }}" min="0" required placeholder="0" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <p class="text-[10px] text-slate-400 mt-1">Masukkan 0 jika tindakan ini gratis / subsidi.</p>
                </div>

                <div>
                    <label for="satuan" class="block text-xs font-semibold text-slate-700 mb-1">
                        Satuan Tindakan
                    </label>
                    <input type="text" name="satuan" id="satuan" value="{{ old('satuan', 'Tindakan') }}" placeholder="Contoh: Tindakan, Kali, Paket" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div>
                    <label for="jenis_input" class="block text-xs font-semibold text-slate-700 mb-1">
                        Jenis Input Form
                    </label>
                    <select name="jenis_input" id="jenis_input" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        <option value="normal" {{ old('jenis_input') == 'normal' ? 'selected' : '' }}>Normal (Checklist)</option>
                        <option value="jumlah" {{ old('jenis_input') == 'jumlah' ? 'selected' : '' }}>Jumlah / Kuantitas (Qty)</option>
                        <option value="lainnya" {{ old('jenis_input') == 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-xs font-semibold text-slate-700 mb-1">
                        Status Tindakan
                    </label>
                    <select name="status" id="status" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        <option value="AKTIF" {{ old('status', 'AKTIF') == 'AKTIF' ? 'selected' : '' }}>Aktif</option>
                        <option value="NONAKTIF" {{ old('status') == 'NONAKTIF' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="keterangan" class="block text-xs font-semibold text-slate-700 mb-1">
                    Keterangan Prosedur
                </label>
                <textarea name="keterangan" id="keterangan" rows="3" placeholder="SOP ringkas atau catatan prosedur tindakan..." class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">{{ old('keterangan') }}</textarea>
            </div>
        </div>

        <!-- Submit Button Area -->
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
            <a href="{{ route('tindakan.index') }}" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-sm transition-all">
                Batal
            </a>
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm shadow-blue-500/20 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>Simpan Tindakan</span>
            </button>
        </div>
    </form>

</div>
@endsection
