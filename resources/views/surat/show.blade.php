@extends('layouts.app')

@section('title', 'Detail Surat Medis - ' . $surat->no_surat)

@section('content')
<div class="w-full space-y-6">
    <!-- Top Action & Navigation -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-2 border-b border-slate-100">
        <!-- Kiri: Back, Breadcrumb & Nomor Surat -->
        <div class="flex items-center gap-3 min-w-0 flex-1">
            <x-btn-back :href="route('surat.index')" />
            <div class="min-w-0">
                <nav class="flex text-xs text-slate-400 gap-1.5 items-center mb-0.5">
                    <span>Kasir &amp; Dokumen</span>
                    <span>/</span>
                    <a href="{{ route('surat.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Surat Sakit &amp; Rujukan</a>
                    <span>/</span>
                    <span class="text-blue-600 font-medium">Detail</span>
                </nav>
                <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight whitespace-nowrap">{{ $surat->no_surat }}</h1>
                    @if($surat->status === 'DISETUJUI' || $surat->status === 'DICETAK')
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 shrink-0">DISETUJUI</span>
                    @elseif($surat->status === 'DRAFT')
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200 shrink-0">DRAFT</span>
                    @elseif($surat->status === 'BATAL')
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800 shrink-0">DIBATALKAN</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 shrink-0">{{ $surat->status }}</span>
                    @endif
                </div>
                <p class="text-[11px] text-slate-500 mt-0.5">Diterbitkan pada {{ $surat->tanggal_surat ? \Carbon\Carbon::parse($surat->tanggal_surat)->translatedFormat('d F Y') : '-' }}</p>
            </div>
        </div>

        <!-- Kanan: Group Tombol Aksi -->
        <div class="flex items-center gap-2 shrink-0 flex-wrap sm:flex-nowrap">
            @if($surat->status === 'DRAFT')
                <a href="{{ route('surat.edit', $surat->id_surat) }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg shadow-sm transition whitespace-nowrap shrink-0">
                    <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>Edit Draft</span>
                </a>

                @php
                    $userRoleRaw = auth()->user()?->role instanceof \App\Enums\UserRole ? auth()->user()->role->value : (string) (auth()->user()?->role ?? '');
                    $userRole = strtolower(trim($userRoleRaw));
                    $bisaAccRujuk = in_array($userRole, ['dokter', 'perawat', 'admin', 'superadmin', 'super_admin'], true);
                    $bisaAccPulang = in_array($userRole, ['pengurus', 'perawat', 'dokter', 'admin', 'superadmin', 'super_admin'], true);
                    $isRujuk = in_array(strtoupper((string) $surat->jenis_surat), ['RUJUK', 'RUJUKAN'], true);
                    $isPulang = in_array(strtoupper((string) $surat->jenis_surat), ['PULANG', 'IZIN_PULANG'], true);
                    $bisaAcc = ($isRujuk && $bisaAccRujuk) || ($isPulang && $bisaAccPulang);
                @endphp

                @if($bisaAcc)
                <form method="POST" action="{{ route('surat.approve', $surat->id_surat) }}" onsubmit="return confirm('Apakah Anda yakin ingin menyetujui (ACC) surat ini secara resmi?')">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm transition whitespace-nowrap shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>ACC Surat</span>
                    </button>
                </form>
                @else
                <span class="inline-flex items-center gap-1 px-2.5 py-2 text-xs font-medium text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed whitespace-nowrap shrink-0" title="Akses Terbatas: Hanya {{ $isRujuk ? 'Dokter/Perawat' : 'Pengurus/Perawat/Dokter' }} yang berwenang">
                    <svg class="w-3.5 h-3.5 fill-none text-slate-400" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    <span>Akses Terbatas</span>
                </span>
                @endif
            @endif

            <a href="{{ route('surat.cetak', $surat->id_surat) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition whitespace-nowrap shrink-0">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Surat</span>
            </a>

            @if($surat->status !== 'BATAL')
            <form method="POST" action="{{ route('surat.batal', $surat->id_surat) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan surat ini?');" class="inline">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg shadow-sm transition whitespace-nowrap shrink-0" title="Batalkan Surat">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    <span>Batalkan Penerbitan surat</span>
                </button>
            </form>
            @endif
        </div>
    </div>

    @if($surat->status === 'BATAL')
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center gap-2">
        <svg class="w-5 h-5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
        </svg>
        <span>Surat ini telah dibatalkan dan tidak lagi berlaku sebagai dokumen resmi santri.</span>
    </div>
    @endif

    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
        <svg class="w-5 h-5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
        </svg>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <!-- Letter Preview Card -->
    <div class="bg-white border border-slate-200 rounded-xl p-8 shadow-sm space-y-6">
        <!-- Header Info -->
        <div class="text-center pb-4 border-b-2 border-slate-900">
            <h3 class="text-lg font-extrabold uppercase tracking-wide text-slate-900">
                {{ $surat->jenis_surat === 'PULANG' ? 'Surat Rekomendasi Izin Pulang' : 'Surat Rekomendasi Rujukan Medis' }}
            </h3>
            <p class="text-xs text-slate-600 mt-1">Nomor: <strong>{{ $surat->no_surat }}</strong></p>
        </div>

        <p class="text-xs text-slate-700 leading-relaxed">
            Yang bertanda tangan di bawah ini, <strong>Tim Medis POSKESTREN / BPMS Pondok Pesantren Darul Ulum Banyuanyar</strong>, menerangkan bahwa santri di bawah ini:
        </p>

        <!-- Identitas Santri -->
        <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 overflow-x-auto">
            <table class="w-full text-xs">
                <tr class="py-1">
                    <td class="w-36 whitespace-nowrap text-slate-500 py-1">Nama Santri</td>
                    <td class="w-px whitespace-nowrap pr-2">:</td>
                    <td class="font-bold text-slate-900">{{ $surat->santri->nama ?? '-' }}</td>
                </tr>
                <tr class="py-1">
                    <td class="text-slate-500 py-1 whitespace-nowrap">No. Induk / No. RM</td>
                    <td class="w-px whitespace-nowrap pr-2">:</td>
                    <td class="font-mono">{{ $surat->santri?->nis_label ?? '-' }} / {{ $surat->santri->no_rm ?? '-' }}</td>
                </tr>
                <tr class="py-1">
                    <td class="text-slate-500 py-1 whitespace-nowrap">Asrama / Kamar</td>
                    <td class="w-px whitespace-nowrap pr-2">:</td>
                    <td>{{ $surat->santri->asrama ?? '-' }} / {{ $surat->santri->kamar ?? '-' }}</td>
                </tr>
                <tr class="py-1">
                    <td class="text-slate-500 py-1 whitespace-nowrap">Madrasah / Kelas</td>
                    <td class="w-px whitespace-nowrap pr-2">:</td>
                    <td>{{ $surat->santri->kelas ?? '-' }}</td>
                </tr>
                <tr class="py-1">
                    <td class="text-slate-500 py-1 whitespace-nowrap">Alamat Asal</td>
                    <td class="w-px whitespace-nowrap pr-2">:</td>
                    <td>{{ $surat->santri->alamat_lengkap ?? '-' }}</td>
                </tr>
            </table>
        </div>

        <!-- Narasi / Keterangan Medis -->
        <div class="text-xs text-slate-700 leading-relaxed space-y-3">
            @if($surat->jenis_surat === 'PULANG')
                <p>
                    Berdasarkan hasil pemeriksaan kesehatan, santri tersebut terdiagnosa mengalami <strong>{{ $surat->diagnosis ?: 'Gangguan Kesehatan / Pemulihan' }}</strong>. Untuk mempercepat proses pemulihan dan penyembuhan, santri yang bersangkutan direkomendasikan untuk beristirahat di rumah selama <strong>{{ (int)($surat->lama_hari ?: 1) }} hari</strong>, terhitung mulai tanggal <strong>{{ $surat->tanggal_mulai ? \Carbon\Carbon::parse($surat->tanggal_mulai)->translatedFormat('d F Y') : '-' }}</strong> sampai dengan tanggal <strong>{{ $surat->tanggal_selesai ? \Carbon\Carbon::parse($surat->tanggal_selesai)->translatedFormat('d F Y') : '-' }}</strong>.
                </p>
            @else
                <p>
                    Berdasarkan hasil pemeriksaan medis yang telah dilakukan, santri tersebut terdiagnosa mengalami <strong>{{ $surat->diagnosis ?: 'Kondisi Medis Khusus' }}</strong>. Sehubungan dengan kondisi klinis pasien yang memerlukan sarana/fasilitas penunjang serta penanganan medis lanjutan, maka santri yang bersangkutan dirujuk ke: <strong>{{ $surat->tujuan_rujukan ?: 'Rumah Sakit / Fasilitas Kesehatan Rujukan' }}</strong>.
                </p>
            @endif

            <p>
                Demikian surat rekomendasi ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya oleh pihak pengurus pesantren, madrasah, dan keluarga santri.
            </p>
        </div>

        <!-- Catatan Wali / Anjuran -->
        @if($surat->nama_penanggung_jawab || $surat->isi_surat)
        <div class="p-4 rounded-lg bg-amber-50/60 border border-amber-200 text-xs space-y-1.5">
            <div class="font-bold text-amber-900">Catatan & Anjuran:</div>
            @if($surat->nama_penanggung_jawab)
            <div class="text-slate-700">Wali / Penjemput: <strong>{{ $surat->nama_penanggung_jawab }}</strong> {{ $surat->no_wa ? '(' . $surat->no_wa . ')' : '' }}</div>
            @endif
            @if($surat->isi_surat)
            <div class="text-slate-700">Petunjuk Khusus: {{ $surat->isi_surat }}</div>
            @endif
        </div>
        @endif

        <!-- Footer Tanda Tangan -->
        <div class="pt-6 flex justify-end">
            <div class="text-center text-xs text-slate-700 w-56 space-y-1">
                <p>Pamekasan, {{ $surat->tanggal_disetujui ? \Carbon\Carbon::parse($surat->tanggal_disetujui)->translatedFormat('d F Y') : ($surat->tanggal_surat ? \Carbon\Carbon::parse($surat->tanggal_surat)->translatedFormat('d F Y') : date('d/m/Y')) }}</p>
                <p>Mengetahui,</p>
                <p class="text-[11px] text-slate-500">Pemeriksa / Tim Medis</p>
                <div class="h-16"></div>
                <p class="font-bold underline text-slate-900">{{ $surat->signer_name ?: ($surat->penyetuju->nama_lengkap ?? ($surat->pembuat->nama_lengkap ?? 'Petugas Medis')) }}</p>
                <p class="text-[11px] text-slate-500 font-medium">({{ $surat->signer_role_label }})</p>
            </div>
        </div>
    </div>
</div>
@endsection
