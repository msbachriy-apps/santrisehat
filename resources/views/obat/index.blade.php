@extends('layouts.app')

@section('title', 'Master Obat & Farmasi')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Master Data</span>
                <span>/</span>
                <span class="text-blue-600 font-medium">Master Obat &amp; Alkes</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Master Obat &amp; Alkes</h1>
            <p class="text-sm text-slate-500 mt-1">Kelola seluruh persediaan obat, peringatan stok minimum, dan lokasi rak apotek poskestren</p>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap">
            <button type="button" onclick="openModalImportCsv()" class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg px-3.5 py-2 text-sm font-medium shadow-sm transition-all">
                Import Data
            </button>
            <button type="button" onclick="bukaModalTambahObat()" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-sm shadow-blue-500/20 transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Obat Baru</span>
            </button>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Total Jenis Obat</p>
                <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ number_format($totalObat) }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-emerald-600">Obat Aktif</p>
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
                <p class="text-[11px] font-medium uppercase tracking-wider text-rose-600">Stok Kritis / Menipis</p>
                <h3 class="text-2xl font-bold text-rose-700 mt-1">{{ number_format($totalKritis) }}</h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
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
        <form method="GET" action="{{ route('obat.index') }}" data-live-search data-live-target="#obat-table-container" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <!-- Search Keyword -->
            <div class="md:col-span-5">
                <label for="keyword" class="block text-xs font-semibold text-slate-700 mb-1">Cari Obat</label>
                <div class="relative">
                    <input type="text" name="keyword" id="keyword" value="{{ request('keyword') }}" placeholder="Cari nama obat, satuan, lokasi rak..." class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
            </div>

            <!-- Level Stok -->
            <div class="md:col-span-3">
                <label for="stok" class="block text-xs font-semibold text-slate-700 mb-1">Level Stok</label>
                <select name="stok" id="stok" class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <option value="">Semua Level Stok</option>
                    <option value="kritis" {{ request('stok') == 'kritis' ? 'selected' : '' }}>Stok Kritis / Menipis</option>
                    <option value="habis" {{ request('stok') == 'habis' ? 'selected' : '' }}>Stok Habis (0)</option>
                    <option value="aman" {{ request('stok') == 'aman' ? 'selected' : '' }}>Stok Aman</option>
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
                @if(request()->hasAny(['keyword', 'stok', 'status']))
                <a href="{{ route('obat.index') }}" class="p-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-medium rounded-lg transition-all" title="Reset Filter">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Data Table Container -->
    <div id="obat-table-container" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-700 text-[11px] font-semibold uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3 px-4 w-px text-center whitespace-nowrap">No</th>
                        <th class="py-3 px-4 min-w-[200px]">Nama Obat</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Satuan</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Stok Saat Ini</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Batas Minimum</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-right">Harga (Kasir)</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Lokasi Rak</th>
                        <th class="py-3 px-4 w-px text-center whitespace-nowrap">Status</th>
                        <th class="py-3 px-4 w-px text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-xs text-slate-700">
                    @forelse($obat as $index => $item)
                    @php $isLow = $item->stok <= $item->stok_minimum; @endphp
                    <tr class="hover:bg-slate-50/75 transition-colors">
                        <td class="py-3 px-4 text-center text-slate-400 font-medium whitespace-nowrap">
                            {{ $obat->firstItem() + $index }}
                        </td>
                        <td class="py-3 px-4">
                            <a href="{{ route('obat.show', $item->id_obat) }}" class="font-bold text-slate-900 hover:text-blue-600 transition-colors">
                                {{ $item->nama_obat }}
                            </a>
                            @if($item->keterangan)
                                <div class="text-[11px] text-slate-400 truncate max-w-sm">{{ $item->keterangan }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                {{ $item->satuan }}
                            </span>
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="font-extrabold text-sm {{ $isLow ? 'text-rose-600' : 'text-slate-900' }}">
                                    {{ number_format($item->stok) }}
                                </span>
                                @if($isLow)
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">
                                    Menipis
                                </span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-4 text-slate-500 font-medium whitespace-nowrap">
                            {{ number_format($item->stok_minimum) }} {{ $item->satuan }}
                        </td>
                        <td class="py-3 px-4 text-right whitespace-nowrap">
                            @if((float) $item->harga_jual > 0)
                                <span class="font-mono font-bold text-slate-900">Rp {{ number_format((float) $item->harga_jual, 0, ',', '.') }}</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Gratis (Rp 0)</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-slate-600 whitespace-nowrap">
                            {{ $item->lokasi_rak ?: '-' }}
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
                        <td class="py-3 px-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('obat.kartu-stok', $item->id_obat) }}" class="p-1.5 text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition-all" title="Kartu Stok & Mutasi">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </a>
                                <a href="{{ route('obat.show', $item->id_obat) }}" class="p-1.5 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-all" title="Detail & Stok Masuk">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>
                                <a href="{{ route('obat.edit', $item->id_obat) }}" class="p-1.5 text-slate-500 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition-all" title="Edit Data Obat">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </a>
                                <form action="{{ route('obat.destroy', $item->id_obat) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data obat {{ $item->nama_obat }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" title="Hapus Data">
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
                        <td colspan="9" class="py-12 text-center text-slate-400">
                            <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                            <p class="font-semibold text-slate-600">Tidak ada data obat ditemukan</p>
                            <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci atau filter status stok Anda.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($obat->hasPages())
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
            {{ $obat->links() }}
        </div>
        @endif
    </div>

</div>

<!-- MODAL IMPORT DATA & STOK OBAT (CSV / EXCEL) -->
<div id="modalImportCsv" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm hidden p-4 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="modalImportCsvTitle">
    <div class="bg-white rounded-xl border border-slate-200 shadow-xl max-w-lg w-full p-6 my-auto animate-in fade-in zoom-in-95 duration-150">
        <!-- Header Modal Clean -->
        <div class="flex items-start justify-between mb-4">
            <div>
                <h3 id="modalImportCsvTitle" class="text-lg font-bold text-slate-900">Import Data &amp; Stok Obat</h3>
                <p class="text-xs text-slate-500 mt-1">Data diperbarui otomatis jika Kode Obat atau Nama Obat cocok.</p>
            </div>
            <button type="button" onclick="closeModalImportCsv()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg" aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="{{ route('master-obat.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4" onsubmit="handleImportSubmit(this)">
            @csrf

            <!-- Body Form: File input -->
            <div>
                <label for="import_file_obat" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Pilih File CSV atau Excel (.xlsx)
                </label>
                <input type="file" name="file" id="import_file_obat" required
                       accept=".csv,.xlsx,text/csv,text/plain,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                       class="block w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-300 rounded-lg cursor-pointer bg-white focus:outline-none focus:ring-2 focus:ring-slate-400">
                <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <a href="{{ route('master-obat.template') }}" class="text-xs text-blue-600 hover:underline">
                            Unduh template kosong
                        </a>
                        <a href="{{ route('master-obat.export-stok') }}" class="text-xs text-blue-600 hover:underline">
                            Unduh data stok saat ini
                        </a>
                    </div>
                    <span class="text-[11px] text-slate-400">Maks. 5 MB</span>
                </div>
            </div>

            <!-- Panduan kolom stok -->
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <p class="text-xs font-semibold text-slate-700 mb-2">Cara memperbarui stok</p>
                <dl class="space-y-1.5 text-[11px] leading-relaxed text-slate-600">
                    <div class="flex gap-2">
                        <dt class="w-24 shrink-0 font-mono font-semibold text-slate-800">stok_tambah</dt>
                        <dd>Restock. Angka ditambahkan ke stok saat ini (isi negatif untuk mengurangi).</dd>
                    </div>
                    <div class="flex gap-2">
                        <dt class="w-24 shrink-0 font-mono font-semibold text-slate-800">stok_fisik</dt>
                        <dd>Stok opname. Stok disetel sama dengan hasil hitung fisik.</dd>
                    </div>
                    <div class="flex gap-2">
                        <dt class="w-24 shrink-0 font-mono font-semibold text-slate-800">stok_awal</dt>
                        <dd>Hanya dipakai untuk obat baru.</dd>
                    </div>
                </dl>
                <p class="mt-2 pt-2 border-t border-slate-200 text-[11px] text-slate-500">
                    Isi salah satu kolom stok per baris. Kosongkan jika hanya memperbarui harga atau data obat. Setiap perubahan stok tercatat di Kartu Stok dan dapat dibatalkan setelah impor.
                </p>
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

<!-- MODAL TAMBAH OBAT BARU (POP-UP) -->
<div id="modalTambahObat" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto hidden">
    <div class="bg-white rounded-2xl max-w-xl w-full shadow-2xl border border-slate-200 overflow-hidden my-8 transform transition-all animate-in fade-in zoom-in-95 duration-150">
        <!-- Modal Header -->
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-3">   
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Tambah Obat / Alkes Baru</h3>
                    <p class="text-[11px] text-slate-500">Daftarkan item obat atau alat kesehatan ke katalog farmasi poskestren</p>
                </div>
            </div>
            <button type="button" onclick="tutupModalTambahObat()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Form Modal -->
        <form action="{{ route('obat.store') }}" method="POST" id="form-tambah-obat">
            @csrf
            <input type="hidden" name="_form_origin" value="obat_modal">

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
                    <label for="modal_nama_obat" class="block text-xs font-semibold text-slate-700 mb-1">
                        Nama Obat / Alkes <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama_obat" id="modal_nama_obat" value="{{ old('nama_obat') }}" required placeholder="Contoh: Paracetamol 500 mg" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="modal_satuan" class="block text-xs font-semibold text-slate-700 mb-1">
                            Satuan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="satuan" id="modal_satuan" list="modal-satuan-list" value="{{ old('satuan') }}" required placeholder="Contoh: Tablet, Kapsul, Botol..." class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        <datalist id="modal-satuan-list">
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
                        <label for="modal_lokasi_rak" class="block text-xs font-semibold text-slate-700 mb-1">
                            Lokasi Rak / Lemari Simpan
                        </label>
                        <input type="text" name="lokasi_rak" id="modal_lokasi_rak" value="{{ old('lokasi_rak') }}" placeholder="Contoh: Rak A-02 / Lemari Dingin" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    </div>

                    <div>
                        <label for="modal_stok" class="block text-xs font-semibold text-slate-700 mb-1">
                            Stok Awal
                        </label>
                        <input type="number" name="stok" id="modal_stok" min="0" value="{{ old('stok', 0) }}" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    </div>

                    <div>
                        <label for="modal_stok_minimum" class="block text-xs font-semibold text-slate-700 mb-1">
                            Batas Minimum Peringatan (Alert)
                        </label>
                        <input type="number" name="stok_minimum" id="modal_stok_minimum" min="0" value="{{ old('stok_minimum', 10) }}" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="modal_harga_jual" class="block text-xs font-semibold text-slate-700 mb-1">
                            Harga Satuan di Kasir (Rp)
                        </label>
                        <input type="number" name="harga_jual" id="modal_harga_jual" min="0" step="100" value="{{ old('harga_jual', 0) }}" placeholder="0" class="w-full px-3 py-2 text-xs font-mono bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        <p class="text-[11px] text-slate-500 mt-1">Isi <strong>0</strong> jika obat/alkes ini gratis untuk santri, atau isi nominal harga satuan jika berbayar.</p>
                    </div>
                </div>

                <div>
                    <label for="modal_keterangan" class="block text-xs font-semibold text-slate-700 mb-1">
                        Keterangan Tambahan / Dosis Ringkas
                    </label>
                    <textarea name="keterangan" id="modal_keterangan" rows="2" placeholder="Catatan aturan konsumsi, instruksi penyimpanan khusus..." class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">{{ old('keterangan') }}</textarea>
                </div>

                <div>
                    <label for="modal_status" class="block text-xs font-semibold text-slate-700 mb-1">
                        Status Obat
                    </label>
                    <select name="status" id="modal_status" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        <option value="AKTIF" {{ old('status', 'AKTIF') == 'AKTIF' ? 'selected' : '' }}>Aktif (Dapat diresepkan)</option>
                        <option value="NONAKTIF" {{ old('status') == 'NONAKTIF' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                <button type="button" onclick="tutupModalTambahObat()" class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-xs transition-all cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm shadow-blue-500/20 transition-all cursor-pointer">
                    <span>Simpan Obat</span>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    window.bukaModalTambahObat = function() {
        const m = document.getElementById('modalTambahObat');
        if (m) {
            m.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            setTimeout(() => {
                const inputNama = document.getElementById('modal_nama_obat');
                if (inputNama) inputNama.focus();
            }, 100);
        }
    };

    window.tutupModalTambahObat = function() {
        const m = document.getElementById('modalTambahObat');
        if (m) {
            m.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    };

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            window.tutupModalTambahObat();
        }
    });

    @if($errors->any() && old('_form_origin') === 'obat_modal')
    document.addEventListener('DOMContentLoaded', function() {
        window.bukaModalTambahObat();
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
