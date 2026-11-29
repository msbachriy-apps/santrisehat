{{-- Activity Apoteker / Farmasi: Split 2 Kolom --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    {{-- Kolom Kiri: Antrean Penyiapan Resep Poli & Inap --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col justify-between">
        <div>
            <div class="p-5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600 animate-pulse"></span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Antrean Penyiapan Resep Poli &amp; Inap</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Resep masuk dari poli umum dan bangsal rawat inap yang perlu disiapkan</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-full border border-blue-200 shadow-2xs">
                        {{ count($antreanResepList ?? []) }} Resep
                    </span>
                    <a href="{{ route('apotek.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition-colors">
                        Buka Apotek &rarr;
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-4">No. Antrean</th>
                            <th class="py-3 px-4">Santri</th>
                            <th class="py-3 px-4">Asal Resep</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($antreanResepList ?? [] as $resep)
                        @php
                            $isInap = $resep->rawatInaps && $resep->rawatInaps->where('status', 'DIRAWAT')->isNotEmpty();
                            $activeInap = $isInap ? $resep->rawatInaps->where('status', 'DIRAWAT')->first() : null;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                                <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 shadow-2xs">
                                    {{ $resep->nomor_antrean ?? '-' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 min-w-[150px]">
                                <div class="font-bold text-slate-900">{{ $resep->santri->nama ?? 'Nama Santri' }}</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    RM: <span class="font-mono text-slate-600 font-semibold">{{ $resep->santri->no_rm ?? '-' }}</span> &bull; {{ $resep->santri->asrama ?? '-' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 min-w-[130px] whitespace-nowrap">
                                @if($isInap && $activeInap)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        <span>Bangsal: {{ $activeInap->kamar }}</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span>Poli Rawat Jalan</span>
                                    </span>
                                @endif
                                <div class="text-[10px] text-slate-400 mt-0.5 truncate max-w-[160px]">
                                    {{ Str::limit($resep->pemeriksaan?->resep_obat ?? 'Terapi obat bangsal', 30) }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('apotek.show', $resep->id_pendaftaran) }}" 
                                   class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-2xs transition">
                                    <span>Telaah &amp; Serahkan</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="py-10 text-center text-slate-400">
                                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </div>
                                <p class="text-xs font-bold text-slate-700">Semua Resep Telah Disiapkan</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Tidak ada antrean peracikan atau penyerahan obat saat ini</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="p-3 bg-slate-50/50 border-t border-slate-100 text-center text-[11px] text-slate-500">
            Telaah resep farmasi, cetak etiket, dan validasi pengurangan stok otomatis
        </div>
    </div>

    {{-- Kolom Kanan: Peringatan Stok Obat Menipis / Kritis --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col justify-between">
        <div>
            <div class="p-5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-600 animate-pulse"></span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Peringatan Stok Obat Menipis / Kritis</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Daftar item obat dengan stok fisik berada di bawah batas minimum</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-rose-700 bg-rose-50 px-2.5 py-1 rounded-full border border-rose-200 shadow-2xs">
                        {{ count($obatKritisList ?? []) }} Item Kritis
                    </span>
                    <a href="{{ route('obat.index') }}" class="text-xs font-semibold text-rose-600 hover:text-rose-800 transition-colors">
                        Master Obat &rarr;
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-4">Nama Obat / Alkes</th>
                            <th class="py-3 px-4 text-center">Rak</th>
                            <th class="py-3 px-4 text-center">Sisa Stok</th>
                            <th class="py-3 px-4 text-center">Batas Min</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($obatKritisList ?? [] as $obat)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 min-w-[150px]">
                                <div class="font-bold text-slate-900">{{ $obat->nama_obat }}</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">{{ $obat->satuan ?? '-' }} &bull; {{ $obat->kategori ?? 'Umum' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono text-slate-600">
                                {{ $obat->lokasi_rak ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="font-mono font-black text-rose-600 bg-rose-50 px-2 py-0.5 rounded border border-rose-200 text-xs">
                                    {{ $obat->stok }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono text-slate-500 text-[11px]">
                                {{ $obat->stok_minimum }}
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('obat.index') }}?q={{ urlencode($obat->nama_obat) }}" 
                                   class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                                    <span>Kelola</span>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-slate-400">
                                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </div>
                                <p class="text-xs font-bold text-slate-700">Alhamdulillah, Semua Stok Obat Aman</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Tidak ada item farmasi yang berada di bawah ambang batas minimum</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="p-3 bg-slate-50/50 border-t border-slate-100 text-center text-[11px] text-slate-500">
            Lakukan pengadaan ulang (restock) sebelum persediaan obat habis total
        </div>
    </div>

</div>
