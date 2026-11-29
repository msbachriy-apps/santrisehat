@props([
    'judul' => 'REKAPITULASI LAPORAN POSKESTREN',
    'periode' => null,
    'pengaturan' => null,
])

@php
    $klinik = $pengaturan ?? $pengaturanKlinik ?? \App\Models\Pengaturan::first();
    $rawNama = $klinik?->nama_klinik ?? 'POSKESTREN DARUL ULUM BANYUANYAR';

    $alamat = $klinik?->alamat ?: 'Jl. PP. Banyuanyar, Patoan Dajah, Kec. Palengaan, Kabupaten Pamekasan, Jawa Timur 69362';
    $telepon = $klinik?->telepon ?: '(0324) 123456';
    $email = $klinik?->email ?: 'santrisehat21@gmail.com';
    $logoPath = $klinik?->logo ?? null;

    $hasLogo = false;
    $logoUrl = null;
    if ($logoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($logoPath)) {
        $hasLogo = true;
        $logoUrl = \Illuminate\Support\Facades\Storage::url($logoPath);
    } elseif (file_exists(public_path('assets/img/logo.png'))) {
        $hasLogo = true;
        $logoUrl = asset('assets/img/logo.png');
    }
@endphp

<div class="kop-laporan-wrapper" style="margin-bottom: 14px; font-family: 'Times New Roman', Times, serif;">
    <!-- KOP FORMAL IDENTIK SURAT -->
    <table style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 2px;">
        <tr>
            @if($hasLogo)
            <td style="width: 65px; vertical-align: middle; text-align: left; padding-right: 12px;">
                <img src="{{ $logoUrl }}" alt="Logo POSKESTREN DARUL ULUM BANYUANYAR" style="max-height: 52px; max-width: 62px; object-fit: contain;">
            </td>
            @endif
            <td style="vertical-align: middle; text-align: center;">
                <div style="font-size: 13pt; font-weight: bold; text-transform: uppercase; color: #000000; letter-spacing: 0.5px; line-height: 1.2;">
                    POSKESTREN/BPMS
                </div>
                <div style="font-size: 12pt; font-weight: bold; text-transform: uppercase; color: #000000; letter-spacing: 0.5px; line-height: 1.2; margin-top: 1px;">
                    DARUL ULUM BANYUANYAR
                </div>
                <div style="font-size: 8.5pt; color: #111827; margin-top: 2px; line-height: 1.25;">
                    {{ $alamat }}
                </div>
                <div style="font-size: 8pt; color: #374151; margin-top: 1px; font-style: italic;">
                    @if(!empty($telepon)) Telp: {{ $telepon }} @endif
                    @if(!empty($telepon) && !empty($email)) &bull; @endif
                    @if(!empty($email)) Email: {{ $email }} @endif
                </div>
                <span style="display: none;" class="sr-only">POSKESTREN DARUL ULUM</span>
            </td>
        </tr>
    </table>

    <!-- GARIS GANDA FORMAL -->
    <div style="margin-top: 3px; margin-bottom: 12px;">
        <div style="border-top: 2.5px solid #000000; margin-bottom: 1.5px;"></div>
        <div style="border-top: 1px solid #000000;"></div>
    </div>

    <!-- JUDUL LAPORAN & PERIODE -->
    @if(!empty($judul))
    <div style="text-align: center; margin-bottom: 14px;">
        <h2 style="font-size: 13pt; font-weight: bold; text-transform: uppercase; margin: 0 0 2px 0; color: #000000; letter-spacing: 0.5px;">
            {{ $judul }}
        </h2>
        @if(!empty($periode))
        <p style="font-size: 10pt; margin: 0; color: #374151; font-style: italic;">
            {{ $periode }}
        </p>
        @endif
    </div>
    @endif
</div>
