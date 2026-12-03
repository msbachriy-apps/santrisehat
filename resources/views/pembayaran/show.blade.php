@extends('layouts.app')

@section('title', 'Detail Tagihan & Pembayaran Kasir')

@section('content')
@php
    $suratDetail = $pembayaran->details->first(function($d) {
        return strtoupper((string)$d->keterangan) === 'SURAT' || str_contains(strtolower((string)$d->nama_biaya), 'surat');
    });
    $biayaSuratVal = (float)$pembayaran->biaya_surat;
    $suratSubtotalVal = $suratDetail ? (float)$suratDetail->subtotal : 0;
    $maxSuratRefund = max($biayaSuratVal, $suratSubtotalVal);
    $hasSuratComponent = $suratDetail !== null || $maxSuratRefund > 0;
    $isPaid = strtoupper((string) $pembayaran->status) === 'LUNAS';
    $isRefundDone = in_array(strtoupper((string) $pembayaran->status), ['REFUND', 'BATAL'], true)
        || str_contains((string) $pembayaran->catatan, 'REFUND SURAT')
        || str_contains((string) $pembayaran->catatan, 'REFUND OTOMATIS')
        || ($suratDetail && str_contains((string) $suratDetail->nama_biaya, 'REFUND'));
    $canRefundSurat = $maxSuratRefund > 0 && $isPaid && ! $isRefundDone;
    $refundDisabledReason = $isRefundDone
        ? 'Refund biaya surat sudah dilakukan.'
        : 'Refund hanya dapat dilakukan setelah tagihan dibayar (LUNAS).';
@endphp
<div class="w-full space-y-6">
    <!-- Breadcrumb & Top Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('pembayaran.index') }}" class="p-2 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                    <span>Kasir &amp; Dokumen</span>
                    <span>/</span>
                    <a href="{{ route('pembayaran.index') }}" class="hover:underline hover:text-blue-600 transition-colors">Kasir &amp; Pembayaran</a>
                    <span>/</span>
                    <span class="text-blue-600 font-medium">Detail Tagihan</span>
                </nav>
                <div class="flex items-center gap-2">
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Tagihan #{{ $pembayaran->no_pembayaran ?: 'PAY-' . $pembayaran->id_pembayaran }}</h1>
                    @if($pembayaran->status === 'LUNAS')
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">LUNAS</span>
                    @elseif($pembayaran->status === 'BELUM_LUNAS')
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">MENUNGGU PEMBAYARAN</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">{{ $pembayaran->status }}</span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Dibuat pada {{ $pembayaran->created_at ? $pembayaran->created_at->translatedFormat('d F Y, H:i') : '-' }} WIB</p>
            </div>
        </div>

        <div class="flex items-center flex-wrap gap-2">
            @if($pembayaran->status === 'BELUM_LUNAS')
            <button type="button" 
                class="btn-panggil-antrean inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg shadow-xs transition cursor-pointer"
                data-id="{{ $pembayaran->pendaftaran?->id_pendaftaran ?? $pembayaran->id_pembayaran }}"
                data-nomor="{{ $pembayaran->pendaftaran?->nomor_antrean ?? $pembayaran->no_pembayaran }}"
                data-nama="{{ $pembayaran->pendaftaran?->santri?->nama ?? ($pembayaran->santri?->nama ?? 'Santri') }}"
                data-tujuan="Loket Pembayaran Kasir"
                data-url="{{ $pembayaran->pendaftaran ? route('pendaftaran.panggil', $pembayaran->pendaftaran->id_pendaftaran) : '#' }}"
                title="Panggil Antrean ke Kasir">
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                </svg>
                <span class="btn-text">Panggil ke Kasir</span>
            </button>
            @endif

            @if($hasSuratComponent)
                @if($canRefundSurat)
                <button type="button" onclick="openModalRefundSurat()" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-300 rounded-lg shadow-xs transition cursor-pointer" title="Pengembalian biaya surat jika pasien batal pulang atau surat dibatalkan">
                    <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 15v-1a4 4 0 00-4-4H8m0 0l3 3m-3-3l3-3m9 14V5a2 2 0 00-2-2H6a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z"/>
                    </svg>
                    <span>Refund Biaya Surat</span>
                </button>
                @else
                <button type="button" disabled class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed" title="{{ $refundDisabledReason }}" aria-disabled="true">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 15v-1a4 4 0 00-4-4H8m0 0l3 3m-3-3l3-3m9 14V5a2 2 0 00-2-2H6a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z"/>
                    </svg>
                    <span>{{ $isRefundDone ? 'Sudah Direfund' : 'Refund Biaya Surat' }}</span>
                </button>
                @endif
            @endif

            @if($pembayaran->status === 'LUNAS')
            <a href="{{ route('pembayaran.cetak_nota', $pembayaran->id_pembayaran) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Cetak Struk Thermal
            </a>
            @endif
        </div>
    </div>

    @if($isRefundDone)
    <div class="rounded-xl border border-amber-200 bg-amber-50/90 p-4 text-amber-900 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-lg bg-amber-100 border border-amber-200 text-amber-700 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                </svg>
            </div>
            <div>
                <h4 class="text-xs font-bold text-amber-950">Biaya Surat Telah Direfund</h4>
                <p class="text-[11px] text-amber-800">Biaya surat telah dikembalikan kepada santri dan dokumen surat telah otomatis dibatalkan (Status: BATAL).</p>
            </div>
        </div>
        <span class="inline-flex items-center self-start sm:self-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-200 text-amber-900 border border-amber-300 whitespace-nowrap">
            REFUND TERCATAT
        </span>
    </div>
    @endif

    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between">
        <div class="flex items-center gap-2">
            <svg class="w-5 h-5 text-emerald-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
        @if(session('auto_print'))
        <script>
            window.open("{{ route('pembayaran.cetak_nota', $pembayaran->id_pembayaran) }}", "_blank", "width=420,height=600");
        </script>
        @endif
    </div>
    @endif

    @if(session('error') || $errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center gap-2">
        <svg class="w-5 h-5 text-rose-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
        </svg>
        <span>{{ session('error') ?? $errors->first() }}</span>
    </div>
    @endif

    <!-- Top Readiness Bar (Status Kesiapan Transaksi Layanan) -->
    @php
        $isReadyToPay = $kelayakanBayar['is_ready_to_pay'] ?? true;
    @endphp

    @if(!$isReadyToPay)
    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-800 shadow-xs">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-amber-100 border border-amber-200 text-amber-700 flex items-center justify-center flex-shrink-0 mt-0.5">
                <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-amber-900">Menunggu Penyelesaian Layanan Medis</h3>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-amber-200/90 text-amber-900 border border-amber-300">
                        Belum Siap Dibayar
                    </span>
                </div>
                <p class="text-xs text-amber-800 mt-1 leading-relaxed font-medium">
                    {{ $kelayakanBayar['alasan'] ?? 'Pembayaran belum dapat diselesaikan karena terdapat tahapan layanan medis yang belum tuntas.' }}
                </p>
                @if(!empty($kelayakanBayar['badges']))
                <div class="flex flex-wrap gap-2 mt-3 pt-2.5 border-t border-amber-200/60">
                    @foreach($kelayakanBayar['badges'] as $b)
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium {{ $b['is_ready'] ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-amber-100/90 text-amber-900 border border-amber-300' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $b['is_ready'] ? 'bg-emerald-500' : 'bg-amber-600 animate-pulse' }}"></span>
                        <span>{{ $b['label'] }}: <strong>{{ $b['status'] }}</strong></span>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>
    @elseif($pembayaran->status === 'BELUM_LUNAS')
    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800 shadow-xs flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-7 h-7 rounded-full bg-emerald-100 border border-emerald-200 text-emerald-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
            </div>
            <div>
                <span class="text-xs font-bold text-emerald-900">Layanan Lengkap – Siap Dibayar</span>
                <p class="text-[11px] text-emerald-700">Seluruh tahapan pemeriksaan klinis, resep obat apotek, dan persuratan telah diselesaikan.</p>
            </div>
        </div>
        <div class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-600 text-white rounded-lg text-xs font-bold shadow-xs">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            Siap Bayar
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Patient Info & Categorized Detailed Breakdown (2 cols) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Patient Profile Banner -->
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-blue-600 bg-blue-50 px-2 py-0.5 rounded">Data Pasien</span>
                        <h2 class="text-lg font-bold text-slate-900 mt-2">{{ $pembayaran->pendaftaran->santri->nama ?? 'Nama Santri Tidak Diketahui' }}</h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-1.5 mt-3 text-xs text-slate-600">
                            <div><span class="text-slate-400">No. RM:</span> <span class="font-semibold text-slate-800">{{ $pembayaran->pendaftaran->santri->no_rm ?? '-' }}</span></div>
                            <div><span class="text-slate-400">NIS:</span> <span class="font-semibold text-slate-800">{{ $pembayaran->pendaftaran->santri?->nis_label ?? '-' }}</span></div>
                            <div><span class="text-slate-400">Asrama:</span> <span class="font-semibold text-slate-800">{{ $pembayaran->pendaftaran->santri->asrama ?? '-' }} ({{ $pembayaran->pendaftaran->santri->kamar ?? '-' }})</span></div>
                            <div><span class="text-slate-400">No. Reg:</span> <span class="font-mono text-slate-700">{{ $pembayaran->pendaftaran->no_pendaftaran ?? '-' }}</span></div>
                            <div><span class="text-slate-400">Poli / Layanan:</span> <span class="font-semibold text-slate-800">{{ $pembayaran->pendaftaran->jenis_pelayanan ?? 'POLIKLINIK' }}</span></div>
                            <div><span class="text-slate-400">Antrean:</span> <span class="font-bold text-blue-600">#{{ $pembayaran->pendaftaran->nomor_antrean ?? '-' }}</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Itemized Categorized Billing Table -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-800">Rincian Komponen Tagihan</h3>
                    <span class="text-xs text-slate-500">Kalkulasi Otomatis Sistem</span>
                </div>

                <div class="p-4 space-y-4">
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 text-slate-500 uppercase tracking-wider font-semibold text-left">
                                    <th class="pb-2.5 min-w-[220px]">Item Komponen &amp; Deskripsi</th>
                                    <th class="pb-2.5 w-px whitespace-nowrap text-center">Qty / Hari</th>
                                    <th class="pb-2.5 w-px whitespace-nowrap text-right">Tarif Satuan</th>
                                    <th class="pb-2.5 w-px whitespace-nowrap text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @if($pembayaran->details->isNotEmpty())
                                    @php
                                        $groupedDetails = $pembayaran->details->groupBy(function($item) {
                                            $ket = strtoupper((string)$item->keterangan);
                                            if (in_array($ket, ['REGISTRASI', 'TINDAKAN_POLI'], true) || str_contains($ket, 'POLI')) {
                                                return 'Layanan Poli & Konsultasi Dokter';
                                            } elseif (in_array($ket, ['TINDAKAN_RAWAT_INAP', 'OBSERVASI_RAWAT_INAP', 'TINDAKAN'], true)) {
                                                return 'Tindakan Medis & Observasi';
                                            } elseif (in_array($ket, ['KAMAR_INAP'], true) || str_contains($ket, 'KAMAR')) {
                                                return 'Pemakaian Kamar Rawat Inap';
                                            } elseif (in_array($ket, ['OBAT_BANGSAL', 'OBAT_FARMASI', 'OBAT'], true) || str_contains($ket, 'OBAT')) {
                                                return 'Rincian Obat & Alkes Farmasi';
                                            } elseif (in_array($ket, ['SURAT'], true)) {
                                                return 'Administrasi Surat Medis';
                                            }
                                            return 'Layanan Lainnya';
                                        });
                                    @endphp

                                    @foreach($groupedDetails as $kategoriNama => $items)
                                        <tr class="bg-slate-100/70 border-t border-b border-slate-200">
                                            <td colspan="4" class="py-1.5 px-2 text-[11px] font-bold text-slate-800 uppercase tracking-wider">
                                                {{ $kategoriNama }}
                                            </td>
                                        </tr>
                                        @foreach($items as $det)
                                        <tr>
                                            <td class="py-3 px-2 min-w-[220px]">
                                                <div class="font-semibold text-slate-900">{{ $det->nama_biaya }}</div>
                                                <div class="text-[11px] text-slate-500">
                                                    @if($det->keterangan === 'REGISTRASI')
                                                        Biaya administrasi &amp; registrasi rekam medis santri
                                                    @elseif($det->keterangan === 'TINDAKAN_POLI')
                                                        Tindakan medis dokter / perawat poliklinik
                                                    @elseif($det->keterangan === 'TINDAKAN_RAWAT_INAP')
                                                        Tindakan medis admisi rawat inap bangsal
                                                    @elseif($det->keterangan === 'OBSERVASI_RAWAT_INAP')
                                                        Tindakan observasi &amp; visit medis harian bangsal
                                                    @elseif($det->keterangan === 'KAMAR_INAP')
                                                        Akomodasi &amp; sewa tempat tidur rawat inap
                                                    @elseif($det->keterangan === 'SURAT')
                                                        Administrasi penerbitan surat resmi klinik
                                                        @if($canRefundSurat && (float)$det->subtotal > 0)
                                                            <button type="button" onclick="openModalRefundSurat()" class="ml-2 inline-flex items-center gap-1 text-[11px] font-semibold text-amber-700 hover:text-amber-900 underline cursor-pointer" title="Refund biaya surat">
                                                                (Refund Biaya Surat)
                                                            </button>
                                                        @elseif($isRefundDone || (float)$det->subtotal <= 0)
                                                            <span class="ml-2 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700 border border-rose-200">
                                                                DIBATALKAN / REFUND
                                                            </span>
                                                        @else
                                                            <button type="button" disabled class="ml-2 inline-flex items-center gap-1 text-[11px] font-semibold text-slate-400 cursor-not-allowed" title="{{ $refundDisabledReason }}" aria-disabled="true">
                                                                (Refund Biaya Surat)
                                                            </button>
                                                        @endif
                                                    @elseif($det->keterangan === 'OBAT_BANGSAL')
                                                        Pemakaian terapi &amp; obat bangsal rawat inap
                                                    @elseif($det->keterangan === 'OBAT_FARMASI' || $det->keterangan === 'OBAT')
                                                        Dispensing resep obat &amp; alkes apotek
                                                    @else
                                                        {{ $det->keterangan ?? 'Layanan Klinik' }}
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="py-3 px-2 w-px whitespace-nowrap text-center font-mono">{{ $det->qty }}</td>
                                            <td class="py-3 px-2 w-px whitespace-nowrap text-right font-mono">Rp {{ number_format((float)$det->harga, 0, ',', '.') }}</td>
                                            <td class="py-3 px-2 w-px whitespace-nowrap text-right font-bold text-slate-900 font-mono">Rp {{ number_format((float)$det->subtotal, 0, ',', '.') }}</td>
                                        </tr>
                                        @endforeach
                                    @endforeach
                                @else
                                    <!-- Fallback jika data legacy belum memiliki detail item -->
                                    <tr class="bg-slate-100/70 border-t border-b border-slate-200">
                                        <td colspan="4" class="py-1.5 px-2 text-[11px] font-bold text-slate-800 uppercase tracking-wider">
                                            Layanan Poli &amp; Registrasi
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-3 px-2 min-w-[220px]">
                                            <div class="font-semibold text-slate-900">Biaya Registrasi Pendaftaran</div>
                                            <div class="text-[11px] text-slate-400">Pendaftaran santri baru / poliklinik umum</div>
                                        </td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-center font-mono">1</td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-right font-mono">Rp {{ number_format((float)$pembayaran->biaya_pendaftaran, 0, ',', '.') }}</td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-right font-bold text-slate-900 font-mono">Rp {{ number_format((float)$pembayaran->biaya_pendaftaran, 0, ',', '.') }}</td>
                                    </tr>
                                    @if((float)$pembayaran->biaya_tindakan > 0)
                                    <tr class="bg-slate-100/70 border-t border-b border-slate-200">
                                        <td colspan="4" class="py-1.5 px-2 text-[11px] font-bold text-slate-800 uppercase tracking-wider">
                                            Tindakan Medis
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-3 px-2 min-w-[220px]">
                                            <div class="font-semibold text-slate-900">Tindakan Klinis &amp; Medis</div>
                                            <div class="text-[11px] text-slate-500">{{ $pembayaran->pemeriksaan->tindakan->nama_tindakan ?? 'Tindakan Dokter / Perawat' }}</div>
                                        </td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-center font-mono">1</td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-right font-mono">Rp {{ number_format((float)$pembayaran->biaya_tindakan, 0, ',', '.') }}</td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-right font-bold text-slate-900 font-mono">Rp {{ number_format((float)$pembayaran->biaya_tindakan, 0, ',', '.') }}</td>
                                    </tr>
                                    @endif
                                    @if((float)$pembayaran->biaya_rawat_inap > 0)
                                    <tr class="bg-slate-100/70 border-t border-b border-slate-200">
                                        <td colspan="4" class="py-1.5 px-2 text-[11px] font-bold text-slate-800 uppercase tracking-wider">
                                            Pemakaian Kamar Rawat Inap
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-3 px-2 min-w-[220px]">
                                            <div class="font-semibold text-slate-900">Akomodasi &amp; Perawatan Rawat Inap</div>
                                        </td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-center font-mono">1</td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-right font-mono">Rp {{ number_format((float)$pembayaran->biaya_rawat_inap, 0, ',', '.') }}</td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-right font-bold text-slate-900 font-mono">Rp {{ number_format((float)$pembayaran->biaya_rawat_inap, 0, ',', '.') }}</td>
                                    </tr>
                                    @endif
                                    @if((float)$pembayaran->biaya_surat > 0)
                                    <tr class="bg-slate-100/70 border-t border-b border-slate-200">
                                        <td colspan="4" class="py-1.5 px-2 text-[11px] font-bold text-slate-800 uppercase tracking-wider">
                                            Administrasi Surat Medis
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-3 px-2 min-w-[220px]">
                                            <div class="font-semibold text-slate-900">Administrasi Surat Resmi Klinik</div>
                                        </td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-center font-mono">1</td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-right font-mono">Rp {{ number_format((float)$pembayaran->biaya_surat, 0, ',', '.') }}</td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-right font-bold text-slate-900 font-mono">Rp {{ number_format((float)$pembayaran->biaya_surat, 0, ',', '.') }}</td>
                                    </tr>
                                    @endif
                                    @if((float)$pembayaran->biaya_lain > 0)
                                    <tr class="bg-slate-100/70 border-t border-b border-slate-200">
                                        <td colspan="4" class="py-1.5 px-2 text-[11px] font-bold text-slate-800 uppercase tracking-wider">
                                            Rincian Obat &amp; Alkes
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-3 px-2 min-w-[220px]">
                                            <div class="font-semibold text-slate-900">Biaya Tambahan / Farmasi</div>
                                        </td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-center font-mono">1</td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-right font-mono">Rp {{ number_format((float)$pembayaran->biaya_lain, 0, ',', '.') }}</td>
                                        <td class="py-3 px-2 w-px whitespace-nowrap text-right font-bold text-slate-900 font-mono">Rp {{ number_format((float)$pembayaran->biaya_lain, 0, ',', '.') }}</td>
                                    </tr>
                                    @endif
                                @endif
                            </tbody>
                        </table>
                    </div>

                    <!-- Calculation Totals Summary Box -->
                    <div class="border-t border-slate-200 pt-4 space-y-2 text-xs">
                        @php
                            $subtotalGross = $pembayaran->details->isNotEmpty() 
                                ? (float)$pembayaran->details->sum('subtotal') 
                                : ((float)$pembayaran->biaya_pendaftaran + (float)$pembayaran->biaya_tindakan + (float)$pembayaran->biaya_rawat_inap + (float)$pembayaran->biaya_surat + (float)$pembayaran->biaya_lain);
                            $diskonNominal = (float)$pembayaran->diskon;
                            $grandTotalComputed = max(0, $subtotalGross - $diskonNominal);
                        @endphp
                        <div class="flex justify-between text-slate-600">
                            <span class="font-semibold text-slate-700">Subtotal Tagihan:</span>
                            <span class="font-bold font-mono text-slate-900">Rp {{ number_format($subtotalGross, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Diskon / Potongan:</span>
                            <span class="font-semibold text-rose-600 font-mono">- Rp {{ number_format($diskonNominal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-base font-extrabold text-slate-900 border-t border-slate-200 pt-2.5">
                            <span class="text-slate-900">Total Tagihan Akhir:</span>
                            <span class="text-emerald-700 font-mono text-lg font-black">Rp {{ number_format($grandTotalComputed, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Payment Action Form / Receipt Summary (1 col) -->
        <div class="space-y-6">
            @if($pembayaran->status === 'LUNAS')
            <!-- Paid Status Card -->
            <div class="bg-white border border-emerald-200 rounded-xl p-5 shadow-sm space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center flex-shrink-0">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-emerald-900">Tagihan Sudah Dilunasi</h4>
                        <p class="text-xs text-emerald-700">Transaksi sah tercatat pada sistem kasir.</p>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-3 space-y-2 text-xs">
                    <div class="flex justify-between py-1">
                        <span class="text-slate-500">Metode Bayar:</span>
                        <span class="font-bold text-slate-800">{{ $pembayaran->metode_pembayaran ?: 'TUNAI' }}</span>
                    </div>
                    @if((float)$pembayaran->diskon > 0)
                    <div class="flex justify-between py-1">
                        <span class="text-slate-500">Subtotal Tagihan:</span>
                        <span class="font-semibold text-slate-800">Rp {{ number_format((float)$subtotalGross, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-slate-500">Potongan Diskon:</span>
                        <span class="font-semibold text-rose-600 font-mono">- Rp {{ number_format((float)$pembayaran->diskon, 0, ',', '.') }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between py-1">
                        <span class="text-slate-500">Total Tagihan (Grand Total):</span>
                        <span class="font-bold {{ $pembayaran->status === 'REFUND' ? 'line-through text-slate-400' : 'text-slate-900' }}">Rp {{ number_format((float)$pembayaran->grand_total, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-slate-500">Nominal Diterima:</span>
                        <span class="font-semibold text-slate-800">Rp {{ number_format((float)$pembayaran->total_bayar, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-slate-500">Kembalian:</span>
                        @php
                            $kembali = (float)$pembayaran->total_bayar - (float)$pembayaran->grand_total;
                        @endphp
                        <span class="font-bold text-emerald-600 font-mono">Rp {{ number_format(max(0, $kembali), 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-slate-500">Petugas Kasir:</span>
                        <span class="font-medium text-slate-800">{{ $pembayaran->kasirUser->nama_lengkap ?? 'Kasir Klinik' }}</span>
                    </div>
                </div>

                <a href="{{ route('pembayaran.cetak_nota', $pembayaran->id_pembayaran) }}" target="_blank" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    Cetak Nota / Kuitansi
                </a>

                @if($hasSuratComponent)
                    @if($canRefundSurat)
                    <button type="button" onclick="openModalRefundSurat()" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-300 rounded-lg shadow-xs transition cursor-pointer" title="Pengembalian biaya surat jika pasien batal pulang atau surat dibatalkan">
                        <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 15v-1a4 4 0 00-4-4H8m0 0l3 3m-3-3l3-3m9 14V5a2 2 0 00-2-2H6a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z"/>
                        </svg>
                        Refund Biaya Surat (Batal Pulang)
                    </button>
                    @else
                    <button type="button" disabled class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 rounded-lg cursor-not-allowed" title="{{ $refundDisabledReason }}" aria-disabled="true">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 15v-1a4 4 0 00-4-4H8m0 0l3 3m-3-3l3-3m9 14V5a2 2 0 00-2-2H6a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z"/>
                        </svg>
                        {{ $isRefundDone ? 'Refund Biaya Surat (Sudah Direfund)' : 'Refund Biaya Surat' }}
                    </button>
                    @endif
                @endif
            </div>
            @else
            <!-- Payment Settlement Form & Readiness Guard -->
            <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm space-y-5">
                <div>
                    <h4 class="text-sm font-bold text-slate-900">Form Pelunasan Tagihan</h4>
                    <p class="text-xs text-slate-500 mt-0.5">Input nominal pembayaran yang diterima dari pasien.</p>
                </div>

                <form id="form-pelunasan" method="POST" action="{{ route('pembayaran.bayar', $pembayaran->id_pembayaran) }}" class="space-y-4">
                    @csrf
                    
                    <!-- Metode Pembayaran Pills -->
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Metode Pembayaran</label>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="metode_pembayaran" value="TUNAI" checked class="peer sr-only">
                                <div class="p-2.5 text-center text-xs font-semibold rounded-lg border border-slate-200 text-slate-600 peer-checked:bg-blue-600 peer-checked:text-white peer-checked:border-blue-600 transition">
                                    Tunai
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="metode_pembayaran" value="TRANSFER" class="peer sr-only">
                                <div class="p-2.5 text-center text-xs font-semibold rounded-lg border border-slate-200 text-slate-600 peer-checked:bg-blue-600 peer-checked:text-white peer-checked:border-blue-600 transition">
                                    Transfer
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="metode_pembayaran" value="QRIS" class="peer sr-only">
                                <div class="p-2.5 text-center text-xs font-semibold rounded-lg border border-slate-200 text-slate-600 peer-checked:bg-blue-600 peer-checked:text-white peer-checked:border-blue-600 transition">
                                    QRIS
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Mode & Input Diskon Interaktif (Nominal / Persen) -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold uppercase tracking-wider text-slate-600">Diskon Tagihan</label>
                            <div class="inline-flex rounded-lg border border-slate-300 p-0.5 bg-slate-100 text-[11px] font-bold">
                                <button type="button" id="tab-diskon-nominal" onclick="setModeDiskon('nominal')" class="px-2.5 py-1 rounded-md bg-white text-blue-600 shadow-sm transition">Rp</button>
                                <button type="button" id="tab-diskon-persen" onclick="setModeDiskon('persen')" class="px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 transition">%</button>
                            </div>
                        </div>
                        <input type="hidden" id="mode_diskon" name="mode_diskon" value="nominal">

                        <!-- Input Diskon Nominal -->
                        <div id="container-diskon-nominal">
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs text-slate-400 font-semibold">Rp</span>
                                <input type="number" id="diskon_nominal" name="diskon_nominal" value="{{ old('diskon_nominal', old('diskon', (float)$pembayaran->diskon > 0 ? (float)$pembayaran->diskon : 0)) }}" min="0" step="500"
                                       placeholder="0"
                                       class="w-full pl-9 pr-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono">
                            </div>
                        </div>

                        <!-- Input Diskon Persen -->
                        <div id="container-diskon-persen" class="hidden">
                            <div class="relative">
                                <input type="number" id="diskon_persen" name="diskon_persen" value="{{ old('diskon_persen', 0) }}" min="0" max="100" step="0.5"
                                       placeholder="0"
                                       class="w-full pr-8 pl-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono">
                                <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-xs text-slate-400 font-bold">%</span>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-0.5">Potongan persen: round(subtotal * (persen / 100), 2).</p>
                        </div>

                        <div class="flex justify-between items-center text-xs text-slate-600 bg-slate-50 p-2 rounded border border-slate-200">
                            <span>Nilai Potongan Diskon:</span>
                            <span id="label-nilai-potongan" class="font-bold text-rose-600 font-mono">- Rp 0</span>
                        </div>
                    </div>

                    <!-- Nominal Bayar Input -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="nominal_bayar" class="text-xs font-semibold uppercase tracking-wider text-slate-600">Nominal Diterima (Rp) <span class="text-rose-500">*</span></label>
                        </div>
                        <input type="number" id="nominal_bayar" name="nominal_bayar" value="{{ old('nominal_bayar', (int)$grandTotalComputed) }}" min="0" step="500" required
                               class="w-full px-3 py-2 text-base font-bold text-slate-900 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono">
                    </div>

                    <!-- Quick Amount Buttons -->
                    <div>
                        <span class="text-[10px] text-slate-400 block mb-1">Pilihan Cepat:</span>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" onclick="setNominal('pas')" class="px-2 py-1 text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 rounded text-slate-700">Uang Pas</button>
                            <button type="button" onclick="setNominal(20000)" class="px-2 py-1 text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 rounded text-slate-700">20.000</button>
                            <button type="button" onclick="setNominal(50000)" class="px-2 py-1 text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 rounded text-slate-700">50.000</button>
                            <button type="button" onclick="setNominal(100000)" class="px-2 py-1 text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 rounded text-slate-700">100.000</button>
                        </div>
                    </div>

                    <!-- Live Kembalian Box -->
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 space-y-1.5 text-xs">
                        <div class="flex justify-between items-center text-slate-600">
                            <span>Total Harus Dibayar:</span>
                            <span id="label-harus-bayar" class="font-extrabold text-slate-900 font-mono text-sm">Rp {{ number_format($grandTotalComputed, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-slate-600 border-t border-slate-200/80 pt-1.5">
                            <span>Kembalian:</span>
                            <span id="label-kembalian" class="font-extrabold text-emerald-600 font-mono text-sm">Rp 0</span>
                        </div>
                    </div>

                    <!-- Catatan / Keterangan -->
                    <div>
                        <label for="catatan" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Catatan Tambahan (Opsional)</label>
                        <textarea id="catatan" name="catatan" rows="2" placeholder="Catatan transaksi bila ada..."
                                  class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>

                    <!-- Submit Button with Locking Guard -->
                    @if($isReadyToPay && $pembayaran->status === 'BELUM_LUNAS')
                    <button type="submit" id="btn-submit-bayar"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-md transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Bayar Sekarang &amp; Lunasi Transaksi</span>
                    </button>
                    @else
                    <button type="submit" id="btn-submit-bayar"
                        disabled
                        title="Tidak dapat memproses pembayaran: {{ $kelayakanBayar['alasan'] ?? 'Tahapan klinis belum tuntas.' }}"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 text-sm font-semibold rounded-lg transition bg-slate-200 text-slate-400 cursor-not-allowed border border-slate-300">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <span>Bayar Sekarang (Terkunci)</span>
                    </button>
                    @endif
                </form>
            </div>

            <script>
                let currentMode = 'nominal';
                const grandTotalBase = {{ $subtotalGross }};
                const nominalInput = document.getElementById('nominal_bayar');
                const diskonNominalInput = document.getElementById('diskon_nominal');
                const diskonPersenInput = document.getElementById('diskon_persen');
                const modeDiskonInput = document.getElementById('mode_diskon');
                const labelNilaiPotongan = document.getElementById('label-nilai-potongan');
                const labelHarusBayar = document.getElementById('label-harus-bayar');
                const labelKembalian = document.getElementById('label-kembalian');

                function formatRupiah(num) {
                    return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(num)));
                }

                function setModeDiskon(mode) {
                    currentMode = mode.toLowerCase();
                    if (modeDiskonInput) modeDiskonInput.value = currentMode;

                    const tabNominal = document.getElementById('tab-diskon-nominal');
                    const tabPersen = document.getElementById('tab-diskon-persen');
                    const contNominal = document.getElementById('container-diskon-nominal');
                    const contPersen = document.getElementById('container-diskon-persen');

                    if (currentMode === 'nominal') {
                        if (tabNominal) tabNominal.className = "px-2.5 py-1 rounded-md bg-white text-blue-600 shadow-sm transition";
                        if (tabPersen) tabPersen.className = "px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 transition";
                        if (contNominal) contNominal.classList.remove('hidden');
                        if (contPersen) contPersen.classList.add('hidden');
                    } else {
                        if (tabPersen) tabPersen.className = "px-2.5 py-1 rounded-md bg-white text-blue-600 shadow-sm transition";
                        if (tabNominal) tabNominal.className = "px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 transition";
                        if (contPersen) contPersen.classList.remove('hidden');
                        if (contNominal) contNominal.classList.add('hidden');
                    }

                    hitungKembalian();
                }

                let nominalEditedManually = false;

                function hitungKembalian(isFromDiskon = false) {
                    let potongan = 0;
                    if (currentMode === 'nominal') {
                        const nominal = parseFloat(diskonNominalInput ? diskonNominalInput.value : 0) || 0;
                        potongan = Math.min(Math.max(0, nominal), grandTotalBase);
                    } else {
                        const persen = parseFloat(diskonPersenInput ? diskonPersenInput.value : 0) || 0;
                        const clampedPersen = Math.max(0, Math.min(100, persen));
                        potongan = Math.round((grandTotalBase * (clampedPersen / 100)) * 100) / 100;
                    }

                    if (labelNilaiPotongan) {
                        labelNilaiPotongan.innerText = '- ' + formatRupiah(potongan);
                    }

                    const harusBayar = Math.max(0, grandTotalBase - potongan);

                    // Jika kasir mengubah diskon dan belum mengetik nominal secara manual, auto-sinkronkan uang yang harus dibayar
                    if (isFromDiskon && !nominalEditedManually && nominalInput) {
                        nominalInput.value = harusBayar;
                    }

                    const nominalBayar = parseFloat(nominalInput ? nominalInput.value : 0) || 0;
                    const kembalian = nominalBayar - harusBayar;

                    if (labelHarusBayar) labelHarusBayar.innerText = formatRupiah(harusBayar);
                    if (labelKembalian) {
                        if (kembalian < 0) {
                            labelKembalian.className = "font-bold text-rose-600 font-mono text-xs";
                            labelKembalian.innerText = "- " + formatRupiah(Math.abs(kembalian)) + " (Uang yang diterima kurang)";
                        } else {
                            labelKembalian.className = "font-extrabold text-emerald-600 font-mono text-sm";
                            labelKembalian.innerText = formatRupiah(kembalian);
                        }
                    }
                }

                function setNominal(val) {
                    nominalEditedManually = true;
                    if (val === 'pas') {
                        let potongan = 0;
                        if (currentMode === 'nominal') {
                            potongan = Math.min(Math.max(0, parseFloat(diskonNominalInput ? diskonNominalInput.value : 0) || 0), grandTotalBase);
                        } else {
                            const clamped = Math.max(0, Math.min(100, parseFloat(diskonPersenInput ? diskonPersenInput.value : 0) || 0));
                            potongan = Math.round((grandTotalBase * (clamped / 100)) * 100) / 100;
                        }
                        if (nominalInput) nominalInput.value = Math.max(0, Math.round(grandTotalBase - potongan));
                    } else {
                        if (nominalInput) nominalInput.value = val;
                    }
                    hitungKembalian(false);
                }

                if (nominalInput) nominalInput.addEventListener('input', function() {
                    nominalEditedManually = true;
                    hitungKembalian(false);
                });
                if (diskonNominalInput) diskonNominalInput.addEventListener('input', function() {
                    hitungKembalian(true);
                });
                if (diskonPersenInput) diskonPersenInput.addEventListener('input', function() {
                    hitungKembalian(true);
                });
                hitungKembalian(false);
            </script>
            @endif
        </div>
    </div>
</div>

@if($canRefundSurat)
<!-- Modal Refund Biaya Surat -->
<div id="modalRefundSurat" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="relative flex min-h-full items-center justify-center p-4">
        <!-- Background backdrop -->
        <div class="fixed inset-0 z-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" onclick="closeModalRefundSurat()"></div>

        <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl text-left overflow-hidden shadow-2xl border border-slate-200 my-auto">
            <form method="POST" action="{{ route('pembayaran.refund_surat', $pembayaran->id_pembayaran) }}" id="formRefundSurat" onsubmit="return confirm('Apakah Anda yakin ingin memproses refund biaya surat ini? Surat izin/rujukan akan otomatis dibatalkan.')">
                @csrf
                <div class="bg-gradient-to-r from-amber-500 to-amber-600 px-6 py-4 text-white">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center text-white">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 15v-1a4 4 0 00-4-4H8m0 0l3 3m-3-3l3-3m9 14V5a2 2 0 00-2-2H6a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold">Refund Biaya Surat</h3>
                                <p class="text-xs text-amber-100">Pengembalian uang &amp; pembatalan surat otomatis</p>
                            </div>
                        </div>
                        <button type="button" onclick="closeModalRefundSurat()" class="text-white/80 hover:text-white p-1 rounded-lg hover:bg-white/10 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="p-6 space-y-4">
                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-900 space-y-1">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Pasien:</span>
                            <span class="font-bold text-slate-800">{{ $pembayaran->pendaftaran->santri->nama ?? 'Santri' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">No. Tagihan:</span>
                            <span class="font-mono font-semibold text-slate-800">#{{ $pembayaran->no_pembayaran ?: 'PAY-' . $pembayaran->id_pembayaran }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Biaya Surat Terbayar:</span>
                            <span class="font-bold text-amber-800 font-mono">Rp {{ number_format($maxSuratRefund, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <!-- Nominal Refund ("by harga") -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="modal_nominal_refund" class="text-xs font-bold text-slate-700">Nominal Refund (Rp) <span class="text-rose-500">*</span></label>
                            <span class="text-[11px] text-slate-500">Maks. Rp {{ number_format($maxSuratRefund, 0, ',', '.') }}</span>
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs text-slate-400 font-bold">Rp</span>
                            <input type="number" id="modal_nominal_refund" name="nominal_refund"
                                   value="{{ (int)$maxSuratRefund }}" min="1" max="{{ (int)$maxSuratRefund }}" required
                                   class="w-full pl-9 pr-3 py-2.5 text-sm font-bold text-slate-900 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-amber-500 font-mono">
                        </div>
                        <div class="flex gap-1.5 mt-2">
                            <button type="button" onclick="setRefundNominal({{ (int)$maxSuratRefund }})" class="px-2.5 py-1 text-[11px] font-semibold bg-amber-100 hover:bg-amber-200 text-amber-800 rounded-md transition cursor-pointer">
                                Kembalikan Penuh (Rp {{ number_format($maxSuratRefund, 0, ',', '.') }})
                            </button>
                        </div>
                    </div>

                    <!-- Alasan Refund -->
                    <div>
                        <label for="modal_alasan_refund" class="block text-xs font-bold text-slate-700 mb-1">Alasan Refund / Pembatalan <span class="text-rose-500">*</span></label>
                        <input type="text" id="modal_alasan_refund" name="alasan" value="Santri tidak jadi pulang" required
                               placeholder="Contoh: Santri tidak jadi pulang / kondisi membaik di pondok"
                               class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>

                    <!-- Impact notice -->
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs space-y-1.5 text-slate-600">
                        <div class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Uang sebesar <strong id="preview_nominal_refund" class="text-slate-900">Rp {{ number_format($maxSuratRefund, 0, ',', '.') }}</strong> dikembalikan ke santri/wali santri.</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-rose-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <span>Surat izin pulang / surat rujukan terkait akan <strong class="text-rose-700">otomatis dibatalkan (Status: BATAL)</strong>.</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <svg class="w-4 h-4 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Total tagihan kasir dan rincian item akan diperbarui otomatis dalam pembukuan.</span>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-50 px-6 py-4 flex items-center justify-end gap-3 border-t border-slate-200">
                    <button type="button" onclick="closeModalRefundSurat()" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                        Tutup / Batal
                    </button>
                    <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 rounded-xl shadow-sm transition cursor-pointer">
                        Proses Refund &amp; Batalkan Surat
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openModalRefundSurat() {
        const modal = document.getElementById('modalRefundSurat');
        if (modal) {
            modal.classList.remove('hidden');
        }
    }

    function closeModalRefundSurat() {
        const modal = document.getElementById('modalRefundSurat');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    function setRefundNominal(val) {
        const input = document.getElementById('modal_nominal_refund');
        const preview = document.getElementById('preview_nominal_refund');
        if (input) {
            input.value = val;
        }
        if (preview) {
            preview.innerText = 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
        }
    }

    const refundInput = document.getElementById('modal_nominal_refund');
    if (refundInput) {
        refundInput.addEventListener('input', function() {
            const preview = document.getElementById('preview_nominal_refund');
            const val = parseFloat(this.value) || 0;
            if (preview) {
                preview.innerText = 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
            }
        });
    }
</script>
@endif
@endsection
