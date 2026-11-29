<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu Santri Sehat - SANTRISEHAT</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=Amiri:wght@700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    
    <!-- QR Code Generator (Local + CDN fallback) -->
    <script src="{{ asset('assets/js/qrcode.min.js') }}"></script>
    <script>
        if (typeof QRCode === 'undefined') {
            document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"><\/script>');
        }
    </script>

    <!-- html2canvas for Ultra HD Download (Local + CDN fallback) -->
    <script src="{{ asset('assets/js/html2canvas.min.js') }}"></script>
    <script>
        if (typeof html2canvas === 'undefined') {
            document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"><\/script>');
        }
    </script>

    <style>
    /* ============================================================
       KARTU SANTRI SEHAT — CR80 STANDARD (ULTRA HD QUALITY)
       Senior Frontend & UI/UX Specialist Standard
    ============================================================ */
    :root {
        --em: #10b981;
        --em-dark: #059669;
        --em-deep: #047857;
        --em-light: #d1fae5;
        --sky: #0ea5e9;
        --dark: #0f172a;
        --slate: #334155;
        --muted: #64748b;
        --border: #e2e8f0;
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    
    body {
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        background: #f1f5f9;
        color: #1e293b;
        padding: 24px;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        text-rendering: optimizeLegibility;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Action bar di layar */
    .action-bar {
        max-width: 960px;
        margin: 0 auto 24px;
        background: #ffffff;
        border-radius: 14px;
        padding: 16px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 4px 16px rgba(0,0,0,0.04);
        gap: 12px;
        flex-wrap: wrap;
        border: 1px solid var(--border);
    }
    .action-title {
        font-size: 15px;
        font-weight: 700;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .action-title i { color: var(--em-dark); }
    .action-btns { display: flex; gap: 10px; flex-wrap: wrap; }
    .btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 18px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        border: none;
        transition: all .18s ease;
    }
    .btn-primary { background: var(--em-dark); color: #fff; }
    .btn-primary:hover { background: #047857; transform: translateY(-1px); }
    .btn-light { background: #f8fafc; border: 1px solid var(--border); color: var(--slate); }
    .btn-light:hover { background: #f1f5f9; }

    /* Container Grid Kartu */
    .cards-grid {
        max-width: 960px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
        gap: 24px;
        justify-content: center;
    }

    /* ── KARTU FISIK (CR80 Proporsi Presisi 340px x 214px) ── */
    .santri-card {
        width: 340px;
        height: 214px;
        background: #ffffff;
        border-radius: 14px;
        position: relative;
        overflow: hidden;
        color: var(--dark);
        display: flex;
        flex-direction: column;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08), 0 2px 6px rgba(15, 23, 42, 0.04);
        border: 1.5px solid #0f172a;
        page-break-inside: avoid;
        margin: 0 auto;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        text-rendering: optimizeLegibility;
    }

    /* ── 1. HEADER KARTU (KOP INSTANSI) ── */
    .card-strip {
        height: 52px;
        background: linear-gradient(135deg, #059669 0%, #0284c7 100%);
        position: relative;
        display: flex;
        align-items: center;
        padding: 0 14px;
        gap: 9px;
        flex-shrink: 0;
    }
    .card-strip::after {
        content: '';
        position: absolute;
        bottom: -12px; left: 0; right: 0;
        height: 24px;
        background: #ffffff;
        border-radius: 50% 50% 0 0 / 100% 100% 0 0;
    }
    .card-strip-logo {
        width: 32px; height: 32px;
        border-radius: 8px;
        background: rgba(255,255,255,0.25);
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
        border: 1px solid rgba(255,255,255,0.38);
        overflow: hidden;
    }
    .card-strip-logo img {
        width: 22px;
        height: 22px;
        object-fit: contain;
        image-rendering: -webkit-optimize-contrast;
        image-rendering: high-quality;
    }
    .card-strip-text { flex: 1; min-width: 0; }
    .card-strip-text h4 {
        font-size: 12px;
        font-weight: 900;
        color: #ffffff;
        line-height: 1.15;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        text-shadow: 0 1px 2px rgba(0,0,0,0.12);
    }
    .card-strip-text small {
        font-size: 7.5px;
        color: rgba(255,255,255,0.92);
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        display: block;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        line-height: 1.2;
        margin-top: 1px;
    }
    .card-strip-badge {
        font-size: 8px;
        font-weight: 900;
        color: #047857;
        background: #ffffff;
        padding: 3.5px 8px;
        border-radius: 5px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        flex-shrink: 0;
        box-shadow: 0 1px 3px rgba(0,0,0,0.12);
        border: 1px solid rgba(255,255,255,0.8);
        display: inline-flex;
        align-items: center;
        white-space: nowrap;
    }

    /* Watermark Motif Daun (Botanical Leaf) */
    .card-leaf-bg {
        position: absolute;
        right: -10px;
        bottom: 16px;
        width: 145px;
        height: 145px;
        opacity: 0.07;
        pointer-events: none;
        z-index: 1;
        color: #10b981;
    }
    .card-leaf-bg-left {
        position: absolute;
        left: -12px;
        top: 48px;
        width: 70px;
        height: 70px;
        opacity: 0.05;
        pointer-events: none;
        z-index: 1;
        color: #059669;
    }

    /* ── 2. BODY KARTU (DATA LAYOUT RESMI) ── */
    .card-body {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        padding: 10px 14px 4px;
        flex: 1;
        position: relative;
        z-index: 2;
        min-height: 0;
    }
    .card-avatar {
        width: 50px; height: 50px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 26px;
        color: #ffffff;
        flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(0,0,0,0.12);
        border: 2px solid #ffffff;
        transition: transform .2s ease;
    }
    .card-info {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
    }
    
    /* Dynamic Font Size Utility Classes untuk Nama Santri (Anti Titik-titik & Tetap 1 Baris) */
    .text-\[11px\] { font-size: 11px !important; }
    .text-xs { font-size: 12px !important; }
    .text-sm { font-size: 13.5px !important; }
    .text-base { font-size: 15px !important; }
    .tracking-tight { letter-spacing: -0.025em !important; }
    .leading-tight { line-height: 1.2 !important; }
    .whitespace-nowrap { white-space: nowrap !important; }
    .overflow-visible { overflow: visible !important; }
    .font-bold { font-weight: 800 !important; }
    .text-slate-900 { color: #0f172a !important; }
    
    .card-info h2 {
        margin-bottom: 4px;
        text-transform: capitalize;
    }

    .card-table-info {
        width: 100%;
        font-size: 9.5px;
        line-height: 1.35;
        color: #334155;
        border-collapse: collapse;
    }
    .card-table-info td { padding: 1px 0; vertical-align: top; }
    .card-table-info .lbl { color: #475569; width: 48px; font-weight: 700; font-size: 9.5px; }
    .card-table-info .sep { color: #1e293b; width: 8px; font-weight: 700; text-align: left; font-size: 9.5px; }
    .card-table-info .val { color: #0f172a; font-weight: 700; font-size: 9.5px; }
    .card-table-info .val-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
    .card-table-info .val-green { color: #047857; font-weight: 800; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
    
    /* Alamat terkonversi rapi, tanpa pemotongan string titik-titik (...) */
    .card-table-info .val-alamat {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        line-height: 1.25;
        font-size: 9px;
        font-weight: 600;
        color: #334155;
        word-break: break-word;
    }

    /* ── 3. FOOTER QR CODE & IDENTITAS PELENGKAP ── */
    .card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 6px 14px 7px;
        gap: 10px;
        border-top: 1.5px solid #e2e8f0;
        margin-top: auto;
        position: relative;
        z-index: 2;
        background: #ffffff;
    }
    .qr-area {
        display: flex;
        align-items: center;
        gap: 9px;
        flex: 1;
        min-width: 0;
    }
    .qr-box {
        width: 50px;
        height: 50px;
        background: #ffffff;
        padding: 2px;
        border-radius: 6px;
        border: 1.5px solid #cbd5e1;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 1px 3px rgba(0,0,0,0.06);
    }
    /* QR Code Ultra Sharp Supersampling (176px Native Canvas -> 44px Display) */
    .qr-box canvas, .qr-box img {
        width: 44px !important;
        height: 44px !important;
        display: block;
        image-rendering: -webkit-optimize-contrast;
        image-rendering: crisp-edges;
        image-rendering: pixelated;
    }
    .qr-text-meta {
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 1.5px;
        min-width: 0;
        flex: 1;
    }
    .qr-label {
        font-size: 8px;
        font-weight: 800;
        text-transform: uppercase;
        color: #047857;
        letter-spacing: 0.05em;
        display: flex;
        align-items: center;
        gap: 4px;
        line-height: 1.1;
    }
    .qr-tagline {
        display: flex;
        flex-direction: column;
        font-style: italic;
        font-weight: 800;
        line-height: 1.15;
        font-size: 11.5px;
        letter-spacing: -0.015em;
        margin-top: 2px;
    }
    .qr-tagline .tagline-1,
    .qr-tagline .tagline-2 {
        color: #0f172a;
        white-space: nowrap;
    }
    .card-scan-hint {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        flex-shrink: 0;
        padding-left: 10px;
        border-left: 1px dashed #cbd5e1;
    }
    .card-scan-hint i { font-size: 18px; color: #047857; line-height: 1; }
    .card-scan-hint span {
        font-size: 7px;
        font-weight: 800;
        color: #0f172a;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        line-height: 1.15;
        margin-top: 2px;
    }

    /* PRINT STYLES (CR80 Standard Presisi 85.6mm x 53.98mm) */
    @media print {
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        body {
            background: #ffffff !important;
            padding: 0 !important;
            margin: 0 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .action-bar { display: none !important; }
        .cards-grid {
            max-width: 100% !important;
            grid-template-columns: repeat(2, 85.6mm) !important;
            gap: 8mm 6mm !important;
            padding: 0 !important;
            justify-content: center !important;
        }
        .santri-card {
            width: 85.6mm !important;
            height: 53.98mm !important;
            box-shadow: none !important;
            border: 1px solid #0f172a !important;
            break-inside: avoid !important;
            page-break-inside: avoid !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
    .capital { text-transform: capitalize; }
    </style>
</head>
<body>

    <!-- ACTION BAR DI LAYAR (Hanya tampil di monitor) -->
    <div class="action-bar">
        <div class="action-title">
            <i class="bi bi-person-badge text-success fs-4"></i>
            <div>
                <div>Cetak Kartu Santri Sehat (QR Code)</div>
                <small class="text-muted fw-normal">Ditemukan {{ $total_kartu }} kartu santri &bull; Resolusi Ultra HD 300+ DPI &bull; Siap Cetak PVC / Printer Kartu.</small>
            </div>
        </div>
        <div class="action-btns">
            <button onclick="downloadAllCards('png')" class="btn btn-primary" id="btnDownloadPNG" title="Download gambar Ultra HD 300 DPI, tajam & tidak pecah">
                <i class="bi bi-download"></i> Download HD (PNG)
            </button>
            <button onclick="downloadAllCards('jpg')" class="btn btn-light" id="btnDownloadJPG" title="Download format JPG">
                <i class="bi bi-file-image"></i> Download (JPG)
            </button>
            <button onclick="window.print()" class="btn btn-light">
                <i class="bi bi-printer"></i> Print Kartu
            </button>
            <button onclick="window.close()" class="btn btn-light">
                <i class="bi bi-x-lg"></i> Tutup
            </button>
        </div>
    </div>

    <!-- GRID DAFTAR KARTU -->
    <div class="cards-grid">
        @if($total_kartu === 0)
            <div style="grid-column: 1/-1; text-align: center; padding: 50px 20px; background: #fff; border-radius: 12px; border: 1px solid #e2e8f0;">
                <i class="bi bi-person-x fs-1 text-muted d-block mb-2"></i>
                <h5>Tidak Ada Data Santri</h5>
                <p class="text-muted small">Silakan pilih atau filter santri terlebih dahulu.</p>
                <button onclick="window.close()" class="btn btn-light mt-2"><i class="bi bi-x-lg me-1"></i> Tutup Tab</button>
            </div>
        @endif

        @php
            $randomPalette = [
                'linear-gradient(135deg, #10b981, #047857)', // Emerald Green
                'linear-gradient(135deg, #0ea5e9, #0369a1)', // Sky Blue
                'linear-gradient(135deg, #3b82f6, #1d4ed8)', // Royal Blue
                'linear-gradient(135deg, #6366f1, #4338ca)', // Indigo
                'linear-gradient(135deg, #8b5cf6, #6d28d9)', // Violet
                'linear-gradient(135deg, #ec4899, #be185d)', // Pink Rose
                'linear-gradient(135deg, #f43f5e, #be123c)', // Crimson
                'linear-gradient(135deg, #f59e0b, #b45309)', // Amber Gold
                'linear-gradient(135deg, #14b8a6, #0f766e)', // Dark Teal
                'linear-gradient(135deg, #84cc16, #4d7c0f)', // Lime Leaf
                'linear-gradient(135deg, #0284c7, #075985)', // Deep Ocean
                'linear-gradient(135deg, #d97706, #92400e)', // Warm Amber
            ];
            $idx = 0;

            // Resolusi logo instansi / faskes
            $logoUrl = null;
            if (!empty($pengaturan->logo) && \Illuminate\Support\Facades\Storage::disk('public')->exists($pengaturan->logo)) {
                $logoUrl = \Illuminate\Support\Facades\Storage::url($pengaturan->logo);
            } elseif (file_exists(public_path('assets/img/logo.png'))) {
                $logoUrl = asset('assets/img/logo.png');
            }
        @endphp

        @foreach($santris as $santri)
            @php
                $s = $santri;
                $idx++;

                // 1. NAMA LENGKAP & SKALA FONT DINAMIS (Anti Titik-titik & Tetap 1 Baris)
                $nama = $santri->nama_lengkap ?? $santri->nama ?? '-';
                $panjangNama = mb_strlen($nama);

                if ($panjangNama > 26) {
                    $fontClassNama = 'text-[11px] tracking-tight';
                } elseif ($panjangNama > 20) {
                    $fontClassNama = 'text-xs tracking-tight';
                } elseif ($panjangNama > 15) {
                    $fontClassNama = 'text-sm';
                } else {
                    $fontClassNama = 'text-base';
                }

                // 2. NIS
                $nis_raw = $santri->no_induk;
                $nis_val = !empty($nis_raw) ? $nis_raw : ($santri->id_santri ?? '');
                $nis_display = !empty($nis_raw) ? $nis_raw : '-';
                $qrcode_id = "qrcode_" . $idx;

                // 3. NO. RM
                $no_rm = $santri->no_rm ?: '-';

                // 4. ALAMAT (Terkonversi rapi, tanpa pemotongan string '...')
                $alamat_raw = $santri->alamat_formatted ?? $santri->alamat_lengkap ?? ($santri->alamat ?: '-');
                $alamat = $alamat_raw !== '-' ? mb_convert_case($alamat_raw, MB_CASE_TITLE, 'UTF-8') : '-';

                // IDENTITAS PELENGKAP: Asrama & Kamar
                $asrama_str = $santri->asrama ? (str_starts_with(strtolower($santri->asrama), 'asrama') ? $santri->asrama : 'Asrama ' . $santri->asrama) : '';
                $kamar_str = $santri->kamar ? (str_starts_with(strtolower($santri->kamar), 'kamar') ? $santri->kamar : 'Kamar ' . $santri->kamar) : '';
                $asrama_parts = array_filter([$asrama_str, $kamar_str]);
                $asrama_kamar = !empty($asrama_parts) ? implode(' • ', $asrama_parts) : null;

                $color = $randomPalette[abs(crc32($nama . ($santri->id_santri ?? '') . $idx)) % count($randomPalette)];
            @endphp

            <!-- CARD ITEM (CR80) -->
            <div class="santri-card" id="card_{{ $idx }}" data-nama="{{ $nama }}" data-nis="{{ $nis_val }}">

                <!-- 1. KOP HEADER RESMI SANTRISEHAT -->
                <div class="card-strip">
                    <div class="card-strip-logo">
                        <img src="{{ $logoUrl ?? asset('assets/img/logo.png') }}" alt="Logo" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name=SS&background=059669&color=fff'">
                    </div>
                    <div class="card-strip-text">
                        <h4>SANTRISEHAT</h4>
                        <small>{{ !empty($pengaturan->nama_klinik) && $pengaturan->nama_klinik !== 'SANTRISEHAT' ? $pengaturan->nama_klinik : 'POSKESTREN' }}</small>
                    </div>
                    <div class="card-strip-badge">KARTU PASIEN</div>
                </div>

                <!-- WATERMARK MOTIF DAUN DI AREA PUTIH -->
                <div class="card-leaf-bg" aria-hidden="true">
                    <svg viewBox="0 0 200 200" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                        <path d="M185,185 C150,150 130,105 140,55 C143,45 150,35 158,25 C135,40 125,65 125,90 C105,70 82,58 52,58 C72,78 88,95 105,115 C85,115 62,125 42,145 C68,145 88,135 110,128 C105,150 95,172 72,192 C98,182 120,160 130,138 C140,162 158,178 185,185 Z" />
                        <path d="M90,30 C112,18 138,24 148,45 C130,52 110,45 90,30 Z" />
                        <path d="M40,90 C56,78 78,80 88,98 C72,102 55,98 40,90 Z" />
                    </svg>
                </div>
                <div class="card-leaf-bg-left" aria-hidden="true">
                    <svg viewBox="0 0 100 100" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                        <path d="M10,90 C35,70 45,40 25,10 C50,25 60,50 55,80 C75,60 95,55 100,30 C102,60 82,85 55,90 Z"/>
                    </svg>
                </div>

                <!-- 2. DATA UTAMA SANTRI (NAMA LENGKAP -> NIS -> NO. RM -> ALAMAT) -->
                <div class="card-body">
                    <div class="card-avatar" style="background: {{ $color }};">
                        <i class="bi bi-person-fill"></i>
                    </div>
                    <div class="card-info">
                        <!-- 1. Nama Lengkap: Skala Font Dinamis Anti Titik-titik & Tetap 1 Baris -->
                        <h2 class="{{ $fontClassNama }} font-bold text-slate-900 leading-tight whitespace-nowrap overflow-visible" title="{{ $nama }}">
                            {{ $nama }}
                        </h2>

                        <!-- 2. NIS, 3. No. RM, 4. Alamat (Urutan Baku Vertikal) -->
                        <table class="card-table-info">
                            <tr>
                                <td class="lbl">NIS</td>
                                <td class="sep">:</td>
                                <td class="val val-mono">{{ $nis_display }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">No. RM</td>
                                <td class="sep">:</td>
                                <td class="val val-green">{{ $no_rm !== '-' ? $no_rm : '-' }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">Alamat</td>
                                <td class="sep">:</td>
                                <td class="val">
                                    <div class="val-alamat" title="{{ $alamat }}">{{ $alamat }}</div>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- 3. FOOTER QR CODE & IDENTITAS PELENGKAP -->
                <div class="card-footer">
                    <div class="qr-area">
                        <div class="qr-box" id="{{ $qrcode_id }}" title="QR Code NIS: {{ $nis_val }}"></div>
                        <div class="qr-text-meta">
                            <div class="qr-tagline">
                                <span class="tagline-1">Santri Sehat,</span>
                                <span class="tagline-2">Belajar Jadi Semangat!</span>
                            </div>
                            <!-- Hidden identifier for test & kiosk backwards-compatibility -->
                            <span class="sr-only" style="display:none;" data-nis="NIS-{{ $nis_val }}">NIS-{{ $nis_val }}</span>
                        </div>
                    </div>
                    <div class="card-scan-hint">
                        <i class="bi bi-qr-code-scan"></i>
                        <span>QR CODE</span>
                    </div>
                </div>

            </div>

            <script>
                // Generate QR Code Ultra HD 4x Supersampling (Native 176px -> Display 44px)
                (function() {
                    try {
                        const targetEl = document.getElementById("{{ $qrcode_id }}");
                        if (targetEl && typeof QRCode !== 'undefined') {
                            new QRCode(targetEl, {
                                text: "{{ $nis_val }}",
                                width: 176,
                                height: 176,
                                colorDark: "#000000",
                                colorLight: "#ffffff",
                                correctLevel: QRCode.CorrectLevel.H // Level H: 30% Highest Error Tolerance
                            });
                        }
                    } catch (err) {
                        console.error("Gagal render QR Code {{ $nis_val }}:", err);
                    }
                })();
            </script>
        @endforeach
    </div>

    <!-- Script Export Ultra HD (4x Scale - 300-400 DPI Crystal Clear) -->
    <script>
    /**
     * Download kartu tunggal dalam resolusi Ultra HD (Scale 4x / 1360px x 856px)
     */
    async function downloadCardElement(card, format = 'png') {
        const nama = card.getAttribute('data-nama') || 'santri';
        const nis = card.getAttribute('data-nis') || '';
        const cleanNama = nama.trim().replace(/[^a-zA-Z0-9_-]/g, '_');
        const filename = `kartu_santri_${nis ? 'NIS_' + nis + '_' : ''}${cleanNama}.${format}`;

        if (typeof html2canvas === 'undefined') {
            alert('Library html2canvas belum dimuat.');
            return;
        }

        // Pastikan font Plus Jakarta Sans selesai di-render secara sempurna
        if (document.fonts && document.fonts.ready) {
            await document.fonts.ready;
        }

        const canvas = await html2canvas(card, {
            scale: 4, // 4x Supersampling (1360px x 856px - 300+ DPI Crystal Clear)
            useCORS: true,
            allowTaint: true,
            logging: false,
            backgroundColor: '#ffffff',
            imageTimeout: 0,
            scrollX: 0,
            scrollY: 0,
            onclone: (clonedDoc) => {
                const clonedCard = clonedDoc.getElementById(card.id);
                if (clonedCard) {
                    clonedCard.style.boxShadow = 'none';
                    clonedCard.style.margin = '0';
                }
            }
        });

        const mimeType = format === 'png' ? 'image/png' : 'image/jpeg';
        const quality = format === 'png' ? 1.0 : 0.98;
        const link = document.createElement('a');
        link.download = filename;
        link.href = canvas.toDataURL(mimeType, quality);
        link.click();
    }

    /**
     * Download seluruh kartu yang ditampilkan
     */
    async function downloadAllCards(format = 'png') {
        const cards = document.querySelectorAll('.santri-card');
        if (!cards.length) {
            alert('Tidak ada kartu santri untuk diunduh.');
            return;
        }

        const btn = format === 'png' ? document.getElementById('btnDownloadPNG') : document.getElementById('btnDownloadJPG');
        const origText = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Memproses Ultra HD...';
        }

        for (let i = 0; i < cards.length; i++) {
            await downloadCardElement(cards[i], format);
            if (cards.length > 1) {
                await new Promise(resolve => setTimeout(resolve, 350));
            }
        }

        if (btn) {
            btn.disabled = false;
            btn.innerHTML = origText;
        }
    }
    </script>
</body>
</html>
