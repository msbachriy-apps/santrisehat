<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran - {{ $pembayaran->no_pembayaran ?: 'PAY-' . $pembayaran->id_pembayaran }}</title>
    <style>
        @page {
            size: 80mm auto;
            margin: 2mm 3mm;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: monospace, 'Courier New', sans-serif;
            background-color: #f1f5f9;
            color: #000;
            font-size: 11px;
            line-height: 1.25;
            padding: 10px;
        }

        .receipt-container {
            max-width: 76mm;
            width: 100%;
            margin: 0 auto;
            background: #ffffff;
            padding: 12px 10px;
            border-radius: 6px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            font-family: monospace, 'Courier New', sans-serif;
            font-size: 11px;
            line-height: 1.25;
        }

        .header {
            text-align: center;
            margin-bottom: 8px;
        }

        .header h1 {
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .header p {
            font-size: 9.5px;
            color: #475569;
        }

        .divider {
            border-top: 1px dashed #000000;
            margin: 8px 0;
        }

        .info-table, .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            line-height: 1.25;
        }

        .info-table td {
            padding: 1.5px 0;
            vertical-align: top;
        }

        .info-table td.label {
            width: 32%;
            color: #475569;
        }

        .items-table th {
            text-align: left;
            border-bottom: 1px dashed #000000;
            padding: 3px 0;
            font-size: 10px;
            text-transform: uppercase;
        }

        .items-table td {
            padding: 3px 0;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .font-bold {
            font-weight: bold;
        }

        .footer {
            text-align: center;
            margin-top: 12px;
            font-size: 9.5px;
            color: #475569;
            line-height: 1.25;
        }

        .no-print {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }

        .btn-print {
            background-color: #2563eb;
            color: #ffffff;
            border: none;
            padding: 8px 16px;
            font-size: 11px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.2s;
        }

        .btn-print:hover {
            background-color: #1d4ed8;
        }

        .btn-close {
            background-color: #e2e8f0;
            color: #334155;
            border: none;
            padding: 8px 16px;
            font-size: 11px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.2s;
        }

        .btn-close:hover {
            background-color: #cbd5e1;
        }

        @media print {
            body {
                background: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .receipt-container {
                box-shadow: none !important;
                margin: 0 auto !important;
                padding: 2mm !important;
                max-width: 76mm !important;
                width: 100% !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-top: 20px;">
        <button type="button" class="btn-print" onclick="window.print()">Cetak Struk Sekarang</button>
        <button type="button" class="btn-close" onclick="tutupHalaman('{{ route('pembayaran.index') }}')">Tutup</button>
    </div>

    <div class="receipt-container">
        <!-- Header Klinik & Judul Dokumen -->
        <x-kop-thermal title="BUKTI PEMBAYARAN KASIR" :pengaturan="$klinik ?? ($pengaturan ?? null)" />

        <!-- Meta Transaksi & Pasien -->
        <table class="info-table">
            <tr>
                <td class="label">No. Struk</td>
                <td>: <strong>{{ $pembayaran->no_pembayaran ?: 'PAY-' . $pembayaran->id_pembayaran }}</strong></td>
            </tr>
            <tr>
                <td class="label">Tanggal</td>
                <td>: {{ $pembayaran->created_at ? $pembayaran->created_at->format('d/m/Y H:i') : date('d/m/Y H:i') }}</td>
            </tr>
            <tr>
                <td class="label">Kasir</td>
                <td>: {{ $pembayaran->kasirUser->nama_lengkap ?? 'Kasir Poskestren' }}</td>
            </tr>
            <tr>
                <td class="label">No. Antrean</td>
                <td>: #{{ $pembayaran->pendaftaran->nomor_antrean ?? '-' }} ({{ $pembayaran->pendaftaran->no_pendaftaran ?? '-' }})</td>
            </tr>
            <tr>
                <td class="label">Pasien</td>
                <td>: <strong>{{ $pembayaran->pendaftaran->santri->nama ?? 'Umum / Non-Santri' }}</strong></td>
            </tr>
            @if($pembayaran->pendaftaran && $pembayaran->pendaftaran->santri)
            <tr>
                <td class="label">No. RM</td>
                <td>: {{ $pembayaran->pendaftaran->santri->no_rm ?? '-' }} / {{ $pembayaran->pendaftaran->santri?->nis_label ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Asrama/Kmr</td>
                <td>: {{ $pembayaran->pendaftaran->santri->asrama ?? '-' }} / {{ $pembayaran->pendaftaran->santri->kamar ?? '-' }}</td>
            </tr>
            @endif
        </table>

        <div class="divider"></div>

        <!-- Rincian Biaya -->
        <table class="items-table">
            <thead>
                <tr>
                    <th>Item Layanan</th>
                    <th class="text-right">Biaya (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @if($pembayaran->details->isNotEmpty())
                    @foreach($pembayaran->details as $item)
                    @php
                        $namaBiaya = $item->nama_biaya;
                        // Hilangkan duplikasi akhiran (x5 kapsul) atau sejenisnya jika sudah tercantum di nama_biaya
                        $namaClean = trim(preg_replace('/\s*\(x\d+[^)]*\)/i', '', (string)$namaBiaya));
                        $qty = (int)$item->qty;
                        $isRefundItem = (float)$item->subtotal <= 0 || str_contains(strtoupper((string)$item->nama_biaya), 'REFUND');
                    @endphp
                    <tr>
                        @if($isRefundItem)
                            <td><span style="text-decoration: line-through;">{{ $namaClean }}</span> <strong style="color: #b91c1c; font-size: 9px;">[BATAL/REFUND]</strong></td>
                            <td class="text-right" style="color: #b91c1c;">0</td>
                        @else
                            <td>{{ $namaClean }} (x{{ max(1, $qty) }})</td>
                            <td class="text-right">{{ number_format((float)$item->subtotal, 0, ',', '.') }}</td>
                        @endif
                    </tr>
                    @endforeach
                @else
                    <!-- Fallback bila record lama belum memiliki rincian detail -->
                    <tr>
                        <td>Pendaftaran & RM</td>
                        <td class="text-right">{{ number_format((float)$pembayaran->biaya_pendaftaran, 0, ',', '.') }}</td>
                    </tr>

                    @if((float)$pembayaran->biaya_tindakan > 0)
                    <tr>
                        <td>Tindakan Medis</td>
                        <td class="text-right">{{ number_format((float)$pembayaran->biaya_tindakan, 0, ',', '.') }}</td>
                    </tr>
                    @endif

                    @if((float)$pembayaran->biaya_rawat_inap > 0)
                    <tr>
                        <td>Rawat Inap Bangsal</td>
                        <td class="text-right">{{ number_format((float)$pembayaran->biaya_rawat_inap, 0, ',', '.') }}</td>
                    </tr>
                    @endif

                    @if((float)$pembayaran->biaya_surat > 0)
                    <tr>
                        <td>Surat Sakit / Rujukan</td>
                        <td class="text-right">{{ number_format((float)$pembayaran->biaya_surat, 0, ',', '.') }}</td>
                    </tr>
                    @endif

                    @if((float)$pembayaran->biaya_lain > 0)
                    <tr>
                        <td>Biaya Lainnya</td>
                        <td class="text-right">{{ number_format((float)$pembayaran->biaya_lain, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                @endif
            </tbody>
        </table>

        <div class="divider"></div>

        <!-- Perhitungan Akhir -->
        <table class="info-table">
            @php
                // Subtotal kotor adalah akumulasi murni dari seluruh rincian komponen tagihan
                $subtotalCetak = $pembayaran->details->isNotEmpty()
                    ? (float)$pembayaran->details->sum('subtotal')
                    : ((float)$pembayaran->biaya_pendaftaran + (float)$pembayaran->biaya_tindakan + (float)$pembayaran->biaya_rawat_inap + (float)$pembayaran->biaya_surat + (float)$pembayaran->biaya_lain);

                $diskonCetak = (float)$pembayaran->diskon;
                $grandTotalCetak = max(0, $subtotalCetak - $diskonCetak);
                $bayarCetak = (float)($pembayaran->total_bayar > 0 ? $pembayaran->total_bayar : $grandTotalCetak);
                $kembaliCetak = max(0, $bayarCetak - $grandTotalCetak);
            @endphp
            @if($diskonCetak > 0)
            <tr>
                <td class="label">Subtotal Tagihan</td>
                <td class="text-right">Rp {{ number_format($subtotalCetak, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="label">Potongan Diskon</td>
                <td class="text-right" style="color: #b91c1c;">- Rp {{ number_format($diskonCetak, 0, ',', '.') }}</td>
            </tr>
            @endif
            <tr>
                <td class="label font-bold">GRAND TOTAL</td>
                <td class="text-right font-bold" style="font-size: 13px;">Rp {{ number_format($grandTotalCetak, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="label">Bayar ({{ $pembayaran->metode_pembayaran ?: 'TUNAI' }})</td>
                <td class="text-right">Rp {{ number_format($bayarCetak, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="label">Kembalian</td>
                <td class="text-right font-bold">Rp {{ number_format($kembaliCetak, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="label">Status</td>
                <td class="text-right font-bold" style="color: #059669;">{{ $pembayaran->status === 'LUNAS' ? 'LUNAS' : $pembayaran->status }}</td>
            </tr>
        </table>

        @if(!empty($pembayaran->catatan))
        <div class="divider"></div>
        <div style="font-size: 9px; color: #334155; word-break: break-word; line-height: 1.3;">
            <strong>Catatan Transaksi:</strong><br>
            {!! nl2br(e($pembayaran->catatan)) !!}
        </div>
        @endif

        <div class="divider"></div>

        <!-- Footer -->
        <div class="footer">
            <p>Terima kasih atas kunjungannya.</p>
            <p><em>Syafakallah / Syafakillah</em></p>
            <p>Semoga Cepat Sembuh & Diberikan Keberkahan.</p>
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
