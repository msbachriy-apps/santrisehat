{{-- Activity Kasir / Keuangan: Daftar Antrean Kasir Siap Bayar --}}
<div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col justify-between">
    <div>
        <div class="p-5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-blue-600 animate-pulse"></span>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Daftar Antrean Kasir Siap Bayar</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Tagihan santri yang seluruh tahapan klinisnya (poli, apotek, atau rawat inap) telah tuntas dan siap dilunasi</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-full border border-blue-200 shadow-2xs">
                    {{ count($antreanKasirSiapBayar ?? []) }} Siap Bayar
                </span>
                <a href="{{ route('pembayaran.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition-colors">
                    Semua Tagihan &rarr;
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/75 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3 px-4">No. Tagihan</th>
                        <th class="py-3 px-4">Santri</th>
                        <th class="py-3 px-4">Layanan</th>
                        <th class="py-3 px-4">Rincian Biaya</th>
                        <th class="py-3 px-4 text-right">Total Tagihan</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($antreanKasirSiapBayar ?? [] as $bayar)
                    @php
                        $kelayakan = $bayar->cekKelayakanBayar();
                        $santri = $bayar->pendaftaran?->santri;
                        $isInap = !empty($bayar->id_rawat_inap);
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-3.5 px-4 font-mono font-bold text-slate-900 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 shadow-2xs">
                                {{ $bayar->no_pembayaran ?? ('INV-' . $bayar->id_pembayaran) }}
                            </span>
                            <div class="text-[10px] text-slate-400 font-mono mt-1">
                                Reg: {{ $bayar->pendaftaran?->nomor_antrean ?? '-' }}
                            </div>
                        </td>
                        <td class="py-3.5 px-4 min-w-[160px]">
                            <div class="font-bold text-slate-900">{{ $santri->nama ?? 'Nama Santri' }}</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">
                                RM: <span class="font-mono text-slate-600 font-semibold">{{ $santri->no_rm ?? '-' }}</span> &bull; {{ $santri->asrama ?? '-' }}
                            </div>
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            @if($isInap)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                    <span>Rawat Inap</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                    <span>Rawat Jalan</span>
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 min-w-[180px]">
                            <div class="text-[11px] text-slate-600 space-y-0.5">
                                @if($bayar->biaya_tindakan > 0)
                                    <div>Tindakan: <span class="font-semibold text-slate-800">Rp {{ number_format($bayar->biaya_tindakan) }}</span></div>
                                @endif
                                @if($bayar->biaya_rawat_inap > 0)
                                    <div>Kamar &amp; Bed: <span class="font-semibold text-slate-800">Rp {{ number_format($bayar->biaya_rawat_inap) }}</span></div>
                                @endif
                                @if($bayar->biaya_lain > 0)
                                    <div>Obat/Lainnya: <span class="font-semibold text-slate-800">Rp {{ number_format($bayar->biaya_lain) }}</span></div>
                                @endif
                                @if($bayar->biaya_tindakan <= 0 && $bayar->biaya_rawat_inap <= 0 && $bayar->biaya_lain <= 0)
                                    <span class="text-slate-400 italic">Pemeriksaan umum</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <div class="font-mono font-black text-sm text-slate-900">
                                Rp {{ number_format($bayar->grand_total ?? 0) }}
                            </div>
                            @if($bayar->diskon > 0)
                                <div class="text-[10px] text-rose-500 font-semibold">
                                    Subsidi: -Rp {{ number_format($bayar->diskon) }}
                                </div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span>Siap Bayar</span>
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap">
                            <a href="{{ route('pembayaran.show', $bayar->id_pembayaran) }}" 
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-2xs transition">
                                <span>Proses Bayar</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-500 flex items-center justify-center mx-auto mb-2.5">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <p class="font-bold text-xs text-slate-700">Semua Tagihan Siap Bayar Sudah Tuntas</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">Tidak ada antrean santri menunggu pembayaran saat ini</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="p-3.5 bg-slate-50/50 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500 flex-wrap gap-2">
        <span>Menampilkan transaksi pembayaran yang telah lolos verifikasi kelayakan klinis</span>
        <span class="font-semibold text-slate-700">Metode: Tunai, Transfer Bank &amp; QRIS</span>
    </div>
</div>
