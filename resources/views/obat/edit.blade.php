@extends('layouts.app')

@section('title', 'Edit Obat: ' . $obat->nama_obat)

@section('content')
<div class="w-full space-y-6">

    <!-- Header Breadcrumb & Title -->
    <div class="flex items-center justify-between">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Master Data</span>
                <span>/</span>
                <a href="{{ route('obat.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Master Obat &amp; Alkes</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Edit Obat</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Perbarui Data Obat</h1>
            <p class="text-xs text-slate-500 mt-0.5">Memperbarui informasi item obat {{ $obat->nama_obat }} (ID: {{ $obat->id_obat }}).</p>
        </div>
        <a href="{{ route('obat.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-sm transition-all">
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali</span>
        </a>
    </div>

    <!-- Form Container -->
    <form action="{{ route('obat.update', $obat->id_obat) }}" method="POST" class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="id_obat" value="{{ $obat->id_obat }}">

        <div class="space-y-4">
            <div>
                <label for="nama_obat" class="block text-xs font-semibold text-slate-700 mb-1">
                    Nama Obat / Alkes <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="nama_obat" id="nama_obat" value="{{ old('nama_obat', $obat->nama_obat) }}" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="satuan" class="block text-xs font-semibold text-slate-700 mb-1">
                        Satuan <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="satuan" id="satuan" list="satuan-list" value="{{ old('satuan', $obat->satuan) }}" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <datalist id="satuan-list">
                        <option value="Tablet">
                        <option value="Kapsul">
                        <option value="Sirup / Botol">
                        <option value="Strip">
                        <option value="Tube">
                        <option value="Sachet">
                        <option value="Ampul">
                        <option value="Pcs">
                    </datalist>
                </div>

                <div>
                    <label for="lokasi_rak" class="block text-xs font-semibold text-slate-700 mb-1">
                        Lokasi Rak / Lemari Simpan
                    </label>
                    <input type="text" name="lokasi_rak" id="lokasi_rak" value="{{ old('lokasi_rak', $obat->lokasi_rak) }}" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div>
                    <label for="stok" class="block text-xs font-semibold text-slate-700 mb-1">
                        Stok Saat Ini
                    </label>
                    <input type="number" name="stok" id="stok" min="0" value="{{ old('stok', $obat->stok) }}" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div>
                    <label for="stok_minimum" class="block text-xs font-semibold text-slate-700 mb-1">
                        Batas Minimum Peringatan (Alert)
                    </label>
                    <input type="number" name="stok_minimum" id="stok_minimum" min="0" value="{{ old('stok_minimum', $obat->stok_minimum) }}" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div class="sm:col-span-2">
                    <label for="harga_jual" class="block text-xs font-semibold text-slate-700 mb-1">
                        Harga Satuan di Kasir (Rp)
                    </label>
                    <input type="number" name="harga_jual" id="harga_jual" min="0" step="100" value="{{ old('harga_jual', (float) ($obat->harga_jual ?? 0)) }}" class="w-full px-3 py-2 text-xs font-mono bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <p class="text-[11px] text-slate-500 mt-1">Isi <strong>0</strong> jika obat/alkes ini gratis untuk santri, atau isi nominal harga satuan jika berbayar.</p>
                </div>
            </div>

            <div>
                <label for="keterangan" class="block text-xs font-semibold text-slate-700 mb-1">
                    Keterangan Tambahan / Dosis Ringkas
                </label>
                <textarea name="keterangan" id="keterangan" rows="2" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">{{ old('keterangan', $obat->keterangan) }}</textarea>
            </div>

            <div>
                <label for="status" class="block text-xs font-semibold text-slate-700 mb-1">
                    Status Obat
                </label>
                @php $statusVal = is_object($obat->status) ? $obat->status->value : (string) $obat->status; @endphp
                <select name="status" id="status" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <option value="AKTIF" {{ old('status', $statusVal) == 'AKTIF' ? 'selected' : '' }}>Aktif (Dapat diresepkan)</option>
                    <option value="NONAKTIF" {{ old('status', $statusVal) == 'NONAKTIF' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>
        </div>

        <!-- Submit Button Area -->
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
            <a href="{{ route('obat.index') }}" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-sm transition-all">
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
