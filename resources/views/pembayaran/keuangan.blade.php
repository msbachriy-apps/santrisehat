@extends('layouts.app')

@section('title', 'Kelola Keuangan & Arus Kas')

@section('content')
<div class="space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Kasir &amp; Dokumen</span>
                <span>/</span>
                <a href="{{ route('pembayaran.index') }}" class="hover:text-blue-600 transition">Kasir &amp; Pembayaran</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Kelola Keuangan</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Kelola Keuangan &amp; Arus Kas</h1>
            <p class="text-sm text-slate-500 mt-1">Pencatatan uang masuk (otomatis dari kasir &amp; manual) serta pengeluaran kas operasional Poskestren.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('pembayaran.index') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition shadow-2xs">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Kasir</span>
            </a>

            <button type="button" onclick="bukaModalUangMasuk()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 transition shadow-xs cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Catat Uang Masuk</span>
            </button>

            <button type="button" onclick="bukaModalUangKeluar()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-rose-600 text-white hover:bg-rose-700 transition shadow-xs cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/>
                </svg>
                <span>Catat Uang Keluar</span>
            </button>

            <a href="{{ route('keuangan.cetak_rekap', ['start_date' => $startDate, 'end_date' => $endDate, 'jenis' => $jenisFilter]) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-800 text-white hover:bg-slate-900 transition shadow-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Rekap Kas</span>
            </a>
        </div>
    </div>

    <!-- Flash Messages -->
    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center justify-between shadow-2xs">
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-center justify-between shadow-2xs">
        <span>{{ session('error') }}</span>
    </div>
    @endif

    @if($errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs shadow-2xs space-y-1">
        <div class="font-bold">Terjadi kesalahan input:</div>
        <ul class="list-disc list-inside pl-1 text-[11px]">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Real-Time Financial KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Saldo Kas Bersih -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-600">Saldo Kas Bersih</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold {{ $saldoKas >= 0 ? 'bg-blue-50 text-blue-700' : 'bg-rose-50 text-rose-700' }}">
                    {{ $saldoKas >= 0 ? 'Surplus' : 'Defisit' }}
                </span>
            </div>
            <div class="mt-2 text-2xl font-black font-mono tracking-tight {{ $saldoKas >= 0 ? 'text-blue-700' : 'text-rose-700' }}">
                Rp {{ number_format($saldoKas, 0, ',', '.') }}
            </div>
            <p class="text-[11px] text-slate-600 mt-1.5 flex items-center justify-between">
                <span>Selisih Hari Ini:</span>
                <strong class="font-mono {{ $saldoHariIni >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ $saldoHariIni >= 0 ? '+' : '' }}Rp {{ number_format($saldoHariIni, 0, ',', '.') }}
                </strong>
            </p>
        </div>

        <!-- 2. Total Uang Masuk -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-600">Total Uang Masuk</span>
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-xs">&darr;</span>
            </div>
            <div class="mt-2 text-2xl font-black text-emerald-700 font-mono tracking-tight">
                Rp {{ number_format($totalKasMasuk, 0, ',', '.') }}
            </div>
            <p class="text-[11px] text-slate-600 mt-1.5 flex items-center justify-between">
                <span>Masuk Hari Ini:</span>
                <strong class="font-mono text-emerald-700">+Rp {{ number_format($kasMasukHariIni, 0, ',', '.') }}</strong>
            </p>
        </div>

        <!-- 3. Rincian Sumber Pendapatan (Otomatis vs Manual) -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-600">Sumber Pendapatan</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">Auto &amp; Manual</span>
            </div>
            <div class="mt-2.5 space-y-1.5 text-xs">
                <div class="flex items-center justify-between">
                    <span class="text-slate-600">Otomatis (Kasir):</span>
                    <strong class="font-mono text-slate-800">Rp {{ number_format($totalMasukOtomatis, 0, ',', '.') }}</strong>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-600">Manual (Infaq/Dll):</span>
                    <strong class="font-mono text-slate-800">Rp {{ number_format($totalMasukManual, 0, ',', '.') }}</strong>
                </div>
            </div>
        </div>

        <!-- 4. Total Uang Keluar -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-600">Total Uang Keluar</span>
                <span class="w-7 h-7 rounded-lg bg-rose-50 text-rose-700 flex items-center justify-center font-bold text-xs">&uarr;</span>
            </div>
            <div class="mt-2 text-2xl font-black text-rose-700 font-mono tracking-tight">
                Rp {{ number_format($totalKasKeluar, 0, ',', '.') }}
            </div>
            <p class="text-[11px] text-slate-600 mt-1.5 flex items-center justify-between">
                <span>Keluar Hari Ini:</span>
                <strong class="font-mono text-rose-700">-Rp {{ number_format($kasKeluarHariIni, 0, ',', '.') }}</strong>
            </p>
        </div>
    </div>

    <!-- Tab Navigation -->
    <div class="flex items-center border-b border-slate-200 gap-2 overflow-x-auto text-xs font-semibold">
        <a href="{{ route('keuangan.index', ['tab' => 'aruskas']) }}"
           class="flex items-center gap-2 py-3 px-4 border-b-2 transition whitespace-nowrap {{ $activeTab === 'aruskas' ? 'border-blue-600 text-blue-600 bg-blue-50/50 rounded-t-xl' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
            <span>Buku Kas &amp; Arus Kas</span>
        </a>

        <a href="{{ route('keuangan.index', ['tab' => 'masuk']) }}"
           class="flex items-center gap-2 py-3 px-4 border-b-2 transition whitespace-nowrap {{ $activeTab === 'masuk' ? 'border-emerald-600 text-emerald-700 bg-emerald-50/50 rounded-t-xl font-bold' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span>Uang Masuk (Otomatis &amp; Manual)</span>
        </a>

        <a href="{{ route('keuangan.index', ['tab' => 'keluar']) }}"
           class="flex items-center gap-2 py-3 px-4 border-b-2 transition whitespace-nowrap {{ $activeTab === 'keluar' ? 'border-rose-600 text-rose-700 bg-rose-50/50 rounded-t-xl font-bold' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
            <span>Uang Keluar (Pengeluaran Kas)</span>
        </a>
    </div>

    <!-- Ledger Table -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800">
                    @if($activeTab === 'masuk')
                        Daftar Pemasukan Kas (Otomatis &amp; Manual)
                    @elseif($activeTab === 'keluar')
                        Daftar Pengeluaran Kas
                    @else
                        Buku Kas &amp; Mutasi Arus Kas
                    @endif
                </h2>
                <span class="text-[11px] text-slate-500">Total <span id="keuangan-total-count">{{ $transaksiList->total() }}</span> catatan transaksi</span>
            </div>

            <!-- Simple Live Search -->
            <div class="relative w-full sm:w-72">
                <input type="text" id="keuangan-live-search" value="{{ $searchQuery }}" autocomplete="off"
                       placeholder="Cari kode, uraian, penyetor..."
                       class="w-full pl-9 pr-8 py-2 text-xs bg-white rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <div id="keuangan-search-spinner" class="hidden absolute right-2.5 top-2.5">
                    <svg class="animate-spin h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div id="keuangan-table-container">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100/75 border-b border-slate-200 text-slate-600 uppercase tracking-wider font-semibold">
                        <th class="py-3 px-4 whitespace-nowrap">Kode / Tanggal</th>
                        <th class="py-3 px-4 whitespace-nowrap">Jenis &amp; Sumber</th>
                        <th class="py-3 px-4 min-w-[220px]">Uraian &amp; Kategori</th>
                        <th class="py-3 px-4 whitespace-nowrap">Penyetor / Penerima</th>
                        <th class="py-3 px-4 whitespace-nowrap">Metode</th>
                        <th class="py-3 px-4 text-right whitespace-nowrap">Nominal</th>
                        <th class="py-3 px-4 text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($transaksiList as $trx)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3 px-4 whitespace-nowrap">
                            <span class="font-bold text-slate-900 font-mono block">{{ $trx->kode_transaksi }}</span>
                            <span class="text-[11px] text-slate-400">{{ $trx->tanggal_transaksi ? $trx->tanggal_transaksi->format('d/m/Y') : '-' }}</span>
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap space-y-1">
                            @if($trx->jenis === 'MASUK')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">UANG MASUK</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">UANG KELUAR</span>
                            @endif
                            <div>
                                @if($trx->sumber === 'OTOMATIS')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">Otomatis Kasir</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-600">Input Manual</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-semibold text-slate-900">{{ $trx->nama_transaksi }}</div>
                            <div class="text-[11px] text-slate-500">{{ $trx->kategori_label }}</div>
                            @if($trx->keterangan)
                                <div class="text-[11px] text-slate-400 mt-0.5 italic">{{ $trx->keterangan }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap">
                            <div class="font-medium text-slate-800">{{ $trx->penerima_penyetor ?: '-' }}</div>
                            @if($trx->user)
                                <div class="text-[10px] text-slate-400">Oleh: {{ $trx->user->nama_lengkap }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap">
                            <span class="inline-block px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[11px]">{{ $trx->metode_pembayaran }}</span>
                        </td>
                        <td class="py-3 px-4 text-right whitespace-nowrap">
                            <span class="font-mono font-extrabold text-sm {{ $trx->jenis === 'MASUK' ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $trx->jenis === 'MASUK' ? '+' : '-' }} Rp {{ number_format((float) $trx->nominal, 0, ',', '.') }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-center whitespace-nowrap">
                            @if($trx->sumber === 'OTOMATIS' && $trx->id_pembayaran)
                                <a href="{{ route('pembayaran.show', $trx->id_pembayaran) }}"
                                   class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-blue-50 text-blue-700 hover:bg-blue-100 transition">
                                    Lihat Tagihan
                                </a>
                            @elseif($trx->sumber === 'MANUAL')
                                <form method="POST" action="{{ route('keuangan.destroy', $trx->id_transaksi) }}"
                                      onsubmit="return confirm('Hapus catatan transaksi {{ $trx->kode_transaksi }}?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            @else
                                <span class="text-slate-400 text-[11px]">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            Belum ada transaksi keuangan tercatat pada filter ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transaksiList->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $transaksiList->links() }}
        </div>
        @endif
        </div>
    </div>
</div>

<!-- Modal Catat Uang Masuk Manual -->
<div id="modalUangMasuk" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 bg-emerald-600 text-white flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold">Catat Uang Masuk (Manual)</h3>
                <p class="text-[11px] text-emerald-100">Infaq, donasi, droping dana operasional yayasan, atau modal kas.</p>
            </div>
            <button type="button" onclick="tutupModalUangMasuk()" class="text-emerald-100 hover:text-white text-lg font-bold cursor-pointer">&times;</button>
        </div>
        <form method="POST" action="{{ route('keuangan.store') }}" class="p-6 space-y-4 text-xs">
            @csrf
            <input type="hidden" name="jenis" value="MASUK">

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kategori Pemasukan <span class="text-rose-500">*</span></label>
                <select name="kategori" required class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    @foreach($kategoriMasuk as $key => $label)
                        @if($key !== 'PELAYANAN_PASIEN')
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endif
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama / Uraian Pemasukan <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_transaksi" required placeholder="Contoh: Droping Dana Operasional Bulan Ini"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nominal (Rp) <span class="text-rose-500">*</span></label>
                    <input type="number" name="nominal" min="1" step="1" required placeholder="100000"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tanggal Transaksi <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal_transaksi" value="{{ \Carbon\Carbon::now('Asia/Jakarta')->toDateString() }}" required
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Metode Pembayaran <span class="text-rose-500">*</span></label>
                    <select name="metode_pembayaran" required class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <option value="TUNAI">TUNAI</option>
                        <option value="TRANSFER">TRANSFER</option>
                        <option value="QRIS">QRIS</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Penyetor / Donatur</label>
                    <input type="text" name="penerima_penyetor" placeholder="Nama penyetor / sumber dana"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Keterangan Tambahan</label>
                <textarea name="keterangan" rows="2" placeholder="Catatan opsional..."
                          class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="tutupModalUangMasuk()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold hover:bg-slate-200 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700 cursor-pointer">Simpan Uang Masuk</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Catat Uang Keluar -->
<div id="modalUangKeluar" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 bg-rose-600 text-white flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold">Catat Uang Keluar (Pengeluaran Kas)</h3>
                <p class="text-[11px] text-rose-100">Belanja obat/alkes, ATK, transport rujukan, atau biaya operasional klinik.</p>
            </div>
            <button type="button" onclick="tutupModalUangKeluar()" class="text-rose-100 hover:text-white text-lg font-bold cursor-pointer">&times;</button>
        </div>
        <form method="POST" action="{{ route('keuangan.store') }}" class="p-6 space-y-4 text-xs">
            @csrf
            <input type="hidden" name="jenis" value="KELUAR">

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kategori Pengeluaran <span class="text-rose-500">*</span></label>
                <select name="kategori" required class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-rose-500">
                    @foreach($kategoriKeluar as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama / Uraian Pengeluaran <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_transaksi" required placeholder="Contoh: Pembelian Kertas Resep & Alkohol Swab"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-rose-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nominal (Rp) <span class="text-rose-500">*</span></label>
                    <input type="number" name="nominal" min="1" step="1" required placeholder="50000"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 font-mono focus:outline-none focus:ring-2 focus:ring-rose-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tanggal Transaksi <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal_transaksi" value="{{ \Carbon\Carbon::now('Asia/Jakarta')->toDateString() }}" required
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-rose-500">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Metode Pembayaran <span class="text-rose-500">*</span></label>
                    <select name="metode_pembayaran" required class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-rose-500">
                        <option value="TUNAI">TUNAI</option>
                        <option value="TRANSFER">TRANSFER</option>
                        <option value="QRIS">QRIS</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Penerima / Toko / Vendor</label>
                    <input type="text" name="penerima_penyetor" placeholder="Nama toko atau penerima"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-rose-500">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Keterangan Tambahan</label>
                <textarea name="keterangan" rows="2" placeholder="Catatan atau nomor nota toko..."
                          class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="tutupModalUangKeluar()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold hover:bg-slate-200 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 text-white font-bold hover:bg-rose-700 cursor-pointer">Simpan Uang Keluar</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalUangMasuk() {
    const modal = document.getElementById('modalUangMasuk');
    if (modal) {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }
}
function tutupModalUangMasuk() {
    const modal = document.getElementById('modalUangMasuk');
    if (modal) {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }
}
function bukaModalUangKeluar() {
    const modal = document.getElementById('modalUangKeluar');
    if (modal) {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }
}
function tutupModalUangKeluar() {
    const modal = document.getElementById('modalUangKeluar');
    if (modal) {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        tutupModalUangMasuk();
        tutupModalUangKeluar();
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('keuangan-live-search');
    const spinner = document.getElementById('keuangan-search-spinner');
    const tableContainer = document.getElementById('keuangan-table-container');
    const totalCountEl = document.getElementById('keuangan-total-count');
    let debounceTimer;

    function performLiveSearch(customUrl = null) {
        if (!tableContainer) return;
        if (spinner) spinner.classList.remove('hidden');

        let url = customUrl;
        if (!url && searchInput) {
            const params = new URLSearchParams(window.location.search);
            params.set('tab', @json($activeTab));
            const val = searchInput.value.trim();
            if (val !== '') {
                params.set('q', val);
            } else {
                params.delete('q');
            }
            params.delete('page');
            url = `{{ route('keuangan.index') }}?` + params.toString();
        }

        if (!url) return;

        fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContainer = doc.getElementById('keuangan-table-container');
                const newCount = doc.getElementById('keuangan-total-count');

                if (newContainer && tableContainer) {
                    tableContainer.innerHTML = newContainer.innerHTML;
                    if (newCount && totalCountEl) {
                        totalCountEl.textContent = newCount.textContent;
                    }
                    window.history.replaceState({}, '', url);
                    bindPagination();
                }
            })
            .catch(err => console.error('Keuangan live search error:', err))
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
            }, 250);
        });
    }

    bindPagination();
});
</script>
@endsection
