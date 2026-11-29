@extends('layouts.app')

@section('title', 'Rekam Medis Santri (EMR)')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Pelayanan Klinis</span>
                <span>/</span>
                <span class="text-blue-600 font-medium">Rekam Medis (EMR)</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Rekam Medis Elektronik (EMR)</h1>
            <p class="text-sm text-slate-500 mt-1">Pusat penelusuran riwayat kesehatan terpadu, diagnosis historis, dan rekam kunjungan santri.</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Penyimpanan EMR Terpusat
            </span>
        </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-5">
        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Santri Terdaftar RM</p>
                    <h3 class="text-2xl font-extrabold text-blue-600 mt-1">{{ number_format($totalSantriRM, 0, ',', '.') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">Santri dengan Nomor RM</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Kunjungan Poli</p>
                    <h3 class="text-2xl font-extrabold text-emerald-600 mt-1">{{ number_format($totalPemeriksaan, 0, ',', '.') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">Pemeriksaan historis</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kunjungan Bulan Ini</p>
                    <h3 class="text-2xl font-extrabold text-indigo-600 mt-1">{{ number_format($kunjunganBulanIni, 0, ',', '.') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">Aktivitas bulan berjalan</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Pasien Inap</p>
                    <h3 class="text-2xl font-extrabold text-amber-600 mt-1">{{ number_format($totalRawatInap, 0, ',', '.') }}</h3>
                    <p class="text-xs text-slate-500 mt-1">Riwayat rawat inap</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Controls -->
    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
        <form method="GET" action="{{ route('rekam-medis.index') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div class="md:col-span-2">
                <label for="q" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Cari Rekam Medis Santri (Live)</label>
                <div class="relative">
                    <input type="text" id="q" name="q" value="{{ $searchQuery ?? '' }}" autocomplete="off" placeholder="Ketik No. RM, NIS, atau Nama Santri..." 
                           class="w-full pl-9 pr-9 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <div id="emr-search-spinner" class="hidden absolute right-3 top-2.5">
                        <svg class="animate-spin h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div>
                <label for="asrama" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Filter Asrama</label>
                <div class="flex items-center gap-2">
                    <select id="asrama" name="asrama" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Asrama</option>
                        @foreach($asramaList as $asr)
                            <option value="{{ $asr }}" {{ ($asramaFilter ?? '') === $asr ? 'selected' : '' }}>{{ $asr }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                        Cari
                    </button>
                    @if(!empty($searchQuery) || !empty($asramaFilter))
                    <a href="{{ route('rekam-medis.index') }}" class="px-3 py-2 text-sm font-medium text-slate-600 bg-slate-100 rounded-lg hover:bg-slate-200 transition">Reset</a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- Patients EMR Table -->
    <div id="rekam-medis-table-container" class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden relative">
        <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-800">Direktori Rekam Medis Santri</h2>
            <span class="text-xs text-slate-500">Ditemukan {{ $santris->total() }} santri</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100/75 border-b border-slate-200 text-slate-600 uppercase tracking-wider font-semibold">
                        <th class="py-3 px-4 w-px whitespace-nowrap">No. RM</th>
                        <th class="py-3 px-4 min-w-[200px]">Nama Lengkap &amp; NIS</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Asrama / Kamar</th>
                        <th class="py-3 px-4 min-w-[180px]">Riwayat Kunjungan Terakhir</th>
                        <th class="py-3 px-4 w-px text-center whitespace-nowrap">Statistik Medis</th>
                        <th class="py-3 px-4 w-px text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($santris as $santri)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3 px-4 font-mono font-bold text-blue-600 whitespace-nowrap">
                            {{ $santri->no_rm ?: '-' }}
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-bold text-slate-900 text-sm">{{ $santri->nama }}</div>
                            <div class="text-[11px] text-slate-500">NIS: {{ $santri->no_induk ?? '-' }} | {{ $santri->jenis_kelamin_teks }}</div>
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap">
                            <div>{{ $santri->asrama ?? '-' }}</div>
                            <div class="text-[11px] text-slate-400">Kamar {{ $santri->kamar ?? '-' }} | Kelas {{ $santri->kelas ?? '-' }}</div>
                        </td>
                        <td class="py-3 px-4">
                            @if($santri->pemeriksaans && $santri->pemeriksaans->isNotEmpty())
                                @php $last = $santri->pemeriksaans->first(); @endphp
                                <div class="font-medium text-slate-800">{{ $last->penyakit->nama_penyakit ?? ($last->diagnosa ?: 'Pemeriksaan Umum') }}</div>
                                <div class="text-[10px] text-slate-400">{{ $last->tanggal_pemeriksaan ? \Carbon\Carbon::parse($last->tanggal_pemeriksaan)->format('d/m/Y H:i') : '-' }}</div>
                            @else
                                <span class="text-slate-400 italic">Belum ada kunjungan</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-100 text-blue-800" title="Total Pemeriksaan">
                                    {{ $santri->pemeriksaans_count }} Poli
                                </span>
                                @if($santri->rawat_inaps_count > 0)
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800" title="Total Rawat Inap">
                                    {{ $santri->rawat_inaps_count }} Inap
                                </span>
                                @endif
                                @if($santri->surats_count > 0)
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700" title="Total Surat Medis">
                                    {{ $santri->surats_count }} Surat
                                </span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-4 text-center whitespace-nowrap space-x-1">
                            <a href="{{ route('rekam-medis.show', $santri->id_santri) }}" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                </svg>
                                Buka EMR
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-slate-400">
                            <svg class="w-10 h-10 mx-auto mb-2 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Tidak ada data rekam medis santri yang cocok dengan kueri pencarian.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($santris->hasPages())
        <div class="p-4 border-t border-slate-200 bg-slate-50">
            {{ $santris->links() }}
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.querySelector('form[action="{{ route('rekam-medis.index') }}"]');
    const qInput = document.getElementById('q');
    const asramaSelect = document.getElementById('asrama');
    const spinner = document.getElementById('emr-search-spinner');
    const tableContainer = document.getElementById('rekam-medis-table-container');

    if (!filterForm || !tableContainer) return;

    let debounceTimer = null;
    let abortController = null;

    function doSearch() {
        if (abortController) abortController.abort();
        abortController = new AbortController();

        if (spinner) spinner.classList.remove('hidden');

        const formData = new FormData(filterForm);
        const params = new URLSearchParams(formData);
        const url = `${filterForm.action}?${params.toString()}`;

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: abortController.signal
        })
        .then(res => res.text())
        .then(html => {
            if (spinner) spinner.classList.add('hidden');
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newTable = doc.getElementById('rekam-medis-table-container');
            if (newTable) {
                tableContainer.innerHTML = newTable.innerHTML;
            }
            window.history.replaceState({}, '', url);
        })
        .catch(err => {
            if (err.name !== 'AbortError') {
                if (spinner) spinner.classList.add('hidden');
            }
        });
    }

    qInput?.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(doSearch, 250);
    });

    asramaSelect?.addEventListener('change', function() {
        clearTimeout(debounceTimer);
        doSearch();
    });

    filterForm.addEventListener('submit', function(e) {
        e.preventDefault();
        clearTimeout(debounceTimer);
        doSearch();
    });

    tableContainer.addEventListener('click', function(e) {
        const link = e.target.closest('a');
        if (link && link.href && link.closest('nav, .pagination')) {
            e.preventDefault();
            if (spinner) spinner.classList.remove('hidden');
            fetch(link.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.text())
            .then(html => {
                if (spinner) spinner.classList.add('hidden');
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newTable = doc.getElementById('rekam-medis-table-container');
                if (newTable) {
                    tableContainer.innerHTML = newTable.innerHTML;
                }
                window.history.replaceState({}, '', link.href);
            })
            .catch(() => {
                if (spinner) spinner.classList.add('hidden');
            });
        }
    });
});
</script>
@endpush
@endsection
