<!DOCTYPE html>
<html lang="id" class="m-0 p-0 overflow-x-clip">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, interactive-widget=resizes-content">
    <title>Kiosk Mandiri | {{ $pengaturan->nama_klinik ?? 'SantriSehat' }}</title>
    <meta name="description" content="Anjungan Pendaftaran Mandiri SantriSehat Poskestren.">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('assets/img/logo.png') }}" type="image/png">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- QR Code / Barcode Scanner Library -->
    <script src="{{ asset('assets/js/html5-qrcode.min.js') }}"></script>
    <script>
        if (typeof Html5Qrcode === 'undefined') {
            document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"><\/script>');
        }
    </script>

    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script>
            (function() {
                const _origWarn = console.warn;
                console.warn = function(...args) {
                    if (args[0] && typeof args[0] === 'string' && args[0].indexOf('cdn.tailwindcss.com') !== -1) return;
                    _origWarn.apply(console, args);
                };
            })();
        </script>
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        colors: {
                            primary: {
                                50: '#eff6ff',
                                100: '#dbeafe',
                                500: '#3b82f6',
                                600: '#2563eb',
                                700: '#1d4ed8',
                            },
                            slate: {
                                750: '#192233',
                                800: '#1e293b',
                                850: '#131b2b',
                                900: '#0f172a',
                                950: '#090d16',
                            }
                        },
                        fontFamily: {
                            sans: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
                        }
                    }
                }
            }
        </script>
    @endif

    <style>
        html, body {
            margin: 0 !important;
            padding: 0 !important;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #ffffff !important;
        }
        @media (min-width: 640px) {
            body {
                background-color: #0b0f19 !important;
            }
        }

        /* Scanner Viewfinder Clean HUD */
        .scanner-container {
            position: relative;
            background: #090d16;
            border-radius: 1.5rem;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            display: none;
        }
        .scanner-container.active {
            display: block;
        }
        .scanner-viewport {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 9;
            background: #090d16;
            overflow: hidden;
        }
        #scannerReader {
            position: absolute !important;
            inset: 0 !important;
            width: 100% !important;
            height: 100% !important;
            min-height: 0 !important;
            background: #090d16;
            border: none !important;
        }
        #scannerReader > div {
            width: 100% !important;
            height: 100% !important;
        }
        #scannerReader video {
            position: absolute !important;
            inset: 0 !important;
            display: block;
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            border-radius: 0 !important;
        }
        #scannerReader #qr-shaded-region {
            display: none !important;
        }

        .scanner-hud-overlay {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 5;
            display: none;
        }
        .scanner-focus-frame {
            position: absolute;
            top: 43%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 64%;
            max-width: 280px;
            aspect-ratio: 16 / 9;
            border-radius: 0.875rem;
            box-shadow: 0 0 0 9999px rgba(15, 23, 42, 0.48);
        }
        .scanner-reticle-corner {
            position: absolute;
            width: 24px;
            height: 24px;
            border-color: rgba(255, 255, 255, 0.95);
            border-style: solid;
        }
        .scanner-reticle-corner.top-left {
            top: -1px; left: -1px;
            border-width: 3px 0 0 3px;
            border-top-left-radius: 1rem;
        }
        .scanner-reticle-corner.top-right {
            top: -1px; right: -1px;
            border-width: 3px 3px 0 0;
            border-top-right-radius: 1rem;
        }
        .scanner-reticle-corner.bottom-left {
            bottom: -1px; left: -1px;
            border-width: 0 0 3px 3px;
            border-bottom-left-radius: 1rem;
        }
        .scanner-reticle-corner.bottom-right {
            bottom: -1px; right: -1px;
            border-width: 0 3px 3px 0;
            border-bottom-right-radius: 1rem;
        }

        @keyframes laserSweep {
            0%   { top: 12%; opacity: 0.25; }
            50%  { top: 88%; opacity: 0.9; }
            100% { top: 12%; opacity: 0.25; }
        }
        .scanner-laser-beam {
            position: absolute;
            left: 12px;
            right: 12px;
            height: 1.5px;
            background: linear-gradient(90deg, transparent, rgba(96, 165, 250, 0.9) 50%, transparent);
            animation: laserSweep 2.4s infinite ease-in-out;
        }
        @media (prefers-reduced-motion: reduce) {
            .scanner-laser-beam {
                animation: none;
                opacity: 0.45;
                top: 50%;
            }
        }

        .scanner-autofocus-box {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 64px;
            height: 64px;
            margin-top: -32px;
            margin-left: -32px;
            border: 1.5px solid rgba(255, 255, 255, 0.85);
            border-radius: 14px;
            pointer-events: none;
            opacity: 0;
            z-index: 6;
        }
        @keyframes focusPulse {
            0%   { transform: scale(1.25); opacity: 0; border-color: rgba(255, 255, 255, 0.85); }
            35%  { transform: scale(0.95); opacity: 0.9; border-color: #34d399; }
            100% { transform: scale(1); opacity: 0; border-color: #34d399; }
        }
        .scanner-autofocus-box.pulsing {
            animation: focusPulse 0.75s ease-out forwards;
        }

        .results-box::-webkit-scrollbar {
            width: 6px;
        }
        .results-box::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 4px;
        }
        .results-box::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        .results-box::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        .swal2-popup.kiosk-modern-popup {
            background: #ffffff !important;
            color: #0f172a !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 1.5rem !important;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25) !important;
            font-family: 'Plus Jakarta Sans', sans-serif !important;
        }
        .swal2-popup.kiosk-modern-popup .swal2-title {
            color: #0f172a !important;
            font-weight: 800 !important;
        }
        .swal2-popup.kiosk-modern-popup .swal2-html-container {
            color: #334155 !important;
        }
        .swal2-popup.kiosk-modern-popup textarea.swal2-textarea {
            background: #f8fafc !important;
            color: #0f172a !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 0.75rem !important;
        }
    </style>
</head>
<body class="m-0 min-h-dvh bg-white sm:bg-slate-950 text-slate-900 flex items-stretch sm:items-center justify-center p-0 sm:p-5 md:p-6 lg:p-8 relative overflow-x-clip selection:bg-blue-600 selection:text-white">

    <!-- Background Canvas Gelap dengan Radial Gradient Halus (Tablet & Desktop) -->
    <div class="hidden sm:block fixed inset-0 bg-slate-950 bg-[radial-gradient(ellipse_80%_80%_at_50%_-20%,rgba(30,58,138,0.35),rgba(11,15,25,1))] pointer-events-none -z-20"></div>

    <!-- Ambient Glow Orbs dengan Blur Lembut -->
    <div class="hidden sm:block fixed -top-40 -left-40 w-[520px] h-[520px] bg-blue-600/15 rounded-full blur-[100px] pointer-events-none -z-10"></div>
    <div class="hidden sm:block fixed -bottom-40 -right-40 w-[520px] h-[520px] bg-indigo-600/15 rounded-full blur-[100px] pointer-events-none -z-10"></div>
    <div class="hidden sm:block fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[700px] h-[700px] bg-blue-500/10 rounded-full blur-[130px] pointer-events-none -z-10"></div>
    <div class="hidden sm:block fixed inset-0 backdrop-blur-[2px] bg-black/20 pointer-events-none -z-10"></div>

    <!-- ============================================================
         CONTAINER UTAMA: Full-Screen App di Mobile, Kiosk Card di Tablet/Desktop
         ============================================================ -->
    <main class="w-full sm:max-w-xl md:max-w-2xl bg-white rounded-none sm:rounded-[32px] md:rounded-[36px] shadow-none sm:shadow-2xl sm:shadow-black/70 overflow-hidden border-0 sm:border sm:border-slate-800/40 relative z-10 min-h-dvh sm:min-h-0 flex flex-col">
        
        <!-- HEADER KIOSK INSIDE CARD: Royal Blue Gradient dengan Jam Digital, Tanggal & Identitas -->
        <div class="bg-gradient-to-br from-blue-700 via-blue-600 to-indigo-800 text-white px-5 pt-7 pb-8 sm:p-7 rounded-b-[28px] sm:rounded-b-[36px] shadow-md relative overflow-hidden select-none shrink-0">
            
            <!-- Wireframe Geometris Halus di Latar Header -->
            <svg class="absolute inset-0 w-full h-full pointer-events-none overflow-hidden opacity-10" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                <g transform="translate(180, 140) rotate(-24)">
                    <rect x="-100" y="-100" width="280" height="280" rx="36" fill="none" stroke="white" stroke-width="1.5"/>
                    <rect x="-70" y="-70" width="280" height="280" rx="36" fill="none" stroke="white" stroke-width="1.5"/>
                    <rect x="-40" y="-40" width="280" height="280" rx="36" fill="none" stroke="white" stroke-width="1.5"/>
                </g>
            </svg>

            <div class="relative z-10 space-y-4">
                <!-- Baris Atas: Jam Realtime, Hari/Tanggal & Link Staf -->
                <div class="flex items-center justify-between text-xs text-blue-100/90 pb-3 border-b border-white/15 gap-2">
                    <!-- Realtime Jam & Hari/Tanggal -->
                    <div class="flex items-center gap-2 flex-wrap">
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-black/25 backdrop-blur-sm border border-white/10 font-mono font-bold text-white text-xs shadow-inner">
                            <i class="bi bi-clock-fill text-blue-300"></i>
                            <span id="kioskRealtimeClock">--:--:-- WIB</span>
                        </div>
                        <span id="kioskRealtimeDate" class="hidden sm:inline-block font-semibold text-blue-100 text-xs">
                            --
                        </span>
                    </div>

                    <!-- Tombol Akses Sistem Petugas -->
                    <div>
                        @auth
                            <a href="{{ route('dashboard') }}" 
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/20 hover:bg-white text-white hover:text-blue-900 border border-white/25 text-xs font-bold transition-all shadow-2xs">
                                <i class="bi bi-speedometer2"></i>
                                <span>Dashboard</span>
                            </a>
                        @else
                            <a href="{{ route('login') }}" 
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/15 hover:bg-white text-white hover:text-blue-900 border border-white/20 text-xs font-bold transition-all shadow-2xs">
                                <i class="bi bi-shield-lock-fill text-blue-200"></i>
                                <span>Masuk Sistem Staf</span>
                            </a>
                        @endauth
                    </div>
                </div>

                <!-- Judul Utama & Nama Klinik Poskestren -->
                <div class="text-center space-y-1 pt-1">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 backdrop-blur-sm border border-white/20 text-[11px] font-bold text-white shadow-2xs">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span class="truncate max-w-[280px] sm:max-w-md">{{ $pengaturan->nama_pesantren ?? 'POSKESTREN DARUL ULUM BANYUANYAR' }}</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">
                        Pendaftaran Mandiri Santri
                    </h1>
                    <p class="text-xs sm:text-sm text-blue-100/90 font-medium">
                        SantriSehat &bull; Pelayanan Rawat Jalan Poskestren
                    </p>
                </div>
            </div>
        </div>

        <!-- ============================================================
             BODY CONTENT KIOSK: TAMPILAN BERSIH, RINGKAS & TOUCH-FRIENDLY
             ============================================================ -->
        <div class="px-5 py-6 sm:p-7 md:p-8 flex-1 flex flex-col justify-between">

            <!-- ============================================================
                 SCREEN 1: PILIHAN UTAMA (3 KARTU BESAR MODERN SEPERTI REFERENSI)
                 ============================================================ -->
            <div id="viewMainChoice" class="my-auto sm:my-0 space-y-4">
                
                <!-- Kartu 1: Scan QR Code -->
                <button type="button" onclick="pilihMenuKiosk('scan')" 
                     class="w-full text-left group relative overflow-hidden rounded-2xl sm:rounded-3xl p-4 sm:p-6 bg-blue-50/70 border-2 border-blue-200/90 hover:border-blue-500 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-500 active:scale-[0.98] transition-all duration-200 cursor-pointer flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3.5 sm:gap-5 min-w-0">
                        <div class="w-12 h-12 sm:w-16 sm:h-16 rounded-2xl bg-blue-600 text-white flex items-center justify-center text-xl sm:text-3xl shadow-md shadow-blue-600/30 group-hover:scale-105 transition-transform shrink-0">
                            <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-base sm:text-lg font-black text-slate-900 group-hover:text-blue-700 transition-colors">
                                Scan QR Code
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-600 font-medium mt-0.5 leading-snug">
                                Scan kartu santri di depan kamera
                            </p>
                        </div>
                    </div>
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white text-blue-600 flex items-center justify-center shadow-sm group-hover:bg-blue-600 group-hover:text-white transition-all shrink-0">
                        <i class="bi bi-arrow-right text-base font-bold" aria-hidden="true"></i>
                    </div>
                </button>

                <!-- Kartu 2: Ketik Manual (Cari NIS / Nama) -->
                <button type="button" onclick="pilihMenuKiosk('manual')" 
                     class="w-full text-left group relative overflow-hidden rounded-2xl sm:rounded-3xl p-4 sm:p-6 bg-amber-50/70 border-2 border-amber-200/90 hover:border-amber-500 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-amber-500 active:scale-[0.98] transition-all duration-200 cursor-pointer flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3.5 sm:gap-5 min-w-0">
                        <div class="w-12 h-12 sm:w-16 sm:h-16 rounded-2xl bg-amber-500 text-white flex items-center justify-center text-xl sm:text-3xl shadow-md shadow-amber-500/30 group-hover:scale-105 transition-transform shrink-0">
                            <i class="bi bi-keyboard" aria-hidden="true"></i>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-base sm:text-lg font-black text-slate-900 group-hover:text-amber-700 transition-colors">
                                Ketik Manual
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-600 font-medium mt-0.5 leading-snug">
                                Cari santri berdasarkan NIS atau nama
                            </p>
                        </div>
                    </div>
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white text-amber-600 flex items-center justify-center shadow-sm group-hover:bg-amber-500 group-hover:text-white transition-all shrink-0">
                        <i class="bi bi-arrow-right text-base font-bold" aria-hidden="true"></i>
                    </div>
                </button>

                <!-- Kartu 3: Pendaftaran Pasien Baru -->
                <button type="button" onclick="pilihMenuKiosk('baru')" 
                     class="w-full text-left group relative overflow-hidden rounded-2xl sm:rounded-3xl p-4 sm:p-6 bg-emerald-50/70 border-2 border-emerald-200/90 hover:border-emerald-500 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-emerald-500 active:scale-[0.98] transition-all duration-200 cursor-pointer flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3.5 sm:gap-5 min-w-0">
                        <div class="w-12 h-12 sm:w-16 sm:h-16 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-xl sm:text-3xl shadow-md shadow-emerald-600/30 group-hover:scale-105 transition-transform shrink-0">
                            <i class="bi bi-person-plus-fill" aria-hidden="true"></i>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-base sm:text-lg font-black text-slate-900 group-hover:text-emerald-700 transition-colors">
                                Pendaftaran Pasien Baru
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-600 font-medium mt-0.5 leading-snug">
                                Santri Baru &bull; Asatidz / Pasien Umum
                            </p>
                        </div>
                    </div>
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white text-emerald-600 flex items-center justify-center shadow-sm group-hover:bg-emerald-600 group-hover:text-white transition-all shrink-0">
                        <i class="bi bi-arrow-right text-base font-bold" aria-hidden="true"></i>
                    </div>
                </button>

            </div>

            <!-- ============================================================
                 SCREEN 2: PEMINDAI KAMERA SCANNER (DIPILIH DARI KARTU 1)
                 ============================================================ -->
            <div id="viewScanner" style="display: none;" class="my-auto sm:my-0 space-y-4">
                <!-- Bar Navigasi Kembali -->
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <button type="button" 
                            onclick="kembaliKeMenuUtama()" 
                            class="min-h-[40px] inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all cursor-pointer">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        <span>Menu Utama</span>
                    </button>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200/80 text-emerald-700 text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>Kamera Aktif</span>
                    </span>
                </div>

                <!-- Box Kamera & Viewfinder Clean -->
                <div id="scannerContainer" class="scanner-container active shadow-sm">
                    <div class="scanner-viewport cursor-pointer" onclick="triggerCameraAutofocus(true)" title="Ketuk layar untuk memfokuskan kamera">
                        <div id="scannerReader"></div>

                        <div class="scanner-hud-overlay">
                            <div class="scanner-focus-frame">
                                <div class="scanner-reticle-corner top-left"></div>
                                <div class="scanner-reticle-corner top-right"></div>
                                <div class="scanner-reticle-corner bottom-left"></div>
                                <div class="scanner-reticle-corner bottom-right"></div>
                                <div class="scanner-laser-beam"></div>
                            </div>
                            <div id="kioskAutofocusBox" class="scanner-autofocus-box"></div>
                            <div class="absolute bottom-2 sm:bottom-3 inset-x-0 flex justify-center px-3">
                                <span class="px-2.5 sm:px-3 py-0.5 sm:py-1 rounded-full bg-slate-950/65 backdrop-blur-xs text-white/95 text-[10px] sm:text-[11px] font-medium tracking-wide">
                                    Arahkan QR kartu ke dalam kotak
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Controls Bar Bersih Bawah Kamera -->
                    <div class="flex items-center justify-between gap-1.5 sm:gap-2 px-3 sm:px-3.5 py-2.5 bg-slate-50 border-t border-slate-200/80">
                        <div class="flex items-center gap-1.5 sm:gap-2">
                            <button type="button" 
                                    onclick="triggerCameraAutofocus(true)" 
                                    class="min-h-[38px] whitespace-nowrap shrink-0 inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold border border-slate-200/90 shadow-2xs transition cursor-pointer">
                                <i class="bi bi-aspect-ratio text-blue-600" aria-hidden="true"></i>
                                <span>Fokus</span>
                            </button>
                            <button type="button" 
                                    id="btnSwitchCam" 
                                    onclick="switchCamera()" 
                                    style="display: none;"
                                    class="min-h-[38px] whitespace-nowrap shrink-0 inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold border border-slate-200/90 shadow-2xs transition cursor-pointer">
                                <i class="bi bi-arrow-repeat text-slate-600" aria-hidden="true"></i>
                                <span>Ganti</span>
                            </button>
                        </div>
                        <button type="button" 
                                onclick="pilihMenuKiosk('manual')" 
                                class="min-h-[38px] whitespace-nowrap shrink-0 inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-xl text-blue-600 hover:bg-blue-50 text-xs font-bold transition cursor-pointer">
                            <i class="bi bi-keyboard" aria-hidden="true"></i>
                            <span>Ketik Manual</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ============================================================
                 SCREEN 3: PENCARIAN MANUAL (DIPILIH DARI KARTU 2)
                 ============================================================ -->
            <div id="viewManual" style="display: none;" class="space-y-4">
                <!-- Bar Navigasi Kembali -->
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <button type="button" 
                            onclick="kembaliKeMenuUtama()" 
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all cursor-pointer">
                        <i class="bi bi-arrow-left"></i>
                        <span>Menu Utama</span>
                    </button>
                    <span class="text-xs font-bold text-slate-600">
                        Pencarian Santri
                    </span>
                </div>

                <!-- Input Pencarian Realtime -->
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                        <i class="bi bi-search text-base text-blue-600"></i>
                    </div>
                    <input 
                        type="text" 
                        id="searchInput" 
                        class="w-full min-h-[48px] pl-11 pr-12 py-3.5 sm:py-4 bg-slate-50 border-2 border-slate-200 focus:bg-white focus:border-blue-600 focus:ring-4 focus:ring-blue-100 rounded-2xl text-slate-900 placeholder:text-slate-400 text-base font-semibold outline-none transition-all shadow-inner" 
                        placeholder="Ketik NIS, Nama, atau No. Rekam Medis..." 
                        autocomplete="off"
                        spellcheck="false"
                        inputmode="search"
                    >
                    <button type="button" 
                            onclick="pilihMenuKiosk('scan')" 
                            title="Buka Kamera Scanner"
                            class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-blue-600 transition-colors cursor-pointer">
                        <i class="bi bi-qr-code-scan text-lg"></i>
                    </button>
                </div>

                <!-- Hasil Pencarian Live List -->
                <div id="resultsArea" class="results-box max-h-72 overflow-y-auto space-y-2 pr-1"></div>
            </div>

            <!-- ============================================================
                 SCREEN 4: KONFIRMASI SANTRI & INPUT KELUHAN RAWAT JALAN
                 ============================================================ -->
            <div id="viewSantriDetail" style="display: none;" class="space-y-4">
                <!-- Bar Navigasi Kembali -->
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <button type="button" 
                            onclick="kembaliKeMenuUtama()" 
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all cursor-pointer">
                        <i class="bi bi-arrow-left"></i>
                        <span>Menu Utama</span>
                    </button>
                    <span class="text-xs font-bold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-full border border-blue-200">
                        Konfirmasi Pendaftaran
                    </span>
                </div>

                <!-- Kartu Identitas Santri -->
                <div class="bg-slate-50 border border-slate-200/90 rounded-2xl p-4 sm:p-5 flex items-center gap-4 shadow-2xs">
                    <div id="dAvatar" class="w-14 h-14 rounded-2xl bg-blue-600 text-white font-black text-2xl flex items-center justify-center shrink-0 shadow-md">
                        S
                    </div>
                    <div class="min-w-0 flex-1">
                        <div id="dNama" class="text-base sm:text-lg font-black text-slate-900 truncate">Nama Santri</div>
                        <div class="text-xs text-slate-500 mt-0.5 space-x-1">
                            <span>NIS: <b id="dNIS" class="text-blue-600 font-mono">-</b></span>
                            <span>&bull;</span>
                            <span>RM: <b id="dRM" class="text-slate-700 font-mono">-</b></span>
                        </div>
                        <div class="flex items-center gap-2 mt-1.5 text-[11px]">
                            <span id="dStatus" class="px-2 py-0.5 rounded-full font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase">Aktif</span>
                            <span id="dAsrama" class="text-slate-600 font-medium truncate">-</span>
                        </div>
                    </div>
                </div>

                <!-- Input Keluhan Sakit (Otomatis Rawat Jalan) -->
                <div class="space-y-1.5">
                    <label for="inputKeluhanPeriksa" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Keluhan Sakit / Alasan Kunjungan <span class="text-rose-500">*</span>
                    </label>
                    <textarea 
                        id="inputKeluhanPeriksa" 
                        rows="3" 
                        placeholder="Tuliskan keluhan atau gejala sakit..." 
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:bg-white focus:border-blue-600 focus:ring-4 focus:ring-blue-100 rounded-xl text-slate-900 placeholder:text-slate-400 text-base sm:text-sm font-medium outline-none transition-all shadow-2xs"
                    ></textarea>
                    <p class="text-[11px] text-slate-400 flex items-center gap-1">
                        <i class="bi bi-info-circle text-blue-600"></i>
                        <span>Layanan otomatis ke <strong>Poli Rawat Jalan</strong> Poskestren.</span>
                    </p>
                </div>

                <!-- Tombol Konfirmasi Ambil Antrean -->
                <div class="pt-2 space-y-2.5">
                    <button type="button" 
                            id="btnKonfirmasiDaftar" 
                            onclick="prosesDaftarPeriksa()" 
                            class="w-full py-4 px-6 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-sm sm:text-base shadow-lg shadow-blue-600/30 active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <i class="bi bi-printer-fill text-lg"></i>
                        <span>Ambil Nomor Antrean (Rawat Jalan)</span>
                    </button>
                    <button type="button" 
                            onclick="kembaliKeMenuUtama()" 
                            class="w-full py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all text-center cursor-pointer">
                        Batal
                    </button>
                </div>
            </div>

            <!-- Footer Bersih Bagian Bawah Kartu -->
            <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-center sm:justify-between text-[11px] text-slate-400 shrink-0">
                <span>&copy; {{ date('Y') }} SantriSehat Poskestren</span>
            </div>

        </div>

    </main>

    <!-- ============================================================
         MODAL: PENDAFTARAN PASIEN BARU (SANTRI BARU & ASATIDZ / UMUM)
         ============================================================ -->
    <div id="modalPasienBaru" 
         style="display: none;" 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-5"
         role="dialog" 
         aria-modal="true">

        <div class="relative w-full max-w-2xl bg-white border border-slate-200 rounded-[28px] shadow-2xl overflow-hidden flex flex-col my-auto transition-all">
            
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center shrink-0 shadow-2xs">
                        <i class="bi bi-person-plus-fill text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-black text-slate-900 tracking-tight">
                            Pendaftaran Pasien Baru
                        </h2>
                        <p class="text-[11px] text-slate-500">
                            Pendaftaran mandiri antrean Poskestren &bull; Poli Rawat Jalan
                        </p>
                    </div>
                </div>

                <button type="button" 
                        onclick="tutupModalPasienBaru()" 
                        class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-900 flex items-center justify-center transition-all cursor-pointer">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <!-- CHOOSE CATEGORY TABS / SWITCHER -->
            <div class="p-3 bg-slate-100/70 border-b border-slate-200">
                <div class="grid grid-cols-2 gap-2 p-1 bg-slate-200/70 rounded-2xl">
                    <button type="button" 
                            id="kioskTabBtnSantri" 
                            onclick="switchKioskPasienBaruMode('santri')"
                            class="py-2.5 px-3 rounded-xl font-black text-xs sm:text-sm flex items-center justify-center gap-2 transition-all bg-white text-emerald-700 shadow-sm border border-slate-200/80 cursor-pointer">
                        <i class="bi bi-mortarboard-fill text-emerald-600 text-base"></i>
                        <span>1. Santri Baru</span>
                    </button>
                    <button type="button" 
                            id="kioskTabBtnUmum" 
                            onclick="switchKioskPasienBaruMode('umum')"
                            class="py-2.5 px-3 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-all text-slate-600 hover:text-slate-900 cursor-pointer">
                        <i class="bi bi-person-workspace text-slate-500 text-base"></i>
                        <span>2. Umum</span>
                    </button>
                </div>
            </div>

            <!-- CONTAINER FORM 1: SANTRI BARU (Disamakan dengan Tambah Santri Master Data) -->
            <form id="formKioskSantriBaru" onsubmit="submitKioskSantriBaru(event)" class="p-6 space-y-4 overflow-y-auto max-h-[calc(85vh-160px)]">
                <input type="hidden" name="jenis_pasien" value="SANTRI_BARU">
                
                <!-- Seksi 1: Identitas Utama -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2 pb-1 border-b border-slate-100">
                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Identitas Utama Santri</h4>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label for="ksbNama" class="block text-xs font-bold text-slate-700 mb-1">
                                Nama Lengkap Santri <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" id="ksbNama" name="nama_lengkap" required autocomplete="off" autocapitalize="characters" oninput="this.value = this.value.toUpperCase()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-100 rounded-xl text-slate-900 text-xs font-bold uppercase outline-none transition-all">
                        </div>

                        <div>
                            <label for="ksbNis" class="block text-xs font-bold text-slate-700 mb-1">
                                NIS (Nomor Induk Santri) <span class="text-slate-400 font-normal text-[10px]">(Opsional)</span>
                            </label>
                            <input type="text" id="ksbNis" name="nis" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-100 rounded-xl text-slate-900 text-xs font-mono outline-none transition-all">
                        </div>

                        <div>
                            <label for="ksbJenisKelamin" class="block text-xs font-bold text-slate-700 mb-1">
                                Jenis Kelamin <span class="text-rose-500">*</span>
                            </label>
                            <select id="ksbJenisKelamin" name="jenis_kelamin" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-100 rounded-xl text-slate-900 text-xs font-semibold outline-none transition-all">
                                <option value="L">Laki-laki (Putra)</option>
                                <option value="P">Perempuan (Putri)</option>
                            </select>
                        </div>

                        <div>
                            <label for="ksbTempatLahir" class="block text-xs font-bold text-slate-700 mb-1">
                                Tempat Lahir <span class="text-slate-400 font-normal text-[10px]">(Opsional)</span>
                            </label>
                            <input type="text" id="ksbTempatLahir" name="tempat_lahir" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-100 rounded-xl text-slate-900 text-xs outline-none transition-all">
                        </div>

                        <div>
                            <label for="ksbTanggalLahir" class="block text-xs font-bold text-slate-700 mb-1">
                                Tanggal Lahir <span class="text-slate-400 font-normal text-[10px]">(Opsional)</span>
                            </label>
                            <input type="date" id="ksbTanggalLahir" name="tanggal_lahir" max="{{ date('Y-m-d') }}" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-100 rounded-xl text-slate-900 text-xs outline-none transition-all">
                        </div>

                        <div>
                            <label for="ksbGolonganDarah" class="block text-xs font-bold text-slate-700 mb-1">
                                Golongan Darah <span class="text-slate-400 font-normal text-[10px]">(Opsional)</span>
                            </label>
                            <select id="ksbGolonganDarah" name="golongan_darah" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-100 rounded-xl text-slate-900 text-xs font-semibold outline-none transition-all">
                                <option value="">- Tidak Tahu -</option>
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="AB">AB</option>
                                <option value="O">O</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Seksi 2: Asrama & Sekolah -->
                <div class="space-y-3 pt-2 border-t border-slate-100">
                    <div class="flex items-center gap-2 pb-1 border-b border-slate-100">
                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Asrama &amp; Sekolah</h4>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                        <!-- Asrama -->
                        <div class="space-y-1">
                            <label class="block text-xs font-semibold text-slate-700 mb-0.5">Asrama / Komplek</label>
                            <select id="ksb_select_asrama" onchange="handleKioskSelectPilihan(this, 'asrama')" class="w-full px-2.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:border-blue-600 focus:ring-2 focus:ring-blue-100 outline-none">
                                <option value="">-- Pilih Asrama --</option>
                                @foreach($asramaList ?? [] as $item)
                                    <option value="{{ $item }}">{{ $item }}</option>
                                @endforeach
                                <option value="__LAINNYA__">Opsi Lainnya (Ketik Baru)...</option>
                            </select>
                            <div id="ksb_custom_box_asrama" class="hidden flex items-center gap-1 pt-1">
                                <input type="text" id="ksb_custom_input_asrama" oninput="syncKioskCustomValue('asrama')" class="flex-1 px-2.5 py-1.5 text-xs bg-white border border-blue-400 rounded-lg focus:ring-2 focus:ring-blue-100 outline-none">
                                <button type="button" onclick="batalKioskCustomOpsi('asrama')" class="p-1.5 text-slate-400 hover:text-rose-600 rounded-md">✕</button>
                            </div>
                            <input type="hidden" name="asrama" id="ksb_final_asrama">
                        </div>

                        <!-- Kamar -->
                        <div class="space-y-1">
                            <label class="block text-xs font-semibold text-slate-700 mb-0.5">Kamar</label>
                            <select id="ksb_select_kamar" onchange="handleKioskSelectPilihan(this, 'kamar')" class="w-full px-2.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:border-blue-600 outline-none">
                                <option value="">-- Pilih Kamar --</option>
                                @foreach($kamarList ?? [] as $item)
                                    <option value="{{ $item }}">{{ $item }}</option>
                                @endforeach
                                <option value="__LAINNYA__">Opsi Lainnya (Ketik Baru)...</option>
                            </select>
                            <div id="ksb_custom_box_kamar" class="hidden flex items-center gap-1 pt-1">
                                <input type="text" id="ksb_custom_input_kamar" oninput="syncKioskCustomValue('kamar')" class="flex-1 px-2.5 py-1.5 text-xs bg-white border border-blue-400 rounded-lg outline-none">
                                <button type="button" onclick="batalKioskCustomOpsi('kamar')" class="p-1.5 text-slate-400 hover:text-rose-600 rounded-md">✕</button>
                            </div>
                            <input type="hidden" name="kamar" id="ksb_final_kamar">
                        </div>

                        <!-- Sekolah -->
                        <div class="space-y-1">
                            <label class="block text-xs font-semibold text-slate-700 mb-0.5">Sekolah / Unit</label>
                            <select id="ksb_select_sekolah" onchange="handleKioskSelectPilihan(this, 'sekolah')" class="w-full px-2.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:border-blue-600 outline-none">
                                <option value="">-- Pilih Sekolah --</option>
                                @foreach($sekolahList ?? [] as $item)
                                    <option value="{{ $item }}">{{ $item }}</option>
                                @endforeach
                                <option value="__LAINNYA__">Opsi Lainnya (Ketik Baru)...</option>
                            </select>
                            <div id="ksb_custom_box_sekolah" class="hidden flex items-center gap-1 pt-1">
                                <input type="text" id="ksb_custom_input_sekolah" oninput="syncKioskCustomValue('sekolah')" class="flex-1 px-2.5 py-1.5 text-xs bg-white border border-blue-400 rounded-lg outline-none">
                                <button type="button" onclick="batalKioskCustomOpsi('sekolah')" class="p-1.5 text-slate-400 hover:text-rose-600 rounded-md">✕</button>
                            </div>
                            <input type="hidden" name="sekolah" id="ksb_final_sekolah">
                        </div>

                        <!-- Kelas -->
                        <div class="space-y-1">
                            <label class="block text-xs font-semibold text-slate-700 mb-0.5">Kelas</label>
                            <select id="ksb_select_kelas" onchange="handleKioskSelectPilihan(this, 'kelas')" class="w-full px-2.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:border-blue-600 outline-none">
                                <option value="">-- Pilih Kelas --</option>
                                @foreach($kelasList ?? [] as $item)
                                    <option value="{{ $item }}">{{ $item }}</option>
                                @endforeach
                                <option value="__LAINNYA__">Opsi Lainnya (Ketik Baru)...</option>
                            </select>
                            <div id="ksb_custom_box_kelas" class="hidden flex items-center gap-1 pt-1">
                                <input type="text" id="ksb_custom_input_kelas" oninput="syncKioskCustomValue('kelas')" class="flex-1 px-2.5 py-1.5 text-xs bg-white border border-blue-400 rounded-lg outline-none">
                                <button type="button" onclick="batalKioskCustomOpsi('kelas')" class="p-1.5 text-slate-400 hover:text-rose-600 rounded-md">✕</button>
                            </div>
                            <input type="hidden" name="kelas" id="ksb_final_kelas">
                        </div>
                    </div>
                </div>

                <!-- Seksi 3: Riwayat Medis -->
                <div class="space-y-3 pt-2 border-t border-slate-100">
                    <div class="flex items-center gap-2 pb-1 border-b border-slate-100">
                        <span class="w-2 h-2 rounded-full bg-amber-600"></span>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Riwayat Medis &amp; Alergi</h4>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="ksbAlergi" class="block text-xs font-semibold text-slate-700 mb-1">Alergi Obat / Makanan</label>
                            <input type="text" id="ksbAlergi" name="alergi" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl outline-none focus:bg-white focus:border-blue-600">
                        </div>

                        <div>
                            <label for="ksbRiwayatPenyakit" class="block text-xs font-semibold text-slate-700 mb-1">Riwayat Penyakit Terdahulu</label>
                            <input type="text" id="ksbRiwayatPenyakit" name="riwayat_penyakit" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl outline-none focus:bg-white focus:border-blue-600">
                        </div>
                    </div>
                </div>

                <!-- Seksi 4: Kontak Wali & Alamat Lengkap -->
                <div class="space-y-3 pt-2 border-t border-slate-100">
                    <div class="flex items-center gap-2 pb-1 border-b border-slate-100">
                        <span class="w-2 h-2 rounded-full bg-purple-600"></span>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Kontak Wali &amp; Alamat</h4>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="ksbNamaAyah" class="block text-xs font-semibold text-slate-700 mb-1">Nama Ayah</label>
                            <input type="text" id="ksbNamaAyah" name="nama_ayah" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl outline-none focus:bg-white focus:border-blue-600">
                        </div>

                        <div>
                            <label for="ksbNamaIbu" class="block text-xs font-semibold text-slate-700 mb-1">Nama Ibu</label>
                            <input type="text" id="ksbNamaIbu" name="nama_ibu" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl outline-none focus:bg-white focus:border-blue-600">
                        </div>

                        <div>
                            <label for="ksbNoHpWali" class="block text-xs font-semibold text-slate-700 mb-1">No. WhatsApp / HP Wali</label>
                            <input type="text" id="ksbNoHpWali" name="no_hp_wali" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl outline-none focus:bg-white focus:border-blue-600">
                        </div>

                        <!-- Alamat Breakdown -->
                        <div class="sm:col-span-3 space-y-2 bg-slate-50/80 p-3 rounded-xl border border-slate-200/80">
                            <label class="block text-xs font-bold text-slate-800">Alamat Lengkap Asal Santri</label>
                            
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-2">
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] text-slate-500 font-medium">Dusun / Jalan / RT-RW</label>
                                    <input type="text" id="ksbAlamat" name="alamat" oninput="updateKsbAlamatLengkap()" class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg outline-none">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-500 font-medium">Desa / Kelurahan</label>
                                    <input type="text" id="ksbKelurahan" name="kelurahan" oninput="updateKsbAlamatLengkap()" class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg outline-none">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-slate-500 font-medium">Kecamatan</label>
                                    <input type="text" id="ksbKecamatan" name="kecamatan" oninput="updateKsbAlamatLengkap()" class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg outline-none">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] text-slate-500 font-medium">Kabupaten / Kota</label>
                                    <input type="text" id="ksbKabupaten" name="kabupaten" oninput="updateKsbAlamatLengkap()" class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg outline-none">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] text-slate-500 font-medium">Provinsi</label>
                                    <input type="text" id="ksbProvinsi" name="provinsi" oninput="updateKsbAlamatLengkap()" class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg outline-none">
                                </div>
                            </div>
                            <div class="text-[11px] text-slate-500 italic pt-1 border-t border-slate-200/60" id="ksbPreviewAlamat">
                                Alamat terkonversi otomatis...
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Seksi 5: Keluhan Sakit -->
                <div class="space-y-2 pt-2 border-t border-slate-100">
                    <label for="ksbKeluhan" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Keluhan Sakit / Alasan Kunjungan <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="ksbKeluhan" name="keluhan_awal" rows="2" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 focus:bg-white focus:border-blue-600 rounded-xl outline-none"></textarea>
                    <p class="text-[11px] text-slate-400 flex items-center gap-1">
                        <i class="bi bi-hospital text-blue-600"></i>
                        <span>Pelayanan mandiri otomatis ke <strong>Poli Rawat Jalan</strong> Poskestren.</span>
                    </p>
                </div>

                <!-- Tombol Aksi Modal Santri -->
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button" onclick="tutupModalPasienBaru()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-all cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitKsb" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs sm:text-sm shadow-lg shadow-emerald-600/25 active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <i class="bi bi-printer-fill"></i>
                        <span>Daftarkan &amp; Cetak Antrean</span>
                    </button>
                </div>
            </form>

            <!-- CONTAINER FORM 2: UMUM -->
            <form id="formKioskAsatidzUmum" onsubmit="submitKioskAsatidzUmum(event)" style="display: none;" class="p-6 space-y-4 overflow-y-auto max-h-[calc(85vh-160px)]">
                <input type="hidden" name="jenis_pasien" value="ASATIDZ_UMUM">
                <input type="hidden" id="kauKategori" name="kategori_pasien" value="UMUM">

                <!-- 1. Nama Lengkap Pasien -->
                <div>
                    <label for="kauNama" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Nama Lengkap Pasien <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="kauNama" name="nama_lengkap" required autocomplete="off" autocapitalize="characters" oninput="this.value = this.value.toUpperCase()" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-blue-600 focus:ring-4 focus:ring-blue-100 rounded-xl text-slate-900 text-sm font-bold uppercase outline-none transition-all shadow-2xs">
                </div>

                <!-- 2. Jenis Kelamin -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Jenis Kelamin <span class="text-rose-500">*</span>
                    </label>
                    <input type="hidden" id="kauJenisKelamin" name="jenis_kelamin" value="L">
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" id="btnKauJkL" onclick="setKauGender('L')" class="py-2.5 px-3 rounded-xl border-2 font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-all shadow-2xs bg-blue-50 border-blue-600 text-blue-800 ring-2 ring-blue-200 cursor-pointer">
                            <i class="bi bi-gender-male text-base text-blue-600"></i>
                            <span>Laki-laki</span>
                        </button>
                        <button type="button" id="btnKauJkP" onclick="setKauGender('P')" class="py-2.5 px-3 rounded-xl border-2 font-semibold text-xs sm:text-sm flex items-center justify-center gap-2 transition-all shadow-2xs bg-white border-slate-200 text-slate-600 hover:text-slate-900 cursor-pointer">
                            <i class="bi bi-gender-female text-base text-pink-500"></i>
                            <span>Perempuan</span>
                        </button>
                    </div>
                </div>

                <!-- 3. No. HP / WhatsApp & Unit Tugas / Lembaga -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="kauNoHp" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            No. HP / WhatsApp <span class="text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <input type="text" id="kauNoHp" name="no_hp" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-blue-600 rounded-xl text-slate-900 text-xs sm:text-sm outline-none transition-all shadow-2xs">
                    </div>

                    <div>
                        <label for="kauUnitTugas" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Unit Tugas / Lembaga <span class="text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <input type="text" id="kauUnitTugas" name="unit_tugas" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-blue-600 rounded-xl text-slate-900 text-xs sm:text-sm outline-none transition-all shadow-2xs">
                    </div>
                </div>

                <!-- 4. Alamat / Domisili Singkat -->
                <div>
                    <label for="kauAlamat" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Alamat / Domisili Singkat <span class="text-slate-400 font-normal">(Opsional)</span>
                    </label>
                    <input type="text" id="kauAlamat" name="alamat" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-blue-600 rounded-xl text-slate-900 text-xs sm:text-sm outline-none transition-all shadow-2xs">
                </div>

                <!-- 5. Keluhan Sakit / Alasan Kunjungan -->
                <div>
                    <label for="kauKeluhan" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        Keluhan Sakit / Alasan Kunjungan <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="kauKeluhan" name="keluhan_awal" rows="3" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-blue-600 rounded-xl text-slate-900 text-xs sm:text-sm outline-none transition-all shadow-2xs"></textarea>
                    <p class="text-[11px] text-slate-400 mt-1 flex items-center gap-1">
                        <i class="bi bi-hospital text-blue-600"></i>
                        <span>Pelayanan mandiri otomatis ke <strong>Poli Rawat Jalan</strong> Poskestren.</span>
                    </p>
                </div>

                <!-- Tombol Aksi Modal Umum -->
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button" onclick="tutupModalPasienBaru()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-all cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitKau" class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs sm:text-sm shadow-lg shadow-emerald-600/25 active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <i class="bi bi-printer-fill"></i>
                        <span>Daftarkan &amp; Cetak Antrean</span>
                    </button>
                </div>
            </form>

        </div>
    </div>


    <!-- ============================================================
         JAVASCRIPT LOGIC & KIOSK ENGINE
         ============================================================ -->
    <script>
    const COLORS = ['#2563eb', '#0284c7', '#0d9488', '#16a34a', '#d97706', '#dc2626', '#9333ea', '#db2777'];

    let searchTimer = null;
    let scannerActive = false;
    let html5QrCode = null;
    let availableCameras = [];
    let currentCameraIndex = 0;
    let selectedSantri = null;
    let currentResults = [];
    let activeResultIndex = -1;

    const $input        = document.getElementById('searchInput');
    const $results      = document.getElementById('resultsArea');
    const $viewMain     = document.getElementById('viewMainChoice');
    const $viewScan     = document.getElementById('viewScanner');
    const $viewManual   = document.getElementById('viewManual');
    const $viewDetail   = document.getElementById('viewSantriDetail');

    function esc(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function toTitleCase(str) {
        if (!str) return '';
        return str.toLowerCase().replace(/(?:^|\s|\/|-)\w/g, function(match) {
            return match.toUpperCase();
        });
    }

    /* ── AUDIO BEEP (Web Audio API - 100% Offline) ── */
    function playBeep(freq = 880, duration = 0.12) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = freq;
            gain.gain.setValueAtTime(0.2, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + duration);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + duration);
        } catch(e) {}
    }

    /* ── DIGITAL CLOCK REALTIME & HARI TANGGAL ── */
    function updateRealtimeClockAndDate() {
        const clockEl = document.getElementById('kioskRealtimeClock');
        const dateEl = document.getElementById('kioskRealtimeDate');
        const now = new Date();

        if (clockEl) {
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            clockEl.textContent = `${hours}:${minutes}:${seconds} WIB`;
        }

        if (dateEl) {
            const days = ['Ahad', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const dayName = days[now.getDay()];
            const dayNum = now.getDate();
            const monthName = months[now.getMonth()];
            const year = now.getFullYear();
            dateEl.textContent = `${dayName}, ${dayNum} ${monthName} ${year}`;
        }
    }
    updateRealtimeClockAndDate();
    setInterval(updateRealtimeClockAndDate, 1000);

    /* ── NAVIGASI MENU KIOSK ── */
    function pilihMenuKiosk(mode) {
        playBeep(880, 0.08);
        $viewMain.style.display = 'none';
        $viewScan.style.display = 'none';
        $viewManual.style.display = 'none';
        $viewDetail.style.display = 'none';

        if (mode === 'scan') {
            $viewScan.style.display = 'block';
            startScanner();
        } else if (mode === 'manual') {
            $viewManual.style.display = 'block';
            stopScanner();
            setTimeout(() => $input && $input.focus(), 100);
        } else if (mode === 'baru') {
            $viewMain.style.display = 'block';
            stopScanner();
            bukaModalSantriBaru();
        }
    }

    function kembaliKeMenuUtama() {
        playBeep(660, 0.08);
        stopScanner();
        $viewScan.style.display = 'none';
        $viewManual.style.display = 'none';
        $viewDetail.style.display = 'none';
        $viewMain.style.display = 'block';
        selectedSantri = null;
        currentResults = [];
        activeResultIndex = -1;
        if ($input) $input.value = '';
        if ($results) $results.innerHTML = '';
    }

    /* ── SEARCH LIVE SANTRI ── */
    if ($input) {
        $input.addEventListener('input', () => {
            clearTimeout(searchTimer);
            activeResultIndex = 0;
            const q = $input.value.trim();
            if (q.length < 1) { 
                $results.innerHTML = '';
                currentResults = [];
                activeResultIndex = -1;
                return; 
            }
            searchTimer = setTimeout(doSearch, 260);
        });

        $input.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown') {
                if (!currentResults || currentResults.length === 0) return;
                e.preventDefault();
                activeResultIndex = (activeResultIndex + 1) % currentResults.length;
                updateHighlight();
                return;
            }

            if (e.key === 'ArrowUp') {
                if (!currentResults || currentResults.length === 0) return;
                e.preventDefault();
                activeResultIndex = (activeResultIndex - 1 + currentResults.length) % currentResults.length;
                updateHighlight();
                return;
            }

            if (e.key === 'Enter') {
                e.preventDefault();
                if (currentResults && currentResults.length > 0 && activeResultIndex >= 0 && activeResultIndex < currentResults.length) {
                    pilihSantri(currentResults[activeResultIndex]);
                    return;
                }
                clearTimeout(searchTimer);
                doSearch();
                return;
            }

            if (e.key === 'Escape') {
                e.preventDefault();
                kembaliKeMenuUtama();
                return;
            }
        });
    }

    function doSearch() {
        const q = $input.value.trim();
        if (q.length < 1) {
            $results.innerHTML = '';
            currentResults = [];
            activeResultIndex = -1;
            return;
        }

        $results.innerHTML = `
            <div class="text-center py-5 text-slate-500">
                <div class="inline-block animate-spin w-5 h-5 border-2 border-blue-600 border-t-transparent rounded-full mb-1.5"></div>
                <div class="text-xs font-semibold">Mencari santri...</div>
            </div>`;

        fetch('{{ route("kiosk.search") }}?q=' + encodeURIComponent(q))
            .then(r => r.json())
            .then(data => {
                renderResults(data);
                const cleanInput = q.replace(/^nis[-_:\s]*/i, '');
                if (data && data.length === 1 && (cleanInput === String(data[0].no_induk) || cleanInput === String(data[0].id_santri))) {
                    playBeep(920, 0.15);
                    bukaDataGeneral(data[0]);
                }
            })
            .catch(() => {
                $results.innerHTML = `
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-center text-rose-700 text-xs font-semibold">
                        <i class="bi bi-wifi-off text-sm me-1"></i> Tidak dapat terhubung ke server pendaftaran.
                    </div>`;
            });
    }

    function renderResults(list) {
        currentResults = list || [];
        activeResultIndex = currentResults.length > 0 ? 0 : -1;

        if (!list || !list.length) {
            const query = $input ? esc($input.value.trim()) : '';
            $results.innerHTML = `
                <div class="p-5 text-center rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="text-sm font-bold text-slate-900 mb-0.5">Data Santri Tidak Ditemukan</div>
                    <div class="text-xs text-slate-500">
                        ${query ? `Pencarian "<strong>${query}</strong>" tidak menemukan santri yang cocok.` : 'Tidak ada data santri yang cocok.'}
                    </div>
                </div>`;
            return;
        }

        $results.innerHTML = list.map((s, i) => {
            const initial = (s.nama || '?').charAt(0).toUpperCase();
            const color = COLORS[i % COLORS.length];
            const nis = s.no_induk ? `NIS: <b class="text-blue-600 font-mono">${esc(s.no_induk)}</b>` : `<span class="font-semibold text-slate-600">${esc(s.nis_label || (s.tipe_pasien === 'UMUM' ? 'Pasien Umum' : 'Belum ada NIS'))}</span>`;
            const asrama = s.asrama ? ` &bull; Asrama ${esc(s.asrama)}` : '';
            const isActive = (i === activeResultIndex);

            return `
            <div id="kioskResultItem-${i}" 
                 data-index="${i}"
                 class="kiosk-result-item border rounded-xl p-3 flex items-center gap-3 cursor-pointer transition-all shadow-2xs group ${isActive ? 'bg-blue-50/90 border-blue-600 ring-2 ring-blue-500/20 shadow-md scale-[1.01]' : 'bg-white border-slate-200 hover:bg-slate-50 hover:border-blue-400'}" 
                 onmouseenter="setActiveIndex(${i})"
                 onclick='pilihSantri(${JSON.stringify(s).replace(/'/g, "&#39;")})'>
                <div class="w-10 h-10 rounded-xl text-white font-extrabold text-sm flex items-center justify-center shrink-0 shadow-sm" style="background:${color};">
                    ${initial}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-xs sm:text-sm font-bold text-slate-900 group-hover:text-blue-600 transition-colors truncate">
                        ${esc(s.nama)}
                    </div>
                    <div class="text-[11px] text-slate-500 mt-0.5 truncate">
                        ${nis}${asrama}
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border uppercase shrink-0 ${s.status === 'AKTIF' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200'}">
                    ${esc(s.status)}
                </span>
                <i class="bi bi-chevron-right text-slate-400 group-hover:text-blue-600 text-sm transition-colors"></i>
            </div>`;
        }).join('');
    }

    function setActiveIndex(index) {
        if (!currentResults || currentResults.length === 0) return;
        if (index >= 0 && index < currentResults.length) {
            activeResultIndex = index;
            updateHighlight();
        }
    }

    function updateHighlight() {
        const items = $results.querySelectorAll('.kiosk-result-item');
        items.forEach((item, idx) => {
            if (idx === activeResultIndex) {
                item.className = 'kiosk-result-item border-2 rounded-xl p-3 flex items-center gap-3 cursor-pointer transition-all shadow-md group bg-blue-50/90 border-blue-600 ring-2 ring-blue-500/20 scale-[1.01]';
                item.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            } else {
                item.className = 'kiosk-result-item border rounded-xl p-3 flex items-center gap-3 cursor-pointer transition-all shadow-2xs group bg-white border-slate-200 hover:bg-slate-50 hover:border-blue-400';
            }
        });
    }

    function pilihSantri(s) {
        playBeep(750, 0.1);
        bukaDataGeneral(s);
    }

    /* ── BUKA DETAIL GENERAL SANTRI & FORM KELUHAN ── */
    function bukaDataGeneral(s) {
        selectedSantri = s;
        stopScanner();

        $viewMain.style.display = 'none';
        $viewScan.style.display = 'none';
        $viewManual.style.display = 'none';
        $viewDetail.style.display = 'block';

        const initial = (s.nama || '?').charAt(0).toUpperCase();
        const color = COLORS[Math.abs(s.nama.split('').reduce((acc, char) => acc + char.charCodeAt(0), 0)) % COLORS.length];

        document.getElementById('dAvatar').textContent = initial;
        document.getElementById('dAvatar').style.backgroundColor = color;
        document.getElementById('dNama').textContent = s.nama || '-';
        document.getElementById('dNIS').textContent = s.nis_label || s.no_induk || (s.tipe_pasien === 'UMUM' ? 'Pasien Umum' : 'Belum ada NIS');
        document.getElementById('dRM').textContent = s.no_rm || '-';

        const $dStatus = document.getElementById('dStatus');
        $dStatus.textContent = s.status || 'AKTIF';
        if (s.status === 'AKTIF') {
            $dStatus.className = 'px-2 py-0.5 rounded-full font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase';
        } else {
            $dStatus.className = 'px-2 py-0.5 rounded-full font-bold bg-amber-50 text-amber-700 border border-amber-200 uppercase';
        }

        const asramaText = s.asrama ? String(s.asrama).toUpperCase() : '';
        const kamarText = s.kamar ? toTitleCase(s.kamar) : '';
        document.getElementById('dAsrama').textContent = asramaText ? 
            (asramaText + (kamarText ? ` (Kamar ${kamarText})` : '')) : '-';

        const inputKeluhan = document.getElementById('inputKeluhanPeriksa');
        if (inputKeluhan) {
            inputKeluhan.value = '';
            setTimeout(() => inputKeluhan.focus(), 150);
        }
    }

    /* ── PROSES DAFTAR PERIKSA SANTRI YANG SUDAH TERDAFTAR ── */
    function prosesDaftarPeriksa() {
        if (!selectedSantri) return;

        if (selectedSantri.status !== 'AKTIF') {
            Swal.fire({
                customClass: { popup: 'kiosk-modern-popup' },
                icon: 'warning',
                title: 'Status Santri Tidak Aktif',
                text: 'Status santri tidak aktif (Alumni/Keluar). Silakan hubungi petugas loket.',
                confirmButtonColor: '#2563eb'
            });
            return;
        }

        const keluhanInput = document.getElementById('inputKeluhanPeriksa');
        const keluhan = keluhanInput ? keluhanInput.value.trim() : '';

        const btnDaftar = document.getElementById('btnKonfirmasiDaftar');
        if (btnDaftar) {
            btnDaftar.disabled = true;
            btnDaftar.innerHTML = '<span class="inline-block animate-spin w-4 h-4 border-2 border-white border-t-transparent rounded-full me-2"></span> Menerbitkan antrean...';
        }

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        fetch('{{ route("kiosk.register") }}', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                id_santri: selectedSantri.id_santri,
                keluhan_awal: keluhan || 'Pemeriksaan Rawat Jalan',
                jenis_pelayanan: 'RAWAT_JALAN'
            })
        })
        .then(r => r.json())
        .then(resData => {
            if (btnDaftar) {
                btnDaftar.disabled = false;
                btnDaftar.innerHTML = '<i class="bi bi-printer-fill text-lg"></i> <span>Ambil Nomor Antrean (Rawat Jalan)</span>';
            }

            if (resData.status) {
                playBeep(1046, 0.25);

                let timerInterval;
                Swal.fire({
                    customClass: { popup: 'kiosk-modern-popup' },
                    title: '🎉 Pendaftaran Berhasil!',
                    html: `
                        <div class="p-4 my-2 rounded-2xl bg-blue-50 border-2 border-dashed border-blue-400 text-center">
                            <div style="font-size:11px; text-transform:uppercase; letter-spacing:.1em; color:#64748b; font-weight:700;">Nomor Antrean Anda</div>
                            <div style="font-size:46px; font-weight:900; font-family:monospace; color:#1d4ed8; line-height:1.1; margin:6px 0;">${esc(resData.nomor_antrean_label || resData.nomor_antrean)}</div>
                            <div style="font-size:15px; font-weight:800; color:#0f172a;">${esc(selectedSantri.nama)}</div>
                            <div style="font-size:12px; color:#64748b; margin-top:2px;">Poli: <b class="text-blue-700">Rawat Jalan</b> &bull; Reg: ${esc(resData.no_pendaftaran)}</div>
                        </div>
                        <p style="font-size:12px; color:#475569; margin-top:10px;">
                            Silakan menuju ruang tunggu Poskestren dan tunggu panggilan petugas.
                        </p>
                        <div class="mt-3 pt-3 border-t border-slate-200 text-xs text-slate-500">
                            Kembali ke menu awal dalam <b id="kioskCountdown" class="text-blue-600 font-mono font-bold">5</b> detik...
                        </div>
                    `,
                    timer: 5000,
                    timerProgressBar: true,
                    showCancelButton: true,
                    confirmButtonText: '<i class="bi bi-printer me-1"></i> Cetak Tiket',
                    cancelButtonText: '<i class="bi bi-check-lg me-1"></i> Selesai',
                    confirmButtonColor: '#2563eb',
                    cancelButtonColor: '#64748b',
                    didOpen: () => {
                        const b = document.getElementById('kioskCountdown');
                        timerInterval = setInterval(() => {
                            if (b && Swal.getTimerLeft) {
                                const left = Math.ceil(Swal.getTimerLeft() / 1000);
                                b.textContent = left > 0 ? left : 0;
                            }
                        }, 200);
                    },
                    willClose: () => {
                        clearInterval(timerInterval);
                    }
                }).then((ticketAction) => {
                    if (ticketAction.isConfirmed && resData.id_pendaftaran) {
                        window.open("{{ url('/kiosk/cetak') }}/" + encodeURIComponent(resData.id_pendaftaran), '_blank');
                    }
                    kembaliKeMenuUtama();
                });
            } else {
                Swal.fire({
                    customClass: { popup: 'kiosk-modern-popup' },
                    icon: 'warning',
                    title: 'Pendaftaran Gagal',
                    text: resData.message || 'Terjadi kendala pada sistem antrean.',
                    confirmButtonColor: '#2563eb'
                });
            }
        })
        .catch(() => {
            if (btnDaftar) {
                btnDaftar.disabled = false;
                btnDaftar.innerHTML = '<i class="bi bi-printer-fill text-lg"></i> <span>Ambil Nomor Antrean (Rawat Jalan)</span>';
            }
            Swal.fire({
                customClass: { popup: 'kiosk-modern-popup' },
                icon: 'error',
                title: 'Koneksi Terganggu',
                text: 'Tidak dapat menghubungi server pendaftaran.',
                confirmButtonColor: '#2563eb'
            });
        });
    }

    /* ── CAMERA SCANNER ENGINE ── */
    async function startScanner() {
        if (scannerActive) return;

        const readerEl = document.getElementById('scannerReader');
        const hudEl = document.querySelector('.scanner-hud-overlay');
        if (!readerEl) return;

        if (hudEl) hudEl.style.display = 'none';
        readerEl.innerHTML = `
            <div class="p-6 text-center text-slate-300 flex flex-col items-center justify-center h-full w-full">
                <div class="inline-block animate-spin w-7 h-7 border-2 border-blue-400 border-t-transparent rounded-full mb-3"></div>
                <div class="text-sm font-semibold text-white">Mengaktifkan kamera...</div>
                <div class="text-xs text-slate-400 mt-1">Izinkan akses kamera jika browser meminta izin.</div>
            </div>`;

        const isLocalhost = location.hostname === 'localhost' || location.hostname === '127.0.0.1';
        if (!window.isSecureContext && !isLocalhost) {
            showCameraErrorUI({
                message: 'Akses webcam dibatasi pada protokol non-HTTPS. Silakan akses melalui localhost atau gunakan Ketik Manual.'
            });
            return;
        }

        if (typeof Html5Qrcode === 'undefined') {
            showCameraErrorUI({
                message: 'Pustaka pemindai kamera belum terunduh sempurna. Periksa koneksi internet.'
            });
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showCameraErrorUI({
                message: 'Browser pada perangkat ini tidak mendukung akses kamera secara langsung.'
            });
            return;
        }

        try {
            if (!html5QrCode) {
                html5QrCode = new Html5Qrcode("scannerReader");
            }

            try {
                availableCameras = await Html5Qrcode.getCameras();
            } catch (e) {
                availableCameras = [];
            }

            const btnSwitch = document.getElementById('btnSwitchCam');
            if (btnSwitch) {
                btnSwitch.style.display = (availableCameras.length > 1) ? 'inline-flex' : 'none';
            }

            const scanConfig = {
                fps: 25,
                qrbox: function(w, h) {
                    return {
                        width: Math.max(160, Math.floor(w * 0.72)),
                        height: Math.max(100, Math.floor(h * 0.72))
                    };
                },
                aspectRatio: 16 / 9,
                videoConstraints: {
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                    focusMode: "continuous",
                    advanced: [{ focusMode: "continuous" }]
                }
            };

            let started = false;
            let lastErr = null;

            if (availableCameras.length > 0) {
                if (currentCameraIndex >= availableCameras.length) currentCameraIndex = 0;
                try {
                    await html5QrCode.start(availableCameras[currentCameraIndex].id, scanConfig, onQrCodeDetected, () => {});
                    started = true;
                } catch (e) {
                    lastErr = e;
                }
            }

            if (!started) {
                try {
                    await html5QrCode.start({ facingMode: "environment" }, scanConfig, onQrCodeDetected, () => {});
                    started = true;
                } catch (e1) {
                    try {
                        await html5QrCode.start({ facingMode: "user" }, scanConfig, onQrCodeDetected, () => {});
                        started = true;
                    } catch (e2) {
                        lastErr = e2;
                    }
                }
            }

            if (started) {
                scannerActive = true;
                if (hudEl) hudEl.style.display = 'block';
                initCameraAutofocus('scannerReader', 'kioskAutofocusBox');
            } else {
                throw lastErr || new Error("Tidak dapat menyalakan kamera.");
            }

        } catch (err) {
            console.warn("Camera start exception:", err);
            scannerActive = false;
            showCameraErrorUI(err);
        }
    }

    function showCameraErrorUI(err) {
        const readerEl = document.getElementById('scannerReader');
        const hudEl = document.querySelector('.scanner-hud-overlay');
        if (hudEl) hudEl.style.display = 'none';
        if (!readerEl) return;

        let errorMsg = 'Pastikan kamera diizinkan di browser Anda. Anda tetap dapat menggunakan fitur Ketik Manual.';
        if (err && err.message) {
            errorMsg = err.message;
        }

        readerEl.innerHTML = `
            <div class="p-6 text-center text-slate-200 flex flex-col items-center justify-center h-full w-full">
                <div class="w-12 h-12 rounded-2xl bg-amber-500/20 text-amber-400 border border-amber-500/30 flex items-center justify-center mb-3">
                    <i class="bi bi-camera-video-off text-2xl"></i>
                </div>
                <div class="font-bold text-sm text-white mb-1">Kamera Tidak Aktif</div>
                <div class="text-xs text-slate-400 max-w-sm mx-auto leading-relaxed mb-4">
                    ${errorMsg}
                </div>
                <button type="button" 
                        onclick="pilihMenuKiosk('manual')" 
                        class="min-h-[42px] inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-md transition-all cursor-pointer">
                    <i class="bi bi-keyboard text-sm"></i> Gunakan Ketik Manual
                </button>
            </div>`;
    }

    let autofocusIntervalTimer = null;

    async function initCameraAutofocus(containerId, boxId) {
        setTimeout(async () => {
            await applyTrackContinuousFocus(containerId);
        }, 300);

        clearInterval(autofocusIntervalTimer);
        autofocusIntervalTimer = setInterval(() => {
            if (scannerActive) {
                triggerCameraAutofocus(false);
            }
        }, 6000);
    }

    async function applyTrackContinuousFocus(containerId) {
        try {
            const video = document.querySelector(`#${containerId} video`);
            if (!video || !video.srcObject) return;
            const track = video.srcObject.getVideoTracks()[0];
            if (!track) return;

            const capabilities = track.getCapabilities ? track.getCapabilities() : {};
            const constraints = {};
            if (capabilities.focusMode && capabilities.focusMode.includes('continuous')) {
                constraints.advanced = [{ focusMode: 'continuous' }];
            }
            if (Object.keys(constraints).length > 0) {
                await track.applyConstraints(constraints);
            }
        } catch(e) {}
    }

    async function triggerCameraAutofocus(userInitiated = false) {
        if (userInitiated) {
            pulseAutofocusBox('kioskAutofocusBox');
            playBeep(950, 0.08);
        }
        try {
            const video = document.querySelector('#scannerReader video');
            if (!video || !video.srcObject) return;
            const track = video.srcObject.getVideoTracks()[0];
            if (!track) return;

            const capabilities = track.getCapabilities ? track.getCapabilities() : {};
            if (capabilities.focusMode && capabilities.focusMode.includes('single-shot')) {
                await track.applyConstraints({ advanced: [{ focusMode: 'single-shot' }] });
            }
        } catch(e) {}
    }

    function pulseAutofocusBox(boxId) {
        const box = document.getElementById(boxId);
        if (!box) return;
        box.classList.remove('pulsing');
        void box.offsetWidth;
        box.classList.add('pulsing');
        setTimeout(() => {
            box.classList.remove('pulsing');
        }, 800);
    }

    async function stopScanner() {
        if (autofocusIntervalTimer) {
            clearInterval(autofocusIntervalTimer);
            autofocusIntervalTimer = null;
        }
        if (!scannerActive || !html5QrCode) return;
        try {
            await html5QrCode.stop();
        } catch(e) {}
        finally {
            scannerActive = false;
            const hudEl = document.querySelector('.scanner-hud-overlay');
            if (hudEl) hudEl.style.display = 'none';
        }
    }

    async function switchCamera() {
        if (availableCameras.length < 2) return;
        currentCameraIndex = (currentCameraIndex + 1) % availableCameras.length;
        await stopScanner();
        startScanner();
    }

    function onQrCodeDetected(decodedText) {
        playBeep(1200, 0.1);
        stopScanner();

        const cleanVal = decodedText.trim().replace(/^NIS[-_:\s]*/i, '');

        Swal.fire({
            customClass: { popup: 'kiosk-modern-popup' },
            title: 'Memverifikasi Kartu...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        fetch('{{ route("kiosk.search") }}?q=' + encodeURIComponent(cleanVal))
            .then(r => r.json())
            .then(data => {
                Swal.close();
                if (data && data.length >= 1) {
                    const firstSantri = data[0];
                    if (firstSantri.status !== 'AKTIF') {
                        playBeep(440, 0.3);
                        Swal.fire({
                            customClass: { popup: 'kiosk-modern-popup' },
                            icon: 'warning',
                            title: 'Status Santri Tidak Aktif',
                            text: 'Status santri tidak aktif (Alumni/Keluar). Silakan hubungi petugas loket.',
                            confirmButtonColor: '#2563eb'
                        });
                        kembaliKeMenuUtama();
                        return;
                    }
                    playBeep(1000, 0.15);
                    bukaDataGeneral(firstSantri);
                } else {
                    Swal.fire({
                        customClass: { popup: 'kiosk-modern-popup' },
                        icon: 'warning',
                        title: 'Kartu Tidak Dikenali',
                        text: 'Kode ' + cleanVal + ' tidak cocok dengan data santri terdaftar.',
                        confirmButtonColor: '#2563eb'
                    }).then(() => kembaliKeMenuUtama());
                }
            })
            .catch(() => {
                Swal.close();
                Swal.fire({
                    customClass: { popup: 'kiosk-modern-popup' },
                    icon: 'error',
                    title: 'Verifikasi Gagal',
                    text: 'Tidak dapat memverifikasi QR code kartu.',
                    confirmButtonColor: '#2563eb'
                }).then(() => kembaliKeMenuUtama());
            });
    }

    /* ── MODAL PENDAFTARAN PASIEN BARU (SANTRI BARU & ASATIDZ / UMUM) ── */
    function bukaModalPasienBaru(defaultTab = 'santri') {
        const modal = document.getElementById('modalPasienBaru');
        if (!modal) return;
        if (scannerActive) stopScanner();
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        switchKioskPasienBaruMode(defaultTab);
    }

    function tutupModalPasienBaru() {
        const modal = document.getElementById('modalPasienBaru');
        if (!modal) return;
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }

    /* Backward compatibility aliases */
    function bukaModalSantriBaru() {
        bukaModalPasienBaru('santri');
    }
    function tutupModalSantriBaru() {
        tutupModalPasienBaru();
    }

    function switchKioskPasienBaruMode(mode) {
        const tabSantri = document.getElementById('kioskTabBtnSantri');
        const tabUmum = document.getElementById('kioskTabBtnUmum');
        const formSantri = document.getElementById('formKioskSantriBaru');
        const formUmum = document.getElementById('formKioskAsatidzUmum');

        if (mode === 'santri') {
            if (formSantri) formSantri.style.display = 'block';
            if (formUmum) formUmum.style.display = 'none';

            if (tabSantri) {
                tabSantri.className = 'py-2.5 px-3 rounded-xl font-black text-xs sm:text-sm flex items-center justify-center gap-2 transition-all bg-white text-emerald-700 shadow-sm border border-slate-200/80 cursor-pointer';
            }
            if (tabUmum) {
                tabUmum.className = 'py-2.5 px-3 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-all text-slate-600 hover:text-slate-900 cursor-pointer';
            }
            setTimeout(() => {
                const el = document.getElementById('ksbNama');
                if (el) el.focus();
            }, 80);
        } else {
            if (formSantri) formSantri.style.display = 'none';
            if (formUmum) formUmum.style.display = 'block';

            if (tabUmum) {
                tabUmum.className = 'py-2.5 px-3 rounded-xl font-black text-xs sm:text-sm flex items-center justify-center gap-2 transition-all bg-white text-emerald-700 shadow-sm border border-slate-200/80 cursor-pointer';
            }
            if (tabSantri) {
                tabSantri.className = 'py-2.5 px-3 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-all text-slate-600 hover:text-slate-900 cursor-pointer';
            }
            setTimeout(() => {
                const el = document.getElementById('kauNama');
                if (el) el.focus();
            }, 80);
        }
    }

    /* ── FORM 1: SANTRI BARU HELPERS ── */
    function handleKioskSelectPilihan(selectEl, fieldName) {
        const customBox = document.getElementById('ksb_custom_box_' + fieldName);
        const customInput = document.getElementById('ksb_custom_input_' + fieldName);
        const finalInput = document.getElementById('ksb_final_' + fieldName);

        if (selectEl.value === '__LAINNYA__') {
            if (customBox) customBox.classList.remove('hidden');
            if (customInput) {
                customInput.focus();
                if (finalInput) finalInput.value = customInput.value.trim();
            }
        } else {
            if (customBox) customBox.classList.add('hidden');
            if (customInput) customInput.value = '';
            if (finalInput) finalInput.value = selectEl.value;
        }
    }

    function syncKioskCustomValue(fieldName) {
        const customInput = document.getElementById('ksb_custom_input_' + fieldName);
        const finalInput = document.getElementById('ksb_final_' + fieldName);
        if (finalInput && customInput) {
            finalInput.value = customInput.value.trim();
        }
    }

    function batalKioskCustomOpsi(fieldName) {
        const selectEl = document.getElementById('ksb_select_' + fieldName);
        const customBox = document.getElementById('ksb_custom_box_' + fieldName);
        const customInput = document.getElementById('ksb_custom_input_' + fieldName);
        const finalInput = document.getElementById('ksb_final_' + fieldName);

        if (selectEl) selectEl.value = '';
        if (customBox) customBox.classList.add('hidden');
        if (customInput) customInput.value = '';
        if (finalInput) finalInput.value = '';
    }

    function updateKsbAlamatLengkap() {
        const jalan = document.getElementById('ksbAlamat')?.value.trim() || '';
        const desa = document.getElementById('ksbKelurahan')?.value.trim() || '';
        const kec = document.getElementById('ksbKecamatan')?.value.trim() || '';
        const kab = document.getElementById('ksbKabupaten')?.value.trim() || '';
        const prov = document.getElementById('ksbProvinsi')?.value.trim() || '';

        const parts = [];
        if (jalan) parts.push(jalan);
        if (desa) parts.push('Desa/Kel. ' + desa);
        if (kec) parts.push('Kec. ' + kec);
        if (kab) parts.push('Kab/Kota ' + kab);
        if (prov) parts.push('Prov. ' + prov);

        const preview = document.getElementById('ksbPreviewAlamat');
        if (preview) {
            preview.textContent = parts.length > 0 ? parts.join(', ') : 'Alamat terkonversi otomatis...';
        }
    }

    /* ── FORM 2: ASATIDZ / UMUM HELPERS ── */
    function setKategoriAsatidzUmum(kategori) {
        const hiddenInput = document.getElementById('kauKategori');
        if (hiddenInput) hiddenInput.value = kategori;

        const btnAsatidz = document.getElementById('btnKatAsatidz');
        const btnPengurus = document.getElementById('btnKatPengurus');
        const btnUmum = document.getElementById('btnKatUmum');

        const activeCls = 'py-2.5 px-3 rounded-xl border-2 font-bold text-xs flex items-center justify-center gap-1.5 transition-all bg-emerald-50 border-emerald-600 text-emerald-800 ring-2 ring-emerald-200 cursor-pointer';
        const inactiveCls = 'py-2.5 px-3 rounded-xl border-2 font-semibold text-xs flex items-center justify-center gap-1.5 transition-all bg-white border-slate-200 text-slate-600 hover:text-slate-900 cursor-pointer';

        if (btnAsatidz) btnAsatidz.className = (kategori === 'ASATIDZ / GURU') ? activeCls : inactiveCls;
        if (btnPengurus) btnPengurus.className = (kategori === 'PENGURUS / STAF') ? activeCls : inactiveCls;
        if (btnUmum) btnUmum.className = (kategori === 'MASYARAKAT UMUM') ? activeCls : inactiveCls;
    }

    function setKauGender(jk) {
        const hidden = document.getElementById('kauJenisKelamin');
        if (hidden) hidden.value = jk;

        const btnL = document.getElementById('btnKauJkL');
        const btnP = document.getElementById('btnKauJkP');

        if (jk === 'L') {
            if (btnL) btnL.className = 'py-2.5 px-3 rounded-xl border-2 font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-all shadow-2xs bg-blue-50 border-blue-600 text-blue-800 ring-2 ring-blue-200 cursor-pointer';
            if (btnP) btnP.className = 'py-2.5 px-3 rounded-xl border-2 font-semibold text-xs sm:text-sm flex items-center justify-center gap-2 transition-all shadow-2xs bg-white border-slate-200 text-slate-600 hover:text-slate-900 cursor-pointer';
        } else {
            if (btnP) btnP.className = 'py-2.5 px-3 rounded-xl border-2 font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-all shadow-2xs bg-pink-50 border-pink-500 text-pink-800 ring-2 ring-pink-200 cursor-pointer';
            if (btnL) btnL.className = 'py-2.5 px-3 rounded-xl border-2 font-semibold text-xs sm:text-sm flex items-center justify-center gap-2 transition-all shadow-2xs bg-white border-slate-200 text-slate-600 hover:text-slate-900 cursor-pointer';
        }
    }

    /* ── SUBMIT SANTRI BARU ── */
    function submitKioskSantriBaru(e) {
        e.preventDefault();
        const btnSubmit = document.getElementById('btnSubmitKsb');
        const namaVal = document.getElementById('ksbNama')?.value.trim();
        const keluhanVal = document.getElementById('ksbKeluhan')?.value.trim();

        if (!namaVal) {
            Swal.fire({
                customClass: { popup: 'kiosk-modern-popup' },
                icon: 'warning',
                title: 'Nama Santri Wajib Diisi',
                text: 'Silakan isi nama lengkap santri.',
                confirmButtonColor: '#2563eb'
            });
            return;
        }

        if (!keluhanVal) {
            Swal.fire({
                customClass: { popup: 'kiosk-modern-popup' },
                icon: 'warning',
                title: 'Keluhan Wajib Diisi',
                text: 'Silakan tuliskan keluhan atau gejala sakit yang dirasakan santri.',
                confirmButtonColor: '#2563eb'
            });
            return;
        }

        // Pastikan sinkronisasi custom value
        ['asrama', 'kamar', 'sekolah', 'kelas'].forEach(f => syncKioskCustomValue(f));

        btnSubmit.disabled = true;
        const origBtnHtml = btnSubmit.innerHTML;
        btnSubmit.innerHTML = '<span class="inline-block animate-spin w-4 h-4 border-2 border-white border-t-transparent rounded-full me-2"></span> Memproses...';

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const payload = {
            jenis_pasien: 'SANTRI_BARU',
            nama_lengkap: namaVal,
            nis: document.getElementById('ksbNis')?.value.trim() || null,
            jenis_kelamin: document.getElementById('ksbJenisKelamin')?.value || 'L',
            tempat_lahir: document.getElementById('ksbTempatLahir')?.value.trim() || null,
            tanggal_lahir: document.getElementById('ksbTanggalLahir')?.value || null,
            asrama: document.getElementById('ksb_final_asrama')?.value.trim() || null,
            kamar: document.getElementById('ksb_final_kamar')?.value.trim() || null,
            sekolah: document.getElementById('ksb_final_sekolah')?.value.trim() || null,
            kelas: document.getElementById('ksb_final_kelas')?.value.trim() || null,
            alergi: document.getElementById('ksbAlergi')?.value.trim() || null,
            riwayat_penyakit: document.getElementById('ksbRiwayatPenyakit')?.value.trim() || null,
            nama_wali: document.getElementById('ksbNamaWali')?.value.trim() || null,
            no_hp_wali: document.getElementById('ksbNoHpWali')?.value.trim() || null,
            alamat: document.getElementById('ksbAlamat')?.value.trim() || null,
            kelurahan: document.getElementById('ksbKelurahan')?.value.trim() || null,
            kecamatan: document.getElementById('ksbKecamatan')?.value.trim() || null,
            kabupaten: document.getElementById('ksbKabupaten')?.value.trim() || null,
            provinsi: document.getElementById('ksbProvinsi')?.value.trim() || null,
            poli: 'Rawat Jalan',
            keluhan_awal: keluhanVal
        };

        fetch('{{ route("kiosk.register_baru") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(r => r.json().then(data => ({ status: r.status, ok: r.ok, body: data })))
        .then(res => {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = origBtnHtml;
            handlePendaftaranBaruSuccess(res, 'formKioskSantriBaru');
        })
        .catch(() => {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = origBtnHtml;
            Swal.fire({
                customClass: { popup: 'kiosk-modern-popup' },
                icon: 'error',
                title: 'Koneksi Terganggu',
                text: 'Tidak dapat menghubungi server pendaftaran.',
                confirmButtonColor: '#2563eb'
            });
        });
    }

    /* ── SUBMIT ASATIDZ / UMUM ── */
    function submitKioskAsatidzUmum(e) {
        e.preventDefault();
        const btnSubmit = document.getElementById('btnSubmitKau');
        const namaVal = document.getElementById('kauNama')?.value.trim();
        const keluhanVal = document.getElementById('kauKeluhan')?.value.trim();

        if (!namaVal) {
            Swal.fire({
                customClass: { popup: 'kiosk-modern-popup' },
                icon: 'warning',
                title: 'Nama Lengkap Wajib Diisi',
                text: 'Silakan isi nama pasien.',
                confirmButtonColor: '#2563eb'
            });
            return;
        }

        if (!keluhanVal) {
            Swal.fire({
                customClass: { popup: 'kiosk-modern-popup' },
                icon: 'warning',
                title: 'Keluhan Wajib Diisi',
                text: 'Silakan tuliskan keluhan atau gejala sakit yang dirasakan.',
                confirmButtonColor: '#2563eb'
            });
            return;
        }

        btnSubmit.disabled = true;
        const origBtnHtml = btnSubmit.innerHTML;
        btnSubmit.innerHTML = '<span class="inline-block animate-spin w-4 h-4 border-2 border-white border-t-transparent rounded-full me-2"></span> Memproses...';

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const payload = {
            jenis_pasien: 'ASATIDZ_UMUM',
            kategori_pasien: document.getElementById('kauKategori')?.value || 'ASATIDZ / GURU',
            nama_lengkap: namaVal,
            jenis_kelamin: document.getElementById('kauJenisKelamin')?.value || 'L',
            no_hp: document.getElementById('kauNoHp')?.value.trim() || null,
            unit_tugas: document.getElementById('kauUnitTugas')?.value.trim() || null,
            alamat: document.getElementById('kauAlamat')?.value.trim() || null,
            poli: 'Rawat Jalan',
            keluhan_awal: keluhanVal
        };

        fetch('{{ route("kiosk.register_baru") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(r => r.json().then(data => ({ status: r.status, ok: r.ok, body: data })))
        .then(res => {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = origBtnHtml;
            handlePendaftaranBaruSuccess(res, 'formKioskAsatidzUmum');
        })
        .catch(() => {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = origBtnHtml;
            Swal.fire({
                customClass: { popup: 'kiosk-modern-popup' },
                icon: 'error',
                title: 'Koneksi Terganggu',
                text: 'Tidak dapat menghubungi server pendaftaran.',
                confirmButtonColor: '#2563eb'
            });
        });
    }

    /* ── POPUP & PRINT TIKET SUKSES PENDAFTARAN BARU ── */
    function handlePendaftaranBaruSuccess(res, formId) {
        const resData = res.body;

        if (res.ok && resData.status) {
            playBeep(1046, 0.25);
            tutupModalPasienBaru();
            const formEl = document.getElementById(formId);
            if (formEl) formEl.reset();

            // Reset field kustom santri baru jika ada
            ['asrama', 'kamar', 'sekolah', 'kelas'].forEach(f => batalKioskCustomOpsi(f));
            updateKsbAlamatLengkap();
            setKategoriAsatidzUmum('UMUM');
            setKauGender('L');

            let timerInterval;
            Swal.fire({
                customClass: { popup: 'kiosk-modern-popup' },
                title: '🎉 Pendaftaran Berhasil!',
                html: `
                    <div class="p-4 my-2 rounded-2xl bg-emerald-50 border-2 border-dashed border-emerald-500 text-center">
                        <div style="font-size:11px; text-transform:uppercase; letter-spacing:.1em; color:#64748b; font-weight:700;">Nomor Antrean Anda</div>
                        <div style="font-size:48px; font-weight:900; font-family:monospace; color:#059669; line-height:1.1; margin:6px 0;">${esc(resData.nomor_antrean_label || resData.nomor_antrean)}</div>
                        <div style="font-size:15px; font-weight:800; color:#0f172a;">${esc(resData.nama)}</div>
                        <div style="font-size:12px; color:#475569; margin-top:3px;">
                            No. RM: <b class="text-blue-600 font-mono">${esc(resData.no_rm)}</b> &bull; Poli: <b class="text-emerald-700">Rawat Jalan</b>
                        </div>
                    </div>
                    <p style="font-size:12px; color:#475569; margin-top:10px;">
                        Silakan menuju ruang tunggu Poskestren dan tunggu panggilan petugas.
                    </p>
                    <div class="mt-3 pt-3 border-t border-slate-200 text-xs text-slate-500">
                        Kembali ke menu awal dalam <b id="kioskCountdown" class="text-emerald-600 font-mono font-bold">5</b> detik...
                    </div>
                `,
                timer: 5000,
                timerProgressBar: true,
                showCancelButton: true,
                confirmButtonText: '<i class="bi bi-printer me-1"></i> Cetak Tiket',
                cancelButtonText: '<i class="bi bi-arrow-repeat me-1"></i> Selesai',
                confirmButtonColor: '#2563eb',
                cancelButtonColor: '#64748b',
                didOpen: () => {
                    const b = document.getElementById('kioskCountdown');
                    timerInterval = setInterval(() => {
                        if (b && Swal.getTimerLeft) {
                            const left = Math.ceil(Swal.getTimerLeft() / 1000);
                            b.textContent = left > 0 ? left : 0;
                        }
                    }, 200);
                },
                willClose: () => {
                    clearInterval(timerInterval);
                }
            }).then((result) => {
                if (result.isConfirmed && resData.print_url) {
                    window.open(resData.print_url, '_blank');
                }
                kembaliKeMenuUtama();
            });

        } else {
            Swal.fire({
                customClass: { popup: 'kiosk-modern-popup' },
                icon: 'warning',
                title: 'Pendaftaran Gagal',
                text: resData.message || 'Data pendaftaran belum lengkap.',
                confirmButtonColor: '#2563eb'
            });
        }
    }

    /* ── USB BARCODE SCANNER SNIFFER ── */
    let kioskBarcodeBuffer = '';
    let kioskLastKeyTime = Date.now();

    window.addEventListener('keydown', (e) => {
        const modal = document.getElementById('modalPasienBaru');
        const modalOpen = modal && modal.style.display !== 'none';
        if (modalOpen) {
            if (e.key === 'Escape') tutupModalPasienBaru();
            return;
        }

        const now = Date.now();
        if (now - kioskLastKeyTime > 75) {
            kioskBarcodeBuffer = '';
        }
        kioskLastKeyTime = now;

        if (e.key === 'Enter') {
            if (kioskBarcodeBuffer.length >= 3) {
                e.preventDefault();
                const code = kioskBarcodeBuffer;
                kioskBarcodeBuffer = '';
                onQrCodeDetected(code);
            }
        } else if (e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
            kioskBarcodeBuffer += e.key;
        }
    });
    </script>
    <script>
        document.addEventListener('input', function(e) {
            const el = e.target;
            if (!el || el.tagName !== 'INPUT') return;
            const key = ((el.name || '') + ' ' + (el.id || '')).toLowerCase();
            if (el.type === 'tel' || /(no_wa|no_hp|telepon|telp|whatsapp)/.test(key)) {
                const cleaned = el.value.replace(/[^0-9+]/g, '');
                if (el.value !== cleaned) el.value = cleaned;
            }
        });
    </script>
</body>
</html>
