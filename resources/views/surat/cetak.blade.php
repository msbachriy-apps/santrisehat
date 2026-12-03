<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Surat - {{ $surat->no_surat }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        @page {
            size: A5 portrait;
            margin: 8mm 12mm 6mm 12mm;
        }
        html, body {
            height: auto;
            font-family: 'Inter', Arial, Helvetica, sans-serif;
            color: #000000;
            background: #ffffff !important;
            background-color: #ffffff !important;
            font-size: 8.5pt;
            line-height: 1.35;
        }
        .page-container {
            width: 148mm;
            min-height: 200mm;
            max-width: 100%;
            margin: 0 auto;
            background: #ffffff !important;
            background-color: #ffffff !important;
            padding: 8mm 12mm;
            border-radius: 0;
            box-shadow: none;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        /* PARAGRAF & TABEL */
        .paragraf {
            text-align: justify;
            margin-bottom: 7px;
            text-indent: 20px;
            font-size: 8.5pt;
            line-height: 1.35;
        }
        .identitas {
            width: 100%;
            margin: 3px 0 6px 12px;
            border-collapse: collapse;
        }
        .identitas td {
            padding: 1.5px 0;
            vertical-align: top;
            font-size: 8.5pt;
        }

        /* NOTE BOX */
        .note-surat {
            margin-top: 5px;
            margin-bottom: 5px;
            padding: 4px 8px;
            border: 1px dashed #64748b;
            border-radius: 4px;
            font-size: 8pt;
            background: #ffffff;
        }
        .note-title {
            font-weight: bold;
            margin-bottom: 2px;
        }
        .identitas-note {
            width: 100%;
        }
        .identitas-note td {
            padding: 1px 0;
            vertical-align: top;
            font-size: 8pt;
        }

        /* TANDA TANGAN */
        .footer-surat {
            margin-top: 10px;
            display: flex;
            justify-content: flex-end;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .ttd-tunggal-kanan {
            width: 220px;
            text-align: center;
            font-size: 8.5pt;
        }
        .ttd-tanggal {
            margin-bottom: 2px;
        }
        .ruang-ttd {
            height: 42px;
        }
        .ttd-nama {
            font-weight: bold;
        }

        /* PRINT CONTROLS */
        .no-print {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin: 15px 0;
        }
        .btn-print {
            background-color: #2563eb;
            color: #ffffff;
            border: none;
            padding: 8px 18px;
            font-size: 12px;
            font-weight: bold;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-print:hover {
            background-color: #1d4ed8;
        }
        .btn-close {
            background-color: #e2e8f0;
            color: #334155;
            border: none;
            padding: 8px 18px;
            font-size: 12px;
            font-weight: bold;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-close:hover {
            background-color: #cbd5e1;
        }

        @media print {
            html, body {
                background: #ffffff !important;
                background-color: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                height: 100% !important;
                overflow: visible !important;
            }
            .page-container {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                min-height: auto !important;
                background: #ffffff !important;
                background-color: #ffffff !important;
                border-radius: 0 !important;
                page-break-after: avoid !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
                overflow: visible !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="btn-print" onclick="window.print()">Cetak Dokumen Surat (Print / PDF A5)</button>
        <button type="button" class="btn-close" onclick="tutupHalaman('{{ route('surat.index') }}')">Tutup</button>
    </div>

    <div class="page-container">
        @php
            $judulSurat = $surat->jenis_surat === 'PULANG' 
                ? 'SURAT REKOMENDASI IZIN PULANG' 
                : 'SURAT RUJUKAN';
        @endphp

        <!-- KOP SURAT RESMI POSKESTREN (STANDAR KERTAS A5) -->
        <x-kop-surat 
            :nomor-surat="$surat->no_surat" 
            :judul-surat="$judulSurat" 
            :pengaturan="$klinik ?? $pengaturanKlinik" 
            ukuran="a5" 
        />

        <!-- ISI SURAT -->
        <div class="surat-body">

            <p class="paragraf">
                Yang bertanda tangan di bawah ini, <strong>Tim Medis POSKESTREN / BPMS Pondok Pesantren Darul Ulum Banyuanyar</strong>, menerangkan bahwa santri di bawah ini:
            </p>

            <table class="identitas">
                <tr>
                    <td width="130">Nama Santri</td>
                    <td width="15">:</td>
                    <td><strong>{{ $surat->santri->nama ?? '-' }}</strong></td>
                </tr>
                <tr>
                    <td>NIS / No. RM</td>
                    <td>:</td>
                    <td>{{ $surat->santri?->nis_label ?? '-' }} / {{ $surat->santri->no_rm ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Asrama / Kamar</td>
                    <td>:</td>
                    <td>{{ $surat->santri->asrama ?? '-' }} / {{ $surat->santri->kamar ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Madrasah / Kelas</td>
                    <td>:</td>
                    <td>{{ $surat->santri->kelas ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Alamat Asal</td>
                    <td>:</td>
                    <td>{{ $surat->santri->alamat_lengkap ?? '-' }}</td>
                </tr>
            </table>

            @if($surat->jenis_surat === 'PULANG')
                <p class="paragraf">
                    Berdasarkan hasil pemeriksaan kesehatan, santri tersebut terdiagnosa mengalami <strong>{{ $surat->diagnosis ?: 'Gangguan Kesehatan / Pemulihan' }}</strong>. Untuk mempercepat proses pemulihan dan penyembuhan, santri yang bersangkutan direkomendasikan untuk beristirahat di rumah selama <strong>{{ (int)($surat->lama_hari ?: 1) }} hari</strong>, terhitung mulai tanggal <strong>{{ $surat->tanggal_mulai ? \Carbon\Carbon::parse($surat->tanggal_mulai)->translatedFormat('d F Y') : '-' }}</strong> sampai dengan tanggal <strong>{{ $surat->tanggal_selesai ? \Carbon\Carbon::parse($surat->tanggal_selesai)->translatedFormat('d F Y') : '-' }}</strong>.
                </p>

                <p class="paragraf">
                    Demikian surat rekomendasi izin pulang ini dibuat untuk dapat dipergunakan sebagaimana mestinya oleh pihak pengurus pondok pesantren, madrasah, dan wali santri.
                </p>
            @else
                <p class="paragraf">
                    Berdasarkan hasil pemeriksaan medis yang telah dilakukan, santri tersebut terdiagnosa mengalami <strong>{{ $surat->diagnosis ?: 'Kondisi Medis Khusus' }}</strong>. Sehubungan dengan kondisi klinis pasien yang memerlukan sarana/fasilitas penunjang serta penanganan medis lanjutan, maka santri yang bersangkutan kami rujuk ke: <strong>{{ $surat->tujuan_rujukan ?: 'Rumah Sakit / Fasilitas Kesehatan Rujukan' }}</strong>.
                </p>

                <p class="paragraf">
                    Demikian surat rujukan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya. Atas perhatian dan kerja samanya, kami sampaikan terima kasih.
                </p>
            @endif

            <!-- NOTE BOX JIKA ADA -->
            @if($surat->nama_penanggung_jawab || $surat->isi_surat)
            <div class="note-surat">
                <div class="note-title">Note:</div>
                <table class="identitas-note">
                    @if($surat->nama_penanggung_jawab)
                    <tr>
                        <td width="130">Wali / Penjemput</td>
                        <td width="15">:</td>
                        <td>{{ $surat->nama_penanggung_jawab }} {{ $surat->no_wa ? '(' . $surat->no_wa . ')' : '' }}</td>
                    </tr>
                    @endif
                    @if($surat->isi_surat)
                    <tr>
                        <td width="130">Catatan Medis</td>
                        <td width="15">:</td>
                        <td>{{ $surat->isi_surat }}</td>
                    </tr>
                    @endif
                </table>
            </div>
            @endif

            <!-- TANDA TANGAN -->
            <div class="footer-surat">
                <div class="ttd-tunggal-kanan">
                    <p class="ttd-tanggal">Pamekasan, {{ $surat->tanggal_disetujui ? \Carbon\Carbon::parse($surat->tanggal_disetujui)->translatedFormat('d F Y') : ($surat->tanggal_surat ? \Carbon\Carbon::parse($surat->tanggal_surat)->translatedFormat('d F Y') : date('d F Y')) }}</p>
                    <div style="height: 3px;"></div>
                    <p>Mengetahui,</p>
                    <p style="font-size: 8.5pt;">Petugas / Penanggung Jawab,</p>
                    <div class="ruang-ttd" style="display: flex; align-items: center; justify-content: center; min-height: 50px;">
                        @php
                            $signerUser = $surat->penyetuju ?? $surat->pembuat;
                        @endphp
                        @if($signerUser && $signerUser->tanda_tangan_url)
                            <img src="{{ $signerUser->tanda_tangan_url }}" alt="TTD" style="max-height: 48px; max-width: 120px; object-fit: contain; margin: 0 auto; display: block;">
                        @endif
                    </div>
                    <p class="ttd-nama"><u>{{ $surat->signer_name ?: ($surat->penyetuju->nama_lengkap ?? ($surat->pembuat->nama_lengkap ?? 'Petugas Medis')) }}</u></p>
                    @if($signerUser && $signerUser->sip)
                        <p style="font-size: 8pt; color: #1e293b; margin-top: 1px;">SIP/STR: {{ $signerUser->sip }}</p>
                    @else
                        <p style="font-size: 8pt; color: #1e293b; margin-top: 1px;">({{ $surat->signer_role_label }})</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <script>
        function tutupHalaman(fallbackUrl) {
            try {
                window.close();
            } catch (e) {}

            setTimeout(function() {
                if (!window.closed) {
                    if (fallbackUrl) {
                        window.location.href = fallbackUrl;
                    } else if (window.history.length > 1) {
                        window.history.back();
                    }
                }
            }, 120);
        }
    </script>
    <script>window.onload = function() { window.print(); };</script>
</body>
</html>
