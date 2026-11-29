{{-- Activity Medis (Dokter & Perawat Terpadu): Split 2 Kolom --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    {{-- Kolom Kiri: Antrean Pasien Poli Hari Ini --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col justify-between">
        <div>
            <div class="p-5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600 animate-pulse"></span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Antrean Pasien Poli Hari Ini</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Pasien poli rawat jalan yang menunggu & sedang diperiksa</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-full border border-blue-200 shadow-2xs">
                        {{ count($antreanPoliList ?? []) }} Pasien
                    </span>
                    <a href="{{ route('pemeriksaan.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition-colors">
                        Lihat Semua &rarr;
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-4">Antrean</th>
                            <th class="py-3 px-4">Santri</th>
                            <th class="py-3 px-4">Keluhan</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($antreanPoliList ?? [] as $poli)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                                <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 shadow-2xs">
                                    {{ $poli->nomor_antrean ?? '-' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 min-w-[150px]">
                                <div class="font-bold text-slate-900">{{ $poli->santri->nama ?? 'Nama Santri' }}</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    RM: <span class="font-mono text-slate-600 font-semibold">{{ $poli->santri->no_rm ?? '-' }}</span> &bull; {{ $poli->santri->asrama ?? '-' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 min-w-[130px]">
                                <span class="text-slate-600 text-xs truncate max-w-[140px] block" title="{{ $poli->keluhan_awal ?? '-' }}">
                                    {{ $poli->keluhan_awal ?? 'Pemeriksaan umum' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if(strtoupper($poli->status ?? '') === 'DIPERIKSA')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        <span>Diperiksa</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                        <span>Menunggu</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 justify-end">
                                    @if(\Illuminate\Support\Facades\Route::has('pendaftaran.panggil') || \Illuminate\Support\Facades\Route::has('antrean.panggil'))
                                    <button type="button" 
                                            onclick="if (typeof window.panggilNomorAntrean === 'function') { window.panggilNomorAntrean('{{ $poli->nomor_antrean }}', 'Poli Medis', '{{ addslashes($poli->santri->nama ?? '') }}'); } else { alert('Memanggil {{ $poli->nomor_antrean }}'); }"
                                            class="p-1.5 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-lg transition" 
                                            title="Panggil Suara Antrean">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"/>
                                        </svg>
                                    </button>
                                    @endif
                                    @php
                                        $periksaRoute = \Illuminate\Support\Facades\Route::has('pemeriksaan.create') 
                                            ? route('pemeriksaan.create', $poli->id_pendaftaran) 
                                            : (\Illuminate\Support\Facades\Route::has('pemeriksaan.proses') ? route('pemeriksaan.proses', $poli->id_pendaftaran) : url('/pemeriksaan/create/' . $poli->id_pendaftaran));
                                    @endphp
                                    <a href="{{ $periksaRoute }}" 
                                       class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-2xs transition">
                                        <span>Periksa</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-slate-400">
                                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-500 flex items-center justify-center mx-auto mb-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </div>
                                <p class="text-xs font-bold text-slate-700">Tidak Ada Antrean Menunggu di Poli</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Semua pasien poli rawat jalan hari ini telah terlayani</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="p-3 bg-slate-50/50 border-t border-slate-100 text-center text-[11px] text-slate-500">
            Terhubung langsung dengan audio pemanggilan antrean otomatis di poli klinik
        </div>
    </div>

    {{-- Kolom Kanan: Daftar Pasien Rawat Inap Aktif --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col justify-between">
        <div>
            <div class="p-5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-600 animate-pulse"></span>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Pasien Rawat Inap Aktif (Bangsal)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Monitoring santri yang sedang dirawat inap & jadwal observasi</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-indigo-700 bg-indigo-50 px-2.5 py-1 rounded-full border border-indigo-200 shadow-2xs">
                        {{ count($pasienInapList ?? []) }} Pasien
                    </span>
                    <a href="{{ route('rawat-inap.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 transition-colors">
                        Lihat Bangsal &rarr;
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-4">Kamar / Bed</th>
                            <th class="py-3 px-4">Santri</th>
                            <th class="py-3 px-4">TTV Terakhir</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($pasienInapList ?? [] as $inap)
                        @php
                            $lastObs = $inap->observasis?->first();
                            $obsHariIni = $lastObs && \Carbon\Carbon::parse($lastObs->tanggal_observasi)->isToday();
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-bold text-xs border border-indigo-200/80 shadow-2xs">
                                    {{ $inap->kamar ?? '-' }} &bull; {{ $inap->tempat_tidur ?? '-' }}
                                </span>
                                <div class="text-[10px] text-slate-400 mt-1">
                                    {{ $inap->durasi_rawat ?? '-' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 min-w-[150px]">
                                <div class="font-bold text-slate-900">{{ $inap->santri->nama ?? 'Nama Santri' }}</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    RM: <span class="font-mono text-slate-600 font-semibold">{{ $inap->santri->no_rm ?? '-' }}</span> &bull; {{ $inap->santri->asrama ?? '-' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 min-w-[140px]">
                                @if($lastObs)
                                    <div class="font-semibold text-slate-800 text-[11px]">
                                        TD: {{ $lastObs->tekanan_darah ?? '-' }} | S: {{ $lastObs->suhu ? $lastObs->suhu . '°C' : '-' }}
                                    </div>
                                    <div class="text-[10px] {{ $obsHariIni ? 'text-emerald-600 font-bold' : 'text-amber-600 font-semibold' }} mt-0.5">
                                        {{ $obsHariIni ? 'Sudah TTV Hari Ini' : 'Cek TTV Terakhir: ' . \Carbon\Carbon::parse($lastObs->tanggal_observasi)->translatedFormat('d M H:i') }}
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded border border-rose-200/60">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                                        <span>Belum ada TTV</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('rawat-inap.show', $inap->id_rawat_inap) }}" 
                                   class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-lg shadow-2xs transition">
                                    <span>Observasi</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="py-10 text-center text-slate-400">
                                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-500 flex items-center justify-center mx-auto mb-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </div>
                                <p class="text-xs font-bold text-slate-700">Tidak Ada Pasien Dirawat Saat Ini</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Kapasitas bed rawat inap siap digunakan untuk santri</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="p-3 bg-slate-50/50 border-t border-slate-100 text-center text-[11px] text-slate-500">
            Jadwal pemantauan tanda vital dan visit harian dokter/perawat bangsal
        </div>
    </div>

</div>
