@extends('layouts.app')

@section('title', 'Apotek & Farmasi')

@section('content')
<div class="space-y-6">
    <!-- Header Page -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Farmasi &amp; Apotek</span>
                <span>/</span>
                <span class="text-blue-600 font-medium">Dispensing Obat</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Apotek &amp; Dispensing Farmasi</h1>
            <p class="text-sm text-slate-500 mt-1">Verifikasi resep pemeriksaan, peracikan terapi obat, dan pencatatan mutasi kartu stok farmasi</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('obat.index') }}" class="px-3.5 py-2 bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-semibold rounded-lg shadow-sm transition-all flex items-center gap-1.5">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                <span>Kelola Stok Master Obat</span>
            </a>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between shadow-sm">
        <span class="font-medium">{{ session('success') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center justify-between shadow-sm">
        <span class="font-medium">{{ session('error') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700">&times;</button>
    </div>
    @endif

    <!-- Statistic Metric Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-lg border border-amber-100">
                {{ $totalAntrean }}
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Antrean Resep Menunggu</p>
                <p class="text-sm font-bold text-slate-800">Menunggu Dispensing Obat</p>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg border border-emerald-100">
                {{ $totalDiserahkanHariIni }}
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Diserahkan Hari Ini</p>
                <p class="text-sm font-bold text-slate-800">Resep Selesai Diambil</p>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-lg {{ $totalObatKritis > 0 ? 'bg-rose-50 text-rose-600 border border-rose-100' : 'bg-slate-50 text-slate-500' }}">
                <span class="font-bold text-lg">{{ $totalObatKritis }}</span>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Obat Stok Kritis</p>
                <p class="text-sm font-bold {{ $totalObatKritis > 0 ? 'text-rose-600' : 'text-slate-800' }}">
                    {{ $totalObatKritis > 0 ? 'Perlu Restock Segera' : 'Stok Farmasi Aman' }}
                </p>
            </div>
        </div>
    </div>

    <!-- Tab Navigasi & Tabel Resep -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="border-b border-slate-200 bg-slate-50/50 px-4 pt-3 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <a href="{{ route('apotek.index', ['tab' => 'antrean', 'q' => $searchQuery]) }}" 
                   class="px-4 py-2.5 text-xs font-semibold rounded-t-lg transition-all {{ $activeTab === 'antrean' ? 'bg-white text-blue-600 border-t-2 border-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                    Antrean Resep Masuk ({{ $totalAntrean }})
                </a>
                <a href="{{ route('apotek.index', ['tab' => 'history', 'q' => $searchQuery]) }}" 
                   class="px-4 py-2.5 text-xs font-semibold rounded-t-lg transition-all {{ $activeTab === 'history' ? 'bg-white text-blue-600 border-t-2 border-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                    Riwayat Penyerahan Obat Selesai
                </a>
            </div>

            <!-- Search Form -->
            <form method="GET" action="{{ route('apotek.index') }}" class="pb-3 md:pb-2 flex items-center gap-2 w-full md:w-auto">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <div class="relative flex-1 sm:w-64">
                    <input type="text" name="q" id="apotek-search" value="{{ $searchQuery }}" autocomplete="off" placeholder="Cari santri, no RM..." 
                           class="w-full pl-8 pr-8 py-1.5 text-xs bg-white border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <div id="apotek-search-spinner" class="hidden absolute right-2.5 top-2">
                        <svg class="animate-spin h-3.5 w-3.5 text-blue-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                </div>
                <button type="submit" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-lg transition-all flex-shrink-0">
                    Cari
                </button>
            </form>
        </div>

        <div id="apotek-table-container">
        @if($activeTab === 'antrean')
            <!-- TAB 1: ANTREAN RESEP MASUK (BY PASIEN, URUT PERMINTAAN TERBARU) -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4 w-px whitespace-nowrap">No. Antrean / Reg</th>
                            <th class="py-3 px-4 min-w-[180px]">Santri Pasien</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap">Diagnosa Dokter</th>
                            <th class="py-3 px-4 min-w-[200px]">Rincian Resep Obat</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap">Waktu Daftar</th>
                            <th class="py-3 px-4 w-px text-center whitespace-nowrap">Aksi Farmasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($antreanResep as $pnd)
                        @php
                            $activeRawatInap = $pnd->rawatInaps->firstWhere('status', 'DIRAWAT') 
                                ?? $pnd->rawatInaps->sortByDesc('id_rawat_inap')->first();
                            
                            $allPendingApotek = $activeRawatInap 
                                ? $activeRawatInap->apoteks->whereIn('status', ['MENUNGGU', 'DIPROSES'])->sortByDesc('id_apotek')
                                : collect([
                                    $pnd->pembayarans->map->apotek->firstWhere('status', 'MENUNGGU')
                                    ?? $pnd->pemeriksaan?->apoteks->whereIn('status', ['MENUNGGU', 'DIPROSES'])->sortByDesc('id_apotek')->first()
                                ])->filter();

                            $pendingApotek = $allPendingApotek->first()
                                ?? ($pnd->rawatInaps->flatMap(fn($r) => $r->apoteks)->firstWhere('status', 'MENUNGGU'))
                                ?? ($pnd->pembayarans->map->apotek->firstWhere('status', 'MENUNGGU'))
                                ?? ($pnd->pemeriksaan?->apoteks->firstWhere('status', 'MENUNGGU'));
                            
                            $pendingCount = $allPendingApotek->count();

                            $latestObs = $activeRawatInap?->observasis?->sortByDesc('id_observasi')->first();

                            if ($allPendingApotek->count() > 1) {
                                $resepDisplay = $allPendingApotek->map(function ($apt) {
                                    $detText = $apt->details->isNotEmpty()
                                        ? $apt->details->map(fn($d) => ($d->obat?->nama_obat ?? 'Obat') . ' (' . $d->qty . ')')->implode(', ')
                                        : ($apt->catatan_resep ?: 'Order bangsal');
                                    return $apt->no_apotek . ': ' . $detText;
                                })->implode(' | ');
                            } else {
                                $pendingDetails = $pendingApotek?->details;
                                if ($pendingDetails && $pendingDetails->count() > 0) {
                                    $resepDisplay = $pendingDetails->map(fn($d) => ($d->obat?->nama_obat ?? 'Obat') . ' (' . $d->qty . ')')->implode(', ');
                                } else {
                                    $resepDisplay = $pendingApotek?->catatan_resep 
                                        ?: ($latestObs?->catatan_resep 
                                        ?: ($pnd->pemeriksaan?->resep_obat 
                                        ?: ($activeRawatInap?->catatan_resep ?: 'Resep dalam telaah apotek')));
                                }
                            }

                            $targetUrl = $pendingApotek 
                                ? route('apotek.show', $pendingApotek->id_apotek) 
                                : route('apotek.show', $pnd->id_pendaftaran);
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 font-mono whitespace-nowrap">
                                <span class="font-bold text-slate-900 block">#{{ $pnd->nomor_antrean ?? '-' }}</span>
                                <span class="text-[10px] text-slate-400">{{ $pnd->no_pendaftaran }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $pnd->santri->nama ?? '-' }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">RM: {{ $pnd->santri->no_rm ?? '-' }} &bull; {{ $pnd->santri->asrama ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-700 whitespace-nowrap">
                                @if($activeRawatInap)
                                    <div class="flex items-center gap-1 mb-1 flex-wrap">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                            Rawat Inap {{ $activeRawatInap->kamar ? '• ' . $activeRawatInap->kamar : '' }}
                                        </span>
                                        @if($pendingCount > 1)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            {{ $pendingCount }} Order Menunggu
                                        </span>
                                        @endif
                                    </div>
                                    <div class="font-medium text-slate-800 text-xs">
                                        {{ $activeRawatInap->diagnosa_awal ?: ($activeRawatInap->keluhan_masuk ?: ($pnd->pemeriksaan->penyakit->nama_penyakit ?? 'Perawatan Bangsal')) }}
                                    </div>
                                @else
                                    <div>{{ $pnd->pemeriksaan->penyakit->nama_penyakit ?? ($pnd->pemeriksaan->diagnosa ?? 'Pemeriksaan Poli') }}</div>
                                    @if($pnd->pemeriksaan?->penyakit?->kode_icd)
                                    <span class="text-[10px] font-mono text-blue-600">({{ $pnd->pemeriksaan->penyakit->kode_icd }})</span>
                                    @endif
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-700 max-w-xs truncate" title="{{ $resepDisplay }}">
                                <span class="font-medium text-slate-800">{{ $resepDisplay }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 font-mono whitespace-nowrap">
                                {{ $pnd->tanggal_daftar ? \Carbon\Carbon::parse($pnd->tanggal_daftar)->format('d/m/Y') : '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" 
                                        class="btn-panggil-antrean inline-flex items-center gap-1 px-2.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold rounded-lg text-xs border border-blue-200 transition-all cursor-pointer"
                                        data-id="{{ $pnd->id_pendaftaran }}"
                                        data-nomor="{{ $pnd->nomor_antrean }}"
                                        data-nama="{{ $pnd->santri?->nama ?? 'Santri' }}"
                                        data-tujuan="Loket Farmasi Apotek"
                                        data-url="{{ route('pendaftaran.panggil', $pnd->id_pendaftaran) }}"
                                        title="Panggil Antrean Pasien">
                                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                                        </svg>
                                        <span class="btn-text">Panggil</span>
                                    </button>

                                    <a href="{{ $targetUrl }}" 
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-800 hover:bg-slate-900 text-white font-semibold rounded-lg text-xs shadow-xs transition-all"
                                       title="Lihat &amp; Telaah Resep Obat">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>Lihat</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                Tidak ada antrean resep yang menunggu penyerahan obat.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @else
            <!-- TAB 2: RIWAYAT PENYERAHAN SELESAI -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4 w-px whitespace-nowrap">No. Transaksi Apotek</th>
                            <th class="py-3 px-4 min-w-[180px]">Santri Pasien</th>
                            <th class="py-3 px-4 min-w-[200px]">Daftar Obat Diserahkan</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap">Waktu Penyerahan</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap">Petugas Apoteker</th>
                            <th class="py-3 px-4 w-px text-center whitespace-nowrap">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($history as $apt)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-800 whitespace-nowrap">
                                {{ $apt->no_apotek }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $apt->santri->nama ?? '-' }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">RM: {{ $apt->santri->no_rm ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-700">
                                @if($apt->details->count() > 0)
                                    <ul class="space-y-0.5">
                                        @foreach($apt->details as $d)
                                            <li>&bull; {{ $d->obat->nama_obat ?? 'Obat' }} ({{ $d->qty }} {{ $d->obat->satuan ?? 'item' }})</li>
                                        @endforeach
                                    </ul>
                                @else
                                    <span class="text-slate-500 font-mono text-[11px]">{{ $apt->catatan_resep ?: 'Obat diserahkan' }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 font-mono whitespace-nowrap">
                                {{ $apt->tanggal_penyerahan ? \Carbon\Carbon::parse($apt->tanggal_penyerahan)->format('d/m/Y H:i') : '-' }} WIB
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                {{ $apt->petugas->nama_lengkap ?? 'Apoteker' }}
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <a href="{{ route('apotek.show', $apt->id_apotek) }}" class="text-blue-600 hover:underline font-semibold">
                                    Lihat
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">Belum ada riwayat penyerahan obat selesai.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($history->hasPages())
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
                {{ $history->links() }}
            </div>
            @endif
        @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('apotek-search');
    const spinner = document.getElementById('apotek-search-spinner');
    const tableContainer = document.getElementById('apotek-table-container');
    let debounceTimer;

    function performLiveSearch(customUrl = null) {
        if (spinner) spinner.classList.remove('hidden');

        let url = customUrl;
        if (!url) {
            const form = searchInput.closest('form');
            const formData = new FormData(form);
            const params = new URLSearchParams(formData);
            url = `{{ route('apotek.index') }}?` + params.toString();
        }

        fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContainer = doc.getElementById('apotek-table-container');

                if (newContainer && tableContainer) {
                    tableContainer.innerHTML = newContainer.innerHTML;
                    window.history.replaceState({}, '', url);
                    bindPagination();
                }
            })
            .catch(err => console.error('Apotek live search error:', err))
            .finally(() => {
                if (spinner) spinner.classList.add('hidden');
            });
    }

    function bindPagination() {
        if (!tableContainer) return;
        tableContainer.querySelectorAll('a.page-link, nav[role="navigation"] a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                performLiveSearch(this.getAttribute('href'));
            });
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                performLiveSearch();
            }, 300);
        });
    }

    bindPagination();
});
</script>
@endpush
@endsection
