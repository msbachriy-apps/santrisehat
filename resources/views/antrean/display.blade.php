<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100 text-slate-800">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Display Antrean Monitor TV | {{ $pengaturan?->nama_klinik ?? 'Poskestren SantriSehat' }}</title>
    
    @if(isset($pengaturan?->favicon) && $pengaturan?->favicon && \Illuminate\Support\Facades\Storage::disk('public')->exists($pengaturan->favicon))
        <link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::url($pengaturan->favicon) }}">
    @endif

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (Play CDN for standalone TV kiosk display) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    animation: {
                        'pulse-slow': 'pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                        'sound-wave': 'wave 1.2s ease-in-out infinite',
                    },
                    keyframes: {
                        wave: {
                            '0%, 100%': { height: '8px' },
                            '50%': { height: '26px' },
                        }
                    }
                }
            }
        };
    </script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            user-select: none;
            overflow-x: hidden;
            background-color: #f8fafc;
        }
        @keyframes marquee {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }
        .animate-marquee {
            display: inline-block;
            white-space: nowrap;
            animation: marquee 75s linear infinite;
        }
        .animate-marquee:hover {
            animation-play-state: paused;
        }
        .card-glow-active {
            box-shadow: 0 0 35px -5px rgba(37, 99, 235, 0.35) !important;
            border-color: #2563eb !important;
        }
        /* Custom scrollbar for table container */
        ::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 6px;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 6px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="h-screen max-h-screen flex flex-col justify-between bg-slate-100/90 text-slate-800 antialiased p-2.5 sm:p-3 overflow-hidden">

    <!-- ========================================================================= -->
    <!-- 1. HEADER UTAMA (INFO / HEADER: BERSIH, TERANG, KONTRAST TINGGI)          -->
    <!-- ========================================================================= -->
    <header class="bg-white/95 backdrop-blur-md rounded-2xl px-5 py-3 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-4 shrink-0">
        <!-- Logo & Identitas Poskestren -->
        <div class="flex items-center gap-3.5">
            @if(isset($pengaturan?->logo) && $pengaturan?->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($pengaturan->logo))
                <img src="{{ \Illuminate\Support\Facades\Storage::url($pengaturan->logo) }}" alt="Logo" class="w-12 h-12 rounded-2xl object-contain bg-white p-1 border border-slate-200/80 shrink-0 shadow-2xs">
            @else
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 via-indigo-600 to-blue-700 flex items-center justify-center shadow-md shadow-blue-500/20 text-white font-black text-xl shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                    </svg>
                </div>
            @endif
            <div>
                <h1 class="text-xl sm:text-2xl font-black tracking-tight text-slate-900 leading-tight">
                    {{ $pengaturan?->nama_klinik ?? 'POSKESTREN SANTRISEHAT' }}
                </h1>
                <p class="text-xs font-medium text-slate-500 mt-0.5">
                    {{ $pengaturan?->nama_instansi ?? 'Pusat Informasi Pelayanan Kesehatan & Antrean Terpadu Pesantren' }}
                </p>
            </div>
        </div>

        <!-- Tombol Aksi, Jam & Tanggal Digital, Hotline -->
        <div class="flex items-center gap-2.5 flex-wrap justify-end">
            <!-- Tombol Reset Layar Monitor TV -->
            <button type="button" 
                    onclick="manualResetDisplay()" 
                    class="w-9 h-9 rounded-xl bg-slate-50/80 hover:bg-rose-50 text-slate-500 hover:text-rose-600 border border-slate-200/80 flex items-center justify-center transition-all cursor-pointer shadow-2xs active:scale-95"
                    title="Kosongkan / Reset Layar Monitor TV">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>

            <!-- Tombol Fullscreen Layar Monitor (F11) -->
            <button type="button" 
                    onclick="toggleFullScreen()" 
                    class="w-9 h-9 rounded-xl bg-slate-50/80 hover:bg-slate-100 text-slate-600 hover:text-slate-900 border border-slate-200/80 flex items-center justify-center transition-all cursor-pointer shadow-2xs active:scale-95"
                    title="Layar Penuh (F11)">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                </svg>
            </button>

            <!-- Kotak Jam Digital & Tanggal -->
            <div class="px-4 py-2 rounded-xl bg-slate-50/90 border border-slate-200/80 text-right shadow-2xs">
                <div id="live-clock" class="text-base sm:text-lg font-black text-emerald-600 font-mono leading-none tracking-wider tabular-nums">--:--:-- WIB</div>
                <div id="live-date" class="text-[11px] text-slate-500 font-semibold mt-1">Memuat tanggal...</div>
            </div>

            <!-- Info Kontak Darurat Poskestren -->
            <div class="hidden xl:flex items-center gap-2.5 px-3.5 py-2 rounded-xl bg-blue-50/70 border border-blue-100/90 shadow-2xs">
                <div class="w-7 h-7 rounded-lg bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                    </svg>
                </div>
                <div class="text-[11px] leading-tight text-left">
                    <span class="text-blue-600 block text-[9px] uppercase tracking-wider font-extrabold">INFO / DARURAT</span>
                    <span class="font-bold text-slate-800 font-mono text-xs tracking-wide">{{ $pengaturan?->nomor_darurat ?: ($pengaturan?->telepon ?: '0812-3456-7890') }}</span>
                </div>
            </div>
        </div>
    </header>

    <!-- BANNER PERINGATAN AUTOPLAY (Hanya tampil jika audio belum dibuka izinnya) -->
    <div id="banner-autoplay" class="my-1.5 p-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-center justify-between gap-3 shrink-0 shadow-xs">
        <div class="flex items-center gap-2">
            <span class="flex h-2 w-2 relative shrink-0">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
            </span>
            <span><strong>Pengeras Suara:</strong> Klik di mana saja pada layar ini agar nada lonceng panggilan dan pengucapan suara otomatis aktif.</span>
        </div>
        <button type="button" onclick="toggleDisplaySound()" class="px-3 py-1 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-lg text-xs shrink-0 transition shadow-xs cursor-pointer">
            Izinkan Suara
        </button>
    </div>

    <!-- ========================================================================= -->
    <!-- 2. AREA ATAS: 4 KOLOM KARTU STATUS (SEDANG APOTEK, KASIR, PERIKSA, LIST)   -->
    <!-- ========================================================================= -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 my-2 shrink-0">
        
        <!-- KOTAK 1: PELAYANAN APOTEK -->
        <div class="bg-white rounded-2xl p-3.5 border-2 border-purple-200 shadow-xs flex flex-col justify-between hover:shadow-md transition">
            <div class="flex items-center justify-between border-b border-purple-100 pb-2">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center font-bold text-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                        </svg>
                    </div>
                    <span class="text-xs font-black uppercase tracking-wider text-purple-900">PELAYANAN APOTEK</span>
                </div>
                <span id="badge-apotek-count" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-purple-100 text-purple-800 font-mono">
                    0 Resep
                </span>
            </div>

            <div class="py-2.5 text-center">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">NOMOR ANTREAN OBAT</span>
                <div id="apotek-active-num" class="text-4xl sm:text-5xl font-black text-purple-700 font-mono tracking-tight leading-none my-1">
                    --
                </div>
                <div id="apotek-active-name" class="text-xs font-bold text-slate-800 truncate px-2">
                    Menunggu Penyiapan Obat...
                </div>
                <div id="apotek-active-asrama" class="text-[10px] text-slate-400 truncate mt-0.5">
                    -
                </div>
            </div>

            <div class="pt-2 border-t border-purple-50 flex items-center justify-between text-[10px]">
                <span class="text-slate-500 font-medium">Loket:</span>
                <span class="font-bold text-purple-700 bg-purple-50 px-2 py-0.5 rounded-md">Penyerahan Obat</span>
            </div>
        </div>

        <!-- KOTAK 2: LOKET PEMBAYARAN -->
        <div class="bg-white rounded-2xl p-3.5 border-2 border-blue-200 shadow-xs flex flex-col justify-between hover:shadow-md transition">
            <div class="flex items-center justify-between border-b border-blue-100 pb-2">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                    <span class="text-xs font-black uppercase tracking-wider text-blue-900">LOKET PEMBAYARAN</span>
                </div>
                <span id="badge-kasir-count" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 font-mono">
                    0 Tagihan
                </span>
            </div>

            <div class="py-2.5 text-center">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">NOMOR ANTREAN PEMBAYARAN</span>
                <div id="kasir-active-num" class="text-4xl sm:text-5xl font-black text-blue-700 font-mono tracking-tight leading-none my-1">
                    --
                </div>
                <div id="kasir-active-name" class="text-xs font-bold text-slate-800 truncate px-2">
                    Menunggu Pembayaran...
                </div>
                <div id="kasir-active-asrama" class="text-[10px] text-slate-400 truncate mt-0.5">
                    -
                </div>
            </div>

            <div class="pt-2 border-t border-blue-50 flex items-center justify-between text-[10px]">
                <span class="text-slate-500 font-medium">Loket:</span>
                <span class="font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-md">Kasir &amp; Administrasi</span>
            </div>
        </div>

        <!-- KOTAK 3: PEMERIKSAAN MEDIS (DOKTER) -->
        <div class="bg-white rounded-2xl p-3.5 border-2 border-emerald-200 shadow-xs flex flex-col justify-between hover:shadow-md transition">
            <div class="flex items-center justify-between border-b border-emerald-100 pb-2">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <span class="text-xs font-black uppercase tracking-wider text-emerald-900">PEMERIKSAAN MEDIS</span>
                </div>
                <span id="badge-poli-count" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-mono">
                    0 Pasien
                </span>
            </div>

            <div class="py-2.5 text-center">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">NOMOR ANTREAN DOKTER</span>
                <div id="poli-active-num" class="text-4xl sm:text-5xl font-black text-emerald-700 font-mono tracking-tight leading-none my-1">
                    --
                </div>
                <div id="poli-active-name" class="text-xs font-bold text-slate-800 truncate px-2">
                    Menunggu Pasien...
                </div>
                <div id="poli-active-asrama" class="text-[10px] text-slate-400 truncate mt-0.5">
                    -
                </div>
            </div>

            <div class="pt-2 border-t border-emerald-50 flex items-center justify-between text-[10px]">
                <span class="text-slate-500 font-medium">Ruang:</span>
                <span class="font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">Pemeriksaan Dokter</span>
            </div>
        </div>

        <!-- KOTAK 4: DAFTAR TUNGGU PEMERIKSAAN -->
        <div class="bg-white rounded-2xl p-3 border-2 border-slate-200 shadow-xs flex flex-col justify-between hover:shadow-md transition">
            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                <div class="flex items-center gap-1.5">
                    <div class="w-6 h-6 rounded-md bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <span class="text-xs font-black uppercase tracking-wider text-slate-800">DAFTAR TUNGGU PEMERIKSAAN</span>
                </div>

                <span id="label-queue-total" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono">
                    0 Pasien
                </span>
            </div>

            <!-- Kontainer Scrollable List Antrean Pemeriksaan -->
            <div class="h-28 overflow-y-auto my-1.5 pr-0.5 divide-y divide-slate-100 text-xs" id="quick-queue-list">
                <div class="py-6 text-center text-slate-400 text-xs">
                    Memuat antrean...
                </div>
            </div>

            <!-- Footer Mini List -->
            <div class="pt-1.5 border-t border-slate-100 flex items-center justify-between text-[10px] text-slate-500 font-medium">
                <span>Giliran Berikutnya:</span>
                <b id="poli-next-num" class="text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded font-mono font-bold">--</b>
            </div>
        </div>

    </div>

    <!-- ========================================================================= -->
    <!-- 3. AREA BAWAH: 2 KOLOM (KIRI VIDEO EDUKASI | KANAN + PANGGIL DETAIL)      -->
    <!-- ========================================================================= -->
    <main class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-3 min-h-0 items-stretch">
        
        <!-- ===================================================================== -->
        <!-- KOLOM KIRI (45%): VIDEO EDUKASI KESEHATAN SANTRI                      -->
        <!-- ===================================================================== -->
        <section class="lg:col-span-6 flex flex-col p-3.5 bg-white rounded-2xl border-2 border-slate-200/90 shadow-sm min-h-0 justify-between">
            
            <div class="flex items-center justify-between pb-2 border-b border-slate-100 shrink-0 mb-2">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xs font-black text-slate-900 uppercase tracking-wider">MEDIA EDUKASI KESEHATAN SANTRI</h2>
                        <span class="text-[10px] text-slate-400">Siaran Edukasi Pola Hidup Bersih &amp; Sehat (PHBS)</span>
                    </div>
                </div>

                <div class="flex items-center gap-1.5">
                    <span class="text-[10px] font-black px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 uppercase tracking-wide">
                        TV EDUKASI
                    </span>
                    <button type="button" 
                            onclick="reloadTvVideo()" 
                            class="p-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-emerald-700 transition cursor-pointer" 
                            title="Muat Ulang Video (Reload)">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Frame Video YouTube Player (16:9 Responsive) -->
            <div class="relative w-full rounded-xl overflow-hidden bg-slate-950 flex-1 min-h-[180px] sm:min-h-[220px] flex items-center justify-center shadow-inner">
                @php
                    $ytRaw = (string) ($pengaturan?->video_url_tv ?? '');
                    $ytTokens = preg_split('/[\r\n,]+/', $ytRaw) ?: [];
                    $ytIds = [];
                    foreach ($ytTokens as $token) {
                        $trimmed = trim($token);
                        if ($trimmed === '') {
                            continue;
                        }
                        if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|shorts\/|watch\?v=|watch\?.+&v=))([\w-]{11})/', $trimmed, $m)) {
                            $id = $m[1];
                        } elseif (preg_match('/^[\w-]{11}$/', $trimmed)) {
                            $id = $trimmed;
                        } else {
                            $id = null;
                        }
                        if ($id && !in_array($id, $ytIds, true)) {
                            $ytIds[] = $id;
                        }
                    }
                    if (empty($ytIds)) {
                        $ytIds = ['MzuKOouEHnM'];
                    }
                    $ytId = $ytIds[0];
                    $ytPlaylistCsv = implode(',', $ytIds);
                @endphp
                <iframe id="tv-youtube-player"
                        class="w-full h-full absolute inset-0 rounded-xl"
                        src="https://www.youtube-nocookie.com/embed/{{ $ytId }}?autoplay=1&mute=1&loop=1&playlist={{ $ytPlaylistCsv }}&controls=0&showinfo=0&rel=0&modestbranding=1&playsinline=1&enablejsapi=1"
                        title="Media Edukasi Kesehatan Santri"
                        frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allowfullscreen>
                </iframe>

                <!-- Top-Right Badge: Muted & Auto-Loop / Auto-Next Status -->
                <div class="absolute top-2 right-2 pointer-events-none z-10 flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-slate-950/80 backdrop-blur-sm text-[9px] font-bold text-white shadow-sm">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span id="tv-video-loop-badge">{{ count($ytIds) > 1 ? 'Mute • Auto-Next (1/' . count($ytIds) . ')' : 'Mute • Auto-Replay' }}</span>
                </div>
            </div>

            <!-- Caption Strip Bawah Video -->
            <div class="mt-2 p-2 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between text-xs text-slate-600">
                <div class="truncate">
                    <strong class="text-slate-800 text-[11px] font-bold block truncate">TIPS KESEHATAN SANTRI HARI INI:</strong>
                    <span class="text-[10px] text-slate-500 truncate block">Jaga kebersihan asrama, jemur kasur teratur, dan cuci tangan sebelum makan.</span>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-blue-100 text-blue-700 shrink-0">
                    Poskestren Sehat
                </span>
            </div>

        </section>

        <!-- ===================================================================== -->
        <!-- KOLOM KANAN (55%): + PANGGIL (DETAIL HERO PANGGILAN AKTIF)            -->
        <!-- ===================================================================== -->
        <section class="lg:col-span-6 flex flex-col p-4 sm:p-5 bg-white rounded-2xl border-2 border-blue-500 shadow-md min-h-0 justify-between relative overflow-hidden" id="card-hero-call">
            
            <!-- Glow Watermark Latar -->
            <div class="absolute -right-10 -top-10 w-44 h-44 bg-blue-100/60 rounded-full blur-2xl pointer-events-none"></div>
            <div class="absolute -left-10 -bottom-10 w-44 h-44 bg-emerald-100/60 rounded-full blur-2xl pointer-events-none"></div>

            <!-- Header Status Panggilan -->
            <div class="flex items-center justify-between pb-2 border-b border-slate-200 relative z-10">
                <div class="flex items-center gap-2">
                    <span id="call-radar-dot" class="flex h-3 w-3 relative">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-500 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-3 w-3 bg-blue-600"></span>
                    </span>
                    <span class="text-xs font-black tracking-wider uppercase text-blue-700" id="call-status-label">
                        SEDANG MEMANGGIL ANTREAN PASIEN
                    </span>
                </div>

                <!-- Equalizer Gelombang Suara (Tampil saat suara memanggil) -->
                <div id="soundwave-container" class="hidden items-center gap-1 h-5">
                    <span class="w-1 bg-emerald-600 rounded-full animate-sound-wave" style="animation-delay: 0.1s"></span>
                    <span class="w-1 bg-emerald-600 rounded-full animate-sound-wave" style="animation-delay: 0.3s"></span>
                    <span class="w-1 bg-emerald-600 rounded-full animate-sound-wave" style="animation-delay: 0.2s"></span>
                    <span class="w-1 bg-emerald-600 rounded-full animate-sound-wave" style="animation-delay: 0.4s"></span>
                </div>

                <span id="hero-kategori-layanan" class="text-[10px] font-black px-2.5 py-1 rounded-md bg-blue-100 text-blue-800 uppercase tracking-wide">
                    RAWAT JALAN
                </span>
            </div>

            <!-- Nomor Antrean Raksasa & Ruang Tujuan -->
            <div class="py-3 sm:py-4 text-center relative z-10 flex flex-col items-center justify-center">
                <span class="text-[11px] font-extrabold text-slate-400 uppercase tracking-widest block">NOMOR ANTREAN PASIEN</span>
                
                <div id="hero-nomor-antrean" class="text-7xl sm:text-8xl lg:text-9xl font-black tracking-tight text-blue-600 font-mono leading-none my-1 drop-shadow-sm transition-all duration-300">
                    --
                </div>

                <!-- Ruang Tujuan -->
                <div class="w-full mt-2">
                    <span class="text-[11px] text-slate-500 uppercase tracking-wider font-bold block mb-1">SILAKAN MENUJU KE:</span>
                    <span id="hero-tujuan-ruangan" class="inline-flex items-center justify-center px-5 py-2 rounded-xl bg-emerald-600 text-white font-black text-base sm:text-lg tracking-wide shadow-sm max-w-full truncate">
                        Ruang Pemeriksaan
                    </span>
                </div>
            </div>

            <!-- Detail Lengkap Pasien Terpanggil -->
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/90 relative z-10 space-y-2">
                <div class="flex items-center justify-between border-b border-slate-200 pb-1.5">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">NAMA LENGKAP SANTRI:</span>
                    <div id="hero-nama-santri" class="text-sm sm:text-base font-black text-slate-900 truncate max-w-[280px]">
                        Menunggu Panggilan...
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div>
                        <span class="text-[10px] text-slate-500 uppercase font-bold block">ASRAMA / KAMAR:</span>
                        <span id="hero-asrama-santri" class="font-bold text-slate-800 block truncate mt-0.5">-</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-500 uppercase font-bold block">DOKTER / PETUGAS:</span>
                        <span id="hero-dokter-jaga" class="font-bold text-slate-800 block truncate mt-0.5">
                            {{ $dokterJaga?->nama_lengkap ?? '-' }}
                        </span>
                    </div>
                </div>
            </div>


        </section>

    </main>

    <!-- ========================================================================= -->
    <!-- 4. FOOTER PALING BAWAH: [running TEKS] MARQUEE PENGUMUMAN MONITOR TV      -->
    <!-- ========================================================================= -->
    <footer class="mt-2 bg-white rounded-2xl px-3 py-2 border border-slate-200/90 shadow-xs flex items-center gap-3 shrink-0">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-[11px] font-black bg-blue-600 text-white uppercase tracking-wider shrink-0 shadow-xs">
            <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
            WARTA KLINIK
        </span>

        <div class="overflow-hidden flex-1">
            <div class="animate-marquee text-xs font-semibold text-slate-700 space-x-10">
                @if(!empty($pengaturan?->running_text_tv))
                    <span>✦ {{ $pengaturan->running_text_tv }}</span>
                @else
                    <span>✦ Selamat datang di Poskestren {{ $pengaturan->nama_klinik ?? 'SantriSehat' }}, Sehat Santrinya, Berkah Pesantrennya</span>
                    <span>✦ Harap tenang dan tertib selama menunggu giliran panggilan di ruang tunggu</span>
                    <span>✦ Cuci tangan pakai sabun atau hand sanitizer sebelum dan sesudah masuk ruang periksa</span>
                    <span>✦ "Mukmin yang kuat lebih baik dan lebih dicintai Allah daripada mukmin yang lemah" (HR. Muslim)</span>
                    <span>✦ Jika nomor antrean Anda terlewat, silakan melapor ke meja petugas Front Office</span>
                    <span>✦ Wajib menjaga kebersihan dan adab santri di lingkungan faskes pesantren</span>
                @endif
            </div>
        </div>

        <div class="hidden md:flex items-center gap-2 shrink-0">
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                Suara Siap HD
            </span>
            <span class="text-[10px] text-slate-400 font-bold font-mono">SantriSehat V2</span>
        </div>
    </footer>

    <!-- Hidden Elements for Backward-Compatible Script Selectors -->
    <div class="hidden">
        <table id="table-queue-body"></table>
        <span id="label-summary-active"></span>
        <span id="kasir-next-num"></span>
        <span id="kasir-list-queue"></span>
        <span id="apotek-next-num"></span>
        <span id="apotek-list-queue"></span>
    </div>

    <!-- Helper JavaScript Pemanggil Suara Antrean -->
    <script src="{{ asset('js/antrean-voice.js') }}?v={{ file_exists(public_path('js/antrean-voice.js')) ? filemtime(public_path('js/antrean-voice.js')) : '2.1' }}"></script>

    <!-- YouTube IFrame Player API untuk Video TV Display Antrean -->
    <script src="https://www.youtube.com/iframe_api"></script>

    <!-- Script Logika Layar Monitor Display Antrean Terpadu -->
    <script>
        (function() {
            let activeCall = null;
            let lastProcessedCallId = null;
            let lastResetTimestamp = 0;
            let isPolling = false;
            let cachedQueueData = {
                antrean_semua: [],
                antrean_poli: [],
                antrean_kasir: [],
                antrean_apotek: []
            };

            // Antrean pemanggilan suara berurutan anti-tabrakan
            let callQueue = [];
            let isCallingActive = false;
            let recentProcessedCalls = {};

            // Update Jam dan Tanggal Digital setiap 1 detik
            function updateClock() {
                const now = new Date();
                const clockEl = document.getElementById('live-clock');
                const dateEl = document.getElementById('live-date');

                if (clockEl) {
                    const hours = String(now.getHours()).padStart(2, '0');
                    const mins = String(now.getMinutes()).padStart(2, '0');
                    const secs = String(now.getSeconds()).padStart(2, '0');
                    clockEl.textContent = `${hours}:${mins}:${secs} WIB`;
                }

                if (dateEl) {
                    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                    dateEl.textContent = now.toLocaleDateString('id-ID', options);
                }
            }
            setInterval(updateClock, 1000);
            updateClock();

            // Toggle Fullscreen Layar Monitor (F11)
            window.toggleFullScreen = function() {
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen().catch(() => {});
                } else {
                    if (document.exitFullscreen) {
                        document.exitFullscreen();
                    }
                }
            };

            // Toggle & Buka Izin Autoplay Suara
            window.toggleDisplaySound = function() {
                if (window.AntreanVoice && typeof window.AntreanVoice.enable === 'function') {
                    window.AntreanVoice.enable();
                }
                updateSoundButtonUI(true);
                
                if (window.AntreanVoice && typeof window.AntreanVoice.playDingdong === 'function') {
                    window.AntreanVoice.playDingdong();
                }
            };

            function updateSoundButtonUI(isActive) {
                const btn = document.getElementById('btn-sound-toggle');
                const icon = document.getElementById('icon-sound');
                const label = document.getElementById('label-sound');
                const banner = document.getElementById('banner-autoplay');

                if (isActive) {
                    if (btn) {
                        btn.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all shadow-xs border border-emerald-300 bg-emerald-50 text-emerald-800 cursor-pointer';
                    }
                    if (icon) {
                        icon.className = 'w-4 h-4 text-emerald-600';
                    }
                    if (label) {
                        label.textContent = 'Suara Display Aktif';
                    }
                    if (banner) {
                        banner.classList.add('hidden');
                    }
                } else {
                    if (banner) {
                        banner.classList.remove('hidden');
                    }
                }
            }

            // Periksa status suara saat halaman pertama kali dibuka
            const voiceActive = window.AntreanVoice && typeof window.AntreanVoice.isEnabled === 'function' && window.AntreanVoice.isEnabled();
            updateSoundButtonUI(voiceActive);

            window.addEventListener('antrean:voice-activated', function() {
                updateSoundButtonUI(true);
            });

            // Buka izin audio otomatis pada interaksi apa pun di layar display (klik/sentuh/tombol keyboard)
            document.addEventListener('click', function() {
                if (window.AntreanVoice && typeof window.AntreanVoice.enable === 'function') {
                    window.AntreanVoice.enable();
                }
                updateSoundButtonUI(true);
            }, { once: false });
            document.addEventListener('keydown', function() {
                if (window.AntreanVoice && typeof window.AntreanVoice.enable === 'function') {
                    window.AntreanVoice.enable();
                }
                updateSoundButtonUI(true);
            }, { once: false });

            // Reset tampilan display antrean ke kondisi awal / kosong
            function resetDisplayState() {
                activeCall = null;
                lastProcessedCallId = null;

                const nomorEl = document.getElementById('hero-nomor-antrean');
                const namaEl = document.getElementById('hero-nama-santri');
                const asramaEl = document.getElementById('hero-asrama-santri');
                const tujuanEl = document.getElementById('hero-tujuan-ruangan');
                const heroCard = document.getElementById('card-hero-call');
                const soundwave = document.getElementById('soundwave-container');
                const statusLabel = document.getElementById('call-status-label');

                const poliActive = document.getElementById('poli-active-num');
                const poliName = document.getElementById('poli-active-name');
                const poliAsrama = document.getElementById('poli-active-asrama');

                const kasirActive = document.getElementById('kasir-active-num');
                const kasirName = document.getElementById('kasir-active-name');
                const kasirAsrama = document.getElementById('kasir-active-asrama');

                const apotekActive = document.getElementById('apotek-active-num');
                const apotekName = document.getElementById('apotek-active-name');
                const apotekAsrama = document.getElementById('apotek-active-asrama');

                if (nomorEl) nomorEl.textContent = '--';
                if (namaEl) namaEl.textContent = 'Menunggu Panggilan...';
                if (asramaEl) asramaEl.textContent = '-';
                if (tujuanEl) tujuanEl.textContent = 'Ruang Pemeriksaan';
                const resetDokterEl = document.getElementById('hero-dokter-jaga');
                if (resetDokterEl) resetDokterEl.textContent = (cachedQueueData.dokter_jaga && cachedQueueData.dokter_jaga.nama) ? cachedQueueData.dokter_jaga.nama : '-';

                if (poliActive) poliActive.textContent = '--';
                if (poliName) poliName.textContent = 'Menunggu Pasien...';
                if (poliAsrama) poliAsrama.textContent = '-';

                if (kasirActive) kasirActive.textContent = '--';
                if (kasirName) kasirName.textContent = 'Menunggu Pembayaran...';
                if (kasirAsrama) kasirAsrama.textContent = '-';

                if (apotekActive) apotekActive.textContent = '--';
                if (apotekName) apotekName.textContent = 'Menunggu Penyiapan Obat...';
                if (apotekAsrama) apotekAsrama.textContent = '-';

                if (heroCard) {
                    heroCard.classList.remove('card-glow-active', 'ring-4', 'ring-blue-400');
                }
                if (soundwave) {
                    soundwave.classList.remove('flex');
                    soundwave.classList.add('hidden');
                }
                if (statusLabel) {
                    statusLabel.textContent = 'SEDANG MEMANGGIL ANTREAN PASIEN';
                    statusLabel.classList.remove('text-emerald-700');
                    statusLabel.classList.add('text-blue-700');
                }

                if (window.AntreanVoice && typeof window.AntreanVoice.stop === 'function') {
                    window.AntreanVoice.stop();
                }

                cachedQueueData = {
                    antrean_semua: [],
                    antrean_poli: [],
                    antrean_kasir: [],
                    antrean_apotek: []
                };
                renderQueueTable();

                try {
                    localStorage.removeItem('santrisehat_active_call_event');
                } catch (_) {}
            }

            // Tombol Reset Manual dari header display TV
            window.manualResetDisplay = function() {
                if (!confirm('Kosongkan tampilan monitor TV sekarang?')) return;

                resetDisplayState();

                if (typeof window.BroadcastChannel !== 'undefined') {
                    try {
                        const bc = new BroadcastChannel('santrisehat_antrean_call');
                        bc.postMessage({ type: 'RESET_DISPLAY', timestamp: Date.now() });
                    } catch (_) {}
                }
                try {
                    localStorage.setItem('santrisehat_display_reset_event', String(Date.now()));
                } catch (_) {}

                fetch('/api/antrean/reset-display', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                        'Accept': 'application/json'
                    }
                }).catch(() => {});
            };

            // 1. Tampilkan Visual Hero Card dan Loket Terkait
            function renderHeroCall(call) {
                if (!call || !call.nomor_antrean) return;

                activeCall = call;
                lastProcessedCallId = call.call_id || (call.nomor_antrean + '_' + (call.timestamp || Date.now()));

                const nomorEl = document.getElementById('hero-nomor-antrean');
                const namaEl = document.getElementById('hero-nama-santri');
                const asramaEl = document.getElementById('hero-asrama-santri');
                const tujuanEl = document.getElementById('hero-tujuan-ruangan');
                const heroCard = document.getElementById('card-hero-call');
                const soundwave = document.getElementById('soundwave-container');
                const statusLabel = document.getElementById('call-status-label');
                const dokterEl = document.getElementById('hero-dokter-jaga');
                const kategoriEl = document.getElementById('hero-kategori-layanan');

                if (nomorEl) nomorEl.textContent = call.nomor_antrean;
                if (namaEl) namaEl.textContent = call.nama || 'Santri';
                if (asramaEl) asramaEl.textContent = call.asrama || 'Santri Pondok';
                if (tujuanEl) tujuanEl.textContent = call.tujuan || 'Ruang Pemeriksaan';
                if (dokterEl) {
                    if (call.dokter) {
                        dokterEl.textContent = call.dokter;
                    } else if (cachedQueueData.dokter_jaga && cachedQueueData.dokter_jaga.nama) {
                        dokterEl.textContent = cachedQueueData.dokter_jaga.nama;
                    } else {
                        dokterEl.textContent = '-';
                    }
                }
                if (kategoriEl) kategoriEl.textContent = call.kategori || 'PELAYANAN';

                // Update info di loket spesifik atas
                const tujuanLower = (call.tujuan || '').toLowerCase();
                if (tujuanLower.includes('kasir') || tujuanLower.includes('bayar')) {
                    const kasirEl = document.getElementById('kasir-active-num');
                    const kasirName = document.getElementById('kasir-active-name');
                    const kasirAsr = document.getElementById('kasir-active-asrama');
                    if (kasirEl) kasirEl.textContent = call.nomor_antrean;
                    if (kasirName) kasirName.textContent = call.nama || 'Santri';
                    if (kasirAsr) kasirAsr.textContent = call.asrama || '-';
                } else if (tujuanLower.includes('apotek') || tujuanLower.includes('obat') || tujuanLower.includes('resep')) {
                    const apotekEl = document.getElementById('apotek-active-num');
                    const apotekName = document.getElementById('apotek-active-name');
                    const apotekAsr = document.getElementById('apotek-active-asrama');
                    if (apotekEl) apotekEl.textContent = call.nomor_antrean;
                    if (apotekName) apotekName.textContent = call.nama || 'Santri';
                    if (apotekAsr) apotekAsr.textContent = call.asrama || '-';
                } else {
                    const poliEl = document.getElementById('poli-active-num');
                    const poliName = document.getElementById('poli-active-name');
                    const poliAsr = document.getElementById('poli-active-asrama');
                    if (poliEl) poliEl.textContent = call.nomor_antrean;
                    if (poliName) poliName.textContent = call.nama || 'Santri';
                    if (poliAsr) poliAsr.textContent = call.asrama || '-';
                }

                // Efek visual kartu menyala saat memanggil
                if (heroCard) {
                    heroCard.classList.add('card-glow-active', 'ring-4', 'ring-blue-400');
                }
                if (soundwave) {
                    soundwave.classList.remove('hidden');
                    soundwave.classList.add('flex');
                }
                if (statusLabel) {
                    statusLabel.textContent = 'SEDANG MEMANGGIL ANTREAN PASIEN';
                    statusLabel.className = 'text-xs font-black tracking-wider uppercase text-emerald-700 animate-pulse';
                }
            }

            // Kembalikan status visual setelah pemanggilan selesai
            function finishHeroCallVisual() {
                const heroCard = document.getElementById('card-hero-call');
                const soundwave = document.getElementById('soundwave-container');
                const statusLabel = document.getElementById('call-status-label');

                if (heroCard) {
                    heroCard.classList.remove('card-glow-active', 'ring-4', 'ring-blue-400');
                }
                if (soundwave) {
                    soundwave.classList.remove('flex');
                    soundwave.classList.add('hidden');
                }
                if (statusLabel) {
                    statusLabel.textContent = 'ANTREAN TERPANGGIL TERAKHIR';
                    statusLabel.className = 'text-xs font-black tracking-wider uppercase text-blue-700';
                }
            }

            // 2. Antrean Pemanggilan Suara Anti-Tabrakan (FIFO Sequential Caller)
            function enqueueCall(call, shouldSpeak = true) {
                if (!call || !call.nomor_antrean) return;

                const now = Date.now();
                const dedupeKey = `${call.nomor_antrean}_${call.tujuan || ''}_${call.call_id || ''}`;

                // Hindari duplikasi pemanggilan yang sama dalam rentang 4.5 detik
                if (recentProcessedCalls[dedupeKey] && (now - recentProcessedCalls[dedupeKey] < 4500)) {
                    return;
                }
                recentProcessedCalls[dedupeKey] = now;

                // Bersihkan cache lama
                for (const k in recentProcessedCalls) {
                    if (now - recentProcessedCalls[k] > 30000) delete recentProcessedCalls[k];
                }

                if (!shouldSpeak) {
                    renderHeroCall(call);
                    finishHeroCallVisual();
                    return;
                }

                callQueue.push(call);
                processNextCallInQueue();
            }

            function processNextCallInQueue() {
                if (isCallingActive || callQueue.length === 0) return;

                isCallingActive = true;
                const currentCall = callQueue.shift();

                // Tampilkan visual antrean yang sedang aktif dipanggil
                renderHeroCall(currentCall);

                // Callback saat suara panggilan HD/WebSpeech selesai diputar
                const onCallFinished = () => {
                    // Beri jeda 1 detik agar suara dan transisi tampilan tidak terburu-buru
                    setTimeout(() => {
                        isCallingActive = false;
                        if (callQueue.length > 0) {
                            processNextCallInQueue();
                        } else {
                            finishHeroCallVisual();
                        }
                    }, 1000);
                };

                if (window.AntreanVoice && typeof window.AntreanVoice.panggilDenganSelesai === 'function') {
                    window.AntreanVoice.panggilDenganSelesai(currentCall.nomor_antrean, currentCall.nama, currentCall.tujuan, onCallFinished);
                } else if (window.AntreanVoice && typeof window.AntreanVoice.panggil === 'function') {
                    window.AntreanVoice.panggil(currentCall.nomor_antrean, currentCall.nama, currentCall.tujuan);
                    // Fallback timer pengaman
                    setTimeout(onCallFinished, 7500);
                } else {
                    onCallFinished();
                }
            }

            // Panggil Ulang Antrean Terakhir
            window.ulangPanggilanAktif = function() {
                if (activeCall) {
                    enqueueCall(activeCall, true);
                } else {
                    alert('Belum ada antrean yang dipanggil.');
                }
            };

            // Render isi baris list antrean (Dikhususkan Pemeriksaan Dokter)
            function renderQueueTable() {
                const listContainer = document.getElementById('quick-queue-list');
                const totalEl = document.getElementById('label-queue-total');
                const nextEl = document.getElementById('poli-next-num');
                if (!listContainer) return;

                // Sesuai permintaan pengguna: list antrean di TV monitor khusus pemeriksaan saja
                const items = cachedQueueData.antrean_poli || [];

                if (totalEl) {
                    totalEl.textContent = `${items.length} Pasien`;
                }

                if (nextEl) {
                    const waitingItems = items.filter(i => !['DIPERIKSA', 'SEDANG_DIPERIKSA'].includes(i.status));
                    nextEl.textContent = waitingItems.length > 0 ? waitingItems[0].nomor : (items[0] ? items[0].nomor : '--');
                }

                if (!items || items.length === 0) {
                    listContainer.innerHTML = `
                        <div class="py-7 text-center text-slate-400 text-xs">
                            <svg class="w-6 h-6 mx-auto text-slate-300 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Tidak ada antrean pemeriksaan menunggu</span>
                        </div>
                    `;
                    return;
                }

                let html = '';
                items.forEach((item) => {
                    let badgeColor = 'bg-amber-100 text-amber-800';
                    let statusText = item.status_label || item.status || 'Menunggu';
                    const isNowServing = (activeCall && activeCall.nomor_antrean === item.nomor) || ['DIPERIKSA', 'SEDANG_DIPERIKSA'].includes(item.status);

                    if (isNowServing) {
                        badgeColor = 'bg-emerald-100 text-emerald-800 font-extrabold animate-pulse';
                        statusText = 'Sedang Diperiksa';
                    }

                    const itemBg = isNowServing ? 'bg-emerald-50/70 border-l-4 border-l-emerald-600' : 'hover:bg-slate-50';

                    html += `
                        <div class="py-1.5 px-2 flex items-center justify-between gap-2 transition ${itemBg}">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="font-mono font-black text-slate-900 text-xs px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 shrink-0">
                                    ${item.nomor}
                                </span>
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 text-[11px] truncate max-w-[120px] sm:max-w-[150px]">${item.nama}</div>
                                    <div class="text-[9.5px] text-slate-400 truncate">${item.asrama || '-'}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full ${badgeColor}">
                                    ${statusText}
                                </span>
                            </div>
                        </div>
                    `;
                });

                listContainer.innerHTML = html;
            }

            // Listener Cross-Tab / Window Call: BroadcastChannel
            if (typeof window.BroadcastChannel !== 'undefined') {
                try {
                    const bc = new BroadcastChannel('santrisehat_antrean_call');
                    bc.onmessage = function(event) {
                        const data = event.data;
                        if (!data) return;

                        if (data.type === 'RESET_DISPLAY') {
                            resetDisplayState();
                            return;
                        }

                        if (data.nomor_antrean) {
                            enqueueCall(data, true);
                        }
                    };
                } catch (_) {}
            }

            // Fallback Cross-Tab: localStorage event listener
            window.addEventListener('storage', function(e) {
                if (e.key === 'santrisehat_display_reset_event') {
                    resetDisplayState();
                    return;
                }

                if (e.key === 'santrisehat_active_call_event' && e.newValue) {
                    try {
                        const callData = JSON.parse(e.newValue);
                        if (callData && callData.nomor_antrean) {
                            enqueueCall(callData, true);
                        }
                    } catch (_) {}
                }
            });

            // Polling Server AJAX untuk sinkronisasi data antrean & active call
            function fetchDisplayData() {
                if (isPolling) return;
                isPolling = true;

                fetch('/api/antrean/display-data', {
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    isPolling = false;
                    if (!data || !data.status) return;

                    // Deteksi Reset Display dari tab/browser lain
                    if (data.reset_timestamp && data.reset_timestamp > lastResetTimestamp) {
                        if (lastResetTimestamp !== 0) {
                            resetDisplayState();
                        }
                        lastResetTimestamp = data.reset_timestamp;
                    }

                    // Sinkronisasi data queue
                    cachedQueueData = {
                        antrean_semua: data.antrean_semua || [],
                        antrean_poli: data.antrean_poli || [],
                        antrean_kasir: data.antrean_kasir || [],
                        antrean_apotek: data.antrean_apotek || [],
                        dokter_jaga: data.dokter_jaga || null
                    };
                    renderQueueTable();

                    // Update nama dokter/petugas yang sedang login
                    const dokterEl = document.getElementById('hero-dokter-jaga');
                    if (dokterEl) {
                        if (activeCall && activeCall.dokter) {
                            dokterEl.textContent = activeCall.dokter;
                        } else if (data.dokter_jaga && data.dokter_jaga.nama) {
                            dokterEl.textContent = data.dokter_jaga.nama;
                        } else {
                            dokterEl.textContent = '-';
                        }
                    }

                    // Update Card Sedang Periksa (Poli)
                    const poliActiveEl = document.getElementById('poli-active-num');
                    const poliNameEl = document.getElementById('poli-active-name');
                    const poliAsramaEl = document.getElementById('poli-active-asrama');
                    const badgePoli = document.getElementById('badge-poli-count');
                    if (badgePoli) badgePoli.textContent = `${(data.antrean_poli || []).length} Pasien`;
                    if (data.antrean_poli && data.antrean_poli.length > 0) {
                        const inExam = data.antrean_poli.find(p => (p.status || '').includes('DIPERIKSA')) || data.antrean_poli[0];
                        if (poliActiveEl && inExam) poliActiveEl.textContent = inExam.nomor;
                        if (poliNameEl && inExam) poliNameEl.textContent = inExam.nama;
                        if (poliAsramaEl && inExam) poliAsramaEl.textContent = inExam.asrama || '-';
                    } else if (!activeCall || !(activeCall.tujuan || '').toLowerCase().includes('periksa')) {
                        if (poliActiveEl) poliActiveEl.textContent = '--';
                        if (poliNameEl) poliNameEl.textContent = 'Menunggu Pemeriksaan...';
                        if (poliAsramaEl) poliAsramaEl.textContent = '-';
                    }

                    // Update Card Sedang Kasir: Kosongkan sebelum ada pemanggilan aktif oleh kasir
                    const kasirActiveEl = document.getElementById('kasir-active-num');
                    const kasirNameEl = document.getElementById('kasir-active-name');
                    const kasirAsramaEl = document.getElementById('kasir-active-asrama');
                    const badgeKasir = document.getElementById('badge-kasir-count');
                    if (badgeKasir) badgeKasir.textContent = `${(data.antrean_kasir || []).length} Tagihan`;

                    const isKasirActiveCall = activeCall && ((activeCall.tujuan || '').toLowerCase().includes('kasir') || (activeCall.tujuan || '').toLowerCase().includes('bayar'));
                    if (isKasirActiveCall) {
                        if (kasirActiveEl) kasirActiveEl.textContent = activeCall.nomor_antrean;
                        if (kasirNameEl) kasirNameEl.textContent = activeCall.nama || 'Santri';
                        if (kasirAsramaEl) kasirAsramaEl.textContent = activeCall.asrama || '-';
                    } else {
                        if (kasirActiveEl) kasirActiveEl.textContent = '--';
                        if (kasirNameEl) kasirNameEl.textContent = 'Menunggu Pembayaran...';
                        if (kasirAsramaEl) kasirAsramaEl.textContent = '-';
                    }

                    // Update Card Sedang Apotek
                    const apotekActiveEl = document.getElementById('apotek-active-num');
                    const apotekNameEl = document.getElementById('apotek-active-name');
                    const apotekAsramaEl = document.getElementById('apotek-active-asrama');
                    const badgeApotek = document.getElementById('badge-apotek-count');
                    if (badgeApotek) badgeApotek.textContent = `${(data.antrean_apotek || []).length} Resep`;
                    if (data.antrean_apotek && data.antrean_apotek.length > 0) {
                        const nextApotek = data.antrean_apotek.find(a => a.status === 'DIPROSES') || data.antrean_apotek[0];
                        if (apotekActiveEl && (!activeCall || !(activeCall.tujuan || '').toLowerCase().includes('apotek'))) {
                            apotekActiveEl.textContent = nextApotek.nomor;
                        }
                        if (apotekNameEl && nextApotek) apotekNameEl.textContent = nextApotek.nama;
                        if (apotekAsramaEl && nextApotek) apotekAsramaEl.textContent = nextApotek.asrama || '-';
                    } else if (!activeCall || !(activeCall.tujuan || '').toLowerCase().includes('apotek')) {
                        if (apotekActiveEl) apotekActiveEl.textContent = '--';
                        if (apotekNameEl) apotekNameEl.textContent = 'Menunggu Resep Obat...';
                        if (apotekAsramaEl) apotekAsramaEl.textContent = '-';
                    }

                    // Sinkronisasi Active Call dari Server
                    if (data.active_call && data.active_call.nomor_antrean) {
                        const serverCallId = data.active_call.call_id || (data.active_call.nomor_antrean + '_' + (data.active_call.timestamp || ''));
                        if (serverCallId !== lastProcessedCallId) {
                            enqueueCall(data.active_call, true);
                        } else if (!activeCall) {
                            enqueueCall(data.active_call, false);
                        }
                    } else if (!data.active_call && activeCall) {
                        resetDisplayState();
                    }
                })
                .catch(() => {
                    isPolling = false;
                });
            }

            // Polling server setiap 2.5 detik
            setInterval(fetchDisplayData, 2500);
            fetchDisplayData();

            // -------------------------------------------------------------
            // YOUTUBE TV PLAYER: SILENT (MUTE), AUTO-NEXT & AUTO-REPLAY
            // -------------------------------------------------------------
            const YOUTUBE_PLAYLIST = @json($ytIds);
            const YOUTUBE_VIDEO_ID = YOUTUBE_PLAYLIST[0] || 'MzuKOouEHnM';
            let currentVideoIndex = 0;
            let ytTvPlayer = null;

            function updateVideoLoopBadge() {
                const badge = document.getElementById('tv-video-loop-badge');
                if (!badge) return;
                if (YOUTUBE_PLAYLIST.length > 1) {
                    badge.textContent = 'Mute • Auto-Next (' + (currentVideoIndex + 1) + '/' + YOUTUBE_PLAYLIST.length + ')';
                } else {
                    badge.textContent = 'Mute • Auto-Replay';
                }
            }

            function playNextTvVideo(playerTarget) {
                const player = playerTarget || ytTvPlayer;
                currentVideoIndex = (currentVideoIndex + 1) % YOUTUBE_PLAYLIST.length;
                const nextId = YOUTUBE_PLAYLIST[currentVideoIndex] || YOUTUBE_VIDEO_ID;
                updateVideoLoopBadge();

                if (player && typeof player.loadVideoById === 'function') {
                    try {
                        if (YOUTUBE_PLAYLIST.length === 1 && typeof player.seekTo === 'function') {
                            player.seekTo(0);
                            player.mute();
                            player.playVideo();
                        } else {
                            player.loadVideoById({ videoId: nextId, startSeconds: 0 });
                            player.mute();
                            player.playVideo();
                        }
                        return;
                    } catch (_) {}
                }
                window.reloadTvVideo();
            }

            window.onYouTubeIframeAPIReady = function() {
                try {
                    ytTvPlayer = new YT.Player('tv-youtube-player', {
                        videoId: YOUTUBE_VIDEO_ID,
                        playerVars: {
                            autoplay: 1,
                            mute: 1,
                            loop: 1,
                            playlist: YOUTUBE_PLAYLIST.join(','),
                            controls: 0,
                            showinfo: 0,
                            rel: 0,
                            modestbranding: 1,
                            playsinline: 1,
                            disablekb: 1,
                            fs: 0,
                            iv_load_policy: 3
                        },
                        events: {
                            'onReady': function(event) {
                                try {
                                    updateVideoLoopBadge();
                                    event.target.mute();
                                    event.target.playVideo();
                                } catch (_) {}
                            },
                            'onStateChange': function(event) {
                                if (event.data === 0) {
                                    playNextTvVideo(event.target);
                                }
                            },
                            'onError': function(event) {
                                setTimeout(function() {
                                    playNextTvVideo(event.target);
                                }, 2500);
                            }
                        }
                    });
                } catch (_) {}
            };

            window.reloadTvVideo = function() {
                const iframe = document.getElementById('tv-youtube-player');
                if (!iframe) return;

                const activeId = YOUTUBE_PLAYLIST[currentVideoIndex] || YOUTUBE_VIDEO_ID;
                if (ytTvPlayer && typeof ytTvPlayer.loadVideoById === 'function') {
                    try {
                        ytTvPlayer.loadVideoById({
                            videoId: activeId,
                            startSeconds: 0
                        });
                        ytTvPlayer.mute();
                        ytTvPlayer.playVideo();
                        return;
                    } catch (_) {}
                }

                const baseUrl = 'https://www.youtube-nocookie.com/embed/' + activeId;
                const params = '?autoplay=1&mute=1&loop=1&playlist=' + YOUTUBE_PLAYLIST.join(',') + '&controls=0&showinfo=0&rel=0&modestbranding=1&playsinline=1&enablejsapi=1&t=' + Date.now();
                iframe.src = baseUrl + params;
            };

            document.addEventListener('click', function() {
                if (ytTvPlayer && typeof ytTvPlayer.playVideo === 'function') {
                    try {
                        ytTvPlayer.mute();
                        ytTvPlayer.playVideo();
                    } catch (_) {}
                }
            }, { once: false });

        })();
    </script>
</body>
</html>
