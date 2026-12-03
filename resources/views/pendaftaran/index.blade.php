@extends('layouts.app')

@section('title', 'Pendaftaran Pasien & Manajemen Antrean')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Pelayanan Klinis</span>
                <span>/</span>
                <span class="text-blue-600 font-medium">Pendaftaran Pasien</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Antrean &amp; Registrasi Pasien</h1>
            <p class="text-sm text-slate-500 mt-1">Pantau antrean aktif klinik, registrasi santri berobat, dan cetak struk nomor antrean harian</p>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 sm:gap-2.5">
            <a href="{{ route('pendaftaran.history') }}" class="inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3.5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 hover:text-slate-900 border border-slate-200 text-[11px] sm:text-xs font-semibold rounded-xl shadow-2xs hover:shadow-xs transition-all cursor-pointer text-center" title="Lihat Rekam Jejak Seluruh Pendaftaran Pasien">
                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="truncate sm:hidden">History</span>
                <span class="hidden sm:inline truncate">History Seluruh Pendaftaran</span>
            </a>
            <button type="button" onclick="bukaModalPendaftaran()" class="inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-[11px] sm:text-xs font-semibold rounded-xl shadow-sm shadow-blue-500/20 transition-all cursor-pointer text-center">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span class="truncate">Pasien Baru</span>
            </button>
        </div>
    </div>

    <!-- Stat Cards (Today's Queue) -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Total Hari Ini</p>
            <h3 class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($totalHariIni) }}</h3>
            <p class="text-[10px] text-slate-400 mt-0.5">{{ \Carbon\Carbon::parse($activeDate)->translatedFormat('d F Y') }}</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wider text-amber-600">Menunggu Periksa</p>
            <h3 class="text-2xl font-extrabold text-amber-700 mt-1">{{ number_format($totalMenungguPemeriksaan) }}</h3>
            <span class="text-[10px] text-amber-700 font-medium mt-0.5 inline-flex items-center gap-1.5">
                <span>Antrean aktif poli</span>
            </span>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wider text-rose-600">Rawat Inap</p>
            <h3 class="text-2xl font-extrabold text-rose-700 mt-1">{{ number_format($totalMenungguRawatInap) }}</h3>
            <span class="text-[10px] text-slate-400 mt-0.5">Admisi bangsal</span>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wider text-emerald-600">Selesai</p>
            <h3 class="text-2xl font-extrabold text-emerald-700 mt-1">{{ number_format($totalSelesai) }}</h3>
            <span class="text-[10px] text-emerald-600 font-medium mt-0.5">Layanan tuntas</span>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Batal</p>
            <h3 class="text-2xl font-extrabold text-slate-600 mt-1">{{ number_format($totalBatal) }}</h3>
            <span class="text-[10px] text-slate-400 mt-0.5">Dibatalkan</span>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <form method="GET" action="{{ route('pendaftaran.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <!-- Search Keyword -->
            <div class="md:col-span-4">
                <label for="keyword" class="block text-xs font-semibold text-slate-700 mb-1">Cari Pasien / No Antrean</label>
                <div class="relative">
                    <input type="text" name="keyword" id="keyword" value="{{ request('keyword') }}" autocomplete="off" placeholder="Cari nama, No. RM, A-001, REG-..." class="w-full pl-9 pr-9 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <div id="pendaftaran-search-spinner" class="hidden absolute right-3 top-2.5">
                        <svg class="animate-spin h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Tanggal Filter -->
            <div class="md:col-span-2">
                <label for="tanggal" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
                <input type="date" name="tanggal" id="tanggal" value="{{ request('tanggal', $activeDate) }}" class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
            </div>

            <!-- Pelayanan Filter -->
            <div class="md:col-span-2">
                <label for="jenis" class="block text-xs font-semibold text-slate-700 mb-1">Layanan</label>
                <select name="jenis" id="jenis" class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <option value="">Semua Layanan</option>
                    <option value="RAWAT_JALAN" {{ request('jenis') == 'RAWAT_JALAN' ? 'selected' : '' }}>Rawat Jalan (Poli)</option>
                    <option value="RAWAT_INAP" {{ request('jenis') == 'RAWAT_INAP' ? 'selected' : '' }}>Rawat Inap</option>
                </select>
            </div>

            <!-- Status Filter -->
            <div class="md:col-span-2">
                <label for="status" class="block text-xs font-semibold text-slate-700 mb-1">Status Antrean</label>
                <select name="status" id="status" class="w-full py-2 px-3 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <option value="">Semua Status</option>
                    <option value="MENUNGGU_PEMERIKSAAN" {{ request('status') == 'MENUNGGU_PEMERIKSAAN' ? 'selected' : '' }}>Menunggu Periksa</option>
                    <option value="MENUNGGU_RAWAT_INAP" {{ request('status') == 'MENUNGGU_RAWAT_INAP' ? 'selected' : '' }}>Menunggu Rawat Inap</option>
                    <option value="MENUNGGU_PEMBAYARAN" {{ request('status') == 'MENUNGGU_PEMBAYARAN' ? 'selected' : '' }}>Menunggu Pembayaran</option>
                    <option value="MENUNGGU_OBAT" {{ request('status') == 'MENUNGGU_OBAT' ? 'selected' : '' }}>Menunggu Obat</option>
                    <option value="SELESAI" {{ request('status') == 'SELESAI' ? 'selected' : '' }}>Selesai</option>
                    <option value="BATAL" {{ request('status') == 'BATAL' ? 'selected' : '' }}>Batal</option>
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-all text-center">
                    Filter
                </button>
                <a href="{{ route('pendaftaran.index') }}" class="p-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-medium rounded-lg transition-all" title="Reset Hari Ini">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                </a>
            </div>
        </form>
    </div>

    <!-- Data Table Container -->
    <div id="pendaftaran-table-container" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-700 text-[11px] font-semibold uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3 px-4 w-px text-center whitespace-nowrap">No. Antrean</th>
                        <th class="py-3 px-4 min-w-[200px]">Nama Pasien &amp; No. RM</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Waktu Daftar</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Layanan</th>
                        <th class="py-3 px-4 min-w-[180px]">Keluhan Awal</th>
                        <th class="py-3 px-4 w-px text-center whitespace-nowrap">Status</th>
                        <th class="py-3 px-4 w-px text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-xs text-slate-700">
                    @forelse($pendaftarans as $item)
                    <tr class="hover:bg-slate-50/75 transition-colors">
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-black {{ str_starts_with($item->nomor_antrean ?? '', 'B') ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-blue-100 text-blue-800 border border-blue-200' }}">
                                {{ $item->nomor_antrean ?? '-' }}
                            </span>
                            <div class="text-[10px] text-slate-400 font-mono mt-0.5">{{ $item->no_pendaftaran }}</div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-bold text-slate-900">
                                {{ $item->santri?->nama ?? 'Santri Tidak Ditemukan' }}
                            </div>
                            <div class="flex items-center gap-2 mt-0.5 text-[11px] text-slate-400">
                                <span>RM: {{ $item->santri?->no_rm ?: '-' }}</span>
                                <span>&bull;</span>
                                <span>{{ $item->santri?->asrama ?: 'Tanpa Asrama' }}</span>
                            </div>
                        </td>
                        <td class="py-3 px-4 text-slate-600 whitespace-nowrap">
                            <div class="font-medium text-slate-800">{{ \Carbon\Carbon::parse($item->tanggal_daftar)->translatedFormat('d M Y') }}</div>
                            <div class="text-[11px] text-slate-400">{{ substr((string)$item->jam_daftar, 0, 5) }} WIB</div>
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap">
                            @if($item->jenis_pelayanan === 'RAWAT_INAP')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                    Rawat Inap
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                    Rawat Jalan
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-slate-600">
                            <span class="truncate block max-w-xs">{{ $item->keluhan_awal ?: '-' }}</span>
                        </td>
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            @php
                                $statusStr = (string)$item->status;
                                $badgeClass = match($statusStr) {
                                    'MENUNGGU_PEMERIKSAAN' => 'bg-amber-100 text-amber-800 border-amber-200',
                                    'MENUNGGU_RAWAT_INAP'  => 'bg-rose-100 text-rose-800 border-rose-200',
                                    'DIRAWAT'              => 'bg-purple-100 text-purple-800 border-purple-200',
                                    'MENUNGGU_PEMBAYARAN'  => 'bg-cyan-100 text-cyan-800 border-cyan-200',
                                    'MENUNGGU_OBAT'        => 'bg-blue-100 text-blue-800 border-blue-200',
                                    'SELESAI'              => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                    'BATAL'                => 'bg-slate-100 text-slate-500 border-slate-200',
                                    'BATAL_KEDALUWARSA'    => 'bg-rose-50 text-rose-600 border-rose-200',
                                    default                => 'bg-slate-100 text-slate-600 border-slate-200'
                                };
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $badgeClass }}">
                                {{ str_replace('_', ' ', $statusStr) }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <!-- Tombol Panggil Pasien -->
                                @if(!in_array($item->status, ['SELESAI', 'BATAL', 'BATAL_KEDALUWARSA']))
                                <button type="button" 
                                    class="btn-panggil-antrean p-1.5 text-blue-600 hover:bg-blue-50 hover:text-blue-700 rounded-lg transition-all cursor-pointer inline-flex items-center gap-1"
                                    data-id="{{ $item->id_pendaftaran }}"
                                    data-nomor="{{ $item->nomor_antrean }}"
                                    data-nama="{{ $item->santri?->nama ?? 'Santri' }}"
                                    data-tujuan="{{ $item->jenis_pelayanan === 'RAWAT_INAP' ? 'Ruang Rawat Inap' : 'Ruang Pemeriksaan' }}"
                                    data-url="{{ route('pendaftaran.panggil', $item->id_pendaftaran) }}"
                                    title="Panggil Antrean (Pengeras Suara)">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                                    </svg>
                                    <span class="btn-text sr-only">Panggil</span>
                                </button>
                                @endif

                                <!-- Cetak Karcis Antrean -->
                                <a href="{{ route('pendaftaran.cetak', $item->id_pendaftaran) }}" target="_blank" class="p-1.5 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-all" title="Cetak Karcis Antrean">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                    </svg>
                                </a>

                                <!-- Detail -->
                                <a href="{{ route('pendaftaran.show', $item->id_pendaftaran) }}" class="p-1.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition-all" title="Detail Registrasi">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>

                                <!-- Batalkan Antrean -->
                                @if(!in_array($item->status, ['SELESAI', 'BATAL']))
                                <form action="{{ route('pendaftaran.batal', $item->id_pendaftaran) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan antrean {{ $item->nomor_antrean }}?');">
                                    @csrf
                                    <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" title="Batalkan Antrean">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <p class="font-semibold text-slate-600">Tidak ada antrean pendaftaran pada filter ini</p>
                            <p class="text-xs text-slate-400 mt-1">Silakan sesuaikan tanggal atau tambahkan antrean baru.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pendaftarans->hasPages())
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
            {{ $pendaftarans->links() }}
        </div>
        @endif
    </div>

</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const keywordInput = document.getElementById('keyword');
        const tanggalInput = document.getElementById('tanggal');
        const jenisSelect = document.getElementById('jenis');
        const statusSelect = document.getElementById('status');
        const spinner = document.getElementById('pendaftaran-search-spinner');
        const tableContainer = document.getElementById('pendaftaran-table-container');
        let debounceTimer;

        function performPendaftaranLiveSearch(customUrl = null) {
            if (spinner) spinner.classList.remove('hidden');

            let url = customUrl;
            if (!url) {
                const params = new URLSearchParams();
                if (keywordInput && keywordInput.value.trim() !== '') params.set('keyword', keywordInput.value.trim());
                if (tanggalInput && tanggalInput.value.trim() !== '') params.set('tanggal', tanggalInput.value.trim());
                if (jenisSelect && jenisSelect.value !== '') params.set('jenis', jenisSelect.value);
                if (statusSelect && statusSelect.value !== '') params.set('status', statusSelect.value);
                url = `{{ route('pendaftaran.index') }}?` + params.toString();
            }

            fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(res => res.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newContainer = doc.getElementById('pendaftaran-table-container');

                    if (newContainer && tableContainer) {
                        tableContainer.innerHTML = newContainer.innerHTML;
                        window.history.replaceState({}, '', url);
                        bindPaginationEvents();
                    }
                })
                .catch(err => console.error('Pendaftaran Live search error:', err))
                .finally(() => {
                    if (spinner) spinner.classList.add('hidden');
                });
        }

        function bindPaginationEvents() {
            if (!tableContainer) return;
            const paginationLinks = tableContainer.querySelectorAll('a.page-link, nav[role="navigation"] a');
            paginationLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    performPendaftaranLiveSearch(this.getAttribute('href'));
                });
            });
        }

        if (keywordInput) {
            keywordInput.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    performPendaftaranLiveSearch();
                }, 300);
            });
        }

        if (tanggalInput) {
            tanggalInput.addEventListener('change', () => performPendaftaranLiveSearch());
        }
        if (jenisSelect) {
            jenisSelect.addEventListener('change', () => performPendaftaranLiveSearch());
        }
        if (statusSelect) {
            statusSelect.addEventListener('change', () => performPendaftaranLiveSearch());
        }

        bindPaginationEvents();
    });
</script>

<!-- Script Scanner Library -->
<script src="{{ asset('assets/js/html5-qrcode.min.js') }}"></script>
<script>
    if (typeof Html5Qrcode === 'undefined') {
        document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"><\/script>');
    }
</script>

<style>
    /* Autofokus Reticle & Animation untuk Modal Scanner */
    #modalQrScanner .scanner-autofocus-box {
        position: absolute;
        top: 50%;
        left: 50%;
        width: 76px;
        height: 76px;
        margin-top: -38px;
        margin-left: -38px;
        border: 2px dashed rgba(16, 185, 129, 0.7);
        border-radius: 12px;
        pointer-events: none;
        transition: all 0.25s ease;
        transform: scale(1);
        opacity: 0.7;
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10;
    }
    #modalQrScanner .scanner-autofocus-box::before {
        content: '';
        width: 8px;
        height: 8px;
        background: #10b981;
        border-radius: 50%;
        box-shadow: 0 0 10px #10b981;
    }
    #modalQrScanner .scanner-autofocus-box.focused {
        border-color: #10b981;
        border-style: solid;
        box-shadow: 0 0 18px rgba(16, 185, 129, 0.5);
    }
    @keyframes focusPulseModal {
        0% { transform: scale(1.35); opacity: 0.2; border-color: #3b82f6; }
        50% { transform: scale(0.92); opacity: 1; border-color: #10b981; }
        100% { transform: scale(1); opacity: 0.85; border-color: #10b981; }
    }
    #modalQrScanner .scanner-autofocus-box.pulsing {
        animation: focusPulseModal 0.7s ease-out forwards;
    }
    #modalScannerReader {
        position: relative;
        width: 100%;
        aspect-ratio: 16 / 9;
        overflow: hidden;
    }
    #modalScannerReader > div {
        width: 100% !important;
        height: 100% !important;
    }
    #modalScannerReader video {
        position: absolute !important;
        inset: 0 !important;
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        border-radius: 0.75rem;
    }
    #modalScannerReader #qr-shaded-region {
        display: none !important;
    }
    @media (max-width: 767px) {
        #modalQrScanner {
            align-items: center !important;
        }
    }
</style>

<script>
    /* ── LOGIKA MODAL PENDAFTARAN PASIEN BARU ── */
    let currentSantriStatusHariIni = null;
    let currentSantriResults = [];
    let currentSantriIndex = -1;

    function bukaModalPendaftaran() {
        const modal = document.getElementById('modalDaftarPasienBaru');
        if (modal) {
            modal.classList.remove('hidden');
            const searchInput = document.getElementById('search-santri-input');
            const hiddenId = document.getElementById('selected_id_santri');
            if (searchInput && (!hiddenId || !hiddenId.value) && window.innerWidth >= 768) {
                setTimeout(() => searchInput.focus(), 150);
            }
        }
    }

    function tutupModalPendaftaran() {
        const modal = document.getElementById('modalDaftarPasienBaru');
        if (modal) modal.classList.add('hidden');
    }

    function updateServiceSelection(type) {
        const cardRJ = document.getElementById('card-service-rj');
        const cardRI = document.getElementById('card-service-ri');

        if (type === 'RAWAT_INAP') {
            if (cardRI) {
                cardRI.classList.remove('border-slate-200', 'bg-white');
                cardRI.classList.add('border-rose-600', 'bg-rose-50/40');
            }
            if (cardRJ) {
                cardRJ.classList.remove('border-blue-600', 'bg-blue-50/40');
                cardRJ.classList.add('border-slate-200', 'bg-white');
            }

            if (currentSantriStatusHariIni && currentSantriStatusHariIni.is_rawat_jalan_aktif) {
                const inputKonfirmasi = document.getElementById('konfirmasi_alih_layanan');
                if (inputKonfirmasi && inputKonfirmasi.value !== '1') {
                    bukaModalAlihLayanan(currentSantriStatusHariIni);
                }
            }
        } else {
            if (cardRJ) {
                cardRJ.classList.remove('border-slate-200', 'bg-white');
                cardRJ.classList.add('border-blue-600', 'bg-blue-50/40');
            }
            if (cardRI) {
                cardRI.classList.remove('border-rose-600', 'bg-rose-50/40');
                cardRI.classList.add('border-slate-200', 'bg-white');
            }
        }
    }

    function bukaModalAlihLayanan(statusData) {
        const modal = document.getElementById('modal-alih-layanan');
        const pesan = document.getElementById('pesan-modal-alih');
        if (pesan && statusData && statusData.rawat_jalan) {
            pesan.innerHTML = `Santri ini sedang terdaftar di Rawat Jalan (Antrean: <strong>#${escapeHtml(statusData.rawat_jalan.nomor_antrean)}</strong> - Status: <strong>${escapeHtml(statusData.rawat_jalan.status_label)}</strong>). Lanjutkan untuk mengalihkan ke Rawat Inap?`;
        }
        if (modal) modal.classList.remove('hidden');
    }

    function konfirmasiAlihLayanan() {
        const inputKonfirmasi = document.getElementById('konfirmasi_alih_layanan');
        const bannerAlih = document.getElementById('banner-alih-layanan-terkonfirmasi');
        const modal = document.getElementById('modal-alih-layanan');
        if (inputKonfirmasi) inputKonfirmasi.value = '1';
        if (bannerAlih) bannerAlih.classList.remove('hidden');
        if (modal) modal.classList.add('hidden');
    }

    function batalAlihLayanan() {
        const modal = document.getElementById('modal-alih-layanan');
        const radioRJ = document.querySelector('#modalDaftarPasienBaru input[name="jenis_pelayanan"][value="RAWAT_JALAN"]');
        if (modal) modal.classList.add('hidden');
        if (radioRJ) {
            radioRJ.checked = true;
            updateServiceSelection('RAWAT_JALAN');
        }
    }

    function checkSantriStatusHariIni(idSantri) {
        const alertRi = document.getElementById('alert-rawat-inap-aktif');
        const pesanRi = document.getElementById('pesan-rawat-inap-aktif');
        const cardRJ = document.getElementById('card-service-rj');
        const radioRJ = document.querySelector('#modalDaftarPasienBaru input[name="jenis_pelayanan"][value="RAWAT_JALAN"]');
        const btnSubmit = document.getElementById('btn-submit-pendaftaran');
        const bannerAlih = document.getElementById('banner-alih-layanan-terkonfirmasi');
        const inputKonfirmasi = document.getElementById('konfirmasi_alih_layanan');

        if (inputKonfirmasi) inputKonfirmasi.value = '0';
        if (bannerAlih) bannerAlih.classList.add('hidden');

        fetch(`/api/santri/${encodeURIComponent(idSantri)}/status-hari-ini`)
            .then(res => res.json())
            .then(data => {
                currentSantriStatusHariIni = data;
                if (data.is_rawat_inap_aktif) {
                    if (pesanRi) {
                        pesanRi.innerText = data.message || `Santri masih berstatus pasien aktif di Rawat Inap (Kamar: ${data.rawat_inap?.kamar} - Bed: ${data.rawat_inap?.tempat_tidur}). Selesaikan proses rawat inap terlebih dahulu.`;
                    }
                    if (alertRi) alertRi.classList.remove('hidden');
                    if (cardRJ) cardRJ.classList.add('opacity-50', 'pointer-events-none');
                    if (radioRJ) radioRJ.disabled = true;
                    if (btnSubmit) {
                        btnSubmit.disabled = true;
                        btnSubmit.classList.add('opacity-50', 'cursor-not-allowed');
                    }
                } else {
                    if (alertRi) alertRi.classList.add('hidden');
                    if (cardRJ) cardRJ.classList.remove('opacity-50', 'pointer-events-none');
                    if (radioRJ) radioRJ.disabled = false;
                    if (btnSubmit) {
                        btnSubmit.disabled = false;
                        btnSubmit.classList.remove('opacity-50', 'cursor-not-allowed');
                    }

                    const selectedService = document.querySelector('#modalDaftarPasienBaru input[name="jenis_pelayanan"]:checked')?.value;
                    if (data.is_rawat_jalan_aktif && selectedService === 'RAWAT_INAP') {
                        bukaModalAlihLayanan(data);
                    }
                }
            })
            .catch(() => {
                currentSantriStatusHariIni = null;
            });
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function renderSantriDropdown(data) {
        const dropdown = document.getElementById('santri-dropdown');
        currentSantriResults = data || [];
        currentSantriIndex = currentSantriResults.length > 0 ? 0 : -1;

        if (!currentSantriResults || currentSantriResults.length === 0) {
            dropdown.innerHTML = '<div class="p-3 text-xs text-slate-400 text-center italic">Santri tidak ditemukan</div>';
            dropdown.classList.remove('hidden');
            return;
        }

        let html = '';
        currentSantriResults.forEach((item, idx) => {
            const isFirst = (idx === 0);
            const isNonAktif = item.status && item.status !== 'AKTIF';
            const statusBadgeHtml = isNonAktif 
                ? `<span class="text-[10px] px-2 py-0.5 rounded-full font-bold bg-amber-100 text-amber-800 border border-amber-300 flex-shrink-0">Status: ${escapeHtml(item.status)}</span>`
                : '';
            html += `
                <div class="santri-item p-3 ${isFirst ? 'bg-blue-50/70 border-l-4 border-l-blue-600' : 'hover:bg-slate-50 border-l-4 border-l-transparent'} cursor-pointer transition-colors"
                     data-index="${idx}"
                     onmousedown="selectSantriByIndex(${idx})"
                     onmouseenter="highlightSantriItem(${idx})">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="font-bold text-xs text-slate-900 truncate">${escapeHtml(item.nama)}</span>
                            ${statusBadgeHtml}
                            ${isFirst ? '<span class="text-[9px] px-1.5 py-0.5 rounded bg-blue-100 text-blue-700 font-semibold flex-shrink-0">Pilihan Teratas (Enter)</span>' : ''}
                        </div>
                        <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200/60 flex-shrink-0">RM: ${escapeHtml(item.no_rm || '-')}</span>
                    </div>
                    <div class="flex items-center gap-2 text-[11px] text-slate-500 mt-0.5">
                        <span>NIS: ${escapeHtml(item.nis_label || item.no_induk || (item.tipe_pasien === 'UMUM' ? 'Pasien Umum' : 'Belum ada NIS'))}</span>
                        <span>&bull;</span>
                        <span>Asrama: ${escapeHtml(item.asrama || '-')} / ${escapeHtml(item.kamar || '-')}</span>
                        <span>&bull;</span>
                        <span>Kelas: ${escapeHtml(item.kelas || '-')}</span>
                    </div>
                </div>
            `;
        });
        dropdown.innerHTML = html;
        dropdown.classList.remove('hidden');
    }

    function highlightSantriItem(idx) {
        currentSantriIndex = idx;
        const items = document.querySelectorAll('#santri-dropdown .santri-item');
        items.forEach((el, i) => {
            if (i === idx) {
                el.classList.add('bg-blue-50/70', 'border-l-4', 'border-l-blue-600');
                el.classList.remove('border-l-transparent');
                el.scrollIntoView({ block: 'nearest' });
            } else {
                el.classList.remove('bg-blue-50/70', 'border-l-blue-600');
                el.classList.add('border-l-transparent');
            }
        });
    }

    function selectSantriByIndex(idx) {
        if (currentSantriResults && currentSantriResults[idx]) {
            selectSantri(currentSantriResults[idx]);
        }
    }

    function selectSantri(item) {
        if (!item) return;
        const hiddenId = document.getElementById('selected_id_santri');
        if (hiddenId) hiddenId.value = item.id_santri;

        const avatar = document.getElementById('preview-avatar');
        if (avatar) avatar.innerText = (item.nama || 'S').substring(0, 1).toUpperCase();

        const nama = document.getElementById('preview-nama');
        if (nama) nama.innerText = item.nama;

        const idPreview = document.getElementById('preview-id');
        if (idPreview) idPreview.innerText = item.id_santri;

        const noRm = document.getElementById('preview-no-rm');
        if (noRm) noRm.innerText = item.no_rm || '-';

        const nis = document.getElementById('preview-nis');
        if (nis) nis.innerText = item.nis_label || item.no_induk || (item.tipe_pasien === 'UMUM' ? 'Pasien Umum' : 'Belum ada NIS');

        const asrama = document.getElementById('preview-asrama');
        if (asrama) asrama.innerText = `${item.asrama || '-'} / ${item.kamar || '-'}`;

        const kelas = document.getElementById('preview-kelas');
        if (kelas) kelas.innerText = `${item.sekolah || '-'} (${item.kelas || '-'})`;

        const isAktif = (item.status === 'AKTIF');
        const statusWarning = document.getElementById('preview-status-warning');
        const warningBadge = document.getElementById('preview-warning-badge');
        const previewStatus = document.getElementById('preview-status');

        if (!isAktif) {
            const statusLabel = item.status || 'ALUMNI';
            if (warningBadge) warningBadge.innerText = 'Status Pasien: ' + statusLabel;
            if (statusWarning) statusWarning.classList.remove('hidden');
            if (previewStatus) {
                previewStatus.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">Status Pasien: ${escapeHtml(statusLabel)}</span>`;
            }
        } else {
            if (statusWarning) statusWarning.classList.add('hidden');
            if (previewStatus) {
                previewStatus.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">AKTIF</span>`;
            }
        }

        const alergiContainer = document.getElementById('preview-alergi-container');
        const alergiText = document.getElementById('preview-alergi');
        if (item.alergi && item.alergi.trim() !== '') {
            if (alergiText) alergiText.innerText = item.alergi;
            if (alergiContainer) alergiContainer.classList.remove('hidden');
        } else {
            if (alergiContainer) alergiContainer.classList.add('hidden');
        }

        const dropdown = document.getElementById('santri-dropdown');
        if (dropdown) dropdown.classList.add('hidden');

        const cardPreview = document.getElementById('selected-santri-card');
        if (cardPreview) cardPreview.classList.remove('hidden');

        const searchInput = document.getElementById('search-santri-input');
        if (searchInput) searchInput.value = item.nama;

        checkSantriStatusHariIni(item.id_santri);
    }

    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('search-santri-input');
        const dropdown = document.getElementById('santri-dropdown');
        const spinner = document.getElementById('search-spinner');
        const hiddenId = document.getElementById('selected_id_santri');
        const cardPreview = document.getElementById('selected-santri-card');
        const btnGantiSantri = document.getElementById('btn-ganti-santri');
        const formPendaftaran = document.getElementById('form-pendaftaran-modal');

        let debounceTimer;

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(debounceTimer);
                const query = this.value.trim();

                if (query.length < 2) {
                    if (dropdown) {
                        dropdown.innerHTML = '';
                        dropdown.classList.add('hidden');
                    }
                    currentSantriResults = [];
                    currentSantriIndex = -1;
                    return;
                }

                if (spinner) spinner.classList.remove('hidden');

                debounceTimer = setTimeout(() => {
                    fetch(`{{ route('santri.search') }}?q=${encodeURIComponent(query)}`)
                        .then(response => response.json())
                        .then(data => {
                            if (spinner) spinner.classList.add('hidden');
                            renderSantriDropdown(data);
                        })
                        .catch(() => {
                            if (spinner) spinner.classList.add('hidden');
                        });
                }, 250);
            });

            searchInput.addEventListener('keydown', function(e) {
                if (!dropdown || dropdown.classList.contains('hidden') || currentSantriResults.length === 0) {
                    if (e.key === 'Enter') e.preventDefault();
                    return;
                }

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    const nextIdx = (currentSantriIndex + 1) % currentSantriResults.length;
                    highlightSantriItem(nextIdx);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    const prevIdx = (currentSantriIndex - 1 + currentSantriResults.length) % currentSantriResults.length;
                    highlightSantriItem(prevIdx);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    const targetIdx = currentSantriIndex >= 0 ? currentSantriIndex : 0;
                    selectSantriByIndex(targetIdx);
                } else if (e.key === 'Escape') {
                    dropdown.classList.add('hidden');
                }
            });

            searchInput.addEventListener('focus', function() {
                if (this.value.trim().length >= 2 && currentSantriResults.length > 0 && dropdown) {
                    dropdown.classList.remove('hidden');
                }
            });
        }

        document.addEventListener('click', function(e) {
            if (searchInput && dropdown && !searchInput.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });

        if (btnGantiSantri) {
            btnGantiSantri.addEventListener('click', function() {
                if (hiddenId) hiddenId.value = '';
                currentSantriStatusHariIni = null;
                if (cardPreview) cardPreview.classList.add('hidden');
                const statusWarning = document.getElementById('preview-status-warning');
                if (statusWarning) statusWarning.classList.add('hidden');
                const alertRi = document.getElementById('alert-rawat-inap-aktif');
                if (alertRi) alertRi.classList.add('hidden');
                const bannerAlih = document.getElementById('banner-alih-layanan-terkonfirmasi');
                if (bannerAlih) bannerAlih.classList.add('hidden');
                const cardRJ = document.getElementById('card-service-rj');
                if (cardRJ) cardRJ.classList.remove('opacity-50', 'pointer-events-none');
                const radioRJ = document.querySelector('#modalDaftarPasienBaru input[name="jenis_pelayanan"][value="RAWAT_JALAN"]');
                if (radioRJ) radioRJ.disabled = false;
                const btnSubmit = document.getElementById('btn-submit-pendaftaran');
                if (btnSubmit) {
                    btnSubmit.disabled = false;
                    btnSubmit.classList.remove('opacity-50', 'cursor-not-allowed');
                }
                if (searchInput) {
                    searchInput.value = '';
                    searchInput.focus();
                }
            });
        }

        if (formPendaftaran) {
            formPendaftaran.addEventListener('submit', function(e) {
                const selectedService = document.querySelector('#modalDaftarPasienBaru input[name="jenis_pelayanan"]:checked')?.value;
                const inputKonfirmasi = document.getElementById('konfirmasi_alih_layanan');

                if (selectedService === 'RAWAT_INAP' && currentSantriStatusHariIni && currentSantriStatusHariIni.is_rawat_jalan_aktif) {
                    if (inputKonfirmasi && inputKonfirmasi.value !== '1') {
                        e.preventDefault();
                        bukaModalAlihLayanan(currentSantriStatusHariIni);
                        return false;
                    }
                }

                if (selectedService === 'RAWAT_JALAN' && currentSantriStatusHariIni && currentSantriStatusHariIni.is_rawat_inap_aktif) {
                    e.preventDefault();
                    (window.showAppAlert || alert)(currentSantriStatusHariIni.message || 'Santri masih berstatus pasien aktif di Rawat Inap. Selesaikan proses rawat inap terlebih dahulu.', 'warning');
                    return false;
                }
            });
        }

        // Auto-open if redirected back with errors from modal
        @if($errors->any() && old('_form_origin') === 'pendaftaran_modal')
            bukaModalPendaftaran();
        @endif
    });

    /* ── MODAL SCANNER QR CODE ── */
    let createScanner = null;
    let isCreateScannerActive = false;
    let modalAutofocusTimer = null;

    function openQrScannerModal() {
        const modal = document.getElementById('modalQrScanner');
        if (modal) modal.classList.remove('hidden');
        startCreateScanner();
    }

    function closeQrScannerModal() {
        const modal = document.getElementById('modalQrScanner');
        if (modal) modal.classList.add('hidden');
        stopCreateScanner();
        const searchInput = document.getElementById('search-santri-input');
        if (searchInput) {
            setTimeout(() => searchInput.focus(), 100);
        }
    }

    async function startCreateScanner() {
        if (isCreateScannerActive) return;
        const reader = document.getElementById('modalScannerReader');
        if (!reader) return;

        reader.innerHTML = '<div class="text-center py-8 text-white"><div class="inline-block animate-spin w-7 h-7 border-2 border-emerald-500 border-t-transparent rounded-full mb-2"></div><div class="text-xs text-slate-300">Menghubungkan kamera & mengaktifkan autofokus...</div></div>';

        if (typeof Html5Qrcode === 'undefined') {
            (window.showAppAlert || alert)('Modul kamera sedang dimuat, silakan coba sesaat lagi.', 'warning');
            return;
        }

        try {
            if (!createScanner) {
                createScanner = new Html5Qrcode("modalScannerReader");
            }

            isCreateScannerActive = true;
            await createScanner.start(
                { 
                    facingMode: "environment",
                    focusMode: "continuous",
                    advanced: [{ focusMode: "continuous" }]
                },
                { 
                    fps: 25, 
                    aspectRatio: 16 / 9,
                    qrbox: (w, h) => ({
                        width: Math.max(160, Math.floor(w * 0.72)),
                        height: Math.max(100, Math.floor(h * 0.72))
                    }),
                    videoConstraints: {
                        width: { ideal: 1280 },
                        height: { ideal: 720 },
                        focusMode: "continuous",
                        advanced: [{ focusMode: "continuous" }]
                    }
                },
                (decodedText) => {
                    if (decodedText) {
                        onScanSuccess(decodedText);
                    }
                },
                () => {}
            );

            initModalCameraAutofocus();
        } catch (err) {
            console.error("Camera error:", err);
            isCreateScannerActive = false;
            (window.showAppAlert || alert)("Tidak dapat mengakses kamera. Pastikan izin kamera telah diberikan.", 'error');
            closeQrScannerModal();
        }
    }

    async function stopCreateScanner() {
        if (modalAutofocusTimer) {
            clearInterval(modalAutofocusTimer);
            modalAutofocusTimer = null;
        }
        if (!isCreateScannerActive || !createScanner) return;
        try {
            await createScanner.stop();
        } catch (e) {
        } finally {
            isCreateScannerActive = false;
        }
    }

    function initModalCameraAutofocus() {
        setTimeout(async () => {
            await applyModalTrackFocus();
            pulseModalAutofocus();
        }, 350);

        clearInterval(modalAutofocusTimer);
        modalAutofocusTimer = setInterval(() => {
            if (isCreateScannerActive) {
                triggerModalAutofocus(false);
            }
        }, 6000);
    }

    async function applyModalTrackFocus() {
        try {
            const video = document.querySelector('#modalScannerReader video');
            if (!video || !video.srcObject) return;
            const track = video.srcObject.getVideoTracks()[0];
            if (!track) return;

            const capabilities = track.getCapabilities ? track.getCapabilities() : {};
            const constraints = {};
            if (capabilities.focusMode && capabilities.focusMode.includes('continuous')) {
                constraints.advanced = [{ focusMode: 'continuous' }];
            }
            if (capabilities.exposureMode && capabilities.exposureMode.includes('continuous')) {
                if (!constraints.advanced) constraints.advanced = [];
                constraints.advanced.push({ exposureMode: 'continuous' });
            }
            if (Object.keys(constraints).length > 0) {
                await track.applyConstraints(constraints);
            }
        } catch(e) {}
    }

    async function triggerModalAutofocus(userClicked = false) {
        pulseModalAutofocus();
        try {
            const video = document.querySelector('#modalScannerReader video');
            if (!video || !video.srcObject) return;
            const track = video.srcObject.getVideoTracks()[0];
            if (!track) return;
            const capabilities = track.getCapabilities ? track.getCapabilities() : {};
            if (capabilities.focusMode) {
                if (capabilities.focusMode.includes('single-shot')) {
                    await track.applyConstraints({ advanced: [{ focusMode: 'single-shot' }] });
                }
                if (capabilities.focusMode.includes('continuous')) {
                    setTimeout(async () => {
                        try {
                            await track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] });
                        } catch(e) {}
                    }, 300);
                }
            }
        } catch(e) {}
    }

    function pulseModalAutofocus() {
        const box = document.getElementById('modalAutofocusBox');
        if (!box) return;
        box.classList.remove('pulsing');
        void box.offsetWidth;
        box.classList.add('pulsing');
        box.classList.add('focused');
        setTimeout(() => box.classList.remove('focused'), 1200);
    }

    function onScanSuccess(text) {
        stopCreateScanner();
        closeQrScannerModal();

        const clean = text.trim().replace(/^NIS[-_:\s]*/i, '');
        const input = document.getElementById('search-santri-input');
        if (input) input.value = clean;

        fetch(`{{ route('santri.search') }}?q=${encodeURIComponent(clean)}`)
            .then(r => r.json())
            .then(list => {
                if (list && list.length > 0) {
                    selectSantri(list[0]);
                } else {
                    (window.showAppAlert || alert)(`Data santri dengan QR Code/NIS: ${clean} tidak ditemukan.`, 'warning');
                }
            })
            .catch(() => {
                (window.showAppAlert || alert)('Gagal mencari data santri.', 'error');
            });
    }

    /* ── USB BARCODE SCANNER LISTENER ── */
    let pendaftaranBuffer = '';
    let pendaftaranLastTime = Date.now();

    window.addEventListener('keydown', (e) => {
        const modal = document.getElementById('modalDaftarPasienBaru');
        if (!modal || modal.classList.contains('hidden')) return;
        if (document.activeElement && document.activeElement.tagName === 'TEXTAREA') return;
        const now = Date.now();
        if (now - pendaftaranLastTime > 120) pendaftaranBuffer = '';
        pendaftaranLastTime = now;

        if (e.key === 'Enter') {
            if (pendaftaranBuffer.length >= 3) {
                e.preventDefault();
                onScanSuccess(pendaftaranBuffer);
                pendaftaranBuffer = '';
            }
        } else if (e.key.length === 1) {
            pendaftaranBuffer += e.key;
        }
    });

    // Close modal on Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const qrModal = document.getElementById('modalQrScanner');
            if (qrModal && !qrModal.classList.contains('hidden')) {
                closeQrScannerModal();
                return;
            }
            const alihModal = document.getElementById('modal-alih-layanan');
            if (alihModal && !alihModal.classList.contains('hidden')) {
                batalAlihLayanan();
                return;
            }
            tutupModalPendaftaran();
        }
    });
</script>
@endpush

<!-- MODAL POP-UP: DAFTARKAN PASIEN BARU -->
<div id="modalDaftarPasienBaru" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-200">
        
        <!-- Header Modal -->
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Registrasi Antrean Pasien Baru</h3>
                    <p class="text-xs text-slate-500">Pilih santri, tentukan jenis pelayanan klinis, dan terbitkan nomor antrean</p>
                </div>
            </div>
            <button type="button" onclick="tutupModalPendaftaran()" class="text-slate-400 hover:text-slate-600 transition-colors p-1.5 rounded-lg hover:bg-slate-200/60 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Form Registrasi -->
        <form action="{{ route('pendaftaran.store') }}" method="POST" id="form-pendaftaran-modal" class="p-6 space-y-5">
            @csrf
            <input type="hidden" name="_form_origin" value="pendaftaran_modal">
            <input type="hidden" name="id_santri" id="selected_id_santri" value="{{ old('id_santri') }}" required>
            <input type="hidden" name="konfirmasi_alih_layanan" id="konfirmasi_alih_layanan" value="{{ old('konfirmasi_alih_layanan', '0') }}">

            @if($errors->any() && old('_form_origin') === 'pendaftaran_modal')
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs shadow-sm">
                <div class="flex items-center gap-2 font-bold mb-1">
                    <svg class="w-4 h-4 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Terdapat kesalahan pada formulir pendaftaran:</span>
                </div>
                <ul class="list-disc list-inside space-y-0.5 text-[11px] text-rose-700">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <!-- 1. Pencarian & Pemilihan Santri -->
            <div class="space-y-3">
                <label for="search-santri-input" class="block text-xs font-semibold text-slate-700">
                    Cari Santri (Ketik Nama, No. RM, atau NIS) <span class="text-rose-500">*</span>
                </label>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <div class="relative flex-1 min-w-0">
                        <div class="relative flex items-center">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" id="search-santri-input" autocomplete="off" 
                                   placeholder="Ketik minimal 2 karakter (nama, No. RM, atau NIS)..." 
                                   class="w-full pl-10 pr-9 py-2.5 text-xs bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all shadow-xs">
                            <div id="search-spinner" class="hidden absolute right-3">
                                <svg class="animate-spin h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                            </div>
                        </div>

                        <!-- Autocomplete Dropdown List -->
                        <div id="santri-dropdown" class="hidden absolute left-0 right-0 top-full mt-1.5 max-h-60 overflow-y-auto bg-white rounded-xl border border-slate-200 shadow-2xl z-50 divide-y divide-slate-100">
                        </div>
                    </div>

                    <!-- Tombol Scan QR Berada di Sebelah Kanan Input -->
                    <button type="button" onclick="openQrScannerModal()" 
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl transition-all shadow-xs shrink-0 cursor-pointer" 
                            title="Scan QR Code Santri">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                        </svg>
                        <span>Scan QR</span>
                    </button>
                </div>

                <!-- Selected Santri Card Preview -->
                <div id="selected-santri-card" class="hidden p-4 rounded-xl bg-blue-50/70 border border-blue-200 space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center shadow-sm">
                                <span id="preview-avatar">S</span>
                            </div>
                            <div>
                                <h4 id="preview-nama" class="font-bold text-slate-900 text-sm">-</h4>
                                <p class="text-[11px] text-slate-500">
                                    <span id="preview-id" class="hidden">-</span>
                                    NIS: <span id="preview-nis" class="font-mono font-bold text-slate-800">-</span> &bull; 
                                    No. RM: <span id="preview-no-rm" class="font-semibold text-blue-700">-</span>
                                </p>
                            </div>
                        </div>
                        <button type="button" id="btn-ganti-santri" class="text-xs font-semibold text-blue-700 hover:text-blue-900 bg-white px-2.5 py-1 rounded-lg border border-blue-200 shadow-sm transition-all cursor-pointer">
                            Ganti Pasien
                        </button>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 pt-2 border-t border-blue-100 text-[11px]">
                        <div>
                            <span class="text-slate-400">Asrama &amp; Kamar:</span>
                            <p id="preview-asrama" class="font-medium text-slate-800">-</p>
                        </div>
                        <div>
                            <span class="text-slate-400">Kelas / Sekolah:</span>
                            <p id="preview-kelas" class="font-medium text-slate-800">-</p>
                        </div>
                        <div>
                            <span class="text-slate-400">Status Santri:</span>
                            <p id="preview-status" class="font-medium text-slate-800">-</p>
                        </div>
                    </div>

                    <!-- Warning Banner for Alumni / Nonaktif Santri -->
                    <div id="preview-status-warning" class="hidden p-3 bg-amber-50 border border-amber-300 rounded-xl text-amber-900 text-xs font-semibold flex items-center gap-2.5">
                        <span class="text-lg flex-shrink-0">⚠️</span>
                        <div class="flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span id="preview-warning-badge" class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-amber-200 text-amber-900 border border-amber-400">Status Pasien: ALUMNI</span>
                                <span class="text-[11px] font-semibold text-amber-800">(Petugas Loket Diizinkan Melanjutkan Pendaftaran)</span>
                            </div>
                            <p class="text-[11px] font-normal text-amber-700 mt-1">
                                Santri berstatus nonaktif/alumni tetap dapat didaftarkan berobat di loket manual.
                            </p>
                        </div>
                    </div>

                    <!-- Alert Skenario B: Rawat Inap Aktif Lock -->
                    <div id="alert-rawat-inap-aktif" class="hidden p-3.5 bg-rose-50 border border-rose-300 rounded-xl text-rose-900 text-xs font-semibold flex items-start gap-2.5 shadow-sm">
                        <div class="p-1 bg-rose-200 rounded text-rose-700 flex-shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <h5 class="text-[11px] font-bold uppercase tracking-wider text-rose-900">Pendaftaran Poliklinik Terkunci</h5>
                            <p id="pesan-rawat-inap-aktif" class="text-xs text-rose-800 mt-0.5 font-normal">
                                Santri masih berstatus pasien aktif di Rawat Inap. Selesaikan proses rawat inap terlebih dahulu.
                            </p>
                        </div>
                    </div>

                    <!-- Banner Informasi Alih Layanan (Skenario A) jika sudah dikonfirmasi -->
                    <div id="banner-alih-layanan-terkonfirmasi" class="hidden p-3 bg-blue-50 border border-blue-300 rounded-xl text-blue-900 text-xs font-semibold flex items-center gap-2.5">
                        <span class="text-base flex-shrink-0">🔄</span>
                        <div class="flex-1">
                            <span class="font-bold">Pengalihan Layanan Dikonfirmasi:</span>
                            <span class="font-normal text-blue-800">Antrean Rawat Jalan santri akan dialihkan menjadi <strong>DIRUJUK_INAP</strong> saat admisi rawat inap diproses.</span>
                        </div>
                    </div>

                    <div id="preview-alergi-container" class="hidden text-xs pt-2 border-t border-rose-200 text-rose-700 font-medium">
                        ⚠️ <strong>Perhatian Alergi:</strong> <span id="preview-alergi">-</span>
                    </div>
                </div>
            </div>

            <!-- 2. Jenis Pelayanan & Antrean -->
            <div class="space-y-3">
                <label class="block text-xs font-semibold text-slate-700">
                    Pilih Jenis Pelayanan &amp; Antrean <span class="text-rose-500">*</span>
                </label>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Option 1: Rawat Jalan -->
                    <label class="relative flex flex-col p-3.5 rounded-xl border-2 cursor-pointer transition-all border-blue-600 bg-blue-50/40" id="card-service-rj">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <input type="radio" name="jenis_pelayanan" value="RAWAT_JALAN" checked class="text-blue-600 focus:ring-blue-500" onchange="updateServiceSelection('RAWAT_JALAN')">
                                <span class="font-bold text-slate-900 text-xs">Rawat Jalan (Poli)</span>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-black bg-blue-100 text-blue-800">
                                {{ $previewAntreanRJ ?? 'A-xxx' }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1.5 leading-snug">Pemeriksaan umum dokter/perawat, konsultasi keluhan, dan resep obat.</p>
                    </label>

                    <!-- Option 2: Rawat Inap -->
                    <label class="relative flex flex-col p-3.5 rounded-xl border-2 cursor-pointer transition-all border-slate-200 hover:border-slate-300 bg-white" id="card-service-ri">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <input type="radio" name="jenis_pelayanan" value="RAWAT_INAP" class="text-rose-600 focus:ring-rose-500" onchange="updateServiceSelection('RAWAT_INAP')">
                                <span class="font-bold text-slate-900 text-xs">Rawat Inap (Bangsal)</span>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-black bg-rose-100 text-rose-800">
                                {{ $previewAntreanRI ?? 'B-xxx' }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1.5 leading-snug">Perawatan intensif poskestren dan observasi kamar rawat inap santri.</p>
                    </label>
                </div>
            </div>

            <!-- 3. Keluhan Awal -->
            <div>
                <label for="keluhan_awal" class="block text-xs font-semibold text-slate-700 mb-1">
                    Keluhan Awal Pasien
                </label>
                <textarea name="keluhan_awal" id="keluhan_awal" rows="2" 
                          placeholder="Tuliskan keluhan atau gejala yang dirasakan santri saat mendaftar (contoh: Pusing, demam sejak kemarin, batuk berdahak)..." 
                          class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">{{ old('keluhan_awal') }}</textarea>
            </div>

            <!-- Modal Action Buttons -->
            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-200">
                <button type="button" onclick="tutupModalPendaftaran()" class="px-4 py-2.5 text-xs font-semibold text-slate-600 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="btn-submit-pendaftaran" class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-md shadow-blue-500/20 transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Daftarkan &amp; Cetak Karcis</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Konfirmasi Alih Layanan (Skenario A) -->
<div id="modal-alih-layanan" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                </svg>
            </div>
            <div>
                <h4 class="text-sm font-bold text-slate-900">Konfirmasi Alih Layanan</h4>
                <p class="text-xs text-slate-500">Peringatan Lintas Layanan Klinis</p>
            </div>
        </div>
        <div class="text-xs text-slate-700 leading-relaxed bg-blue-50/60 p-3.5 rounded-xl border border-blue-200" id="pesan-modal-alih">
            Santri ini sedang terdaftar di Rawat Jalan. Lanjutkan untuk mengalihkan ke Rawat Inap?
        </div>
        <div class="flex items-center justify-end gap-2 pt-2">
            <button type="button" onclick="batalAlihLayanan()" class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition cursor-pointer">
                Batal
            </button>
            <button type="button" onclick="konfirmasiAlihLayanan()" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-xs font-bold text-white shadow-sm transition cursor-pointer">
                Ya, Alihkan ke Rawat Inap
            </button>
        </div>
    </div>
</div>

<!-- Modal QR Scanner Kamera -->
<div id="modalQrScanner" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden">
        <div class="p-4 bg-slate-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                    </svg>
                </div>
                <h3 class="text-sm font-bold">Scan QR Code Kartu Santri</h3>
                <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-[10px] font-semibold flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> Autofokus
                </span>
            </div>
            <button type="button" onclick="closeQrScannerModal()" class="text-slate-400 hover:text-white transition-colors cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="p-4 bg-black relative overflow-hidden group">
            <div id="modalScannerReader" class="w-full aspect-video rounded-xl overflow-hidden bg-slate-950 flex items-center justify-center cursor-pointer" onclick="triggerModalAutofocus(true)" title="Ketuk area kamera untuk memfokuskan lensa"></div>
            <div id="modalAutofocusBox" class="scanner-autofocus-box pointer-events-none"></div>
            <div class="absolute bottom-2.5 left-0 right-0 text-center pointer-events-none">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 sm:px-3 sm:py-1 rounded-full bg-slate-900/85 text-emerald-300 text-[10px] sm:text-[11px] font-semibold border border-emerald-500/30 backdrop-blur-sm shadow-md">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> Autofokus Aktif &bull; Arahkan Kartu
                </span>
            </div>
        </div>
        <div class="p-3 bg-slate-50 flex items-center justify-between border-t border-slate-200">
            <button type="button" onclick="triggerModalAutofocus(true)" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg transition-all active:scale-95 shadow-sm cursor-pointer" title="Fokuskan Ulang Lensa Kamera">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                <span>Fokus Ulang</span>
            </button>
            <button type="button" onclick="closeQrScannerModal()" class="px-3 py-1.5 text-xs font-semibold text-slate-600 bg-white hover:bg-slate-100 border border-slate-200 rounded-lg transition-all cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>
@endsection
