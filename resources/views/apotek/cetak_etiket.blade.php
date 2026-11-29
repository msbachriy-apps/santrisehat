<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etiket Obat - {{ $santri->nama ?? 'Pasien' }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Courier New', Courier, monospace, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f1f5f9;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            min-height: 100vh;
            padding: 20px;
        }

        .ticket {
            width: 100%;
            max-width: 340px;
            background: #ffffff;
            border: 1px dashed #cbd5e1;
            padding: 20px 16px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border-radius: 8px;
        }

        .divider {
            border-top: 1px dashed #94a3b8;
            margin: 10px 0;
        }

        .patient-info {
            font-size: 11px;
            margin-bottom: 10px;
            line-height: 1.4;
        }

        .patient-info .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
        }

        .patient-info .label {
            color: #64748b;
            width: 35%;
        }

        .patient-info .value {
            font-weight: 700;
            color: #0f172a;
            width: 65%;
            text-align: right;
        }

        .obat-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px 10px;
            margin-bottom: 8px;
            font-size: 11px;
        }

        .obat-nama {
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 2px;
        }

        .obat-aturan {
            font-size: 12px;
            font-weight: 800;
            color: #2563eb;
            background: #eff6ff;
            padding: 2px 6px;
            border-radius: 4px;
            display: inline-block;
            margin-top: 4px;
        }

        .footer-note {
            font-size: 10px;
            color: #64748b;
            text-align: center;
            margin-top: 12px;
            font-style: italic;
        }

        .no-print {
            text-align: center;
            margin-bottom: 16px;
        }

        .btn {
            font-size: 11px;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
        }

        .btn-print {
            background-color: #059669;
            color: #ffffff;
        }

        .btn-print:hover {
            background-color: #047857;
        }

        .btn-close {
            background-color: #e2e8f0;
            color: #334155;
            margin-left: 8px;
        }

        @media print {
            body {
                background: none;
                padding: 0;
            }
            .ticket {
                border: none;
                box-shadow: none;
                max-width: 100%;
                padding: 4px;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button type="button" onclick="window.print()" class="btn btn-print">Cetak Etiket Obat (Print)</button>
        <button type="button" onclick="tutupHalaman('{{ route('apotek.index') }}')" class="btn btn-close">Tutup</button>
    </div>

    <div class="ticket">
        <x-kop-thermal title="ETIKET ATURAN PAKAI OBAT" :pengaturan="$pengaturan ?? null" />

        <div class="patient-info">
            <div class="row">
                <span class="label">Pasien:</span>
                <span class="value">{{ $santri->nama ?? '-' }}</span>
            </div>
            <div class="row">
                <span class="label">No. RM:</span>
                <span class="value">{{ $santri->no_rm ?: '-' }}</span>
            </div>
            <div class="row">
                <span class="label">Asrama/Kamar:</span>
                <span class="value">{{ $santri->asrama ?: '-' }} / {{ $santri->kamar ?: '-' }}</span>
            </div>
            <div class="row">
                <span class="label">Tanggal:</span>
                <span class="value">{{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d F Y H:i') }}</span>
            </div>
            @if($apotek && $apotek->no_apotek)
            <div class="row">
                <span class="label">No. Resep:</span>
                <span class="value">{{ $apotek->no_apotek }}</span>
            </div>
            @endif
        </div>

        <div class="divider"></div>

        <div style="font-size: 11px; font-weight: bold; text-transform: uppercase; color: #334155; margin-bottom: 8px;">
            Daftar Obat &amp; Petunjuk Penggunaan:
        </div>

        @if(!empty($items))
            @foreach($items as $item)
                @php
                    $namaObat = is_object($item) ? ($item->obat->nama_obat ?? 'Obat') : ($item['nama_obat'] ?? (\App\Models\MasterObat::find($item['id_obat'] ?? 0)?->nama_obat ?? 'Obat'));
                    $qty = is_object($item) ? $item->qty : ($item['qty'] ?? 1);
                    $satuan = is_object($item) ? ($item->obat->satuan ?? 'item') : (\App\Models\MasterObat::find($item['id_obat'] ?? 0)?->satuan ?? 'item');
                    $aturan = is_object($item) ? $item->aturan_pakai : ($item['aturan_pakai'] ?? null);
                @endphp
                <div class="obat-item">
                    <div class="obat-nama">{{ $namaObat }}</div>
                    <div style="color: #64748b; font-size: 10px;">Jumlah: <strong>{{ $qty }} {{ $satuan }}</strong></div>
                    @if(!empty($aturan))
                        <div class="obat-aturan">Aturan: {{ $aturan }}</div>
                    @endif
                </div>
            @endforeach
        @elseif($pemeriksaan && !empty($pemeriksaan->resep_obat))
            <div class="obat-item">
                <div class="obat-nama">Resep Dokter Jaga:</div>
                <div style="white-space: pre-line; color: #334155; margin-top: 4px;">{{ $pemeriksaan->resep_obat }}</div>
            </div>
        @else
            <div class="obat-item" style="text-align: center; color: #94a3b8;">
                Konsumsi obat sesuai anjuran dokter/apoteker.
            </div>
        @endif

        @if($apotek && !empty($apotek->catatan_apoteker))
        <div style="margin-top: 8px; font-size: 10px; background: #fffbeb; border: 1px solid #fef3c7; padding: 6px 8px; border-radius: 4px; color: #92400e;">
            <strong>Catatan Apoteker:</strong> {{ $apotek->catatan_apoteker }}
        </div>
        @endif

        <div class="footer-note">
            "Semoga Lekas Sembuh &amp; Sehat Selalu"<br>
            Simpan obat di tempat sejuk dan terhindar dari sinar matahari langsung.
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
