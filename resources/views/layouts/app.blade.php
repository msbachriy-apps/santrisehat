<!DOCTYPE html>
<html lang="id" class="m-0 p-0 border-t-0 overflow-x-clip max-w-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
        (function() {
            try {
                if (localStorage.getItem('sidebar_collapsed') === 'true' && window.innerWidth >= 768) {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>
    <title>@yield('title', 'Dashboard') | {{ $pengaturanKlinik->nama_klinik ?? 'SantriSehat' }}</title>
    
    @if(isset($pengaturanKlinik->favicon) && $pengaturanKlinik->favicon && \Illuminate\Support\Facades\Storage::disk('public')->exists($pengaturanKlinik->favicon))
        <link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::url($pengaturanKlinik->favicon) }}">
    @endif

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <!-- Fallback Tailwind CSS (Play CDN) -->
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
                                200: '#bfdbfe',
                                300: '#93c5fd',
                                400: '#60a5fa',
                                500: '#3b82f6',
                                600: '#2563eb', // Core Primary
                                700: '#1d4ed8', // Hover Primary
                                800: '#1e40af',
                                900: '#1e3a8a',
                            },
                            slate: {
                                50: '#f8fafc',
                                100: '#f1f5f9',
                                200: '#e2e8f0',
                                300: '#cbd5e1',
                                400: '#94a3b8',
                                500: '#64748b',
                                600: '#475569',
                                700: '#334155',
                                800: '#1e293b',
                                900: '#0f172a',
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
            border-top: 0 !important;
            border-top-width: 0 !important;
            border-top-style: none !important;
            border-top-color: transparent !important;
            outline: none !important;
            box-shadow: none !important;
            background-color: #ffffff;
            color: #334155;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        /* Custom scrollbar untuk sidebar */
        .sidebar-scroll::-webkit-scrollbar {
            width: 4px;
        }
        .sidebar-scroll::-webkit-scrollbar-track {
            background: #0f172a;
        }
        .sidebar-scroll::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 4px;
        }

        /* Sidebar transition and collapse system */
        #app-sidebar {
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1), transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        a[href],
        button:not(:disabled),
        summary,
        select:not(:disabled),
        label[for],
        [role="button"]:not([aria-disabled="true"]) {
            cursor: pointer;
        }
        button:disabled,
        select:disabled,
        input:disabled {
            cursor: not-allowed;
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
        #sidebar-backdrop {
            transition: opacity 0.3s ease;
        }

        /* Desktop Collapsed state (>= 768px) */
        @media (min-width: 768px) {
            .sidebar-collapsed #app-sidebar {
                width: 4.75rem !important; /* 76px */
            }
            .sidebar-collapsed .sidebar-hide-on-collapse {
                display: none !important;
            }
            .sidebar-collapsed .sidebar-show-on-collapse {
                display: block !important;
            }
            .sidebar-collapsed .sidebar-brand-header {
                padding-left: 0.5rem !important;
                padding-right: 0.5rem !important;
                justify-content: center !important;
            }
            .sidebar-collapsed .sidebar-user-card {
                margin-left: 0.5rem !important;
                margin-right: 0.5rem !important;
                padding: 0.75rem 0.5rem !important;
                justify-content: center !important;
            }
            .sidebar-collapsed .sidebar-nav-container {
                padding-left: 0.5rem !important;
                padding-right: 0.5rem !important;
            }
            .sidebar-collapsed .sidebar-nav-link {
                justify-content: center !important;
                padding-left: 0.5rem !important;
                padding-right: 0.5rem !important;
                gap: 0 !important;
            }
            .sidebar-collapsed .sidebar-nav-link svg {
                margin: 0 !important;
                width: 1.25rem !important;
                height: 1.25rem !important;
            }
            .sidebar-collapsed .sidebar-footer {
                padding: 0.75rem 0.5rem !important;
            }
            .sidebar-collapsed .sidebar-logout-btn {
                padding: 0.625rem 0.5rem !important;
                justify-content: center !important;
                gap: 0 !important;
            }
            .sidebar-collapsed #sidebar-toggle-icon {
                transform: rotate(180deg);
            }
            .sidebar-collapsed #app-header {
                left: 4.75rem !important;
            }
        }

        #app-header {
            position: fixed !important;
            top: 0 !important;
            right: 0 !important;
            z-index: 40 !important;
        }

        /* Mobile Drawer ( < 768px ) */
        @media (max-width: 767px) {
            #app-sidebar {
                position: fixed !important;
                top: 0 !important;
                bottom: 0 !important;
                left: 0 !important;
                z-index: 50 !important;
                transform: translateX(-100%);
                width: 16rem !important;
            }
            body.sidebar-mobile-open #app-sidebar {
                transform: translateX(0) !important;
            }
            #sidebar-backdrop {
                display: none;
            }
            body.sidebar-mobile-open #sidebar-backdrop {
                display: block !important;
            }
            body.sidebar-mobile-open {
                overflow: hidden;
            }
        }
        @media print {
            aside, header, footer, .no-print, button, form, .sidebar-scroll {
                display: none !important;
            }
            .print-only, .print\:block {
                display: block !important;
            }
            .print\:flex {
                display: flex !important;
            }
            .print\:table {
                display: table !important;
            }
            body {
                background-color: white !important;
                color: #000 !important;
                font-size: 11pt;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }
            .bg-white, .bg-slate-50 {
                background: white !important;
            }
            .shadow-sm, .shadow-md, .shadow-lg, .shadow-xl {
                box-shadow: none !important;
            }
            .border, .border-slate-200 {
                border-color: #cbd5e1 !important;
            }
            table {
                width: 100% !important;
                border-collapse: collapse !important;
            }
            th, td {
                padding: 6px 8px !important;
            }
            @page {
                size: A4 portrait;
                margin: 1.5cm 1cm;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="m-0 p-0 antialiased bg-slate-50 text-slate-800 block md:flex overflow-x-clip max-w-full">

    @php
        $currentUser = auth()->user();
        $userRole = strtoupper(is_object($currentUser?->role) ? $currentUser->role->value : (string) ($currentUser?->role ?? 'GUEST'));
        $roleName = $currentUser?->nama_lengkap ?? 'Petugas';
    @endphp

    <!-- Sidebar Terpadu (Lebar Relatif Fleksibel & Menyatu) -->
    <aside id="app-sidebar" class="w-64 shrink-0 bg-slate-900 border-r border-slate-800 flex flex-col z-30 transition-all duration-200 sticky top-0 h-dvh select-none overflow-hidden">
        @include('layouts.partials.sidebar')
    </aside>

    <!-- Mobile Sidebar Backdrop Overlay -->
    <div id="sidebar-backdrop" 
         onclick="toggleSidebar(false)" 
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-40 hidden md:hidden transition-opacity duration-300">
    </div>

    <!-- Kolom Kerja Utama (Navbar + Konten Utama) - Mengalir bebas, fixed header selalu on-top -->
    <div class="flex-1 flex flex-col min-w-0 w-full max-w-full overflow-x-clip bg-slate-50 min-h-dvh pt-16">
        
        <!-- Navbar Atas Menyatu Penuh (Fixed On-Top di Semua Layar) -->
        <header id="app-header" class="fixed top-0 right-0 left-0 md:left-64 h-16 bg-white/95 backdrop-blur-xs border-b border-slate-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between z-40 shadow-xs transition-all duration-200">
            @include('layouts.partials.navbar')
        </header>

        <!-- Offline network warning banner -->
        <div id="network-offline-banner" class="hidden fixed top-0 inset-x-0 z-50 bg-rose-600 text-white px-4 sm:px-6 py-2.5 shadow-md flex flex-wrap items-center justify-between gap-2 transition-all duration-300">
            <div class="flex items-center gap-3">
                <div class="w-6 h-6 rounded-lg bg-rose-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div class="text-xs">
                    <span class="font-bold">Koneksi Jaringan Terputus (Mode Offline)!</span>
                    <span class="text-rose-100 ml-1">Sistem mendeteksi perangkat Anda sedang tidak terhubung ke jaringan server/internet. Hindari memuat ulang (refresh) halaman agar data formulir tidak hilang.</span>
                </div>
            </div>
            <button type="button" onclick="checkNetworkNow(true)" class="px-3 py-1 bg-white/20 hover:bg-white/30 text-white text-[11px] font-bold rounded-lg transition-all flex items-center gap-1.5 shrink-0">
                <svg id="network-refresh-icon" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Cek Ulang</span>
            </button>
        </div>

        <!-- GLOBAL FLASH NOTIFICATION (TOAST) -->
        <x-flash-notification />

        <!-- Area Konten Utama Terpadu (Mengalir Bebas, Mengikuti Skala Zoom) -->
        <main class="flex-1 w-full p-4 sm:p-6 lg:p-8 min-w-0">
            <div class="w-full min-w-0 space-y-6">
                @yield('content')
            </div>
        </main>

        <!-- FOOTER -->
        <footer class="w-full min-h-12 bg-white border-t border-slate-200 px-4 sm:px-6 py-2 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 shrink-0 mt-auto">
            <span>&copy; {{ date('Y') }} SantriSehat Poskestren</span>
            <span>Versi 2.0</span>
        </footer>

    </div>

    <!-- Script Deteksi Real-Time Jaringan Online/Offline -->
    <script>
        (function() {
            const pingUrl = "{{ route('ping', [], false) }}";
            const badge = document.getElementById('network-status-badge');
            const pingDot = document.getElementById('network-ping-dot');
            const solidDot = document.getElementById('network-solid-dot');
            const iconContainer = document.getElementById('network-status-icon');
            const textLabel = document.getElementById('network-status-text');
            const subLabel = document.getElementById('network-status-sub');
            const offlineBanner = document.getElementById('network-offline-banner');
            const refreshIcon = document.getElementById('network-refresh-icon');

            const wifiOnlineSvg = `<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.393 9.393c5.857-5.857 15.355-5.857 21.213 0"/></svg>`;
            const wifiOfflineSvg = `<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636a9 9 0 010 12.728m0 0l-12.728-12.728m0 12.728a9 9 0 010-12.728M12 18h.01"/></svg>`;

            let isChecking = false;

            function setOnlineUI() {
                if (!badge) return;

                badge.className = "w-9 h-9 inline-flex items-center justify-center rounded-full border transition-all duration-300 shadow-xs select-none bg-emerald-50 text-emerald-600 border-emerald-200/80 hover:bg-emerald-100/60 cursor-pointer";
                badge.setAttribute('title', 'Status Jaringan: Terhubung (Online) • Klik untuk mengecek ulang');

                if (pingDot) {
                    pingDot.className = "animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75";
                    pingDot.style.display = "";
                }
                if (solidDot) {
                    solidDot.className = "relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500";
                }
                if (iconContainer) {
                    iconContainer.className = "flex items-center text-emerald-600";
                    iconContainer.innerHTML = wifiOnlineSvg;
                }
                if (textLabel) {
                    textLabel.textContent = "Online";
                    textLabel.className = "text-xs font-bold tracking-wide text-emerald-800";
                }
                if (subLabel) {
                    subLabel.className = "hidden sm:inline text-[11px] font-normal text-emerald-600/90";
                    subLabel.textContent = "• Terhubung";
                }
                if (offlineBanner) {
                    offlineBanner.classList.add('hidden');
                }
            }

            function setOfflineUI() {
                if (!badge) return;

                badge.className = "w-9 h-9 inline-flex items-center justify-center rounded-full border transition-all duration-300 shadow-xs select-none bg-rose-50 text-rose-600 border-rose-300 animate-pulse hover:bg-rose-100 cursor-pointer";
                badge.setAttribute('title', 'Status Jaringan: Terputus (Offline) • Klik untuk mengecek ulang');

                if (pingDot) {
                    pingDot.style.display = "none";
                }
                if (solidDot) {
                    solidDot.className = "relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500";
                }
                if (iconContainer) {
                    iconContainer.className = "flex items-center text-rose-600";
                    iconContainer.innerHTML = wifiOfflineSvg;
                }
                if (textLabel) {
                    textLabel.textContent = "Offline";
                    textLabel.className = "text-xs font-bold tracking-wide text-rose-800";
                }
                if (subLabel) {
                    subLabel.className = "hidden sm:inline text-[11px] font-normal text-rose-600/90";
                    subLabel.textContent = "• Terputus";
                }
                if (offlineBanner) {
                    offlineBanner.classList.remove('hidden');
                }
            }

            window.checkNetworkNow = async function(userTriggered = false) {
                if (isChecking) return;
                isChecking = true;

                if (userTriggered && refreshIcon) {
                    refreshIcon.classList.add('animate-spin');
                }

                if (!navigator.onLine) {
                    setOfflineUI();
                    isChecking = false;
                    if (refreshIcon) refreshIcon.classList.remove('animate-spin');
                    return;
                }

                try {
                    const controller = new AbortController();
                    const timeoutId = setTimeout(() => controller.abort(), 3500);

                    const response = await fetch(pingUrl + '?_t=' + Date.now(), {
                        method: 'GET',
                        cache: 'no-store',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        signal: controller.signal
                    });
                    clearTimeout(timeoutId);

                    if (response.ok) {
                        setOnlineUI();
                    } else {
                        setOfflineUI();
                    }
                } catch (e) {
                    setOfflineUI();
                } finally {
                    isChecking = false;
                    if (refreshIcon) {
                        setTimeout(() => refreshIcon.classList.remove('animate-spin'), 300);
                    }
                }
            };

            // Event Listeners browser
            window.addEventListener('online', function() {
                window.checkNetworkNow(false);
            });

            window.addEventListener('offline', function() {
                setOfflineUI();
            });

            // Initial state evaluation on page load
            if (navigator.onLine) {
                setOnlineUI();
                setTimeout(() => window.checkNetworkNow(false), 800);
            } else {
                setOfflineUI();
            }
        })();
    </script>

    <!-- Global UX State: Button Loading & Anti Double Submit -->
    <script>
        (function() {
            const spinnerHtml = '<span class="inline-block w-4 h-4 border-2 border-current border-t-transparent rounded-full animate-spin mr-2 align-middle"></span>';

            function getLoadingText(button) {
                if (button.dataset.loadingText) {
                    return button.dataset.loadingText;
                }
                const text = (button.innerText || button.textContent || '').trim().toLowerCase();
                
                if (text.includes('import') || text.includes('unggah') || text.includes('upload')) {
                    return 'Mengunggah data...';
                }
                if (text.includes('update') || text.includes('perbarui') || text.includes('ubah')) {
                    return 'Memperbarui...';
                }
                if (text.includes('simpan') || text.includes('tambah') || text.includes('buat') || text.includes('admisi') || text.includes('checkout') || text.includes('save') || text.includes('bayar')) {
                    return 'Menyimpan...';
                }
                if (text.includes('hapus') || text.includes('batal') || text.includes('reset') || text.includes('delete')) {
                    return 'Memproses...';
                }
                return 'Memproses...';
            }

            window.setButtonLoading = function(button, customText = null) {
                if (!button || button.dataset.loadingActive === 'true') return;

                button.dataset.originalHtml = button.innerHTML;
                button.dataset.originalDisabled = button.disabled ? 'true' : 'false';
                button.dataset.loadingActive = 'true';

                const loadingText = customText || getLoadingText(button);
                button.innerHTML = '<span class="inline-flex items-center justify-center">' + spinnerHtml + '<span>' + loadingText + '</span></span>';
                button.disabled = true;
                button.classList.add('opacity-75', 'cursor-not-allowed');
            };

            window.resetButtonLoading = function(button) {
                if (!button || button.dataset.loadingActive !== 'true') return;

                if (button.dataset.originalHtml !== undefined) {
                    button.innerHTML = button.dataset.originalHtml;
                    delete button.dataset.originalHtml;
                }
                if (button.dataset.originalDisabled === 'false') {
                    button.disabled = false;
                }
                delete button.dataset.originalDisabled;
                delete button.dataset.loadingActive;

                button.classList.remove('opacity-75', 'cursor-not-allowed');
            };

            // Global helper for AJAX modal submission
            window.submitModalAjax = async function(formElement, options = {}) {
                if (!formElement) return;

                if (formElement.checkValidity && !formElement.checkValidity()) {
                    if (formElement.reportValidity) formElement.reportValidity();
                    return;
                }

                const submitBtn = formElement.querySelector('button[type="submit"]:not([disabled]), input[type="submit"]:not([disabled])');
                if (submitBtn) {
                    window.setButtonLoading(submitBtn);
                }

                const url = formElement.getAttribute('action') || window.location.href;
                const method = (formElement.getAttribute('method') || 'POST').toUpperCase();
                const formData = new FormData(formElement);

                try {
                    const response = await fetch(url, {
                        method: method,
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json().catch(() => ({}));

                    if (response.ok && (data.status === true || data.status === 'success' || response.status === 200 || response.status === 201)) {
                        const successMsg = data.message || 'Data berhasil disimpan.';
                        if (typeof window.showToast === 'function') {
                            window.showToast(successMsg, 'success');
                        }

                        if (options.modalId) {
                            const modal = document.getElementById(options.modalId);
                            if (modal) modal.classList.add('hidden');
                        }

                        if (typeof options.onSuccess === 'function') {
                            options.onSuccess(data);
                        } else {
                            setTimeout(() => {
                                window.location.reload();
                            }, 800);
                        }
                    } else {
                        let errorMsg = data.message || 'Terjadi kesalahan saat memproses data.';
                        if (data.errors && typeof data.errors === 'object') {
                            const firstKey = Object.keys(data.errors)[0];
                            if (firstKey && data.errors[firstKey] && data.errors[firstKey][0]) {
                                errorMsg = data.errors[firstKey][0];
                            }
                        }
                        if (typeof window.showToast === 'function') {
                            window.showToast(errorMsg, 'error');
                        }
                        if (submitBtn) {
                            window.resetButtonLoading(submitBtn);
                        }
                        if (typeof options.onError === 'function') {
                            options.onError(data, response.status);
                        }
                    }
                } catch (err) {
                    if (typeof window.showToast === 'function') {
                        window.showToast('Gagal terhubung ke server. Periksa koneksi Anda.', 'error');
                    }
                    if (submitBtn) {
                        window.resetButtonLoading(submitBtn);
                    }
                    if (typeof options.onError === 'function') {
                        options.onError(err);
                    }
                }
            };

            // Track last clicked submit button
            let lastClickedSubmitBtn = null;
            document.addEventListener('click', function(e) {
                const btn = e.target.closest('button[type="submit"], input[type="submit"]');
                if (btn) {
                    lastClickedSubmitBtn = btn;
                }
            }, true);

            // Global Form Submit Listener
            document.addEventListener('submit', function(e) {
                const form = e.target;
                if (!form || form.tagName !== 'FORM') return;

                // Skip if explicit opt-out
                if (form.hasAttribute('data-no-loading') || form.classList.contains('no-loading')) {
                    return;
                }

                // Check HTML5 client-side validation
                if (form.checkValidity && !form.checkValidity()) {
                    return;
                }

                // Find submit button in this form
                const submitBtn = (lastClickedSubmitBtn && form.contains(lastClickedSubmitBtn))
                    ? lastClickedSubmitBtn
                    : form.querySelector('button[type="submit"]:not([disabled]), input[type="submit"]:not([disabled])');

                if (!submitBtn || submitBtn.hasAttribute('data-no-loading')) return;

                // Activate button loading state
                setTimeout(function() {
                    window.setButtonLoading(submitBtn);
                }, 1);

                // If form opens in new tab, reset after short delay
                if (form.getAttribute('target') === '_blank') {
                    setTimeout(function() {
                        window.resetButtonLoading(submitBtn);
                    }, 1500);
                }
            }, false);

            // Revert loading state if HTML5 validation fails on any field
            document.addEventListener('invalid', function(e) {
                const form = e.target.form;
                if (form) {
                    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function(btn) {
                        window.resetButtonLoading(btn);
                    });
                }
            }, true);

            // Reset loading state on browser navigation restore (bfcache)
            window.addEventListener('pageshow', function() {
                document.querySelectorAll('button[data-loading-active="true"]').forEach(function(btn) {
                    window.resetButtonLoading(btn);
                });
            });
        })();
    </script>

    <!-- Modul Panggilan Antrean Suara (Dual-Engine Audio & Web Speech API) -->
    <script src="{{ asset('js/antrean-voice.js') }}?v={{ file_exists(public_path('js/antrean-voice.js')) ? filemtime(public_path('js/antrean-voice.js')) : '2.1' }}"></script>
    <script src="{{ asset('js/panggilan-antrean.js') }}?v={{ file_exists(public_path('js/panggilan-antrean.js')) ? filemtime(public_path('js/panggilan-antrean.js')) : '2.1' }}"></script>

    <!-- Floating Tooltip for Collapsed Sidebar -->
    <div id="sidebar-floating-tooltip" 
         class="pointer-events-none fixed z-50 -translate-y-1/2 px-3 py-1.5 rounded-lg bg-slate-950 text-white text-xs font-bold border border-slate-700 shadow-xl tracking-wide opacity-0 transition-opacity duration-150 whitespace-nowrap hidden">
    </div>

    <!-- Script Kontrol Sidebar Collapse & Mobile Drawer -->
    <script>
        (function() {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const floatingTooltip = document.getElementById('sidebar-floating-tooltip');

            window.isSidebarCollapsed = function() {
                return document.documentElement.classList.contains('sidebar-collapsed') ||
                       document.body.classList.contains('sidebar-collapsed');
            };

            window.toggleSidebar = function(forceState) {
                if (window.matchMedia('(max-width: 767px)').matches || window.innerWidth < 768) {
                    // Mobile Drawer Mode
                    const isOpen = document.body.classList.contains('sidebar-mobile-open');
                    const nextState = (typeof forceState === 'boolean') ? forceState : !isOpen;
                    if (nextState) {
                        document.body.classList.add('sidebar-mobile-open');
                        if (backdrop) backdrop.classList.remove('hidden');
                    } else {
                        document.body.classList.remove('sidebar-mobile-open');
                        if (backdrop) backdrop.classList.add('hidden');
                    }
                } else {
                    // Desktop Collapse Mode
                    const currentlyCollapsed = window.isSidebarCollapsed();
                    const nextCollapsed = (typeof forceState === 'boolean') ? !forceState : !currentlyCollapsed;
                    if (nextCollapsed) {
                        document.documentElement.classList.add('sidebar-collapsed');
                        document.body.classList.add('sidebar-collapsed');
                        try { localStorage.setItem('sidebar_collapsed', 'true'); } catch (e) {}
                    } else {
                        document.documentElement.classList.remove('sidebar-collapsed');
                        document.body.classList.remove('sidebar-collapsed');
                        try { localStorage.setItem('sidebar_collapsed', 'false'); } catch (e) {}
                    }
                    if (floatingTooltip) {
                        floatingTooltip.classList.add('hidden', 'opacity-0');
                    }
                }
            };

            // Floating Tooltip on Hover in Desktop Collapsed Mode
            if (floatingTooltip) {
                document.querySelectorAll('.sidebar-nav-link, .sidebar-logout-btn').forEach(function(link) {
                    link.addEventListener('mouseenter', function() {
                        if (!window.isSidebarCollapsed() || window.innerWidth < 768) return;
                        const tooltipText = this.getAttribute('data-tooltip') || this.getAttribute('title');
                        if (!tooltipText) return;

                        floatingTooltip.textContent = tooltipText;
                        const rect = this.getBoundingClientRect();
                        floatingTooltip.style.top = (rect.top + rect.height / 2) + 'px';
                        floatingTooltip.style.left = (rect.right + 12) + 'px';
                        floatingTooltip.classList.remove('hidden', 'opacity-0');
                        floatingTooltip.classList.add('opacity-100');
                    });

                    link.addEventListener('mouseleave', function() {
                        floatingTooltip.classList.add('opacity-0');
                        floatingTooltip.classList.remove('opacity-100');
                    });
                });
            }

            // Sync on Resize
            window.addEventListener('resize', function() {
                if (window.innerWidth >= 768) {
                    document.body.classList.remove('sidebar-mobile-open');
                    if (backdrop) backdrop.classList.add('hidden');
                    try {
                        if (localStorage.getItem('sidebar_collapsed') === 'true') {
                            document.documentElement.classList.add('sidebar-collapsed');
                            document.body.classList.add('sidebar-collapsed');
                        } else {
                            document.documentElement.classList.remove('sidebar-collapsed');
                            document.body.classList.remove('sidebar-collapsed');
                        }
                    } catch (e) {}
                }
            });
        })();

        // Global Live Search Helper (data-live-search + data-live-target)
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('form[data-live-search]').forEach(function(form) {
                const targetSel = form.getAttribute('data-live-target');
                const container = targetSel ? document.querySelector(targetSel) : null;
                if (!container) return;

                let timer = null;
                let controller = null;

                function runFetch(customUrl) {
                    const action = form.getAttribute('action') || window.location.pathname;
                    const params = new URLSearchParams(new FormData(form));
                    const url = customUrl || (action + '?' + params.toString());

                    if (controller) controller.abort();
                    controller = new AbortController();

                    fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                        signal: controller.signal
                    })
                        .then(function(res) {
                            if (!res.ok) throw new Error('HTTP ' + res.status);
                            return res.text();
                        })
                        .then(function(html) {
                            const doc = new DOMParser().parseFromString(html, 'text/html');
                            const fresh = doc.querySelector(targetSel);
                            if (fresh) {
                                container.innerHTML = fresh.innerHTML;
                                window.history.replaceState({}, '', url);
                                bindLinks();
                            }
                        })
                        .catch(function(err) {
                            if (err.name !== 'AbortError') console.error('Live search error:', err);
                        });
                }

                function bindLinks() {
                    container.querySelectorAll('a.page-link, nav[role="navigation"] a').forEach(function(a) {
                        a.addEventListener('click', function(e) {
                            e.preventDefault();
                            runFetch(this.getAttribute('href'));
                        });
                    });
                }

                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    clearTimeout(timer);
                    runFetch();
                });

                form.querySelectorAll('input[type="text"], input[type="search"]').forEach(function(inp) {
                    inp.addEventListener('input', function() {
                        clearTimeout(timer);
                        timer = setTimeout(function() { runFetch(); }, 250);
                    });
                });

                form.querySelectorAll('select').forEach(function(sel) {
                    sel.addEventListener('change', function() {
                        clearTimeout(timer);
                        runFetch();
                    });
                });

                bindLinks();
            });
        });
    </script>

    @stack('scripts')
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
