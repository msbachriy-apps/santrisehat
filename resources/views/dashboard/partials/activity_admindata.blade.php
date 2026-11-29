{{-- Activity Admin Data / Master Data / Admin Master: Sebaran Santri, Asrama & Kamar Inap --}}
<div class="space-y-6">

    {{-- BAGIAN 1: Sebaran Demografi Santri (2 Kolom Seimbang: Lembaga Pendidikan & Asrama Pondok) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6 items-stretch">
        
        {{-- 1. Unit Lembaga Pendidikan / Sekolah --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 flex flex-col justify-between hover:border-slate-300/80 transition-all">
            <div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-200/60 shadow-2xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">
                                Unit Lembaga Pendidikan / Sekolah
                            </h3>
                            <p class="text-[11px] text-slate-500">Sebaran seluruh santri aktif per institusi sekolah</p>
                        </div>
                    </div>
                    <span class="text-[11px] font-bold text-blue-600 bg-blue-50 px-2.5 py-1 rounded-full border border-blue-200/80">
                        {{ count($sekolahSummaryList ?? []) }} Lembaga Terdata
                    </span>
                </div>

                <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                    @forelse($sekolahSummaryList ?? [] as $sch)
                    @php
                        $pctSch = ($totalSantri ?? 0) > 0 ? round(($sch->jumlah_santri / $totalSantri) * 100, 1) : 0;
                    @endphp
                    <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100/90 hover:bg-slate-100/70 transition-all space-y-1.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-800 truncate block max-w-[220px]" title="{{ $sch->nama_sekolah }}">{{ $sch->nama_sekolah }}</span>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="font-mono text-xs font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-100">
                                    {{ number_format($sch->jumlah_santri) }} santri
                                </span>
                                <span class="text-[11px] text-slate-500 font-bold min-w-[40px] text-right">{{ $pctSch }}%</span>
                            </div>
                        </div>
                        <div class="w-full bg-slate-200/70 h-1.5 rounded-full overflow-hidden">
                            <div class="bg-blue-600 h-full rounded-full transition-all duration-500" style="width: {{ min(100, max(2, $pctSch)) }}%"></div>
                        </div>
                    </div>
                    @empty
                    <div class="py-10 text-center text-slate-400 text-xs">
                        Belum ada data unit lembaga sekolah.
                    </div>
                    @endforelse
                </div>
            </div>

            <div class="pt-3 mt-4 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] text-slate-400 font-medium">Total: {{ number_format($totalSantri ?? 0) }} santri terdata</span>
                <a href="{{ route('santri.index') }}" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors">
                    Lihat Master Santri &rarr;
                </a>
            </div>
        </div>

        {{-- 2. Distribusi Santri per Asrama (FITUR BARU) --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 flex flex-col justify-between hover:border-slate-300/80 transition-all">
            <div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center border border-emerald-200/60 shadow-2xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">
                                Distribusi Santri per Asrama
                            </h3>
                            <p class="text-[11px] text-slate-500">Sebaran tempat tinggal santri di asrama &amp; pondok</p>
                        </div>
                    </div>
                    <span class="text-[11px] font-bold text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200/80">
                        {{ count($asramaSummaryList ?? []) }} Asrama Terdata
                    </span>
                </div>

                <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                    @forelse($asramaSummaryList ?? [] as $asr)
                    @php
                        $pctAsr = ($totalSantri ?? 0) > 0 ? round(($asr->jumlah_santri / $totalSantri) * 100, 1) : 0;
                    @endphp
                    <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100/90 hover:bg-slate-100/70 transition-all space-y-1.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-800 truncate block max-w-[220px]" title="{{ $asr->nama_asrama }}">{{ $asr->nama_asrama }}</span>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="font-mono text-xs font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-100">
                                    {{ number_format($asr->jumlah_santri) }} santri
                                </span>
                                <span class="text-[11px] text-slate-500 font-bold min-w-[40px] text-right">{{ $pctAsr }}%</span>
                            </div>
                        </div>
                        <div class="w-full bg-slate-200/70 h-1.5 rounded-full overflow-hidden">
                            <div class="bg-emerald-500 h-full rounded-full transition-all duration-500" style="width: {{ min(100, max(2, $pctAsr)) }}%"></div>
                        </div>
                    </div>
                    @empty
                    <div class="py-10 text-center text-slate-400 text-xs">
                        Belum ada data sebaran asrama santri.
                    </div>
                    @endforelse
                </div>
            </div>

            <div class="pt-3 mt-4 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] text-slate-400 font-medium">Asrama terdaftar di poskestren</span>
                <a href="{{ route('santri.index') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-800 transition-colors">
                    Filter Santri per Asrama &rarr;
                </a>
            </div>
        </div>

    </div>

    {{-- BAGIAN 2: Operasional Santri & Master Database (12 Kolom: Kiri Kelengkapan Data, Kanan Kamar Inap & Master DB) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">

        {{-- Kolom Kiri (7 Cols): Santri Perlu Verifikasi & Kelengkapan Data --}}
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Perlu Kelengkapan Data Santri</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Santri dengan No. RM belum ada, kamar kosong, atau data inkomplit</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                        {{ count($santriPerluLengkap ?? []) }} Perlu Aksi
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/75 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                <th class="py-3 px-4">Nama Santri</th>
                                <th class="py-3 px-4">NIS / No. Induk</th>
                                <th class="py-3 px-4">Kamar / Asrama</th>
                                <th class="py-3 px-4 text-center">Status No. RM</th>
                                <th class="py-3 px-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($santriPerluLengkap ?? [] as $santri)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 min-w-[140px]">
                                    <div class="font-bold text-slate-900">{{ $santri->nama }}</div>
                                    <div class="text-[10px] text-slate-400">JK: {{ $santri->jenis_kelamin?->value ?? ($santri->jenis_kelamin ?? '-') }} &bull; Kelas: {{ $santri->kelas ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-600">
                                    {{ $santri->no_induk ?? ($santri->id_santri ?? '-') }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if(!empty($santri->kamar))
                                        <span class="text-[11px] font-semibold text-slate-700">{{ $santri->kamar }}</span>
                                        <span class="text-[10px] text-slate-400 block">{{ $santri->asrama ?? '-' }}</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            Kamar Kosong
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    @if(empty($santri->no_rm))
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            Belum Ada RM
                                        </span>
                                    @else
                                        <span class="font-mono text-xs font-semibold text-slate-700">{{ $santri->no_rm }}</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <a href="{{ route('santri.edit', $santri->id_santri) }}" 
                                       class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white transition-all shadow-2xs">
                                        Lengkapi &rarr;
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-400 text-xs">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-8 h-8 text-emerald-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <p class="font-bold text-slate-600">Semua Data Profil Santri Valid</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">Tidak ditemukan santri tanpa No. RM atau data kamar kosong.</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="p-4 bg-slate-50/50 border-t border-slate-100 flex items-center justify-between">
                <span class="text-xs text-slate-500 font-medium">Menampilkan antrean verifikasi data prioritas</span>
                <a href="{{ route('santri.index') }}" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors">
                    Buka Master Santri &rarr;
                </a>
            </div>
        </div>

        {{-- Kolom Kanan (5 Cols): Kamar Inap Klinik & Master Database --}}
        <div class="lg:col-span-5 space-y-5">

            {{-- 1. Distribusi Kamar & Asrama (Kamar Inap & Bangsal Medis) --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center border border-indigo-200/60">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">
                                Distribusi Kamar &amp; Asrama
                            </h3>
                            <p class="text-[11px] text-slate-500">Kamar rawat inap &amp; bangsal medis klinik poskestren</p>
                        </div>
                    </div>
                    <a href="{{ route('rawat-inap.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 transition-colors">
                        Rawat Inap &rarr;
                    </a>
                </div>

                <div class="space-y-2.5 max-h-56 overflow-y-auto pr-1">
                    @forelse($kamarList ?? [] as $kamar)
                    <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100/90 flex items-center justify-between hover:bg-slate-100/70 transition-all">
                        <div>
                            <span class="text-xs font-bold text-slate-900 block">{{ $kamar->nama_kamar }}</span>
                            <span class="text-[10px] text-slate-500">{{ $kamar->lokasi_gedung ?? 'Klinik Poskestren' }} &bull; Kapasitas: {{ $kamar->kapasitas_bed ?? 1 }} Bed Inap</span>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                            {{ $kamar->status ?? 'AKTIF' }}
                        </span>
                    </div>
                    @empty
                    <div class="py-6 text-center text-slate-400 text-xs">
                        Belum ada data master kamar rawat inap terdaftar.
                    </div>
                    @endforelse
                </div>
            </div>

            {{-- 2. Ringkasan Modul Master Database & Laporan --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                        <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">
                            Master Database &amp; Laporan
                        </h3>
                    </div>
                    <span class="text-[11px] text-slate-400 font-medium">Manajemen Data</span>
                </div>

                <div class="grid grid-cols-1 gap-2.5">
                    {{-- Master Tindakan --}}
                    <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100/90 flex items-center justify-between hover:bg-slate-100/70 transition-all">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 border border-emerald-200/60">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-900 block">Tarif &amp; Tindakan Medis</span>
                                <span class="text-[10px] text-slate-400">{{ $totalTindakan ?? 0 }} Prosedur Layanan Medis</span>
                            </div>
                        </div>
                        <a href="{{ route('tindakan.index') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-800 transition-colors">
                            Kelola &rarr;
                        </a>
                    </div>

                    {{-- Master Penyakit --}}
                    <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100/90 flex items-center justify-between hover:bg-slate-100/70 transition-all">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 border border-indigo-200/60">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-900 block">Penyakit ICD-10</span>
                                <span class="text-[10px] text-slate-400">{{ $totalPenyakit ?? 0 }} Kode Diagnosa Penyakit</span>
                            </div>
                        </div>
                        <a href="{{ route('penyakit.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 transition-colors">
                            Kelola &rarr;
                        </a>
                    </div>

                    {{-- Laporan Rekapitulasi --}}
                    <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-100/90 flex items-center justify-between hover:bg-slate-100/70 transition-all">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 border border-blue-200/60">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            </div>
                            <div>
                                <span class="text-xs font-bold text-slate-900 block">Laporan &amp; Rekapitulasi</span>
                                <span class="text-[10px] text-slate-400">Statistik Kunjungan, Morbiditas &amp; Ekspor</span>
                            </div>
                        </div>
                        <a href="{{ route('laporan.index') }}" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors">
                            Buka &rarr;
                        </a>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>
