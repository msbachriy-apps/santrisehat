@extends('layouts.app')

@section('title', 'Detail Obat: ' . $obat->nama_obat)

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Master Data</span>
                <span>/</span>
                <a href="{{ route('obat.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Master Obat &amp; Alkes</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Detail Obat</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ $obat->nama_obat }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">Satuan: {{ $obat->satuan }} &bull; Lokasi Rak: {{ $obat->lokasi_rak ?: '-' }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('obat.kartu-stok', $obat->id_obat) }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-sm shadow-emerald-500/20 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Buka Kartu Stok</span>
            </a>
            <a href="{{ route('obat.edit', $obat->id_obat) }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 shadow-sm transition-all">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                <span>Edit Obat</span>
            </a>
            <a href="{{ route('obat.index') }}" class="p-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl transition-all" title="Kembali">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
        </div>
    </div>

    @php $isLow = $obat->stok <= $obat->stok_minimum; @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left: Stock Card & Quick Adjust -->
        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm text-center">
                <div class="w-16 h-16 rounded-2xl mx-auto {{ $isLow ? 'bg-rose-50 text-rose-600' : 'bg-blue-50 text-blue-600' }} flex items-center justify-center">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                    </svg>
                </div>
                <h3 class="text-3xl font-extrabold {{ $isLow ? 'text-rose-600' : 'text-slate-900' }} mt-3">
                    {{ number_format($obat->stok) }}
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">Stok Saat Ini ({{ $obat->satuan }})</p>

                <div class="mt-3 flex items-center justify-center gap-2">
                    @if($isLow)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200">
                        Stok Menipis
                    </span>
                    @else
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                        Stok Aman
                    </span>
                    @endif
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                        Min: {{ number_format($obat->stok_minimum) }} {{ $obat->satuan }}
                    </span>
                </div>

                <div class="mt-6 pt-6 border-t border-slate-100 text-left space-y-3 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Lokasi Rak</span>
                        <span class="font-semibold text-slate-800">{{ $obat->lokasi_rak ?: '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Status</span>
                        <span class="font-semibold text-slate-800">{{ $obat->status->value }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Keterangan</span>
                        <span class="font-medium text-slate-700 text-right">{{ $obat->keterangan ?: '-' }}</span>
                    </div>
                </div>
            </div>

            <!-- Form Inbound Stok Masuk Resmi -->
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 border-b border-slate-100 pb-2">
                    Form Inbound Stok Masuk
                </h4>

                <form action="{{ route('obat.stok-masuk', $obat->id_obat) }}" method="POST" class="space-y-3">
                    @csrf
                    <input type="hidden" name="id_obat" value="{{ $obat->id_obat }}">

                    <div>
                        <label for="tanggal_masuk" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Masuk <span class="text-rose-500">*</span></label>
                        <input type="datetime-local" name="tanggal_masuk" id="tanggal_masuk" value="{{ date('Y-m-d\TH:i') }}" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="jumlah" class="block text-xs font-semibold text-slate-700 mb-1">Jumlah ({{ $obat->satuan }}) <span class="text-rose-500">*</span></label>
                            <input type="number" name="jumlah" id="jumlah" min="1" required placeholder="50" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-mono">
                        </div>
                        <div>
                            <label for="no_batch" class="block text-xs font-semibold text-slate-700 mb-1">No. Batch</label>
                            <input type="text" name="no_batch" id="no_batch" placeholder="B-2026-01" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="tanggal_expired" class="block text-xs font-semibold text-slate-700 mb-1">Expired Date</label>
                            <input type="date" name="tanggal_expired" id="tanggal_expired" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        </div>
                        <div>
                            <label for="supplier" class="block text-xs font-semibold text-slate-700 mb-1">Supplier</label>
                            <input type="text" name="supplier" id="supplier" placeholder="Kimia Farma" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                        </div>
                    </div>

                    <div>
                        <label for="keterangan" class="block text-xs font-semibold text-slate-700 mb-1">Catatan Pengadaan</label>
                        <input type="text" name="keterangan" id="keterangan" placeholder="Pengadaan rutin / Sumbangan..." class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    </div>

                    <button type="submit" class="w-full py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-all text-center">
                        Simpan Stok Masuk &amp; Tambah Stok
                    </button>
                </form>
            </div>
        </div>

        <!-- Right: Inbound Stock History -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900">
                        Riwayat Penerimaan Stok Masuk
                    </h4>
                    <a href="{{ route('obat.kartu-stok', $obat->id_obat) }}" class="text-xs text-blue-600 hover:underline font-semibold flex items-center gap-1">
                        <span>Lihat Semua Mutasi (Kartu Stok)</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($obat->stokMasuks()->latest('tanggal_masuk')->limit(10)->get() as $sm)
                    <div class="py-3 flex items-center justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-emerald-600">+{{ number_format($sm->jumlah) }} {{ $obat->satuan }}</span>
                                <span class="text-slate-400">&bull;</span>
                                <span class="text-slate-700 font-medium">{{ $sm->keterangan ?: 'Penerimaan stok' }}</span>
                                @if($sm->supplier)
                                <span class="text-slate-400 font-mono text-[11px]">({{ $sm->supplier }})</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 text-[11px] text-slate-400 mt-0.5">
                                <span>{{ \Carbon\Carbon::parse($sm->tanggal_masuk)->translatedFormat('d F Y, H:i') }}</span>
                                @if($sm->no_batch)
                                <span>&bull; Batch: {{ $sm->no_batch }}</span>
                                @endif
                                @if($sm->tanggal_expired)
                                <span>&bull; Exp: {{ \Carbon\Carbon::parse($sm->tanggal_expired)->format('d/m/Y') }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="py-8 text-center text-slate-400 italic">
                        Belum ada riwayat stok masuk untuk obat ini.
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

    </div>

</div>
@endsection
