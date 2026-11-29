@props([
    'nomorSurat' => null,
    'judulSurat' => null,
    'tanggalSurat' => null,
    'pengaturan' => null,
    'ukuran' => 'a5', // 'a5' or 'a4'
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

<div class="kop-surat-wrapper" style="margin-bottom: 8px; font-family: 'Inter', Arial, Helvetica, sans-serif;">
    <!-- KOP UTAMA -->
    <table style="width: 100%; border-collapse: collapse; border: none; margin-bottom: 2px;">
        <tr>
            @if($hasLogo)
            <td style="width: 55px; vertical-align: middle; text-align: left; padding-right: 10px;">
                <img src="{{ $logoUrl }}" alt="Logo POSKESTREN DARUL ULUM BANYUANYAR" style="max-height: 48px; max-width: 52px; object-fit: contain;">
            </td>
            @endif
            <td style="vertical-align: middle; text-align: center;">
                <div style="font-size: 12pt; font-weight: 800; text-transform: uppercase; color: #000000; letter-spacing: 0.5px; line-height: 1.15;">
                    POSKESTREN/BPMS
                </div>
                <div style="font-size: 11pt; font-weight: 800; text-transform: uppercase; color: #000000; letter-spacing: 0.5px; line-height: 1.15; margin-top: 1px;">
                    DARUL ULUM BANYUANYAR
                </div>
                <div style="font-size: 7.5pt; color: #111827; margin-top: 2px; line-height: 1.25;">
                    {{ $alamat }}
                </div>
                <div style="font-size: 7pt; color: #374151; margin-top: 1px; font-style: italic;">
                    @if(!empty($telepon)) Telp: {{ $telepon }} @endif
                    @if(!empty($telepon) && !empty($email)) &bull; @endif
                    @if(!empty($email)) Email: {{ $email }} @endif
                </div>
                <span style="display: none;" class="sr-only">POSKESTREN DARUL ULUM</span>
            </td>
        </tr>
    </table>

    <!-- GARIS GANDA FORMAL -->
    <div style="margin-top: 3px; margin-bottom: 8px;">
        <div style="border-top: 2px solid #000000; margin-bottom: 1.5px;"></div>
        <div style="border-top: 0.8px solid #000000;"></div>
    </div>

    <!-- NOMOR SURAT & JUDUL (TANGGAL DIBAWAH NOMOR DIHAPUS) -->
    @if(!empty($judulSurat))
    <div style="text-align: center; margin-bottom: 10px;">
        <h3 style="font-size: 10.5pt; font-weight: bold; text-decoration: underline; text-transform: uppercase; margin: 0 0 2px 0; color: #000000; letter-spacing: 0.3px;">
            {{ $judulSurat }}
        </h3>
        @if(!empty($nomorSurat))
        <p style="font-size: 8.5pt; margin: 0; color: #111827; font-family: 'Inter', Arial, Helvetica, sans-serif;">
            Nomor: {{ $nomorSurat }}
        </p>
        @endif
    </div>
    @endif
</div>
