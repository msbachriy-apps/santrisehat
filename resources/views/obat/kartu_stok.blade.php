@extends('layouts.app')

@section('title', 'Kartu Stok: ' . $obat->nama_obat)

@section('content')
<div class="space-y-6">

    <!-- Header Section (No-Print) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 no-print">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Master Data</span>
                <span>/</span>
                <a href="{{ route('obat.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Master Obat &amp; Alkes</a>
                <span>/</span>
                <a href="{{ route('obat.show', $obat->id_obat) }}" class="hover:underline hover:text-blue-600 transition-colors">{{ $obat->nama_obat }}</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Kartu Stok &amp; Riwayat Mutasi</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Kartu Stok: {{ $obat->nama_obat }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">Buku mutasi penerimaan barang masuk dan pengeluaran dispensing apotek.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="document.getElementById('modalStokMasuk').classList.remove('hidden')" class="inline-flex items-center gap-2 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm shadow-blue-500/20 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Input Stok Masuk</span>
            </button>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-sm transition-all">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Kartu Stok</span>
            </button>
            <a href="{{ route('obat.show', $obat->id_obat) }}" class="p-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl transition-all" title="Kembali ke Detail">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
        </div>
    </div>

    <!-- Official Letterhead for Print Only -->
    <div class="print-only hidden mb-6">
        <x-kop-laporan 
            judul="KARTU STOK OBAT & LOG MUTASI" 
            :periode="'Nama Obat: ' . $obat->nama_obat . ' (' . $obat->satuan . ') • Lokasi Rak: ' . ($obat->lokasi_rak ?: '-')" 
        />
    </div>

    <!-- Summary Metrics Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Stok Fisik Terkini</p>
                <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($obat->stok) }} <span class="text-xs font-normal text-slate-500">{{ $obat->satuan }}</span></h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-sm">
                {{ $obat->satuan }}
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-emerald-600">Total Stok Masuk</p>
                <h3 class="text-2xl font-bold text-emerald-700 mt-1">+{{ number_format($totalMasuk) }} <span class="text-xs font-normal text-slate-500">{{ $obat->satuan }}</span></h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-sm">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/>
                </svg>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-wider text-rose-600">Total Stok Keluar</p>
                <h3 class="text-2xl font-bold text-rose-700 mt-1">-{{ number_format($totalKeluar) }} <span class="text-xs font-normal text-slate-500">{{ $obat->satuan }}</span></h3>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold text-sm">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/>
                </svg>
            </div>
        </div>
    </div>

    <!-- Filter Date Range Bar (No-Print) -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm no-print">
        <form method="GET" action="{{ route('obat.kartu-stok', $obat->id_obat) }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="start_date" class="block text-xs font-semibold text-slate-700 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" id="start_date" value="{{ $startDate }}" class="py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
            </div>
            <div>
                <label for="end_date" class="block text-xs font-semibold text-slate-700 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" id="end_date" value="{{ $endDate }}" class="py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
            </div>
            <button type="submit" class="py-2 px-4 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-all">
                Filter Riwayat
            </button>
            @if($startDate || $endDate)
            <a href="{{ route('obat.kartu-stok', $obat->id_obat) }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-medium rounded-lg transition-all">
                Reset
            </a>
            @endif
        </form>
    </div>

    <!-- Ledger Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Buku Mutasi &amp; Riwayat Saldo Berjalan</h3>
            <span class="text-xs text-slate-400 font-mono">{{ count($mutasi) }} Catatan Transaksi</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-700 text-[11px] font-semibold uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3 px-4 w-px whitespace-nowrap text-center">No</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Tanggal &amp; Waktu</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-center">Jenis Mutasi</th>
                        <th class="py-3 px-4 min-w-[180px]">Keterangan / Supplier / Pasien</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Batch / Exp</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Petugas</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-right">Masuk (+)</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-right">Keluar (-)</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-right font-bold">Saldo Sisa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($mutasi as $idx => $m)
                    <tr class="hover:bg-slate-50/75 transition-colors">
                        <td class="py-3 px-4 w-px whitespace-nowrap text-center text-slate-400 font-mono">{{ $idx + 1 }}</td>
                        <td class="py-3 px-4 w-px whitespace-nowrap font-mono text-slate-600">
                            {{ $m['tanggal'] ? \Carbon\Carbon::parse($m['tanggal'])->translatedFormat('d M Y, H:i') : '-' }}
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-center">
                            @if($m['jenis'] === 'MASUK')
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                Penerimaan Masuk
                            </span>
                            @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                Pengeluaran Apotek
                            </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 min-w-[180px] font-medium">
                            <span class="text-slate-800">{{ $m['keterangan'] }}</span>
                            @if($m['supplier'])
                            <span class="block text-[11px] text-slate-400">Supplier: {{ $m['supplier'] }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap font-mono text-[11px] text-slate-500">
                            @if($m['no_batch'])
                            <div>Batch: {{ $m['no_batch'] }}</div>
                            @endif
                            @if($m['tanggal_expired'])
                            <div class="text-[10px] text-slate-400">Exp: {{ \Carbon\Carbon::parse($m['tanggal_expired'])->format('d/m/Y') }}</div>
                            @endif
                            @if(!$m['no_batch'] && !$m['tanggal_expired'])
                            <span>-</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-slate-600">{{ $m['petugas'] }}</td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-right font-mono font-bold text-emerald-600">
                            {{ $m['masuk'] > 0 ? '+' . number_format($m['masuk']) : '-' }}
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-right font-mono font-bold text-rose-600">
                            {{ $m['keluar'] > 0 ? '-' . number_format($m['keluar']) : '-' }}
                        </td>
                        <td class="py-3 px-4 w-px whitespace-nowrap text-right font-mono font-extrabold text-slate-900 bg-slate-50/50">
                            {{ number_format($m['saldo']) }} {{ $obat->satuan }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="py-12 text-center text-slate-400">
                            <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <p class="font-semibold text-slate-600">Belum ada riwayat mutasi stok</p>
                            <p class="text-xs text-slate-400 mt-0.5">Catatan penerimaan dan pengeluaran obat akan tercatat otomatis di sini.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Official Signatures Block (Print Only) -->
    <div class="print-only hidden mt-10 pt-6 text-xs text-slate-700">
        <div class="grid grid-cols-2 gap-8 text-center">
            <div>
                <p>Mengetahui,</p>
                <p class="font-bold uppercase mt-1">{{ $pengaturanKlinik->pimpinan ?? 'Kepala Poskestren' }}</p>
                <div class="h-20"></div>
                <p class="font-bold underline">({{ $pengaturanKlinik->pimpinan ?? '........................................' }})</p>
            </div>
            <div>
                <p>Pamekasan, {{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d F Y') }}</p>
                <p class="font-bold uppercase mt-1">Petugas Farmasi / Apoteker</p>
                <div class="h-20"></div>
                <p class="font-bold underline">({{ auth()->user()->nama_lengkap ?? '........................................' }})</p>
            </div>
        </div>
    </div>

    <!-- Modal Input Stok Masuk Resmi -->
    <div id="modalStokMasuk" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm hidden p-4 no-print">
        <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-lg overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Input Penerimaan Stok Masuk</h3>
                        <p class="text-[11px] text-slate-500">{{ $obat->nama_obat }} (Satuan: {{ $obat->satuan }})</p>
                    </div>
                </div>
                <button type="button" onclick="document.getElementById('modalStokMasuk').classList.add('hidden')" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form action="{{ route('obat.stok-masuk', $obat->id_obat) }}" method="POST" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="id_obat" value="{{ $obat->id_obat }}">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="tanggal_masuk" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Masuk <span class="text-rose-500">*</span></label>
                        <input type="datetime-local" name="tanggal_masuk" id="tanggal_masuk" value="{{ date('Y-m-d\TH:i') }}" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    </div>
                    <div>
                        <label for="jumlah" class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Masuk ({{ $obat->satuan }}) <span class="text-rose-500">*</span></label>
                        <input type="number" name="jumlah" id="jumlah" min="1" required placeholder="Contoh: 100" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="no_batch" class="block text-xs font-semibold text-slate-700 mb-1">Nomor Batch</label>
                        <input type="text" name="no_batch" id="no_batch" placeholder="Contoh: BATCH-2026-001" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    </div>
                    <div>
                        <label for="tanggal_expired" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Kadaluarsa (Exp)</label>
                        <input type="date" name="tanggal_expired" id="tanggal_expired" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    </div>
                </div>

                <div>
                    <label for="supplier" class="block text-xs font-semibold text-slate-700 mb-1">Pemasok / Supplier / Asal Obat</label>
                    <input type="text" name="supplier" id="supplier" placeholder="Contoh: Kimia Farma / Dinas Kesehatan / Wakaf Wali Santri" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>

                <div>
                    <label for="keterangan" class="block text-xs font-semibold text-slate-700 mb-1">Catatan Tambahan</label>
                    <textarea name="keterangan" id="keterangan" rows="2" placeholder="Keterangan pengadaan barang..." class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all"></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('modalStokMasuk').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-all">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm shadow-blue-500/20 transition-all">
                        Simpan Stok Masuk
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

@push('styles')
<style>
@media print {
    aside, header, footer, .no-print {
        display: none !important;
    }
    .print-only {
        display: block !important;
    }
    body {
        background-color: white !important;
        font-size: 10pt;
    }
    .bg-white {
        border: none !important;
        box-shadow: none !important;
    }
    main {
        padding: 0 !important;
        margin: 0 !important;
    }
}
</style>
@endpush
@endsection
