{{-- Activity Admin / Superadmin / Pengurus: Monitoring Eksekutif Lintas Unit --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

    {{-- Kolom Kiri (7 Cols): Antrean Pendaftaran Hari Ini --}}
    <div class="lg:col-span-7 space-y-6">

        {{-- 1. Pendaftaran Pasien Hari Ini --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600 animate-pulse"></span>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Pendaftaran Pasien Hari Ini</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Aktivitas registrasi pasien masuk loket klinik</p>
                        </div>
                    </div>
                    <a href="{{ route('pendaftaran.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition-colors">
                        Semua Pendaftaran &rarr;
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/75 border-b border-slate-100 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                <th class="py-3 px-4">Antrean</th>
                                <th class="py-3 px-4">Santri</th>
                                <th class="py-3 px-4">Layanan</th>
                                <th class="py-3 px-4 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($pendaftaranTerbaru ?? [] as $daftar)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 text-xs border border-blue-200 inline-block font-mono">
                                        {{ $daftar->nomor_antrean ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 min-w-[140px]">
                                    <div class="font-bold text-slate-900">{{ $daftar->santri->nama ?? 'Nama Santri' }}</div>
                                    <div class="text-[10px] text-slate-400">RM: {{ $daftar->santri->no_rm ?? '-' }} &bull; {{ $daftar->santri->asrama ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ str_contains(strtoupper($daftar->jenis_pelayanan ?? ''), 'INAP') ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }}">
                                        {{ str_replace('_', ' ', $daftar->jenis_pelayanan ?? 'RAWAT JALAN') }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">
                                        {{ str_replace('_', ' ', strtoupper($daftar->status ?? '-')) }}
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="py-12 text-center text-slate-400 text-xs">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-8 h-8 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                        <p class="font-bold text-slate-600">Belum Ada Pasien Terdaftar Hari Ini</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">Data registrasi loket santri akan tampil di sini.</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="p-4 bg-slate-50/50 border-t border-slate-100 flex items-center justify-between">
                <span class="text-xs text-slate-500 font-medium">Monitoring antrean kunjungan poskestren real-time</span>
                <a href="{{ route('pendaftaran.index') }}" class="text-xs font-bold text-blue-600 hover:text-blue-800 transition-colors">
                    Lihat Selengkapnya &rarr;
                </a>
            </div>
        </div>

    </div>

    {{-- Kolom Kanan (5 Cols): Surat Poskestren & Log Audit Trail --}}
    <div class="lg:col-span-5 space-y-6">

        {{-- 2. Surat Poskestren Terkini (Izin Pulang, Sakit, Rujukan) --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                    <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">
                        Verifikasi Surat Poskestren Terkini
                    </h3>
                </div>
                @if(Route::has('surat.index'))
                <a href="{{ route('surat.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 transition-colors">
                    Menu Surat &rarr;
                </a>
                @endif
            </div>

            <div class="space-y-3">
                @forelse($suratTerbaru ?? [] as $srt)
                <div class="p-3 rounded-xl bg-indigo-50/40 border border-indigo-100/80 flex items-center justify-between gap-3 text-xs">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800">
                                {{ str_replace('_', ' ', strtoupper($srt->jenis_surat ?? 'SURAT')) }}
                            </span>
                            <span class="font-mono text-[11px] text-slate-500">{{ $srt->no_surat ?? '-' }}</span>
                        </div>
                        <div class="font-bold text-slate-900 mt-1 truncate">
                            {{ $srt->santri->nama ?? 'Santri' }}
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="text-[10px] text-slate-400 block font-mono">
                            {{ \Carbon\Carbon::parse($srt->created_at)->format('d/m/Y') }}
                        </span>
                        @if(Route::has('surat.cetak'))
                        <a href="{{ route('surat.cetak', $srt->id_surat) }}" target="_blank" class="text-[10px] text-blue-600 font-bold hover:underline mt-0.5 inline-block">
                            Cetak
                        </a>
                        @endif
                    </div>
                </div>
                @empty
                <div class="text-center py-6 text-slate-400 text-xs">Belum ada penerbitan surat terkini</div>
                @endforelse
            </div>
        </div>

        {{-- 3. Log Aktivitas Petugas Terkini --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-700"></span>
                    <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">
                        Log Aktivitas Petugas Terkini
                    </h3>
                </div>
                <span class="text-[11px] text-slate-400 font-medium">Audit Trail</span>
            </div>

            <div class="space-y-3">
                @forelse($logAktivitasTerbaru ?? [] as $log)
                <div class="flex items-start justify-between gap-3 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100 hover:bg-slate-50 transition-colors text-xs">
                    <div class="min-w-0">
                        <div class="font-bold text-slate-900 truncate">
                            {{ $log->user->nama_lengkap ?? 'Sistem' }}
                            <span class="text-[10px] font-normal text-slate-400">({{ $log->user->role->value ?? ($log->user->role ?? 'User') }})</span>
                        </div>
                        <p class="text-[11px] text-slate-600 mt-0.5 truncate">{{ $log->deskripsi ?? $log->keterangan ?? $log->aktivitas ?? '-' }}</p>
                    </div>
                    <span class="text-[10px] text-slate-400 shrink-0 font-mono">
                        {{ \Carbon\Carbon::parse($log->created_at)->diffForHumans() }}
                    </span>
                </div>
                @empty
                <div class="text-center py-6 text-slate-400 text-xs">Belum ada log aktivitas tercatat</div>
                @endforelse
            </div>
        </div>

    </div>

</div>
