@props([
    'title' => 'STRUK TRANSAKSI',
    'pengaturan' => null,
])

@php
    $klinik = $pengaturan ?? $pengaturanKlinik ?? \App\Models\Pengaturan::first();
    $namaKlinik = $klinik?->nama_klinik ?: 'POSKESTREN/BPMS DARUL ULUM BANYUANYAR';
    $alamatKlinik = $klinik?->alamat ?: 'Jl. PP. Banyuanyar, Patoan Dajah, Kec. Palengaan, Pamekasan';
    $teleponKlinik = $klinik?->telepon ?: '(0324) 123456';
@endphp

<div class="kop-thermal-container" style="text-align: center; margin-bottom: 8px;">
    <!-- Baris 1: Nama Klinik (Bold, uppercase, font size 13px) -->
    <div class="kop-thermal-title" style="font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; color: #0f172a; line-height: 1.3;">
        {{ $namaKlinik }}
    </div>

    <!-- Baris 2: Alamat singkat & Telepon klinik (font size 10px) -->
    <div class="kop-thermal-subtitle" style="font-size: 10px; color: #475569; margin-top: 2px; line-height: 1.3;">
        {{ $alamatKlinik }}
        @if(!empty($teleponKlinik))
            &bull; Telp: {{ $teleponKlinik }}
        @endif
    </div>

    <!-- Garis Pemisah Putus-Putus -->
    <div class="kop-thermal-divider" style="border-top: 1px dashed #64748b; margin: 8px 0; font-family: monospace;">
        --------------------------------
    </div>

    <!-- Judul Dokumen -->
    @if(!empty($title))
    <div class="kop-thermal-doc-title" style="font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; color: #1e293b; margin-bottom: 4px;">
        {{ $title }}
    </div>
    @endif
</div>
