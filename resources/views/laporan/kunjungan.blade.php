@extends('layouts.app')

@section('title', 'Laporan Kunjungan & Registrasi Pasien')

@section('content')
<div class="space-y-6">

    <!-- Official Kop Surat (Only Visible During Print) -->
    <div class="hidden print:block mb-6 border-b-2 border-slate-900 pb-4 text-center">
        <h2 class="text-xl font-black uppercase tracking-wider text-slate-900">{{ $pengaturanKlinik->nama_klinik ?? 'POSKESTREN SANTRISEHAT' }}</h2>
        <p class="text-xs text-slate-600 mt-0.5">{{ $pengaturanKlinik->alamat ?? 'Potoan Dajah, Palengaan, Pamekasan, Jawa Timur' }} | Telp: {{ $pengaturanKlinik->telepon ?? '-' }}</p>
        <p class="text-xs font-semibold text-slate-800 mt-2 uppercase tracking-wide border-t border-slate-300 pt-2">
            Laporan Rekapitulasi Kunjungan & Registrasi Pasien (Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }})
        </p>
    </div>

    <!-- Header & Action Toolbar (Screen Only) -->
    <div class="no-print bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Laporan &amp; Audit</span>
                <span>/</span>
                <a href="{{ route('laporan.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Laporan Rekapitulasi</a>
                <span>/</span>
                <span class="text-blue-600 font-medium">Kunjungan &amp; Registrasi</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Laporan Kunjungan &amp; Registrasi Pasien</h1>
            <p class="text-xs text-slate-500 mt-0.5">Analisis tren kedatangan pasien rawat jalan, admisi rawat inap, dan sebaran asrama santri.</p>
        </div>

        <div class="flex items-center gap-2">
            <!-- Tombol Cetak Dokumen Resmi (New Tab) -->
            <a href="{{ route('laporan.cetak', ['start_date' => $startDate, 'end_date' => $endDate]) }}" target="_blank" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition shadow-sm flex items-center gap-1.5">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Dokumen Resmi</span>
            </a>

            <!-- Tombol Export CSV -->
            <a href="{{ route('laporan.export.kunjungan', ['start_date' => $startDate, 'end_date' => $endDate, 'jenis_pelayanan' => $jenisPelayanan]) }}" 
               class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition shadow-sm flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export CSV</span>
            </a>
        </div>
    </div>

    <!-- Filter Form (Screen Only) -->
    <div class="no-print bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
        <form action="{{ route('laporan.kunjungan') }}" method="GET" class="flex flex-wrap items-center gap-4">
            
            <div class="flex items-center gap-2">
                <label class="text-xs font-bold text-slate-700">Rentang Tanggal:</label>
                <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5">
                    <input type="date" name="start_date" value="{{ $startDate }}" class="bg-transparent border-0 p-0 text-xs font-semibold focus:ring-0 text-slate-700">
                    <span class="text-slate-400 text-xs">s/d</span>
                    <input type="date" name="end_date" value="{{ $endDate }}" class="bg-transparent border-0 p-0 text-xs font-semibold focus:ring-0 text-slate-700">
                </div>
            </div>

            <div class="flex items-center gap-2">
                <label class="text-xs font-bold text-slate-700">Jenis Pelayanan:</label>
                <select name="jenis_pelayanan" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs font-medium text-slate-700 focus:ring-0">
                    <option value="">Semua Pelayanan</option>
                    <option value="RAWAT_JALAN" {{ $jenisPelayanan === 'RAWAT_JALAN' ? 'selected' : '' }}>Rawat Jalan</option>
                    <option value="RAWAT_INAP" {{ $jenisPelayanan === 'RAWAT_INAP' ? 'selected' : '' }}>Rawat Inap</option>
                </select>
            </div>

            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 transition shadow-sm">
                Terapkan Filter
            </button>

            @if($jenisPelayanan || $startDate !== \Carbon\Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString())
            <a href="{{ route('laporan.kunjungan') }}" class="text-xs font-semibold text-slate-400 hover:text-slate-600 transition">
                Reset
            </a>
            @endif
        </form>
    </div>

    <!-- Executive Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold text-slate-400 block">Total Kunjungan</span>
            <span class="text-2xl font-black text-slate-900 mt-1 block">{{ number_format($data['summary']['total_kunjungan'] ?? 0) }}</span>
            <span class="text-[11px] text-slate-500 mt-1 block">Pasien terdaftar</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold text-blue-500 block">Rawat Jalan</span>
            <span class="text-2xl font-black text-blue-600 mt-1 block">{{ number_format($data['summary']['total_rawat_jalan'] ?? 0) }}</span>
            <span class="text-[11px] text-slate-500 mt-1 block">Pelayanan poli</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold text-amber-500 block">Rawat Inap</span>
            <span class="text-2xl font-black text-amber-600 mt-1 block">{{ number_format($data['summary']['total_rawat_inap'] ?? 0) }}</span>
            <span class="text-[11px] text-slate-500 mt-1 block">Admisi kamar</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold text-emerald-500 block">Layanan Selesai</span>
            <span class="text-2xl font-black text-emerald-600 mt-1 block">{{ number_format($data['summary']['total_selesai'] ?? 0) }}</span>
            <span class="text-[11px] text-slate-500 mt-1 block">Kasus tuntas</span>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold text-rose-500 block">Batal Periksa</span>
            <span class="text-2xl font-black text-rose-600 mt-1 block">{{ number_format($data['summary']['total_batal'] ?? 0) }}</span>
            <span class="text-[11px] text-slate-500 mt-1 block">Dibatalkan santri</span>
        </div>

    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Rekap Harian (Col 2) -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Rekapitulasi Kunjungan Harian</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Rincian per tanggal registrasi di Poskestren.</p>
                </div>
                <span class="text-xs font-semibold text-slate-400">{{ count($data['harian'] ?? []) }} Hari Tercatat</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/75 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-[10px]">
                            <th class="py-3 px-4 w-px whitespace-nowrap">Tanggal</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap text-center">Rawat Jalan</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap text-center">Rawat Inap</th>
                            <th class="py-3 px-4 w-px whitespace-nowrap text-center">Total Kunjungan</th>
                            <th class="py-3 px-4 min-w-[160px]">Distribusi Proporsi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($data['harian'] as $row)
                        @php
                            $totalDay = (int) $row->jumlah;
                            $rjDay = (int) $row->rawat_jalan;
                            $riDay = (int) $row->rawat_inap;
                            $pctRJ = $totalDay > 0 ? round(($rjDay / $totalDay) * 100) : 0;
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-3 px-4 w-px whitespace-nowrap font-bold text-slate-900">
                                {{ \Carbon\Carbon::parse($row->tanggal_daftar)->translatedFormat('l, d F Y') }}
                            </td>
                            <td class="py-3 px-4 w-px whitespace-nowrap text-center font-semibold text-blue-600">
                                {{ $rjDay }}
                            </td>
                            <td class="py-3 px-4 w-px whitespace-nowrap text-center font-semibold text-amber-600">
                                {{ $riDay }}
                            </td>
                            <td class="py-3 px-4 w-px whitespace-nowrap text-center font-extrabold text-slate-900">
                                {{ $totalDay }}
                            </td>
                            <td class="py-3 px-4 min-w-[160px]">
                                <div class="w-full bg-amber-200 rounded-full h-2 flex overflow-hidden">
                                    <div class="bg-blue-500 h-2" style="width: {{ $pctRJ }}%" title="Rawat Jalan: {{ $pctRJ }}%"></div>
                                </div>
                                <div class="flex justify-between text-[10px] text-slate-400 mt-1">
                                    <span>RJ: {{ $pctRJ }}%</span>
                                    <span>RI: {{ 100 - $pctRJ }}%</span>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">
                                Tidak ada catatan kunjungan pasien pada periode yang dipilih.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Sebaran Asrama Santri (Col 1) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5">
            <h3 class="text-sm font-bold text-slate-900">Sebaran Pasien Per Asrama</h3>
            <p class="text-xs text-slate-500 mt-0.5 mb-4">Frekuensi kunjungan santri berdasarkan lokasi asrama.</p>

            <div class="space-y-3">
                @forelse($data['per_asrama'] as $asr)
                @php
                    $totalAll = max(1, (int) ($data['summary']['total_kunjungan'] ?? 1));
                    $pctAsr = round(((int) $asr->jumlah / $totalAll) * 100, 1);
                @endphp
                <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                    <div class="flex justify-between text-xs mb-1">
                        <span class="font-bold text-slate-800">{{ $asr->asrama }}</span>
                        <span class="font-black text-slate-700">{{ $asr->jumlah }} Pasien ({{ $pctAsr }}%)</span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                        <div class="bg-blue-600 h-1.5 rounded-full" style="width: {{ $pctAsr }}%"></div>
                    </div>
                </div>
                @empty
                <div class="text-center py-8 text-xs text-slate-400">
                    Belum ada data asrama pada periode ini.
                </div>
                @endforelse
            </div>
        </div>

    </div>

    <!-- Official Signature Box (Print Only) -->
    <div class="hidden print:grid grid-cols-2 gap-8 mt-12 text-center text-xs">
        <div></div>
        <div>
            <p class="text-slate-600">Pamekasan, {{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d F Y') }}</p>
            <p class="font-bold text-slate-900 mt-1">{{ $pengaturanKlinik->pimpinan ?? 'Kepala Poskestren BPMS' }}</p>
            <div class="h-20"></div>
            <p class="font-bold underline text-slate-900">( .................................................... )</p>
            <p class="text-[10px] text-slate-500">NIP / Penanggung Jawab Medis</p>
        </div>
    </div>

</div>
@endsection
