<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Laporan Pelayanan & Keuangan - Poskestren</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            background-color: #f1f5f9;
            color: #000000;
            font-size: 11pt;
            line-height: 1.45;
        }
        .page-container {
            width: 210mm;
            min-height: 297mm;
            margin: 20px auto;
            background: #ffffff;
            padding: 18mm 18mm 18mm 18mm;
            border-radius: 4px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        /* HEADER SECTION */
        .section-header {
            font-size: 10.5pt;
            font-weight: bold;
            background-color: #f8fafc;
            padding: 4px 8px;
            border-left: 3.5px solid #1e3a8a;
            margin: 14px 0 6px 0;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        /* DATA TABLE */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 9.5pt;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #94a3b8;
            padding: 4.5px 6px;
        }
        table.data-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-align: center;
        }

        /* GRID STATS BOX */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 8px;
            margin-bottom: 10px;
        }
        .stat-box {
            border: 1px solid #cbd5e1;
            padding: 6px 4px;
            text-align: center;
            border-radius: 4px;
            background-color: #f8fafc;
        }
        .stat-val {
            font-size: 13pt;
            font-weight: bold;
            color: #0f172a;
        }
        .stat-lbl {
            font-size: 8pt;
            color: #475569;
            text-transform: uppercase;
            font-weight: 600;
        }

        /* 2-COLUMN SPLIT FOR TABLES */
        .two-cols {
            display: flex;
            gap: 12px;
            margin-bottom: 10px;
        }
        .two-cols > div {
            flex: 1;
        }

        /* FOOTER TANDA TANGAN */
        .footer-ttd {
            margin-top: 24px;
            display: flex;
            justify-content: space-between;
            page-break-inside: avoid;
        }
        .ttd-box {
            text-align: center;
            width: 220px;
            font-size: 10pt;
        }
        .ruang-ttd {
            height: 55px;
        }

        /* SCREEN TOOLBAR */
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
            display: inline-flex;
            align-items: center;
            gap: 6px;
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

        .filter-badge-bar {
            background-color: #f8fafc;
            border: 1px dashed #cbd5e1;
            padding: 4px 8px;
            font-size: 8.5pt;
            color: #334155;
            margin-bottom: 12px;
            border-radius: 4px;
        }

        @media screen and (max-width: 820px) {
            .page-container {
                width: 100%;
                min-height: auto;
                margin: 0;
                padding: 16px;
                border-radius: 0;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .two-cols {
                flex-direction: column;
            }
            .footer-ttd {
                flex-direction: column;
                align-items: center;
                gap: 24px;
            }
        }

        @page {
            size: A4 portrait;
            margin: 12mm 14mm;
        }

        @media print {
            body {
                background: #ffffff;
                margin: 0;
                padding: 0;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .page-container {
                width: 100%;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
                border: none;
            }
            .no-print {
                display: none !important;
            }
            .page-break-avoid {
                page-break-inside: avoid;
                break-inside: avoid;
            }
            thead {
                display: table-header-group;
            }
            tr {
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="btn-print" onclick="window.print()">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            <span>Cetak Dokumen (A4)</span>
        </button>
        <button type="button" class="btn-close" onclick="tutupHalaman('{{ route('laporan.index') }}')">Tutup</button>
    </div>

    <div class="page-container">
        <!-- 1. KOP RESMI LAPORAN POSKESTREN -->
        <x-kop-laporan 
            judul="REKAPITULASI LAPORAN PELAYANAN MEDIS & KEUANGAN POSKESTREN" 
            :periode="'Periode: ' . \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y')" 
        />

        @if(!empty($selectedAsrama) || !empty($selectedPelayanan) || !empty($selectedGender) || !empty($selectedStatusPembayaran))
        <div class="filter-badge-bar">
            <strong>Kriteria Filter Terapan:</strong>
            @if(!empty($selectedAsrama)) Asrama: <u>{{ $selectedAsrama }}</u> &bull; @endif
            @if(!empty($selectedPelayanan)) Layanan: <u>{{ $selectedPelayanan === 'RAWAT_JALAN' ? 'Rawat Jalan' : 'Rawat Inap' }}</u> &bull; @endif
            @if(!empty($selectedGender)) Gender: <u>{{ $selectedGender === 'L' ? 'Putra (L)' : 'Putri (P)' }}</u> &bull; @endif
            @if(!empty($selectedStatusPembayaran)) Kasir: <u>{{ $selectedStatusPembayaran }}</u> @endif
        </div>
        @endif

        <!-- 2. RINGKASAN PELAYANAN PASIEN (5 STATS BOX) -->
        <div class="section-header">I. Ringkasan Pelayanan Pasien Santri</div>
        <div class="stats-grid">
            <div class="stat-box">
                <div class="stat-val">{{ number_format($kunjungan['summary']['total_kunjungan'] ?? 0) }}</div>
                <div class="stat-lbl">Total Pasien</div>
            </div>
            <div class="stat-box">
                <div class="stat-val">{{ number_format($kunjungan['summary']['total_rawat_jalan'] ?? 0) }}</div>
                <div class="stat-lbl">Rawat Jalan</div>
            </div>
            <div class="stat-box">
                <div class="stat-val">{{ number_format($kunjungan['summary']['total_rawat_inap'] ?? 0) }}</div>
                <div class="stat-lbl">Rawat Inap</div>
            </div>
            <div class="stat-box">
                <div class="stat-val">{{ number_format($kunjungan['summary']['total_selesai'] ?? 0) }}</div>
                <div class="stat-lbl">Pasien Selesai</div>
            </div>
            <div class="stat-box">
                <div class="stat-val">{{ number_format($kunjungan['summary']['total_rujuk'] ?? 0) }}</div>
                <div class="stat-lbl">Dirujuk ke RS</div>
            </div>
        </div>
        <div style="font-size: 8.5pt; color: #475569; margin-bottom: 10px;">
            * Demografi Pasien: <strong>{{ $kunjungan['summary']['total_putra'] ?? 0 }}</strong> Santri Putra (L) &bull; <strong>{{ $kunjungan['summary']['total_putri'] ?? 0 }}</strong> Santri Putri (P).
        </div>

        <!-- 3. SEBARAN ASRAMA TERBANYAK & KEPUTUSAN DISPOSISI PASIEN (TWO COLS) -->
        <div class="two-cols page-break-avoid">
            <!-- Kolom Kiri: Asrama Terbanyak Periksa & Klaster Kamar -->
            <div>
                <div class="section-header">II. Sebaran Kasus per Asrama Santri (Terbanyak Periksa)</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th width="24">No</th>
                            <th>Asrama / Komplek</th>
                            <th width="50">Pasien</th>
                            <th>Kamar Dominan</th>
                            <th>Diagnosa Dominan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(collect($surveilansAsramaDetail['asrama_terbanyak'] ?? [])->take(6) as $idx => $asr)
                        <tr>
                            <td align="center">{{ $idx + 1 }}</td>
                            <td><strong>{{ $asr->asrama }}</strong></td>
                            <td align="center"><strong>{{ $asr->total_kasus }}</strong> <span style="font-size: 8pt; color: #64748b;">({{ $asr->persentase }}%)</span></td>
                            <td style="font-size: 8.5pt;">{{ $asr->kamar_terbanyak }}</td>
                            <td style="font-size: 8.5pt;">{{ $asr->penyakit_dominan }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" align="center" style="color: #64748b;">Belum ada sebaran asrama tercatat.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Kolom Kanan: Rekapitulasi Keputusan Akhir Pasien (Poli & Rawat Inap) -->
            <div>
                <div class="section-header">III. Admisi Rawat Inap &amp; Logistik Kritis (Keputusan Akhir)</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Unit Layanan &amp; Keputusan Akhir</th>
                            <th width="65">Jumlah</th>
                            <th width="100">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="background-color: #f8fafc; font-weight: bold;">
                            <td colspan="3">A. Poli Pemeriksaan Dokter</td>
                        </tr>
                        <tr>
                            <td>&bull; Rawat Jalan (Boleh Kegiatan)</td>
                            <td align="center"><strong>{{ $rekapDisposisi['pemeriksaan']['rawat_jalan'] ?? 0 }}</strong></td>
                            <td style="font-size: 8pt; color: #047857;">Kembali beraktivitas</td>
                        </tr>
                        <tr>
                            <td>&bull; Istirahat Asrama / Izin Kamar</td>
                            <td align="center"><strong>{{ $rekapDisposisi['pemeriksaan']['istirahat_asrama'] ?? 0 }}</strong></td>
                            <td style="font-size: 8pt; color: #4338ca;">Izin santri istirahat</td>
                        </tr>
                        <tr>
                            <td>&bull; Masuk Rawat Inap (Opname)</td>
                            <td align="center"><strong>{{ $rekapDisposisi['pemeriksaan']['rawat_inap'] ?? 0 }}</strong></td>
                            <td style="font-size: 8pt; color: #b45309;">Admisi bangsal</td>
                        </tr>
                        <tr>
                            <td>&bull; Rujuk ke RS Luar (Spesialis/IGD)</td>
                            <td align="center"><strong style="color: #b91c1c;">{{ $rekapDisposisi['pemeriksaan']['rujuk'] ?? 0 }}</strong></td>
                            <td style="font-size: 8pt; color: #b91c1c;">Faskes rujukan lanjutan</td>
                        </tr>

                        <tr style="background-color: #f8fafc; font-weight: bold;">
                            <td colspan="3">B. Bangsal Rawat Inap Poskestren</td>
                        </tr>
                        <tr>
                            <td>&bull; Pulang Sembuh (Tuntas Rawat)</td>
                            <td align="center"><strong>{{ $rekapDisposisi['rawat_inap']['sembuh'] ?? 0 }}</strong></td>
                            <td style="font-size: 8pt; color: #047857;">Sembuh &amp; kembali</td>
                        </tr>
                        <tr>
                            <td>&bull; Izin Pulang / Dijemput Wali</td>
                            <td align="center"><strong>{{ $rekapDisposisi['rawat_inap']['pulang'] ?? 0 }}</strong></td>
                            <td style="font-size: 8pt; color: #4338ca;">Pemulihan keluarga</td>
                        </tr>
                        <tr>
                            <td>&bull; Rujuk Rumah Sakit dari Rawat Inap</td>
                            <td align="center"><strong style="color: #b91c1c;">{{ $rekapDisposisi['rawat_inap']['rujuk'] ?? 0 }}</strong></td>
                            <td style="font-size: 8pt; color: #b91c1c;">Rujukan emergensi</td>
                        </tr>
                        <tr>
                            <td>&bull; Santri Sedang Dirawat (Aktif)</td>
                            <td align="center"><strong style="color: #ea580c;">{{ $rekapDisposisi['rawat_inap']['sedang_dirawat'] ?? 0 }}</strong></td>
                            <td style="font-size: 8pt; color: #ea580c;">Dalam observasi</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 3B. ACUAN TINDAKAN PEMELIHARAAN KESEHATAN MASYARAKAT PONDOK -->
        @if(isset($rekomendasiMasyarakat) && count($rekomendasiMasyarakat) > 0)
        <div class="page-break-avoid" style="margin-bottom: 10px;">
            <div class="section-header" style="background-color: #fef2f2; border-left-color: #dc2626; color: #991b1b;">
                IV. Acuan Tindakan Pemeliharaan Kesehatan Lingkungan Pesantren (Surveilans Outbreak)
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th width="30">No</th>
                        <th width="150">Fokus Outbreak &amp; Klaster</th>
                        <th>Instruksi Tindakan Sanitasi Lingkungan &amp; Pencegahan Massal</th>
                        <th width="140">Sasaran Koordinasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rekomendasiMasyarakat as $idxRek => $rekItem)
                    <tr>
                        <td align="center">{{ $idxRek + 1 }}</td>
                        <td>
                            <strong style="color: {{ $rekItem['urgensi'] === 'KRITIS' ? '#dc2626' : ($rekItem['urgensi'] === 'TINGGI' ? '#d97706' : '#2563eb') }};">
                                [{{ $rekItem['urgensi'] }}] {{ $rekItem['kategori'] }}
                            </strong>
                            <div style="font-size: 8pt; color: #475569; margin-top: 2px;">
                                Kasus: <b>{{ $rekItem['diagnosa'] }}</b> ({{ $rekItem['jumlah_kasus'] }} santri)<br>
                                Klaster: <u>{{ $rekItem['asrama_terdampak'] }}</u>
                            </div>
                        </td>
                        <td style="font-size: 8.5pt;">
                            <ul style="margin: 0; padding-left: 14px;">
                                @foreach($rekItem['rekomendasi'] as $inst)
                                <li style="margin-bottom: 2px;">{{ $inst }}</li>
                                @endforeach
                            </ul>
                        </td>
                        <td style="font-size: 8pt; color: #334155;">
                            {{ $rekItem['pihak_terkait'] }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <!-- 4. POLA 10 BESAR MORBIDITAS PENYAKIT (ICD-10) -->
        <div class="page-break-avoid">
            <div class="section-header">V. Pola 10 Besar Morbiditas Penyakit Santri (ICD-10)</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th width="32">No</th>
                        <th width="75">Kode ICD</th>
                        <th>Nama Diagnosa Penyakit</th>
                        <th width="100">Jumlah Kasus</th>
                        <th width="80">Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $daftarPenyakit = $morbiditas['penyakit'] ?? (is_iterable($morbiditas) ? $morbiditas : []);
                        $totalKasus = collect($daftarPenyakit)->sum('total_kasus') ?: 1;
                    @endphp
                    @forelse($daftarPenyakit as $m)
                    <tr>
                        <td align="center">{{ $loop->iteration }}</td>
                        <td align="center" style="font-family: monospace; font-weight: bold;">{{ $m->kode_icd ?? ($m->kode_penyakit ?? '-') }}</td>
                        <td><strong>{{ $m->nama_penyakit }}</strong></td>
                        <td align="center">{{ $m->total_kasus }} santri</td>
                        <td align="center">{{ round(($m->total_kasus / $totalKasus) * 100, 1) }}%</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" align="center" style="color: #64748b;">Belum ada data diagnosa terverifikasi pada periode ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- 5. LOGISTIK OBAT TERBANYAK KELUAR -->
        <div class="page-break-avoid">
            <div class="section-header">VI. Daftar Obat Paling Banyak Diresepkan (Apotek)</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th width="32">No</th>
                        <th>Nama Obat / Sediaan Farmasi</th>
                        <th width="90">Satuan</th>
                        <th width="110">Total Keluar</th>
                        <th width="110">Sisa Stok Fisik</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(collect($mutasi['obat'] ?? [])->sortByDesc('total_keluar')->take(6) as $idx => $ob)
                    <tr>
                        <td align="center">{{ $loop->iteration }}</td>
                        <td><strong>{{ $ob->nama_obat }}</strong></td>
                        <td align="center">{{ $ob->satuan }}</td>
                        <td align="center">{{ number_format($ob->total_keluar) }} {{ $ob->satuan }}</td>
                        <td align="center">{{ number_format($ob->sisa_stok) }} {{ $ob->satuan }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" align="center" style="color: #64748b;">Belum ada resep obat keluar pada periode ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- 6. REKAPITULASI FINANSIAL & KEUANGAN KASIR -->
        <div class="page-break-avoid">
            <div class="section-header">VII. Rekapitulasi Penerimaan Keuangan &amp; Audit Kasir</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Komponen Transaksi Kasir</th>
                        <th width="140">Jumlah Transaksi</th>
                        <th width="160">Total Nominal (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Biaya Pendaftaran / Karcis Registrasi Pasien</td>
                        <td align="center">{{ $keuangan['summary']['total_transaksi'] ?? 0 }}</td>
                        <td align="right">Rp {{ number_format((float)($keuangan['summary']['total_pendaftaran'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td>Tindakan Medis &amp; Jasa Asuhan Perawat / Dokter</td>
                        <td align="center">-</td>
                        <td align="right">Rp {{ number_format((float)($keuangan['summary']['total_tindakan'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td>Kamar Rawat Inap &amp; Asuhan Bangsal Santri</td>
                        <td align="center">-</td>
                        <td align="right">Rp {{ number_format((float)($keuangan['summary']['total_rawat_inap'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td>Obat Non-Subsidi, Salep &amp; Alkes Apotek</td>
                        <td align="center">-</td>
                        <td align="right">Rp {{ number_format((float)($keuangan['summary']['total_obat'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td>Administrasi Surat Medis (Izin Sakit / Rujukan)</td>
                        <td align="center">-</td>
                        <td align="right">Rp {{ number_format((float)($keuangan['summary']['total_surat'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    <tr style="background-color: #f1f5f9; font-weight: bold;">
                        <td>PENERIMAAN KASIR LUNAS (TERBAYAR)</td>
                        <td align="center">{{ $keuangan['summary']['total_transaksi'] ?? 0 }} Nota Lunas</td>
                        <td align="right" style="color: #047857; font-size: 10.5pt;">Rp {{ number_format((float)($keuangan['summary']['total_pendapatan'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    <tr style="color: #b45309;">
                        <td>Tagihan Piutang Santri/Wali (Belum Lunas)</td>
                        <td align="center">-</td>
                        <td align="right">Rp {{ number_format((float)($keuangan['summary']['total_belum_lunas'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>

            <table class="data-table" style="margin-top: 6px;">
                <thead>
                    <tr>
                        <th>Ringkasan Buku Arus Kas Operasional</th>
                        <th width="140">Uraian</th>
                        <th width="160">Total Nominal (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Total Uang Masuk (Kasir Otomatis + Pemasukan Manual)</td>
                        <td align="center">{{ $arusKas['jumlah_transaksi'] ?? 0 }} Entri Kas</td>
                        <td align="right" style="color: #047857; font-weight: bold;">+ Rp {{ number_format((float)($arusKas['total_masuk'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td>Total Pengeluaran Operasional Poskestren</td>
                        <td align="center">-</td>
                        <td align="right" style="color: #b91c1c; font-weight: bold;">- Rp {{ number_format((float)($arusKas['total_keluar'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    <tr style="background-color: #f1f5f9; font-weight: bold;">
                        <td>SALDO KAS BERSIH PERIODE INI</td>
                        <td align="center">Masuk - Keluar</td>
                        <td align="right" style="color: {{ ($arusKas['saldo_bersih'] ?? 0) >= 0 ? '#1d4ed8' : '#b91c1c' }}; font-size: 10.5pt;">
                            Rp {{ number_format((float)($arusKas['saldo_bersih'] ?? 0), 0, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- 6B. REKAPITULASI PENERBITAN SURAT MEDIS -->
        <div class="page-break-avoid">
            <div class="section-header">VIII. Rekapitulasi Penerbitan Surat Medis Santri</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Total Surat Aktif</th>
                        <th>Surat Izin Sakit</th>
                        <th>Surat Izin Pulang</th>
                        <th>Surat Rujukan RS</th>
                        <th>Disetujui / Dicetak</th>
                        <th>Draft / Batal</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td align="center"><strong>{{ number_format($rekapSurat['total'] ?? 0) }}</strong></td>
                        <td align="center">{{ number_format($rekapSurat['sakit'] ?? 0) }}</td>
                        <td align="center">{{ number_format($rekapSurat['pulang'] ?? 0) }}</td>
                        <td align="center">{{ number_format($rekapSurat['rujuk'] ?? 0) }}</td>
                        <td align="center" style="color: #047857; font-weight: bold;">{{ number_format($rekapSurat['disetujui'] ?? 0) }}</td>
                        <td align="center">{{ number_format($rekapSurat['draft'] ?? 0) }} Draft / {{ number_format($rekapSurat['batal'] ?? 0) }} Batal</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- 7. PENGESAHAN DOKUMEN (TANDA TANGAN GANDA) -->
        <div class="footer-ttd">
            <div class="ttd-box">
                <p>Mengetahui,</p>
                <p>Petugas Kasir &amp; Farmasi</p>
                <div class="ruang-ttd"></div>
                <p><strong><u>{{ auth()->user()->nama_lengkap ?? 'Petugas Poskestren' }}</u></strong></p>
                <p style="font-size: 8.5pt; color: #555;">ID: {{ auth()->user()->username ?? 'ADM-POSKESTREN' }}</p>
            </div>

            <div class="ttd-box">
                <p>Pamekasan, {{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d F Y') }}</p>
                <p>Penanggung Jawab Medis / Dokter,</p>
                <div class="ruang-ttd"></div>
                <p><strong><u>{{ $pengaturanKlinik->dokter_pj ?? 'dr. Tim Medis Poskestren' }}</u></strong></p>
                <p style="font-size: 8.5pt; color: #555;">SIP: {{ $pengaturanKlinik->sip_dokter ?? 'SIP. 503/446/BPMS/2026' }}</p>
            </div>
        </div>
    </div>

    <!-- Script Dialog Cetak Otomatis -->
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
