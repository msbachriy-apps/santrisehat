<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Karcis Antrean - {{ $pendaftaran->nomor_antrean }}</title>
    <style>
        @page {
            size: 80mm auto;
            margin: 2mm 3mm;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: #f1f5f9;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            min-height: 100vh;
            padding: 10px;
            font-family: monospace, 'Courier New', sans-serif;
            font-size: 11px;
            line-height: 1.25;
            color: #000;
        }

        .ticket {
            max-width: 76mm;
            width: 100%;
            margin: 0 auto;
            background: #ffffff;
            border: 1px dashed #cbd5e1;
            padding: 12px 10px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border-radius: 6px;
            font-family: monospace, 'Courier New', sans-serif;
            font-size: 11px;
            line-height: 1.25;
        }

        .clinic-name {
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #0f172a;
        }

        .clinic-subtitle {
            font-size: 9.5px;
            color: #64748b;
            margin-top: 2px;
        }

        .divider {
            border-top: 1px dashed #000000;
            margin: 8px 0;
        }

        .queue-title {
            font-size: 10.5px;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 1px;
            color: #475569;
        }

        .queue-number {
            font-size: 38px;
            font-weight: 900;
            color: #1e293b;
            letter-spacing: 1px;
            margin: 4px 0;
            line-height: 1;
        }

        .service-badge {
            display: inline-block;
            font-size: 10px;
            font-weight: bold;
            padding: 2px 8px;
            border: 1px solid #0f172a;
            border-radius: 4px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .patient-info {
            text-align: left;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.35;
        }

        .patient-info .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
        }

        .patient-info .label {
            color: #475569;
        }

        .patient-info .value {
            font-weight: bold;
            text-align: right;
            max-width: 170px;
            word-break: break-word;
        }

        .footer-note {
            font-size: 9.5px;
            color: #475569;
            margin-top: 8px;
            line-height: 1.25;
        }

        .no-print {
            margin-top: 16px;
            display: flex;
            gap: 8px;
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
            background-color: #2563eb;
            color: #ffffff;
        }

        .btn-print:hover {
            background-color: #1d4ed8;
        }

        .btn-close {
            background-color: #e2e8f0;
            color: #334155;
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
            .ticket {
                border: none !important;
                box-shadow: none !important;
                max-width: 76mm !important;
                width: 100% !important;
                padding: 2mm !important;
                margin: 0 auto !important;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <div class="ticket">
        <x-kop-thermal title="STRUK PENDAFTARAN & ANTREAN" :pengaturan="$pengaturan ?? null" />

        <div class="queue-title">Nomor Antrean Anda</div>
        <div class="queue-number">{{ $pendaftaran->nomor_antrean }}</div>
        
        <div class="service-badge">
            {{ $pendaftaran->jenis_pelayanan === 'RAWAT_INAP' ? 'RAWAT INAP' : 'RAWAT JALAN (POLI)' }}
        </div>

        <div class="divider"></div>

        <div class="patient-info">
            <div class="row">
                <span class="label">No. Reg:</span>
                <span class="value">{{ $pendaftaran->no_pendaftaran }}</span>
            </div>
            <div class="row">
                <span class="label">Pasien:</span>
                <span class="value">{{ $pendaftaran->santri?->nama ?? '-' }}</span>
            </div>
            <div class="row">
                <span class="label">No. RM:</span>
                <span class="value">{{ $pendaftaran->santri?->no_rm ?: '-' }}</span>
            </div>
            <div class="row">
                <span class="label">NIS:</span>
                <span class="value">{{ $pendaftaran->santri?->no_induk ?: ($pendaftaran->santri?->id_santri ? $pendaftaran->santri->id_santri . ' (Baru)' : '-') }}</span>
            </div>
            <div class="row">
                <span class="label">Asrama / Kamar:</span>
                <span class="value">{{ $pendaftaran->santri?->asrama ?: '-' }} / {{ $pendaftaran->santri?->kamar ?: '-' }}</span>
            </div>
            @if(!empty($pendaftaran->keluhan_awal))
            <div class="row">
                <span class="label">Poli / Keluhan:</span>
                <span class="value">{{ $pendaftaran->keluhan_awal }}</span>
            </div>
            @endif
            <div class="row">
                <span class="label">Waktu:</span>
                <span class="value">{{ \Carbon\Carbon::parse($pendaftaran->tanggal_daftar)->translatedFormat('d/m/Y') }} {{ substr((string)$pendaftaran->jam_daftar, 0, 5) }}</span>
            </div>
        </div>

        <div class="divider"></div>

        <div class="footer-note">
            Silakan menunggu nomor antrean dipanggil petugas.<br>
            Semoga lekas sehat dan berkah.
        </div>
    </div>

    <!-- Action Buttons (Hidden when printed) -->
    <div class="no-print">
        <button type="button" class="btn btn-print" onclick="window.print()">
            Cetak Struk
        </button>
        <button type="button" class="btn btn-close" onclick="tutupHalaman('{{ route('pendaftaran.index') }}')">
            Tutup
        </button>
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
