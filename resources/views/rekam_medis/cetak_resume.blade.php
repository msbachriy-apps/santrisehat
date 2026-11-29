<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resume Medis - {{ $santri->nama }} (RM: {{ $santri->no_rm }})</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            background-color: #f8fafc;
            color: #000000;
            font-size: 13px;
            line-height: 1.5;
        }
        .page-container {
            width: 210mm;
            min-height: 297mm;
            margin: 20px auto;
            background: #ffffff;
            padding: 20mm 20mm;
            border-radius: 4px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .kop-surat {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 6px;
            position: relative;
        }
        .kop-logo {
            position: absolute;
            left: 0;
            top: 2px;
        }
        .kop-logo img {
            width: 70px;
            height: auto;
        }
        .kop-text {
            text-align: center;
            width: 100%;
        }
        .kop-text .baris-1 {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .kop-text .baris-2 {
            font-size: 14px;
            font-weight: bold;
        }
        .kop-text .baris-3 {
            font-size: 12px;
        }
        .kop-text .baris-4 {
            font-size: 11px;
            font-style: italic;
        }
        .garis-kop {
            margin-bottom: 16px;
        }
        .garis-tebal {
            border-top: 2.5px solid #000;
            margin-bottom: 1.5px;
        }
        .garis-tipis {
            border-top: 1px solid #000;
        }
        .judul-resume {
            text-align: center;
            margin-bottom: 16px;
        }
        .judul-resume h3 {
            font-size: 15px;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
        }
        .identitas-box {
            border: 1px solid #000;
            padding: 10px 14px;
            margin-bottom: 16px;
        }
        .identitas-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        .identitas-table td {
            padding: 2px 0;
            vertical-align: top;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 11.5px;
        }
        .data-table th, .data-table td {
            border: 1px solid #000;
            padding: 5px 6px;
            vertical-align: top;
        }
        .data-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-align: center;
        }
        .section-title {
            font-weight: bold;
            font-size: 12.5px;
            margin-bottom: 6px;
            text-transform: uppercase;
        }
        .footer-ttd {
            margin-top: 30px;
            display: flex;
            justify-content: flex-end;
        }
        .ttd-box {
            width: 240px;
            text-align: center;
            font-size: 12.5px;
        }
        .ruang-ttd {
            height: 60px;
        }
        .no-print {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin: 20px 0;
        }
        .btn-print {
            background-color: #2563eb;
            color: #ffffff;
            border: none;
            padding: 9px 20px;
            font-size: 13px;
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
            padding: 9px 20px;
            font-size: 13px;
            font-weight: bold;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-close:hover {
            background-color: #cbd5e1;
        }
        @media print {
            body {
                background: #ffffff;
            }
            .page-container {
                box-shadow: none;
                margin: 0;
                padding: 10mm 15mm;
                width: 100%;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="btn-print" onclick="window.print()">Cetak Resume Medis Santri</button>
        <button type="button" class="btn-close" onclick="tutupHalaman('{{ route('rekam-medis.show', $santri->id_santri) }}')">Tutup</button>
    </div>

    <div class="page-container">
        <!-- KOP RESMI POSKESTREN STANDAR -->
        <x-kop-surat 
            judulSurat="RESUME REKAM MEDIS ELEKTRONIK (EMR) SANTRI" 
            :nomorSurat="'No. RM: ' . ($santri->no_rm ?: '-')" 
        />

        <!-- IDENTITAS SANTRI -->
        <div class="identitas-box">
            <table class="identitas-table">
                <tr>
                    <td width="120">Nama Lengkap</td>
                    <td width="12">:</td>
                    <td><strong>{{ $santri->nama }}</strong></td>
                    <td width="110">NIS</td>
                    <td width="12">:</td>
                    <td>{{ $santri->no_induk ?: '-' }}</td>
                </tr>
                <tr>
                    <td>Jenis Kelamin</td>
                    <td>:</td>
                    <td>{{ $santri->jenis_kelamin_teks }}</td>
                    <td>Gol. Darah</td>
                    <td>:</td>
                    <td><strong>{{ $santri->golongan_darah ?: '-' }}</strong></td>
                </tr>
                <tr>
                    <td>Asrama / Kamar</td>
                    <td>:</td>
                    <td>{{ $santri->asrama ?: '-' }} / {{ $santri->kamar ?: '-' }}</td>
                    <td>Madrasah / Kelas</td>
                    <td>:</td>
                    <td>{{ $santri->kelas ?: '-' }}</td>
                </tr>
                <tr>
                    <td>Riwayat Alergi</td>
                    <td>:</td>
                    <td colspan="4"><strong>{{ $santri->alergi ?: 'Tidak ada riwayat alergi obat/makanan' }}</strong></td>
                </tr>
            </table>
        </div>

        <!-- RIWAYAT POLIKLINIK -->
        <div class="section-title">I. Riwayat Pelayanan Poliklinik & Pemeriksaan Dokter</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th width="85">Tanggal</th>
                    <th width="120">TTV & Anamnesa</th>
                    <th>Diagnosa ICD-10</th>
                    <th>Tindakan & Terapi</th>
                    <th>Resep Obat</th>
                    <th width="80">Keputusan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pemeriksaans as $p)
                <tr>
                    <td align="center">
                        {{ $p->tanggal_pemeriksaan ? \Carbon\Carbon::parse($p->tanggal_pemeriksaan)->format('d/m/Y') : '-' }}<br>
                        <small style="color:#555;">{{ $p->dokter->nama_lengkap ?? 'Dokter' }}</small>
                    </td>
                    <td>
                        <small>
                            TD: {{ $p->tekanan_darah ?: '-' }}<br>
                            S: {{ $p->suhu ? $p->suhu . 'C' : '-' }} | N: {{ $p->nadi ?: '-' }}<br>
                            Keluhan: {{ $p->keluhan_utama ?: '-' }}
                        </small>
                    </td>
                    <td>
                        <strong>{{ $p->penyakit->nama_penyakit ?? ($p->diagnosa ?: '-') }}</strong>
                        @if($p->penyakit && $p->penyakit->kode_icd)
                        <br><small>({{ $p->penyakit->kode_icd }})</small>
                        @endif
                    </td>
                    <td>{{ $p->tindakan->nama_tindakan ?? ($p->tindakan_lain ?: '-') }}</td>
                    <td>
                        <small>
                        @if(is_string($p->catatan_resep) && str_starts_with($p->catatan_resep, '['))
                            @php $items = json_decode($p->catatan_resep, true) ?? []; @endphp
                            @foreach($items as $it)
                                &bull; {{ $it['nama_obat'] ?? 'Obat' }} ({{ $it['aturan_pakai'] ?? '-' }})<br>
                            @endforeach
                        @else
                            {{ $p->catatan_resep ?: '-' }}
                        @endif
                        </small>
                    </td>
                    <td align="center"><strong>{{ $p->keputusan_akhir ?: 'RAWAT_JALAN' }}</strong></td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" align="center" style="color: #666; font-style: italic; padding: 12px;">Belum ada riwayat pemeriksaan poliklinik tercatat.</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <!-- RIWAYAT RAWAT INAP JIKA ADA -->
        @if($rawatInaps->isNotEmpty())
        <div class="section-title">II. Riwayat Rawat Inap Bangsal</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tgl Masuk</th>
                    <th>Tgl Keluar</th>
                    <th>Kamar / Bed</th>
                    <th>Diagnosa Masuk</th>
                    <th>Hasil Akhir</th>
                    <th>Petugas Jaga</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rawatInaps as $ri)
                <tr>
                    <td align="center">{{ $ri->tanggal_masuk ? \Carbon\Carbon::parse($ri->tanggal_masuk)->format('d/m/Y H:i') : '-' }}</td>
                    <td align="center">{{ $ri->tanggal_keluar ? \Carbon\Carbon::parse($ri->tanggal_keluar)->format('d/m/Y H:i') : '-' }}</td>
                    <td align="center">Kamar {{ $ri->kamar }} / Bed {{ $ri->bed }}</td>
                    <td>{{ $ri->diagnosa_masuk ?: '-' }}</td>
                    <td align="center"><strong>{{ $ri->hasil_akhir ?: $ri->status }}</strong></td>
                    <td>{{ $ri->penanggungJawab->nama_lengkap ?? 'Perawat Jaga' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif

        <!-- TANDA TANGAN -->
        <div class="footer-ttd">
            <div class="ttd-box">
                <p>Pamekasan, {{ date('d F Y') }}</p>
                <p>Kepala Poskestren / Dokter Pemeriksa,</p>
                <div class="ruang-ttd"></div>
                <p><strong><u>dr. Tim Medis BPMS</u></strong></p>
                <small>SIP. POSKESTREN / DINKES</small>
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
