@extends('layouts.app')

@section('title', 'Telaah & Penyerahan Resep Apotek')

@section('content')
<div class="space-y-6">
    <!-- Header Page -->
    <div class="flex items-center justify-between flex-wrap gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('apotek.index') }}" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                    <span>Farmasi &amp; Apotek</span>
                    <span>/</span>
                    <a href="{{ route('apotek.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Dispensing Obat</a>
                    <span>/</span>
                    <span class="text-blue-600 font-medium">Telaah &amp; Penyerahan Obat</span>
                </nav>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <span>Telaah Resep Pasien</span>
                    @if($apotek && $apotek->status === 'SELESAI')
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold border border-emerald-200">Obat Sudah Diserahkan</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 text-xs font-semibold border border-amber-200">Menunggu Penyerahan</span>
                    @endif
                </h1>
            </div>
        </div>

        @if($pendaftaran && (!$apotek || $apotek->status !== 'SELESAI'))
        <div class="flex items-center gap-2">
            <button type="button" 
                class="btn-panggil-antrean inline-flex items-center gap-1.5 px-3 py-2 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold rounded-xl border border-blue-200 transition-all cursor-pointer shadow-xs"
                data-id="{{ $pendaftaran->id_pendaftaran }}"
                data-nomor="{{ $pendaftaran->nomor_antrean }}"
                data-nama="{{ $santri->nama ?? 'Santri' }}"
                data-tujuan="Loket Farmasi Apotek"
                data-url="{{ route('pendaftaran.panggil', $pendaftaran->id_pendaftaran) }}"
                title="Panggil Antrean Pasien (Pengeras Suara)">
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                </svg>
                <span class="btn-text">Panggil Pasien</span>
            </button>
        </div>
        @endif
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

    <!-- Profile Santri & Examination Info -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Identitas Pasien</span>
            <p class="text-sm font-bold text-slate-800">{{ $santri->nama ?? '-' }}</p>
            <p class="text-xs text-slate-500 font-mono">RM: {{ $santri->no_rm ?? '-' }} &bull; NIS: {{ $santri->no_induk ?? $santri->id_santri }}</p>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Asrama &amp; Kamar</span>
            <p class="text-sm font-semibold text-slate-800">{{ $santri->asrama ?? '-' }}</p>
            <p class="text-xs text-slate-500">{{ $santri->kamar ?? '-' }} &bull; Gol. Darah: {{ $santri->golongan_darah ?? '-' }}</p>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Riwayat Alergi</span>
            <p class="text-xs font-bold {{ !empty($santri->alergi) ? 'text-rose-600' : 'text-slate-600' }}">
                {{ $santri->alergi ?: 'Tidak memiliki catatan alergi obat' }}
            </p>
        </div>
        <div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Diagnosa &amp; Layanan</span>
            <p class="text-xs font-semibold text-slate-800">
                @if(isset($rawatInap) && $rawatInap)
                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200 mr-1">
                        Rawat Inap {{ $rawatInap->kamar ? '(' . $rawatInap->kamar . ' - ' . ($rawatInap->tempat_tidur ?? 'Bed') . ')' : '' }}
                    </span>
                    {{ $rawatInap->diagnosa_awal ?: ($rawatInap->keluhan_masuk ?: ($pemeriksaan->penyakit->nama_penyakit ?? 'Rawat Inap')) }}
                @else
                    {{ $pemeriksaan->penyakit->nama_penyakit ?? ($pemeriksaan->diagnosa ?? 'Pemeriksaan Poli') }}
                @endif
            </p>
        </div>
    </div>

    @if(!$apotek || $apotek->status !== 'SELESAI')
    <!-- Dispensing Form -->
    <form id="formDispense" method="POST" action="{{ route('apotek.serahkan', $pendaftaran->id_pendaftaran) }}" class="space-y-6">
        @csrf
        <input type="hidden" name="id_pendaftaran" value="{{ $pendaftaran->id_pendaftaran }}">
        @if($apotek)
            <input type="hidden" name="id_apotek" value="{{ $apotek->id_apotek }}">
        @endif

        @if(isset($rawatInap) && $rawatInap)
        <!-- Banner Permintaan Rawat Inap -->
        <div class="p-4 bg-purple-50 border border-purple-200 rounded-xl flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-purple-600 text-white flex items-center justify-center flex-shrink-0 mt-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <div>
                <h3 class="text-xs font-bold text-purple-900">Permintaan Obat &amp; Cairan Bangsal Rawat Inap (Menunggu ACC)</h3>
                <p class="text-[11px] text-purple-700 leading-relaxed mt-0.5">
                    Daftar di bawah merupakan permintaan obat, cairan infus, atau alkes yang dicatat dari bangsal rawat inap (Kamar: <strong>{{ $rawatInap->kamar ?? '-' }}</strong> - Bed: <strong>{{ $rawatInap->tempat_tidur ?? '-' }}</strong>). Stok apotek <strong>belum berkurang</strong>. Klik tombol <strong>ACC &amp; Serahkan Obat ke Bangsal</strong> untuk memvalidasi dan memotong stok apotek secara otomatis.
                </p>
            </div>
        </div>
        @endif

        @php
            $itemsList = is_array($items) ? $items : (is_iterable($items) ? (method_exists($items, 'toArray') ? $items->toArray() : (array) $items) : []);
        @endphp

        @if(isset($pendingOrders) && $pendingOrders->count() > 1)
        <!-- Daftar Semua Order Menunggu ACC untuk Pasien Ini -->
        <div class="bg-white p-4 rounded-xl border border-amber-200 shadow-xs space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                    <h2 class="text-xs font-bold text-slate-900">Terdapat {{ $pendingOrders->count() }} Permintaan Obat / Barang Menunggu ACC untuk Pasien Ini</h2>
                    <p class="text-[11px] text-slate-500">Pilih salah satu permintaan di bawah untuk menelaah dan menyerahkan itemnya.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                @foreach($pendingOrders as $ordIdx => $ord)
                @php
                    $isActiveOrder = $apotek && (int) $apotek->id_apotek === (int) $ord->id_apotek;
                    $ordSummary = $ord->details->isNotEmpty()
                        ? $ord->details->map(fn($d) => ($d->obat?->nama_obat ?? 'Item') . ' (' . $d->qty . ')')->implode(', ')
                        : ($ord->catatan_resep ?: 'Permintaan bangsal');
                @endphp
                <a href="{{ route('apotek.show', $ord->id_apotek) }}"
                   class="p-3 rounded-xl border text-xs transition-all block {{ $isActiveOrder ? 'bg-blue-50 border-blue-500 ring-1 ring-blue-500' : 'bg-slate-50 border-slate-200 hover:border-blue-300 hover:bg-white' }}">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <span class="font-mono font-bold {{ $isActiveOrder ? 'text-blue-800' : 'text-slate-800' }}">
                            Permintaan #{{ $ordIdx + 1 }} ({{ $ord->no_apotek }})
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isActiveOrder ? 'bg-blue-600 text-white' : 'bg-amber-100 text-amber-800' }}">
                            {{ $isActiveOrder ? 'Sedang Ditelaah' : 'Pilih Order' }}
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-700 truncate">{{ $ordSummary }}</p>
                    <p class="text-[10px] text-slate-500 mt-0.5">{{ $ord->created_at ? \Carbon\Carbon::parse($ord->created_at)->format('d/m/Y H:i') : '-' }} WIB</p>
                </a>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Permintaan Obat / Barang & Instruksi Resep Dokter -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Permintaan Obat / Barang &amp; Instruksi Resep</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Daftar permintaan obat/alkes dari poli atau bangsal rawat inap beserta tarif kasir per item.</p>
                </div>
                @if(isset($rawatInap) && $rawatInap)
                    <span class="text-[11px] font-semibold text-purple-700 bg-purple-50 px-2.5 py-1 rounded-lg border border-purple-200">
                        Order Bangsal Rawat Inap
                    </span>
                @endif
            </div>

            @if(!empty($itemsList) && count($itemsList) > 0)
            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                            <th class="py-2.5 px-3.5 w-px text-center">No</th>
                            <th class="py-2.5 px-3.5">Nama Obat / Barang</th>
                            <th class="py-2.5 px-3.5 text-center whitespace-nowrap">Jumlah Diminta</th>
                            <th class="py-2.5 px-3.5 text-center whitespace-nowrap">Stok Apotek</th>
                            <th class="py-2.5 px-3.5 text-right whitespace-nowrap">Harga (Kasir)</th>
                            <th class="py-2.5 px-3.5">Aturan Pakai / Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @foreach($itemsList as $reqIdx => $reqIt)
                        @php
                            $reqIdObat = is_array($reqIt) ? ($reqIt['id_obat'] ?? null) : ($reqIt->id_obat ?? null);
                            $reqQty = max(1, (int) (is_array($reqIt) ? ($reqIt['qty'] ?? 1) : ($reqIt->qty ?? 1)));
                            $reqAturan = is_array($reqIt) ? ($reqIt['aturan_pakai'] ?? ($reqIt['keterangan'] ?? '-')) : ($reqIt->aturan_pakai ?? ($reqIt->keterangan ?? '-'));
                            $reqObat = $masterObats->firstWhere('id_obat', $reqIdObat);
                            $reqHarga = $reqObat ? (float) ($reqObat->harga_jual ?? 0) : 0.0;
                            $reqStok = $reqObat ? (int) $reqObat->stok : 0;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3.5 text-center text-slate-500">{{ $reqIdx + 1 }}</td>
                            <td class="py-2.5 px-3.5 font-semibold text-slate-900">
                                {{ $reqObat?->nama_obat ?? 'Item #' . ($reqIdObat ?? '-') }}
                            </td>
                            <td class="py-2.5 px-3.5 text-center font-mono font-bold text-slate-800 whitespace-nowrap">
                                {{ $reqQty }} {{ $reqObat?->satuan ?? 'item' }}
                            </td>
                            <td class="py-2.5 px-3.5 text-center whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold {{ $reqStok < $reqQty ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-700' }}">
                                    {{ number_format($reqStok) }} {{ $reqObat?->satuan ?? '' }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3.5 text-right whitespace-nowrap">
                                @if($reqHarga > 0)
                                    <span class="font-mono font-bold text-slate-900">Rp {{ number_format($reqHarga, 0, ',', '.') }}</span>
                                    @if($reqQty > 1)
                                        <span class="block text-[10px] text-slate-500 font-mono">Subtotal: Rp {{ number_format($reqHarga * $reqQty, 0, ',', '.') }}</span>
                                    @endif
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Gratis (Rp 0)</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3.5 text-slate-600">{{ $reqAturan ?: '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif

            @php
                $latestObsResep = isset($rawatInap) && $rawatInap->observasis ? $rawatInap->observasis->sortByDesc('id_observasi')->firstWhere(fn($o) => !empty($o->catatan_resep))?->catatan_resep : null;
                $teksResep = $apotek?->catatan_resep 
                    ?: ($latestObsResep 
                    ?: ($pemeriksaan?->resep_obat 
                    ?: ($rawatInap?->catatan_resep ?: 'Resep dimasukkan melalui telaah farmasi langsung.')));
            @endphp
            <div>
                <span class="text-[11px] font-semibold text-slate-600 block mb-1">Catatan / Instruksi Resep Dokter &amp; Bangsal:</span>
                <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-lg font-mono text-xs text-slate-800 whitespace-pre-line leading-relaxed">
                    {{ $teksResep }}
                </div>
            </div>
        </div>

        <!-- Tabel Item Obat yang Akan Diserahkan -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Item Obat yang Diserahkan &amp; Pengurangan Stok</h2>
                <button type="button" onclick="tambahBarisObatApotek()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg text-xs font-semibold transition-all">
                    <span>+ Tambah Obat</span>
                </button>
            </div>

            <!-- List Item Obat Dispense (Card Container - No overflow scroll clipping) -->
            <div id="containerDispense" class="space-y-3.5">
                @if(!empty($itemsList) && count($itemsList) > 0)
                    @foreach($itemsList as $idx => $it)
                    @php
                        $curIdObat = is_array($it) ? ($it['id_obat'] ?? null) : ($it->id_obat ?? null);
                        $curQty = is_array($it) ? ($it['qty'] ?? 1) : ($it->qty ?? 1);
                        $curAturan = is_array($it) ? ($it['aturan_pakai'] ?? ($it['keterangan'] ?? '')) : ($it->aturan_pakai ?? ($it->keterangan ?? ''));
                        $selectedObat = $masterObats->firstWhere('id_obat', $curIdObat);
                        $displayObat = $selectedObat ? $selectedObat->nama_obat . ' (' . $selectedObat->satuan . ') - Stok: ' . $selectedObat->stok : '';
                    @endphp
                    <div class="baris-dispense bg-slate-50/70 hover:bg-slate-50/90 border border-slate-200 rounded-xl p-4 transition-all" data-row-index="{{ $idx }}">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                            <!-- Kolom Nama Obat -->
                            <div class="md:col-span-5 relative livesearch-obat-cell">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5 flex items-center justify-between">
                                    <span>Nama Obat / Alkes</span>
                                    <span class="text-[10px] text-slate-400 font-normal">Cari live &bull; ↑↓ panah</span>
                                </label>
                                <div class="relative">
                                    <div class="relative flex items-center">
                                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                        </svg>
                                        <input type="text" autocomplete="off" placeholder="Ketik nama obat (muncul list)..." 
                                               value="{{ $displayObat }}"
                                               onfocus="bukaDropdownObatApotek(this)" oninput="liveSearchObatApotek(this)" onkeydown="handleObatApotekKeydown(event, this)" 
                                               class="input-display-obat w-full pl-9 pr-8 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
                                        <button type="button" onclick="clearObatApotekPilihan(this)" class="btn-clear-obat absolute right-2.5 top-2 text-slate-400 hover:text-rose-600 transition-colors {{ $selectedObat ? '' : 'hidden' }}" title="Hapus pilihan obat">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                    <div class="dropdown-list-obat absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto divide-y divide-slate-100 hidden"></div>
                                    <select name="items[{{ $idx }}][id_obat]" required class="select-obat hidden">
                                        <option value="">-- Pilih Obat --</option>
                                        @foreach($masterObats as $obat)
                                            <option value="{{ $obat->id_obat }}" 
                                                    data-stok="{{ $obat->stok }}" 
                                                    data-nama="{{ $obat->nama_obat }}" 
                                                    data-satuan="{{ $obat->satuan }}"
                                                    data-lokasi="{{ $obat->lokasi_rak ?? '-' }}"
                                                    {{ ($curIdObat == $obat->id_obat) ? 'selected' : '' }}>
                                                {{ $obat->nama_obat }} (Stok: {{ $obat->stok }} {{ $obat->satuan }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <!-- Kolom Jumlah (Qty) -->
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Jumlah (Qty)
                                </label>
                                <input type="number" name="items[{{ $idx }}][qty]" min="1" value="{{ $curQty }}" required 
                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm input-qty">
                            </div>

                            <!-- Kolom Aturan Pakai -->
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Aturan Pakai / Etiket
                                </label>
                                <input type="text" name="items[{{ $idx }}][aturan_pakai]" value="{{ $curAturan }}" placeholder="Contoh: 3x1 sesudah makan" 
                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm input-aturan">
                            </div>

                            <!-- Tombol Hapus Baris -->
                            <div class="md:col-span-1 flex items-center justify-end pb-0.5">
                                <button type="button" onclick="hapusBarisDispense(this)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" title="Hapus obat ini">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                    @endforeach
                @else
                    <div class="baris-dispense bg-slate-50/70 hover:bg-slate-50/90 border border-slate-200 rounded-xl p-4 transition-all" data-row-index="0">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                            <!-- Kolom Nama Obat -->
                            <div class="md:col-span-5 relative livesearch-obat-cell">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5 flex items-center justify-between">
                                    <span>Nama Obat / Alkes</span>
                                    <span class="text-[10px] text-slate-400 font-normal">Cari live &bull; ↑↓ panah</span>
                                </label>
                                <div class="relative">
                                    <div class="relative flex items-center">
                                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                        </svg>
                                        <input type="text" autocomplete="off" placeholder="Ketik nama obat (muncul list)..." 
                                               onfocus="bukaDropdownObatApotek(this)" oninput="liveSearchObatApotek(this)" onkeydown="handleObatApotekKeydown(event, this)" 
                                               class="input-display-obat w-full pl-9 pr-8 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
                                        <button type="button" onclick="clearObatApotekPilihan(this)" class="btn-clear-obat absolute right-2.5 top-2 text-slate-400 hover:text-rose-600 transition-colors hidden" title="Hapus pilihan obat">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                    <div class="dropdown-list-obat absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto divide-y divide-slate-100 hidden"></div>
                                    <select name="items[0][id_obat]" required class="select-obat hidden">
                                        <option value="">-- Pilih Obat --</option>
                                        @foreach($masterObats as $obat)
                                            <option value="{{ $obat->id_obat }}" 
                                                    data-stok="{{ $obat->stok }}" 
                                                    data-nama="{{ $obat->nama_obat }}" 
                                                    data-satuan="{{ $obat->satuan }}"
                                                    data-lokasi="{{ $obat->lokasi_rak ?? '-' }}">
                                                {{ $obat->nama_obat }} (Stok: {{ $obat->stok }} {{ $obat->satuan }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <!-- Kolom Jumlah (Qty) -->
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Jumlah (Qty)
                                </label>
                                <input type="number" name="items[0][qty]" min="1" value="1" required 
                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm input-qty">
                            </div>

                            <!-- Kolom Aturan Pakai -->
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Aturan Pakai / Etiket
                                </label>
                                <input type="text" name="items[0][aturan_pakai]" placeholder="Contoh: 3x1 sesudah makan" 
                                       class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm input-aturan">
                            </div>

                            <!-- Tombol Hapus Baris -->
                            <div class="md:col-span-1 flex items-center justify-end pb-0.5">
                                <button type="button" onclick="hapusBarisDispense(this)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" title="Hapus obat ini">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Apoteker / Konseling Pasien</label>
                <textarea name="catatan_apoteker" rows="2" placeholder="Informasi cara pakai khusus atau pantangan minum obat..." 
                          class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg text-slate-800 focus:ring-2 focus:ring-blue-500 focus:outline-none"></textarea>
            </div>
        </div>

        <!-- Tombol Serahkan Obat -->
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('apotek.index') }}" class="px-5 py-2.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-all">
                Kembali
            </a>
            <button type="button" onclick="bukaModalKonfirmasiSerahkan()" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-500/20 transition-all flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ (isset($rawatInap) && $rawatInap) ? 'ACC & Serahkan Obat ke Bangsal' : 'Serahkan Obat ke Pasien' }}</span>
            </button>
        </div>
    </form>

    <!-- MODAL KONFIRMASI DISPENSING / PENYERAHAN OBAT -->
    <div id="modalKonfirmasiSerahkan" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm hidden p-4">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-bold shadow-sm shadow-emerald-500/20">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">{{ (isset($rawatInap) && $rawatInap) ? 'ACC & Penyerahan Obat Rawat Inap' : 'Konfirmasi Penyerahan Obat' }}</h3>
                        <p class="text-[11px] text-slate-500">Pasien: {{ $santri->nama ?? '-' }} (RM: {{ $santri->no_rm ?? '-' }})</p>
                    </div>
                </div>
                <button type="button" onclick="tutupModalKonfirmasiSerahkan()" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="p-6 space-y-4">
                <!-- Warning Banner jika stok kurang -->
                <div id="modalStokKurangAlert" class="hidden p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 text-xs flex items-center gap-2.5">
                    <svg class="w-5 h-5 flex-shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span id="modalStokKurangText" class="font-bold">Stok tidak mencukupi</span>
                </div>

                <!-- Ringkasan Item Resep -->
                <div>
                    <h4 class="text-xs font-bold text-slate-700 uppercase mb-2">Ringkasan Item Obat &amp; Cek Stok:</h4>
                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                                <tr>
                                    <th class="py-2 px-3 min-w-[150px]">Nama Obat</th>
                                    <th class="py-2 px-3 min-w-[150px]">Aturan Pakai</th>
                                    <th class="py-2 px-3 w-px whitespace-nowrap text-center">Qty</th>
                                    <th class="py-2 px-3 w-px whitespace-nowrap text-center">Stok</th>
                                    <th class="py-2 px-3 w-px whitespace-nowrap text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100" id="modalReviewTbody">
                                <!-- Populated dynamically by JS -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="text-[11px] text-slate-500 bg-slate-50 p-3 rounded-xl border border-slate-200 leading-relaxed">
                    <span class="font-bold text-slate-700 block mb-0.5">Mekanisme Transaksi Atomik:</span>
                    {{ (isset($rawatInap) && $rawatInap) 
                        ? 'Menyetujui (ACC) permintaan ini akan langsung memotong stok apotek secara atomik, mencatat kartu stok keluar bangsal, dan memperbarui status permintaan menjadi SELESAI.' 
                        : 'Penyerahan obat akan langsung memotong saldo stok pada master obat secara atomik, mencatat mutasi pada buku kartu stok keluar, dan memperbarui status resep menjadi SELESAI.' }}
                </div>
            </div>

            <!-- Modal Footer Actions -->
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
                <button type="button" onclick="tutupModalKonfirmasiSerahkan()" class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-lg transition-all">
                    Batal
                </button>
                <button type="button" id="btnSubmitDispenseFinal" onclick="submitDispenseFinal()" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-xs font-bold rounded-lg shadow-sm shadow-emerald-500/20 transition-all flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ (isset($rawatInap) && $rawatInap) ? 'ACC & Potong Stok Obat Bangsal' : 'Konfirmasi & Serahkan Obat' }}</span>
                </button>
            </div>
        </div>
    </div>
    @else
    <!-- Sudah Diserahkan Card (Hanya Edit, Tanpa Hapus/ACC/Serahkan) -->
    <form method="POST" action="{{ route('apotek.update-riwayat', $apotek->id_apotek) }}" class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm space-y-4">
        @csrf
        @method('PUT')

        <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-slate-100 pb-3 gap-3">
            <div>
                <span class="text-[10px] text-slate-500 uppercase font-bold block">Bukti Transaksi Apotek (Mode Edit Riwayat)</span>
                <h3 class="text-base font-bold text-slate-900 font-mono">{{ $apotek->no_apotek }}</h3>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('apotek.cetak-etiket', $apotek->id_apotek) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded-xl shadow-sm transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak Etiket Obat</span>
                </a>
            </div>
        </div>

        <div class="flex items-center justify-between text-xs text-slate-600 bg-slate-50 p-3 rounded-lg border border-slate-200">
            <div>Diserahkan oleh: <strong class="text-slate-800">{{ $apotek->petugas->nama_lengkap ?? 'Apoteker' }}</strong></div>
            <div class="font-mono text-slate-600">{{ $apotek->tanggal_penyerahan ? \Carbon\Carbon::parse($apotek->tanggal_penyerahan)->format('d/m/Y H:i') : '-' }} WIB</div>
        </div>

        <h4 class="text-xs font-bold text-slate-700">Daftar Obat yang Telah Diserahkan (Edit Aturan Pakai):</h4>
        <div class="overflow-x-auto border border-slate-200 rounded-lg">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3 min-w-[200px]">Nama Obat</th>
                        <th class="py-2.5 px-3 w-px whitespace-nowrap">Jumlah Diserahkan</th>
                        <th class="py-2.5 px-3 min-w-[220px]">Aturan Pakai / Etiket</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($apotek->details as $itemDetail)
                    <tr>
                        <td class="py-2.5 px-3 min-w-[200px] font-semibold text-slate-800">{{ $itemDetail->obat->nama_obat ?? '-' }}</td>
                        <td class="py-2.5 px-3 w-px whitespace-nowrap font-mono">{{ $itemDetail->qty }} {{ $itemDetail->obat->satuan ?? 'item' }}</td>
                        <td class="py-2.5 px-3 min-w-[220px]">
                            <input type="text" name="details[{{ $itemDetail->id_detail }}][aturan_pakai]"
                                   value="{{ old('details.' . $itemDetail->id_detail . '.aturan_pakai', $itemDetail->aturan_pakai) }}"
                                   placeholder="Contoh: 3x1 sesudah makan"
                                   class="w-full px-3 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="py-4 text-center text-slate-500">Tidak ada rincian item apotek detail.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            <label for="edit_catatan_apoteker" class="block text-xs font-semibold text-slate-700 mb-1">Catatan Apoteker</label>
            <textarea name="catatan_apoteker" id="edit_catatan_apoteker" rows="2"
                      placeholder="Catatan konseling atau informasi tambahan..."
                      class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('catatan_apoteker', $apotek->catatan_apoteker) }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
            <a href="{{ route('apotek.index', ['tab' => 'riwayat']) }}" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-all">
                Kembali ke Riwayat
            </a>
            <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                Simpan Perubahan
            </button>
        </div>
    </form>
    @endif
</div>

@push('scripts')
<script>
    let barisApotekIdx = 100;
    let debounceObatApotekMap = {};

    // --- Keyboard Navigation Helper (Arrow Up, Arrow Down, Enter, Escape, Tab) ---
    function handleLiveSearchKeydown(e, listEl, input = null) {
        if (!listEl) return;
        const items = listEl.querySelectorAll('.livesearch-item');
        if (items.length === 0) {
            if (e.key === 'Escape') {
                listEl.classList.add('hidden');
            } else if (e.key === 'Enter') {
                e.preventDefault();
            }
            return;
        }

        let currentIndex = -1;
        items.forEach((item, idx) => {
            if (item.classList.contains('is-active')) currentIndex = idx;
        });

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (listEl.classList.contains('hidden')) {
                listEl.classList.remove('hidden');
                currentIndex = 0;
            } else {
                currentIndex = (currentIndex + 1) % items.length;
            }
            highlightLiveSearchItem(items, currentIndex);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (listEl.classList.contains('hidden')) {
                listEl.classList.remove('hidden');
                currentIndex = items.length - 1;
            } else {
                currentIndex = (currentIndex - 1 + items.length) % items.length;
            }
            highlightLiveSearchItem(items, currentIndex);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (!listEl.classList.contains('hidden')) {
                if (currentIndex >= 0 && currentIndex < items.length) {
                    items[currentIndex].click();
                } else if (items.length > 0) {
                    items[0].click();
                }
            }
        } else if (e.key === 'Tab') {
            if (!listEl.classList.contains('hidden') && items.length > 0) {
                if (currentIndex >= 0 && currentIndex < items.length) {
                    items[currentIndex].click();
                } else {
                    items[0].click();
                }
            }
        } else if (e.key === 'Escape') {
            e.preventDefault();
            listEl.classList.add('hidden');
            clearLiveSearchHighlight(items);
        }
    }

    function highlightLiveSearchItem(items, index) {
        items.forEach((item, idx) => {
            if (idx === index) {
                item.classList.add('is-active', 'bg-blue-50', 'border-l-4', 'border-blue-600');
                item.classList.remove('border-transparent');
                item.scrollIntoView({ block: 'nearest' });
            } else {
                item.classList.remove('is-active', 'bg-blue-50', 'border-l-4', 'border-blue-600');
                item.classList.add('border-transparent');
            }
        });
    }

    function clearLiveSearchHighlight(items) {
        items.forEach(item => {
            item.classList.remove('is-active', 'bg-blue-50', 'border-l-4', 'border-blue-600');
            item.classList.add('border-transparent');
        });
    }

    function handleObatApotekKeydown(e, input) {
        const tr = input.closest('.baris-dispense') || input.closest('.livesearch-obat-cell') || input.closest('tr');
        if (!tr) return;
        const listEl = tr.querySelector('.dropdown-list-obat');
        if (!listEl) return;

        if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && (listEl.classList.contains('hidden') || listEl.querySelectorAll('.livesearch-item').length === 0)) {
            e.preventDefault();
            liveSearchObatApotek(input, true);
            return;
        }

        handleLiveSearchKeydown(e, listEl, input);
    }

    function bukaDropdownObatApotek(input) {
        liveSearchObatApotek(input);
    }

    function liveSearchObatApotek(input, immediate = false) {
        const tr = input.closest('.baris-dispense') || input.closest('.livesearch-obat-cell') || input.closest('tr');
        if (!tr) return;
        const listEl = tr.querySelector('.dropdown-list-obat');
        const btnClear = tr.querySelector('.btn-clear-obat');
        const q = input.value.trim();
        const rowId = tr.dataset.rowIndex || String(barisApotekIdx);

        if (btnClear) {
            if (input.value) {
                btnClear.classList.remove('hidden');
            } else {
                btnClear.classList.add('hidden');
            }
        }

        clearTimeout(debounceObatApotekMap[rowId]);

        const executeSearch = () => {
            fetch(`{{ route('obat.search') }}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                if (!listEl) return;
                listEl.innerHTML = '';
                if (!data || data.length === 0) {
                    listEl.innerHTML = '<div class="p-3 text-center text-slate-400 text-xs">Obat tidak ditemukan</div>';
                    listEl.classList.remove('hidden');
                    return;
                }

                data.forEach((item, idx) => {
                    const div = document.createElement('div');
                    div.className = 'livesearch-item p-2.5 hover:bg-blue-50/80 cursor-pointer flex items-center justify-between text-xs transition border-b border-slate-100 last:border-b-0 border-l-4 ' + (idx === 0 ? 'is-active bg-blue-50 border-blue-600' : 'border-transparent');
                    div.innerHTML = `
                        <div class="pr-2">
                            <div class="font-bold text-slate-800">${item.nama_obat}</div>
                            <div class="text-[10px] text-slate-500">${item.satuan} &bull; Rak: ${item.lokasi_rak || '-'}</div>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold ${item.is_low_stock ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'}">
                                Stok: ${item.stok}
                            </span>
                        </div>
                    `;
                    div.onmouseenter = () => {
                        const allItems = listEl.querySelectorAll('.livesearch-item');
                        highlightLiveSearchItem(allItems, idx);
                    };
                    div.onclick = () => pilihObatApotekItem(tr, item);
                    listEl.appendChild(div);
                });
                listEl.classList.remove('hidden');
            })
            .catch(() => {
                if (listEl) listEl.classList.add('hidden');
            });
        };

        if (immediate) {
            executeSearch();
        } else {
            debounceObatApotekMap[rowId] = setTimeout(executeSearch, 150);
        }
    }

    function pilihObatApotekItem(tr, item) {
        const input = tr.querySelector('.input-display-obat');
        const select = tr.querySelector('.select-obat');
        const listEl = tr.querySelector('.dropdown-list-obat');
        const btnClear = tr.querySelector('.btn-clear-obat');

        if (input) {
            input.value = `${item.nama_obat} (${item.satuan}) - Stok: ${item.stok}`;
        }

        if (select) {
            let opt = select.querySelector(`option[value="${item.id_obat}"]`);
            if (!opt) {
                opt = document.createElement('option');
                opt.value = item.id_obat;
                select.appendChild(opt);
            }
            opt.setAttribute('data-nama', item.nama_obat);
            opt.setAttribute('data-satuan', item.satuan);
            opt.setAttribute('data-stok', item.stok);
            opt.setAttribute('data-lokasi', item.lokasi_rak || '-');
            opt.innerText = `${item.nama_obat} (Stok: ${item.stok} ${item.satuan})`;
            select.value = item.id_obat;
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        if (btnClear) btnClear.classList.remove('hidden');
        if (listEl) listEl.classList.add('hidden');

        // Auto focus to Qty input for keyboard efficiency
        const qtyInput = tr.querySelector('.input-qty') || tr.querySelector('input[name*="[qty]"]');
        if (qtyInput) {
            setTimeout(() => {
                qtyInput.focus();
                qtyInput.select();
            }, 50);
        }
    }

    function clearObatApotekPilihan(btn) {
        const tr = btn.closest('.baris-dispense') || btn.closest('tr');
        const input = tr.querySelector('.input-display-obat');
        const select = tr.querySelector('.select-obat');
        const listEl = tr.querySelector('.dropdown-list-obat');

        if (input) {
            input.value = '';
            input.focus();
        }
        if (select) {
            select.value = '';
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
        btn.classList.add('hidden');
        if (listEl) listEl.classList.add('hidden');
        liveSearchObatApotek(input);
    }

    // Dismiss open dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        document.querySelectorAll('.livesearch-obat-cell').forEach(cell => {
            if (!cell.contains(e.target)) {
                const listO = cell.querySelector('.dropdown-list-obat');
                if (listO) listO.classList.add('hidden');
            }
        });
    });

    function tambahBarisObatApotek() {
        const container = document.getElementById('containerDispense');
        const optionsObat = `@foreach($masterObats as $obat)<option value="{{ $obat->id_obat }}" data-stok="{{ $obat->stok }}" data-nama="{{ $obat->nama_obat }}" data-satuan="{{ $obat->satuan }}" data-lokasi="{{ $obat->lokasi_rak ?? '-' }}">{{ $obat->nama_obat }} (Stok: {{ $obat->stok }} {{ $obat->satuan }})</option>@endforeach`;

        const newRow = document.createElement('div');
        newRow.className = 'baris-dispense bg-slate-50/70 hover:bg-slate-50/90 border border-slate-200 rounded-xl p-4 transition-all';
        newRow.dataset.rowIndex = barisApotekIdx;
        newRow.innerHTML = `
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                <div class="md:col-span-5 relative livesearch-obat-cell">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5 flex items-center justify-between">
                        <span>Nama Obat / Alkes</span>
                        <span class="text-[10px] text-slate-400 font-normal">Cari live &bull; ↑↓ panah</span>
                    </label>
                    <div class="relative">
                        <div class="relative flex items-center">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" autocomplete="off" placeholder="Ketik nama obat (muncul list)..." 
                                   onfocus="bukaDropdownObatApotek(this)" oninput="liveSearchObatApotek(this)" onkeydown="handleObatApotekKeydown(event, this)" 
                                   class="input-display-obat w-full pl-9 pr-8 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm">
                            <button type="button" onclick="clearObatApotekPilihan(this)" class="btn-clear-obat absolute right-2.5 top-2 text-slate-400 hover:text-rose-600 transition-colors hidden" title="Hapus pilihan obat">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <div class="dropdown-list-obat absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl max-h-56 overflow-y-auto divide-y divide-slate-100 hidden"></div>
                        <select name="items[${barisApotekIdx}][id_obat]" required class="select-obat hidden">
                            <option value="">-- Pilih Obat --</option>
                            ${optionsObat}
                        </select>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jumlah (Qty)</label>
                    <input type="number" name="items[${barisApotekIdx}][qty]" min="1" value="1" required 
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm input-qty">
                </div>

                <div class="md:col-span-4">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Aturan Pakai / Etiket</label>
                    <input type="text" name="items[${barisApotekIdx}][aturan_pakai]" placeholder="Contoh: 3x1 sesudah makan" 
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm input-aturan">
                </div>

                <div class="md:col-span-1 flex items-center justify-end pb-0.5">
                    <button type="button" onclick="hapusBarisDispense(this)" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" title="Hapus obat ini">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </div>
            </div>
        `;
        container.appendChild(newRow);
        barisApotekIdx++;
    }

    function hapusBarisDispense(btn) {
        const rows = document.querySelectorAll('#containerDispense .baris-dispense');
        if (rows.length > 1) {
            btn.closest('.baris-dispense').remove();
        } else {
            const tr = btn.closest('.baris-dispense');
            clearObatApotekPilihan(tr.querySelector('.btn-clear-obat'));
            tr.querySelector('input[type="number"]').value = '1';
            const aturan = tr.querySelector('input[name*="[aturan_pakai]"]');
            if (aturan) aturan.value = '';
        }
    }

    function bukaModalKonfirmasiSerahkan() {
        const rows = document.querySelectorAll('#containerDispense .baris-dispense');
        const modalTbody = document.getElementById('modalReviewTbody');
        modalTbody.innerHTML = '';

        let hasItems = false;
        let anyInsufficient = false;
        let insufficientNames = [];

        rows.forEach(tr => {
            const select = tr.querySelector('select');
            const qtyInput = tr.querySelector('input[type="number"]');
            const aturanInput = tr.querySelector('input[type="text"]');

            if (!select || !select.value) return;

            const selectedOption = select.selectedOptions[0];
            const namaObat = selectedOption.getAttribute('data-nama') || selectedOption.text.split(' (Stok:')[0];
            const stokTersedia = parseInt(selectedOption.getAttribute('data-stok') || '0', 10);
            const satuan = selectedOption.getAttribute('data-satuan') || 'item';
            const qty = parseInt(qtyInput.value || '1', 10);
            const aturan = aturanInput ? aturanInput.value : '-';

            hasItems = true;
            const isKurang = stokTersedia < qty;
            if (isKurang) {
                anyInsufficient = true;
                insufficientNames.push(`${namaObat} (Tersedia: ${stokTersedia}, Diminta: ${qty})`);
            }

            const trReview = document.createElement('tr');
            trReview.innerHTML = `
                <td class="py-2 px-3 font-semibold text-slate-800">${namaObat}</td>
                <td class="py-2 px-3 text-slate-600">${aturan || '-'}</td>
                <td class="py-2 px-3 text-center font-bold font-mono text-slate-800">${qty} ${satuan}</td>
                <td class="py-2 px-3 text-center font-mono ${isKurang ? 'text-rose-600 font-bold' : 'text-slate-600'}">${stokTersedia}</td>
                <td class="py-2 px-3 text-center">
                    ${isKurang 
                        ? '<span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">Stok Kurang</span>'
                        : '<span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Aman</span>'
                    }
                </td>
            `;
            modalTbody.appendChild(trReview);
        });

        if (!hasItems) {
            (window.showAppAlert || alert)('Silakan pilih minimal 1 item obat sebelum melakukan penyerahan.', 'warning');
            return;
        }

        const alertBox = document.getElementById('modalStokKurangAlert');
        const alertText = document.getElementById('modalStokKurangText');
        const btnSubmit = document.getElementById('btnSubmitDispenseFinal');

        if (anyInsufficient) {
            alertBox.classList.remove('hidden');
            alertText.textContent = 'Peringatan: Stok obat tidak mencukupi untuk item: ' + insufficientNames.join(', ') + '. Tombol penyerahan dinonaktifkan.';
            btnSubmit.disabled = true;
        } else {
            alertBox.classList.add('hidden');
            btnSubmit.disabled = false;
        }

        document.getElementById('modalKonfirmasiSerahkan').classList.remove('hidden');
    }

    function tutupModalKonfirmasiSerahkan() {
        document.getElementById('modalKonfirmasiSerahkan').classList.add('hidden');
    }

    function submitDispenseFinal() {
        const btnSubmit = document.getElementById('btnSubmitDispenseFinal');
        if (btnSubmit.disabled) return;
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = 'Memproses Transaksi...';
        document.getElementById('formDispense').submit();
    }
</script>
@endpush
@endsection
