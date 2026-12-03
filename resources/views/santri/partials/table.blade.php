@php
    $isUmumTab = ($activeTab ?? request('tipe', 'SANTRI')) === 'UMUM';
@endphp
<div class="overflow-x-auto">
    <table class="w-full text-left border-collapse">
        <thead>
            <tr class="bg-slate-50 text-slate-700 text-[11px] font-semibold uppercase tracking-wider border-b border-slate-200">
                <th class="py-3 px-4 w-px text-center whitespace-nowrap">No</th>
                <th class="py-3 px-4 min-w-[200px]">{{ $isUmumTab ? 'Info Pasien Umum' : 'Info Santri' }}</th>
                <th class="py-3 px-4 w-px whitespace-nowrap">{{ $isUmumTab ? 'No. RM' : 'No. RM &amp; NIS' }}</th>
                <th class="py-3 px-4 w-px whitespace-nowrap">{{ $isUmumTab ? 'Kategori &amp; Unit' : 'Asrama &amp; Kamar' }}</th>
                <th class="py-3 px-4 w-px whitespace-nowrap">{{ $isUmumTab ? 'Kontak / HP' : 'Sekolah &amp; Kelas' }}</th>
                <th class="py-3 px-4 min-w-[220px]">Domisili / Alamat</th>
                <th class="py-3 px-4 w-px text-center whitespace-nowrap">Status</th>
                <th class="py-3 px-4 w-px text-right whitespace-nowrap">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200 text-xs text-slate-700">
            @forelse($santri as $index => $item)
            <tr class="hover:bg-slate-50/75 transition-colors">
                <td class="py-3 px-4 text-center text-slate-400 font-medium whitespace-nowrap">
                    {{ $santri->firstItem() + $index }}
                </td>
                <td class="py-3 px-4">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full {{ $item->is_laki_laki ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700' }} font-bold text-xs flex items-center justify-center flex-shrink-0">
                            {{ strtoupper(substr($item->nama, 0, 1)) }}
                        </div>
                        <div>
                            <a href="{{ route('santri.show', $item->id_santri) }}" class="font-bold text-slate-900 hover:text-blue-600 transition-colors">
                                {{ $item->nama }}
                            </a>
                            <div class="flex items-center gap-2 mt-0.5 text-[11px] text-slate-400">
                                <span>{{ $item->jenis_kelamin_teks }}</span>
                                @if($item->tanggal_lahir)
                                <span>&bull;</span>
                                <span>{{ \Carbon\Carbon::parse($item->tanggal_lahir)->age }} thn</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </td>
                <td class="py-3 px-4 whitespace-nowrap">
                    <div class="space-y-0.5">
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                            RM: {{ $item->no_rm ?? '-' }}
                        </span>
                        @if($item->isUmum())
                            <div>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                    Pasien Umum
                                </span>
                            </div>
                        @elseif(! empty($item->no_induk))
                            <div class="text-[11px] font-mono font-medium text-slate-700">NIS: {{ $item->no_induk }}</div>
                        @else
                            <div>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                    Belum ada NIS
                                </span>
                            </div>
                        @endif
                    </div>
                </td>
                <td class="py-3 px-4 whitespace-nowrap">
                    @if($isUmumTab)
                        <div class="font-medium text-slate-800">{{ $item->asrama ?? 'UMUM' }}</div>
                        <div class="text-[11px] text-slate-400">Unit: {{ $item->kamar ?? '-' }}</div>
                    @else
                        <div class="font-medium text-slate-800">{{ $item->asrama ?? '-' }}</div>
                        <div class="text-[11px] text-slate-400">Kamar: {{ $item->kamar ?? '-' }}</div>
                    @endif
                </td>
                <td class="py-3 px-4 whitespace-nowrap">
                    @if($isUmumTab)
                        <div class="font-mono text-slate-700">{{ $item->no_hp_wali ?: '-' }}</div>
                    @else
                        <div class="font-medium text-slate-800">{{ $item->sekolah ?? '-' }}</div>
                        <div class="text-[11px] text-slate-400">Kelas: {{ $item->kelas ?? '-' }}</div>
                    @endif
                </td>
                <td class="py-3 px-4">
                    @php
                        $wilayah = array_filter([$item->kelurahan, $item->kecamatan, $item->kabupaten]);
                    @endphp
                    @if(count($wilayah) > 0)
                        <div class="font-medium text-slate-800" title="{{ $item->alamat ? $item->alamat . ' - ' : '' }}{{ implode(', ', $wilayah) }}">
                            {{ implode(', ', $wilayah) }}
                        </div>
                        @if(!empty($item->alamat))
                            <div class="text-[11px] text-slate-400 truncate max-w-sm" title="{{ $item->alamat }}">
                                {{ $item->alamat }}
                            </div>
                        @endif
                    @elseif(!empty($item->alamat))
                        <div class="text-slate-800 text-xs truncate max-w-sm" title="{{ $item->alamat }}">
                            {{ $item->alamat }}
                        </div>
                    @else
                        <span class="text-slate-400">-</span>
                    @endif
                </td>
                <td class="py-3 px-4 text-center whitespace-nowrap">
                    @if($item->status->value === 'AKTIF')
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            Aktif
                        </span>
                    @elseif($item->status->value === 'ALUMNI')
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                            Alumni
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                            Keluar
                        </span>
                    @endif
                </td>
                <td class="py-3 px-4 text-right whitespace-nowrap">
                    <div class="inline-flex items-center gap-1.5">
                        <a href="{{ route('santri.kartu', $item->id_santri) }}" target="_blank" class="p-1.5 text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition-all" title="Cetak Kartu QR Pasien">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                            </svg>
                        </a>
                        <a href="{{ route('santri.show', $item->id_santri) }}" class="p-1.5 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-all" title="Lihat Profil Lengkap">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </a>
                        @if(! $item->isUmum())
                        <a href="{{ route('santri.edit', $item->id_santri) }}" class="p-1.5 text-slate-500 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition-all" title="Edit Data Santri">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                        </a>
                        @endif
                        <form action="{{ route('santri.destroy', $item->id_santri) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data santri {{ $item->nama }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" title="Hapus Data">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="py-12 text-center text-slate-400">
                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <p class="font-semibold text-slate-600">{{ $isUmumTab ? 'Tidak ada data pasien umum ditemukan' : 'Tidak ada data santri ditemukan' }}</p>
                    <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci atau filter pencarian Anda.</p>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($santri->hasPages())
<div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
    {{ $santri->links() }}
</div>
@elseif($santri->total() > 0)
<div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
    <span>Menampilkan <strong class="text-slate-800">{{ $santri->total() }}</strong> santri</span>
</div>
@endif
