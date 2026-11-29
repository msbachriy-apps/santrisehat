@extends('layouts.app')

@section('title', 'Master Tindakan Medis')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Master Data</span>
                <span>/</span>
                <span class="text-blue-600 font-medium">Tarif Tindakan Medis</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Master Tarif Tindakan Medis</h1>
            <p class="text-sm text-slate-500 mt-1">Katalog tindakan klinis, prosedur perawatan, dan tarif tindakan klinik poskestren</p>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap">
            <button type="button" onclick="openModalImportCsv()" class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-3.5 py-2 text-sm font-medium shadow-sm transition-all">
                Import Data
            </button>
            <button type="button" onclick="bukaModalTambahTindakan()" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-sm shadow-blue-500/20 transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Data</span>
            </button>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Total Tindakan</p>
                <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($totalTindakan) }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-emerald-600">Tindakan Aktif</p>
                <h3 class="text-2xl font-bold text-emerald-700 mt-1">{{ number_format($totalAktif) }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-blue-600">Tindakan Berbayar</p>
                <h3 class="text-2xl font-bold text-blue-700 mt-1">{{ number_format($totalBerbayar) }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Nonaktif</p>
                <h3 class="text-2xl font-bold text-slate-700 mt-1">{{ number_format($totalNonaktif) }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                </svg>
            </div>
        </div>
    </div>

    <x-import-summary-alert />

    <!-- Filter Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <form method="GET" action="{{ route('tindakan.index') }}" data-live-search data-live-target="#tindakan-table-container" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <!-- Search Keyword -->
            <div class="md:col-span-5">
                <label for="keyword" class="block text-xs font-semibold text-slate-700 mb-1">Cari Tindakan</label>
                <div class="relative">
                    <input type="text" name="keyword" id="keyword" value="{{ request('keyword') }}" placeholder="Cari nama tindakan, satuan, keterangan..." class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
            </div>

            <!-- Tarif Filter -->
            <div class="md:col-span-3">
                <label for="tarif" class="block text-xs font-semibold text-slate-700 mb-1">Kategori Tarif</label>
                <select name="tarif" id="tarif" class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <option value="">Semua Tarif</option>
                    <option value="berbayar" {{ request('tarif') == 'berbayar' ? 'selected' : '' }}>Berbayar (> Rp 0)</option>
                    <option value="gratis" {{ request('tarif') == 'gratis' ? 'selected' : '' }}>Gratis (Rp 0)</option>
                </select>
            </div>

            <!-- Status Filter -->
            <div class="md:col-span-2">
                <label for="status" class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                <select name="status" id="status" class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <option value="">Semua Status</option>
                    <option value="AKTIF" {{ request('status') == 'AKTIF' ? 'selected' : '' }}>Aktif</option>
                    <option value="NONAKTIF" {{ request('status') == 'NONAKTIF' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-all text-center">
                    Filter
                </button>
                @if(request()->hasAny(['keyword', 'tarif', 'status']))
                <a href="{{ route('tindakan.index') }}" class="p-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-medium rounded-lg transition-all" title="Reset Filter">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Data Table Container -->
    <div id="tindakan-table-container" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-700 text-[11px] font-semibold uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3 px-4 w-px text-center whitespace-nowrap">No</th>
                        <th class="py-3 px-4 min-w-[200px]">Nama Tindakan Medis</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Satuan</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Jenis Input</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Tarif Tindakan</th>
                        <th class="py-3 px-4 w-px text-center whitespace-nowrap">Status</th>
                        <th class="py-3 px-4 w-px text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-xs text-slate-700">
                    @forelse($tindakan as $index => $item)
                    <tr class="hover:bg-slate-50/75 transition-colors">
                        <td class="py-3 px-4 text-center text-slate-400 font-medium whitespace-nowrap">
                            {{ $tindakan->firstItem() + $index }}
                        </td>
                        <td class="py-3 px-4">
                            <span class="font-bold text-slate-900">{{ $item->nama_tindakan }}</span>
                            @if($item->keterangan)
                                <div class="text-[11px] text-slate-400 truncate max-w-sm">{{ $item->keterangan }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-slate-600 whitespace-nowrap">
                            {{ $item->satuan ?: 'Tindakan' }}
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700 capitalize">
                                {{ $item->jenis_input ?: 'normal' }}
                            </span>
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap">
                            @if((float)$item->harga > 0)
                                <span class="font-bold text-slate-900">Rp {{ number_format((float)$item->harga, 0, ',', '.') }}</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    Gratis
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            @if($item->status->value === 'AKTIF')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                    Nonaktif
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('tindakan.edit', $item->id_tindakan) }}" class="p-1.5 text-slate-500 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition-all" title="Edit Tindakan">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </a>
                                <form action="{{ route('tindakan.destroy', $item->id_tindakan) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tindakan {{ $item->nama_tindakan }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" title="Hapus Tindakan">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                            </svg>
                            <p class="font-semibold text-slate-600">Tidak ada data tindakan medis ditemukan</p>
                            <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci atau filter tarif pencarian Anda.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tindakan->hasPages())
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
            {{ $tindakan->links() }}
        </div>
        @endif
    </div>

</div>

<!-- MODAL IMPORT & UPDATE CSV MASTER TINDAKAN -->
<div id="modalImportCsv" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm hidden p-4">
    <div class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-md w-full p-6">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <div>
                <h3 class="text-lg font-bold text-slate-900">Import Data Tindakan</h3>
                <p class="text-xs text-slate-500 mt-1">Pembaruan otomatis jika Kode Tindakan cocok.</p>
            </div>
            <button type="button" onclick="closeModalImportCsv()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="{{ route('master-tindakan.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4" onsubmit="handleImportSubmit(this)">
            @csrf

            <!-- Body Form: File input sederhana -->
            <div>
                <label for="import_file_tindakan" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Pilih File CSV
                </label>
                <input type="file" name="file" id="import_file_tindakan" required accept=".csv,text/csv,text/plain" 
                       class="block w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-300 rounded-lg cursor-pointer bg-white focus:outline-none focus:ring-2 focus:ring-slate-400">
                <div class="mt-2 flex items-center justify-between">
                    <a href="{{ route('master-tindakan.template') }}" class="text-xs text-blue-600 hover:underline">
                        Unduh format CSV
                    </a>
                    <span class="text-[11px] text-slate-400">Maks. 5 MB</span>
                </div>
            </div>

            <!-- Footer Action -->
            <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="closeModalImportCsv()" class="btn-cancel text-slate-600 hover:bg-slate-100 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                    Batal
                </button>
                <button type="submit" class="btn-submit bg-slate-900 hover:bg-slate-800 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors shadow-sm inline-flex items-center gap-2">
                    <span class="submit-spinner hidden">
                        <svg class="animate-spin h-4 w-4 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    </span>
                    <span class="submit-text">Mulai Unggah</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL TAMBAH TINDAKAN BARU (POP-UP) -->
<div id="modalTambahTindakan" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden my-8 transform transition-all animate-in fade-in zoom-in-95 duration-150">
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Tambah Prosedur / Tindakan</h3>
                    <p class="text-[11px] text-slate-500">Daftarkan tindakan klinis baru dan tentukan tarif biayanya</p>
                </div>
            </div>
            <button type="button" onclick="tutupModalTambahTindakan()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Form Modal -->
        <form action="{{ route('tindakan.store') }}" method="POST" id="form-tambah-tindakan">
            @csrf
            <input type="hidden" name="_form_origin" value="tindakan_modal">

            <div class="p-6 space-y-4 max-h-[72vh] overflow-y-auto">
                @if($errors->any())
                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs shadow-xs">
                    <p class="font-bold mb-1">Periksa kembali data yang dimasukkan:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <div>
                    <label for="modal_nama_tindakan" class="block text-xs font-semibold text-slate-700 mb-1">
                        Nama Tindakan Medis <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama_tindakan" id="modal_nama_tindakan" value="{{ old('nama_tindakan') }}" required placeholder="Contoh: Pembersihan Luka Ringan (Wound Dressing)" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="modal_harga" class="block text-xs font-semibold text-slate-700 mb-1">
                            Tarif Biaya (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" step="100" name="harga" id="modal_harga" value="{{ old('harga', 0) }}" min="0" required placeholder="0" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        <p class="text-[10px] text-slate-400 mt-1">Masukkan 0 jika tindakan ini gratis / subsidi.</p>
                    </div>

                    <div>
                        <label for="modal_satuan_tindakan" class="block text-xs font-semibold text-slate-700 mb-1">
                            Satuan Tindakan
                        </label>
                        <input type="text" name="satuan" id="modal_satuan_tindakan" value="{{ old('satuan', 'Tindakan') }}" placeholder="Contoh: Tindakan, Kali, Paket" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    </div>

                    <div>
                        <label for="modal_jenis_input" class="block text-xs font-semibold text-slate-700 mb-1">
                            Jenis Input Form
                        </label>
                        <select name="jenis_input" id="modal_jenis_input" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                            <option value="normal" {{ old('jenis_input') == 'normal' ? 'selected' : '' }}>Normal (Checklist)</option>
                            <option value="jumlah" {{ old('jenis_input') == 'jumlah' ? 'selected' : '' }}>Jumlah / Kuantitas (Qty)</option>
                            <option value="lainnya" {{ old('jenis_input') == 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                        </select>
                    </div>

                    <div>
                        <label for="modal_status_tindakan" class="block text-xs font-semibold text-slate-700 mb-1">
                            Status Tindakan
                        </label>
                        <select name="status" id="modal_status_tindakan" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                            <option value="AKTIF" {{ old('status', 'AKTIF') == 'AKTIF' ? 'selected' : '' }}>Aktif</option>
                            <option value="NONAKTIF" {{ old('status') == 'NONAKTIF' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="modal_keterangan_tindakan" class="block text-xs font-semibold text-slate-700 mb-1">
                        Keterangan Prosedur
                    </label>
                    <textarea name="keterangan" id="modal_keterangan_tindakan" rows="3" placeholder="SOP ringkas atau catatan prosedur tindakan..." class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">{{ old('keterangan') }}</textarea>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                <button type="button" onclick="tutupModalTambahTindakan()" class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-xs transition-all cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm shadow-blue-500/20 transition-all cursor-pointer">
                    <span>Simpan Tindakan</span>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    window.bukaModalTambahTindakan = function() {
        const m = document.getElementById('modalTambahTindakan');
        if (m) {
            m.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            setTimeout(() => {
                const inputNama = document.getElementById('modal_nama_tindakan');
                if (inputNama) inputNama.focus();
            }, 100);
        }
    };

    window.tutupModalTambahTindakan = function() {
        const m = document.getElementById('modalTambahTindakan');
        if (m) {
            m.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    };

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            window.tutupModalTambahTindakan();
        }
    });

    @if($errors->any() && old('_form_origin') === 'tindakan_modal')
    document.addEventListener('DOMContentLoaded', function() {
        window.bukaModalTambahTindakan();
    });
    @endif

    function openModalImportCsv() {
        document.getElementById('modalImportCsv').classList.remove('hidden');
    }
    function closeModalImportCsv() {
        document.getElementById('modalImportCsv').classList.add('hidden');
    }
    function handleImportSubmit(form) {
        const btnSubmit = form.querySelector('.btn-submit');
        const btnCancel = form.querySelector('.btn-cancel');
        const spinner = form.querySelector('.submit-spinner');
        const text = form.querySelector('.submit-text');

        if (btnSubmit) {
            btnSubmit.disabled = true;
            btnSubmit.classList.add('opacity-75', 'cursor-not-allowed');
        }
        if (btnCancel) {
            btnCancel.disabled = true;
            btnCancel.classList.add('opacity-50', 'pointer-events-none');
        }
        if (spinner) spinner.classList.remove('hidden');
        if (text) text.textContent = 'Memproses berkas...';
    }
</script>
@endpush
@endsection
