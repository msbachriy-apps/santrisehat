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
<body class="m-0 min-h-dvh bg-white text-slate-800 antialiased flex flex-col justify-between px-6 py-8 overflow-x-clip">

    <main class="w-full max-w-md mx-auto my-auto text-center">
        <div class="text-5xl sm:text-6xl font-extrabold text-slate-200 tracking-tight font-mono mb-3 select-none">
            @yield('code')
        </div>

        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight mb-2">
            @yield('title')
        </h1>

        <p class="text-sm text-slate-500 leading-relaxed mb-7">
            @yield('message')
        </p>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-2.5">
            @hasSection('actions')
                @yield('actions')
            @else
                <a href="{{ url('/') }}"
                   class="min-h-[44px] px-5 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition flex items-center justify-center cursor-pointer">
                    Ke Halaman Utama
                </a>
                <button type="button"
                        onclick="window.history.length > 1 ? window.history.back() : window.location.reload()"
                        class="min-h-[44px] px-5 py-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold transition flex items-center justify-center cursor-pointer">
                    Kembali
                </button>
            @endif
        </div>
    </main>

    <footer class="mt-8 text-center text-xs text-slate-400">
        &copy; {{ date('Y') }} SantriSehat Poskestren
    </footer>

</body>
</html>
