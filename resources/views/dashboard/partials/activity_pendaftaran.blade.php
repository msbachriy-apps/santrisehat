{{-- Activity Pendaftaran / Front Office: Registrasi Pasien & Kasir Pembayaran --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">

    {{-- Kolom Kiri (7 Cols): Dual Tab Antrean Loket & Antrean Kasir Siap Bayar --}}
    <div class="lg:col-span-7 space-y-6">

        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                {{-- Tab Navigation Header --}}
                <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-3">
                    <div class="flex items-center gap-1.5 p-1 bg-slate-100/80 rounded-xl">
                        <button type="button" id="tab-btn-pendaftaran" onclick="switchFoDeskTab('pendaftaran')"
                                class="px-3.5 py-2 rounded-lg text-xs font-bold transition-all shadow-xs bg-white text-blue-600">
                            <span class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                                <span>Antrean Registrasi Loket Hari Ini</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-blue-50 text-blue-700 border border-blue-200 font-mono font-bold">
                                    {{ count($antreanPendaftaranList ?? []) }}
                                </span>
                            </span>
                        </button>
                        <button type="button" id="tab-btn-kasir" onclick="switchFoDeskTab('kasir')"
                                class="px-3.5 py-2 rounded-lg text-xs font-bold transition-all text-slate-600 hover:text-slate-900">
                            <span class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>Kasir Siap Bayar</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono font-bold">
                                    {{ count($antreanKasirSiapBayar ?? []) }}
                                </span>
                            </span>
                        </button>
                    </div>

                    {{-- Link Cepat Header --}}
                    <div id="tab-action-pendaftaran">
                        <a href="{{ route('pendaftaran.index') }}" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors">
                            Semua Registrasi &rarr;
                        </a>
                    </div>
                    <div id="tab-action-kasir" class="hidden">
                        <a href="{{ route('pembayaran.index') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-800 transition-colors">
                            Semua Tagihan &rarr;
                        </a>
                    </div>
                </div>

                {{-- Tab 1: Antrean Registrasi Pendaftaran --}}
                <div id="tab-pane-pendaftaran" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/75 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                <th class="py-3 px-4">No. Antrean</th>
                                <th class="py-3 px-4">Santri</th>
                                <th class="py-3 px-4">Layanan</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center">Aksi Loket</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($antreanPendaftaranList ?? [] as $daftar)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 text-xs border border-blue-200/80 inline-block font-mono">
                                        {{ $daftar->nomor_antrean ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 min-w-[140px]">
                                    <div class="font-bold text-slate-900">{{ $daftar->santri->nama ?? 'Nama Santri' }}</div>
                                    <div class="text-[10px] text-slate-400">RM: {{ $daftar->santri->no_rm ?? '-' }} &bull; {{ $daftar->santri->asrama ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @php
                                        $jp = strtoupper($daftar->jenis_pelayanan ?? 'RAWAT_JALAN');
                                    @endphp
                                    @if($jp === 'RAWAT_INAP')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                            Rawat Inap
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                            Rawat Jalan
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    @php
                                        $st = strtoupper($daftar->status ?? 'MENUNGGU');
                                    @endphp
                                    @if(in_array($st, ['MENUNGGU', 'MENUNGGU_PEMERIKSAAN']))
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            Menunggu Poli
                                        </span>
                                    @elseif($st === 'DIPERIKSA')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                            Sedang Diperiksa
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                                            {{ str_replace('_', ' ', $st) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1.5">
                                        @if(Route::has('pendaftaran.cetak'))
                                        <a href="{{ route('pendaftaran.cetak', $daftar->id_pendaftaran) }}" target="_blank"
                                           class="p-1.5 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-blue-50 transition-colors" title="Cetak Karcis Antrean">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        </a>
                                        @endif
                                        <a href="{{ route('pendaftaran.show', $daftar->id_pendaftaran) }}" 
                                           class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white transition-all shadow-2xs">
                                            Detail &rarr;
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400 text-xs">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-8 h-8 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                        <p class="font-bold text-slate-600">Belum Ada Pendaftaran Pasien Hari Ini</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">Gunakan tombol "Daftarkan Pasien Baru" untuk mencatat santri berobat.</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Tab 2: Antrean Kasir Siap Bayar --}}
                <div id="tab-pane-kasir" class="hidden overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/75 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                <th class="py-3 px-4">No. Tagihan</th>
                                <th class="py-3 px-4">Santri</th>
                                <th class="py-3 px-4">Layanan</th>
                                <th class="py-3 px-4 text-right">Total Tagihan</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-right">Aksi Kasir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($antreanKasirSiapBayar ?? [] as $bayar)
                            @php
                                $santri = $bayar->pendaftaran?->santri;
                                $isInap = !empty($bayar->id_rawat_inap);
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-slate-900 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $bayar->no_pembayaran ?? ('INV-' . $bayar->id_pembayaran) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 min-w-[140px]">
                                    <div class="font-bold text-slate-900">{{ $santri->nama ?? 'Nama Santri' }}</div>
                                    <div class="text-[10px] text-slate-400">RM: {{ $santri->no_rm ?? '-' }} &bull; {{ $santri->asrama ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if($isInap)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                            Rawat Inap
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                            Rawat Jalan
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="font-mono font-black text-xs text-slate-900">
                                        Rp {{ number_format($bayar->grand_total ?? 0, 0, ',', '.') }}
                                    </div>
                                    @if($bayar->diskon > 0)
                                        <div class="text-[9px] text-rose-500 font-semibold">
                                            Subsidi: -Rp {{ number_format($bayar->diskon, 0, ',', '.') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Siap Bayar
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <a href="{{ route('pembayaran.show', $bayar->id_pembayaran) }}" 
                                       class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-2xs transition">
                                        <span>Proses Bayar</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400 text-xs">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-8 h-8 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <p class="font-bold text-slate-600">Tidak Ada Antrean Tagihan Kasir</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">Semua tagihan yang tuntas tindakan telah diselesaikan.</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="p-4 bg-slate-50/50 border-t border-slate-100 flex items-center justify-between flex-wrap gap-2">
                <span class="text-xs text-slate-500 font-medium">Data antrean pendaftaran &amp; billing kasir tersinkronisasi langsung</span>
                <span class="text-xs font-semibold text-slate-600">SantriSehat V2 &bull; Meja Front Office</span>
            </div>
        </div>

    </div>

    {{-- Kolom Kanan (5 Cols): Rekap Kasir & Alur Pelayanan Front Office --}}
    <div class="lg:col-span-5 space-y-6">

        {{-- 1. Ringkasan Kasir & Keuangan Hari Ini --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 space-y-3">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <h3 class="text-sm font-bold text-slate-900">Rekap Kasir FO Hari Ini</h3>
                </div>
                <a href="{{ route('pembayaran.index') }}" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors">
                    Buku Kas &rarr;
                </a>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-1">
                <div class="p-3 bg-emerald-50/60 rounded-xl border border-emerald-100">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Kas Masuk Hari Ini</span>
                    <div class="text-base sm:text-lg font-black text-emerald-700 font-mono mt-0.5">
                        Rp {{ number_format($totalUangMasuk ?? 0, 0, ',', '.') }}
                    </div>
                </div>
                <div class="p-3 bg-blue-50/60 rounded-xl border border-blue-100">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700">Transaksi Lunas</span>
                    <div class="text-base sm:text-lg font-black text-blue-700 font-mono mt-0.5">
                        {{ number_format($transaksiLunas ?? 0) }} <span class="text-xs font-normal text-slate-500">Struk</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Panduan Alur Layanan Terpadu Front Office --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 space-y-4">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                <h3 class="text-sm font-bold text-slate-900">Alur Kerja Front Office (Pendaftaran &amp; Kasir)</h3>
            </div>

            <ol class="space-y-3 text-xs text-slate-600">
                <li class="flex items-start gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-blue-100 text-blue-700 font-bold flex items-center justify-center shrink-0 text-[10px]">1</span>
                    <span><strong>Pendaftaran:</strong> Cari NIS / No. RM santri &bull; Cetak nomor antrean poli.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-purple-100 text-purple-700 font-bold flex items-center justify-center shrink-0 text-[10px]">2</span>
                    <span><strong>Pemeriksaan:</strong> Santri diperiksa dokter &amp; resep diproses apotek.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 font-bold flex items-center justify-center shrink-0 text-[10px]">3</span>
                    <span><strong>Pembayaran:</strong> Lunasi tagihan di kasir &bull; Cetak kuitansi bukti pembayaran.</span>
                </li>
            </ol>
        </div>

    </div>

</div>

<script>
function switchFoDeskTab(tab) {
    const panePendaftaran = document.getElementById('tab-pane-pendaftaran');
    const paneKasir = document.getElementById('tab-pane-kasir');
    const btnPendaftaran = document.getElementById('tab-btn-pendaftaran');
    const btnKasir = document.getElementById('tab-btn-kasir');
    const actPendaftaran = document.getElementById('tab-action-pendaftaran');
    const actKasir = document.getElementById('tab-action-kasir');

    if (tab === 'pendaftaran') {
        panePendaftaran?.classList.remove('hidden');
        paneKasir?.classList.add('hidden');
        actPendaftaran?.classList.remove('hidden');
        actKasir?.classList.add('hidden');

        btnPendaftaran?.classList.add('bg-white', 'text-blue-600', 'shadow-xs');
        btnPendaftaran?.classList.remove('text-slate-600');
        btnKasir?.classList.remove('bg-white', 'text-emerald-600', 'shadow-xs');
        btnKasir?.classList.add('text-slate-600');
    } else {
        panePendaftaran?.classList.add('hidden');
        paneKasir?.classList.remove('hidden');
        actPendaftaran?.classList.add('hidden');
        actKasir?.classList.remove('hidden');

        btnKasir?.classList.add('bg-white', 'text-emerald-600', 'shadow-xs');
        btnKasir?.classList.remove('text-slate-600');
        btnPendaftaran?.classList.remove('bg-white', 'text-blue-600', 'shadow-xs');
        btnPendaftaran?.classList.add('text-slate-600');
    }
}
</script>
