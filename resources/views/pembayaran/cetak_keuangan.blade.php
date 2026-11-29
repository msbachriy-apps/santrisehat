<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Arus Kas &amp; Buku Keuangan | {{ $pengaturan->nama_klinik ?? 'POSKESTREN' }}</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #1e293b;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            padding: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header h1 {
            margin: 0;
            font-size: 18px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header p {
            margin: 4px 0 0;
            font-size: 11px;
            color: #475569;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 18px;
        }
        .summary-card {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 12px;
            background: #f8fafc;
        }
        .summary-card .label {
            font-size: 10px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 700;
        }
        .summary-card .val {
            font-size: 15px;
            font-weight: 800;
            margin-top: 4px;
            font-family: monospace;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
            text-align: left;
            font-size: 11px;
        }
        th {
            background: #f1f5f9;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .masuk { color: #059669; font-weight: 700; }
        .keluar { color: #e11d48; font-weight: 700; }
        .footer-sign {
            margin-top: 30px;
            display: flex;
            justify-content: flex-end;
        }
        .sign-box {
            text-align: center;
            width: 220px;
        }
        .sign-line {
            margin-top: 55px;
            border-top: 1px solid #334155;
            padding-top: 4px;
            font-weight: 600;
        }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 15px; text-align: right;">
        <button onclick="window.print()" style="padding: 8px 16px; background: #1e293b; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: bold;">
            Cetak / Simpan PDF
        </button>
    </div>

    @php
        $periodeCetak = (!empty($startDate) && !empty($endDate))
            ? 'Periode: ' . \Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y')
            : 'Semua Periode Transaksi (Dicetak: ' . \Carbon\Carbon::now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB)';
    @endphp
    <x-kop-laporan judul="LAPORAN ARUS KAS & BUKU KEUANGAN" :periode="$periodeCetak" :pengaturan="$pengaturan ?? null" />

    <div class="summary-grid">
        <div class="summary-card">
            <div class="label">Total Uang Masuk</div>
            <div class="val masuk">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</div>
            <div style="font-size: 10px; color: #64748b; margin-top: 2px;">
                Otomatis: Rp {{ number_format($totalMasukOtomatis, 0, ',', '.') }} | Manual: Rp {{ number_format($totalMasukManual, 0, ',', '.') }}
            </div>
        </div>
        <div class="summary-card">
            <div class="label">Total Uang Keluar</div>
            <div class="val keluar">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</div>
        </div>
        <div class="summary-card">
            <div class="label">Saldo Kas Bersih</div>
            <div class="val" style="color: {{ $saldoAkhir >= 0 ? '#1d4ed8' : '#e11d48' }}">
                Rp {{ number_format($saldoAkhir, 0, ',', '.') }}
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th>Tanggal</th>
                <th>Kode Transaksi</th>
                <th>Jenis / Sumber</th>
                <th>Uraian &amp; Kategori</th>
                <th>Penyetor / Penerima</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transaksis as $i => $trx)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $trx->tanggal_transaksi ? $trx->tanggal_transaksi->format('d/m/Y') : '-' }}</td>
                <td style="font-family: monospace;">{{ $trx->kode_transaksi }}</td>
                <td>
                    <span class="{{ $trx->jenis === 'MASUK' ? 'masuk' : 'keluar' }}">{{ $trx->jenis }}</span>
                    ({{ $trx->sumber }})
                </td>
                <td>
                    <strong>{{ $trx->nama_transaksi }}</strong><br>
                    <span style="color: #64748b; font-size: 10px;">{{ $trx->kategori_label }}</span>
                </td>
                <td>{{ $trx->penerima_penyetor ?: '-' }}</td>
                <td class="text-right {{ $trx->jenis === 'MASUK' ? 'masuk' : 'keluar' }}" style="font-family: monospace;">
                    {{ $trx->jenis === 'MASUK' ? '+' : '-' }} Rp {{ number_format((float) $trx->nominal, 0, ',', '.') }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center">Tidak ada data transaksi pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-sign">
        <div class="sign-box">
            <div>Mengetahui, Petugas Kasir / Keuangan</div>
            <div class="sign-line">{{ auth()->user()->nama_lengkap ?? 'Petugas Poskestren' }}</div>
        </div>
    </div>
</body>
</html>
