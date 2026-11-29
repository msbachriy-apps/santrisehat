@extends('layouts.app')

@section('title', 'Manajemen Persuratan Medis')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Kasir &amp; Dokumen</span>
                <span>/</span>
                <span class="text-blue-600 font-medium">Surat Sakit &amp; Rujukan</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Persuratan Medis Santri</h1>
            <p class="text-sm text-slate-500 mt-1">Penerbitan surat rekomendasi izin pulang karena sakit dan surat rujukan ke rumah sakit.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('surat.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Buat Surat Baru
            </a>
        </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-5">
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Izin Pulang (Sakit)</p>
                    <h3 class="text-2xl font-extrabold text-blue-600 mt-1">{{ number_format($totalPulang, 0, ',', '.') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">Rekomendasi istirahat</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Rujukan Faskes</p>
                    <h3 class="text-2xl font-extrabold text-amber-600 mt-1">{{ number_format($totalRujuk, 0, ',', '.') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">Rujukan RS lanjutan</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Menunggu ACC</p>
                    <h3 class="text-2xl font-extrabold text-rose-600 mt-1">{{ number_format($totalDraft, 0, ',', '.') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">Status Draft / Antrean</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Resmi Disetujui</p>
                    <h3 class="text-2xl font-extrabold text-emerald-600 mt-1">{{ number_format($totalDisetujui, 0, ',', '.') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">Telah di-ACC & siap cetak</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
        <form method="GET" action="{{ route('surat.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div>
                <label for="q" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Cari Nomor / Santri</label>
                <div class="relative">
                    <input type="text" id="q" name="q" value="{{ $searchQuery ?? '' }}" autocomplete="off" placeholder="Nomor Surat, RM, atau Nama..." 
                           class="w-full pl-9 pr-9 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <div id="surat-search-spinner" class="hidden absolute right-3 top-2.5">
                        <svg class="animate-spin h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div>
                <label for="jenis_surat" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Jenis Dokumen</label>
                <select id="jenis_surat" name="jenis_surat" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Jenis Surat</option>
                    <option value="PULANG" {{ ($jenisSuratFilter ?? '') === 'PULANG' ? 'selected' : '' }}>Surat Izin Pulang / Sakit</option>
                    <option value="RUJUK" {{ ($jenisSuratFilter ?? '') === 'RUJUK' ? 'selected' : '' }}>Surat Rujukan Medis</option>
                </select>
            </div>

            <div>
                <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Status Persetujuan</label>
                <select id="status" name="status" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Status</option>
                    <option value="DRAFT" {{ ($statusFilter ?? '') === 'DRAFT' ? 'selected' : '' }}>Draft (Menunggu ACC)</option>
                    <option value="DISETUJUI" {{ ($statusFilter ?? '') === 'DISETUJUI' ? 'selected' : '' }}>Disetujui (ACC)</option>
                    <option value="DICETAK" {{ ($statusFilter ?? '') === 'DICETAK' ? 'selected' : '' }}>Dicetak</option>
                    <option value="BATAL" {{ ($statusFilter ?? '') === 'BATAL' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    Filter Surat
                </button>
                @if(!empty($searchQuery) || !empty($jenisSuratFilter) || !empty($statusFilter))
                <a href="{{ route('surat.index') }}" class="px-3 py-2 text-sm font-medium text-slate-600 bg-slate-100 rounded-lg hover:bg-slate-200 transition">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Letter Listing Table -->
    <div id="surat-table-container" class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-800">Daftar Arsip Surat Medis</h2>
            <span class="text-xs text-slate-500">Total {{ $suratList->total() }} surat diterbitkan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100/75 border-b border-slate-200 text-slate-600 uppercase tracking-wider font-semibold">
                        <th class="py-3 px-4 w-px whitespace-nowrap">No. Surat / Tanggal</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Jenis Surat</th>
                        <th class="py-3 px-4 min-w-[180px]">Pasien Santri</th>
                        <th class="py-3 px-4 min-w-[200px]">Diagnosa / Keterangan</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Petugas / Dokter</th>
                        <th class="py-3 px-4 w-px text-center whitespace-nowrap">Status</th>
                        <th class="py-3 px-4 w-px text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($suratList as $surat)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3 px-4 whitespace-nowrap">
                            <span class="font-bold text-slate-900 block font-mono">{{ $surat->no_surat }}</span>
                            <span class="text-[11px] text-slate-400">{{ $surat->tanggal_surat ? \Carbon\Carbon::parse($surat->tanggal_surat)->format('d/m/Y') : '-' }}</span>
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap">
                            @if($surat->jenis_surat === 'PULANG')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800">
                                    IZIN PULANG
                                </span>
                                @if($surat->lama_hari)
                                <span class="block text-[10px] text-slate-500 mt-0.5">{{ $surat->lama_hari }} Hari Istirahat</span>
                                @endif
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-800">
                                    RUJUKAN RS
                                </span>
                                <span class="block text-[10px] text-slate-500 mt-0.5 truncate max-w-[140px]" title="{{ $surat->tujuan_rujukan }}">{{ $surat->tujuan_rujukan ?? '-' }}</span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            @if($surat->santri)
                                <div class="font-semibold text-slate-900">{{ $surat->santri->nama }}</div>
                                <div class="text-[11px] text-slate-500">RM: {{ $surat->santri->no_rm ?? '-' }} | {{ $surat->santri->asrama ?? '-' }}</div>
                            @else
                                <span class="text-slate-400 italic">Santri tidak terhubung</span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-medium text-slate-800">{{ $surat->diagnosis ?: 'Gangguan Kesehatan' }}</div>
                            @if($surat->nama_penanggung_jawab)
                            <div class="text-[11px] text-slate-400">Wali: {{ $surat->nama_penanggung_jawab }} {{ $surat->no_wa ? '(' . $surat->no_wa . ')' : '' }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-[11px] whitespace-nowrap">
                            <div>{{ $surat->pembuat->nama_lengkap ?? 'Petugas' }}</div>
                            @if($surat->penyetuju)
                            <div class="text-[10px] text-emerald-600">ACC: {{ $surat->penyetuju->nama_lengkap }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            @if($surat->status === 'DISETUJUI' || $surat->status === 'DICETAK')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800">
                                    DISETUJUI
                                </span>
                            @elseif($surat->status === 'DRAFT')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">
                                    DRAFT
                                </span>
                            @elseif($surat->status === 'BATAL')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-800">
                                    DIBATALKAN
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700">
                                    {{ $surat->status }}
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('surat.show', $surat->id_surat) }}" class="inline-flex items-center px-2.5 py-1 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-md transition" title="Lihat detail surat">
                                    Detail
                                </a>

                                <a href="{{ route('surat.cetak', $surat->id_surat) }}" target="_blank" class="inline-flex items-center px-2.5 py-1 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-md transition shadow-sm" title="Cetak Surat Resmi">
                                    Cetak
                                </a>



                                @if($surat->status !== 'BATAL')
                                <form action="{{ route('surat.batal', $surat->id_surat) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan surat {{ $surat->no_surat }}?');">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center px-2.5 py-1 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-md transition shadow-sm" title="Batalkan Surat">
                                        Batalkan
                                    </button>
                                </form>
                                @else
                                <button type="button" disabled class="inline-flex items-center px-2.5 py-1 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-md cursor-not-allowed opacity-60" title="Surat sudah dibatalkan">
                                    Batalkan
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400">
                            <svg class="w-10 h-10 mx-auto mb-2 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                            Belum ada dokumen surat yang sesuai dengan kriteria filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($suratList->hasPages())
        <div class="p-4 border-t border-slate-200 bg-slate-50">
            {{ $suratList->links() }}
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('q');
    const jenisSelect = document.getElementById('jenis_surat');
    const statusSelect = document.getElementById('status');
    const spinner = document.getElementById('surat-search-spinner');
    const tableContainer = document.getElementById('surat-table-container');
    const form = searchInput ? searchInput.closest('form') : null;
    let debounceTimer = null;
    let abortController = null;

    function performLiveSearch(customUrl = null) {
        if (abortController) abortController.abort();
        abortController = new AbortController();

        if (spinner) spinner.classList.remove('hidden');

        let url = customUrl;
        if (!url && form) {
            const formData = new FormData(form);
            const params = new URLSearchParams(formData);
            url = `{{ route('surat.index') }}?` + params.toString();
        }

        if (!url) return;

        fetch(url, { 
            credentials: 'same-origin', 
            headers: { 
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html'
            },
            signal: abortController.signal
        })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.text();
            })
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContainer = doc.getElementById('surat-table-container');

                if (newContainer && tableContainer) {
                    tableContainer.innerHTML = newContainer.innerHTML;
                    window.history.replaceState({}, '', url);
                    bindPagination();
                }
            })
            .catch(err => {
                if (err.name !== 'AbortError') {
                    console.error('Surat live search error:', err);
                }
            })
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

    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            clearTimeout(debounceTimer);
            performLiveSearch();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                performLiveSearch();
            }, 250);
        });
    }

    if (jenisSelect) jenisSelect.addEventListener('change', () => {
        clearTimeout(debounceTimer);
        performLiveSearch();
    });

    if (statusSelect) statusSelect.addEventListener('change', () => {
        clearTimeout(debounceTimer);
        performLiveSearch();
    });

    bindPagination();
});
</script>
@endpush
@endsection
