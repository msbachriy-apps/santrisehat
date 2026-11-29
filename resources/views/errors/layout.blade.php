<!DOCTYPE html>
<html lang="id" class="m-0 p-0 overflow-x-clip">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>@yield('code') - @yield('title') | SantriSehat Poskestren</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
</head>
<body class="m-0 min-h-dvh bg-slate-50 text-slate-800 antialiased flex flex-col justify-between p-5 sm:p-8 overflow-x-clip">

    <main class="w-full max-w-md mx-auto my-auto bg-white rounded-3xl border border-slate-200/90 shadow-xl shadow-slate-200/60 p-6 sm:p-8 text-center">
        <!-- Brand Header -->
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-blue-700 text-[11px] font-bold tracking-wide uppercase mb-6">
            <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
            SantriSehat Poskestren
        </div>

        <!-- Status Icon -->
        <div class="w-16 h-16 mx-auto mb-5 rounded-2xl flex items-center justify-center @yield('icon-bg', 'bg-blue-50 text-blue-600 border border-blue-100')">
            @yield('icon')
        </div>

        <!-- Error Code -->
        <div class="text-xs font-extrabold tracking-widest uppercase text-slate-400 mb-1.5 font-mono">
            Kode Status @yield('code')
        </div>

        <!-- Title & Description -->
        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight mb-2.5">
            @yield('title')
        </h1>
        <p class="text-sm text-slate-600 leading-relaxed mb-7">
            @yield('message')
        </p>

        <!-- Actions -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-2.5">
            @hasSection('actions')
                @yield('actions')
            @else
                <a href="{{ url('/') }}"
                   class="min-h-[46px] px-5 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-md shadow-blue-600/20 transition flex items-center justify-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    <span>Ke Halaman Utama</span>
                </a>
                <button type="button"
                        onclick="window.history.length > 1 ? window.history.back() : window.location.reload()"
                        class="min-h-[46px] px-5 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold transition flex items-center justify-center gap-2 cursor-pointer">
                    <span>Kembali</span>
                </button>
            @endif
        </div>
    </main>

    <footer class="mt-6 text-center text-xs text-slate-400">
        &copy; {{ date('Y') }} SantriSehat Poskestren
    </footer>

</body>
</html>
