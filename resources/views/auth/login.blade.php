@extends('layouts.guest')

@section('title', 'Masuk - SantriSehat V2')

@push('styles')
<style>
    body {
        background-color: #ffffff !important;
    }
    @media (min-width: 1024px) {
        body {
            background-color: #0b0f19 !important;
        }
    }
</style>
@endpush

@section('content')
<div class="min-h-dvh relative flex items-stretch lg:items-center justify-center p-0 lg:p-8 font-sans overflow-x-clip bg-white lg:bg-slate-950">
    <!-- Background Canvas Gelap (Khusus Desktop) -->
    <div class="hidden lg:block absolute inset-0 bg-slate-950 bg-[radial-gradient(ellipse_80%_80%_at_50%_-20%,rgba(30,58,138,0.35),rgba(11,15,25,1))]"></div>
    <div class="hidden lg:block absolute -top-40 -left-40 w-[520px] h-[520px] bg-blue-600/15 rounded-full blur-[100px] pointer-events-none"></div>
    <div class="hidden lg:block absolute -bottom-40 -right-40 w-[520px] h-[520px] bg-indigo-600/15 rounded-full blur-[100px] pointer-events-none"></div>
    <div class="hidden lg:block absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[700px] h-[700px] bg-blue-500/10 rounded-full blur-[130px] pointer-events-none"></div>
    <div class="hidden lg:block absolute inset-0 backdrop-blur-[2px] bg-black/20 pointer-events-none"></div>

    <!-- Container Utama: Full-Screen App Sheet di Mobile, Split Card 2 Kolom di Desktop -->
    <div class="w-full lg:max-w-5xl bg-white lg:rounded-[28px] lg:shadow-2xl lg:shadow-black/60 overflow-hidden flex flex-col min-h-dvh lg:min-h-0 lg:grid lg:grid-cols-2 lg:border lg:border-slate-800/40 relative z-10">

        <!-- ============================================================
             HEADER KHUSUS MOBILE (< lg): Nyaman, Proporsional, & Modern
             ============================================================ -->
        <div class="lg:hidden shrink-0 px-6 pt-10 pb-12 text-white relative overflow-hidden select-none"
             style="background: linear-gradient(145deg, #1d4ed8 0%, #2563eb 60%, #1e40af 100%);">
            <svg class="absolute inset-0 w-full h-full pointer-events-none opacity-15" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                <g transform="translate(220, 40) rotate(-20)">
                    <rect x="-80" y="-80" width="220" height="220" rx="32" fill="none" stroke="white" stroke-width="1.5"/>
                    <rect x="-50" y="-50" width="220" height="220" rx="32" fill="none" stroke="white" stroke-width="1.5"/>
                </g>
            </svg>
            <div class="relative z-10 flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-white/15 backdrop-blur-sm border border-white/25 flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-7 h-7 text-white" viewBox="0 0 64 64" fill="currentColor">
                        <rect x="28" y="4" width="8" height="56" rx="4"/>
                        <rect x="4" y="28" width="56" height="8" rx="4"/>
                        <rect x="28" y="4" width="8" height="56" rx="4" transform="rotate(45 32 32)"/>
                        <rect x="28" y="4" width="8" height="56" rx="4" transform="rotate(-45 32 32)"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-white/15 text-[10px] font-bold tracking-wider uppercase text-blue-100 mb-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        SIM-Poskestren V2
                    </div>
                    <h1 class="text-2xl font-black tracking-tight text-white leading-tight">SantriSehat</h1>
                    <p class="text-xs text-blue-100/90 truncate">Poskestren Darul Ulum Banyuanyar</p>
                </div>
            </div>
        </div>

        <!-- ============================================================
             SISI KIRI DESKTOP (>= lg): Biru Royal Poskestren
             ============================================================ -->
        <div class="hidden lg:flex p-12 xl:p-14 text-white flex-col justify-between relative overflow-hidden select-none min-h-[580px]"
             style="background: linear-gradient(145deg, #1d4ed8 0%, #2563eb 55%, #1e40af 100%); color: #ffffff;">
            
            <!-- Wireframe Geometris Perspektif Bersih -->
            <svg class="absolute inset-0 w-full h-full pointer-events-none overflow-hidden" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
                <g transform="translate(240, 290) rotate(-28)">
                    <rect x="-140" y="-160" width="380" height="380" rx="42" fill="none" stroke="white" stroke-opacity="0.12" stroke-width="1.5"/>
                    <rect x="-105" y="-125" width="380" height="380" rx="42" fill="none" stroke="white" stroke-opacity="0.09" stroke-width="1.5"/>
                    <rect x="-70" y="-90" width="380" height="380" rx="42" fill="none" stroke="white" stroke-opacity="0.07" stroke-width="1.5"/>
                    <rect x="-35" y="-55" width="380" height="380" rx="42" fill="none" stroke="white" stroke-opacity="0.05" stroke-width="1.5"/>
                </g>
            </svg>

            <div class="relative z-10">
                <div class="mb-12">
                    <svg class="w-16 h-16 text-white drop-shadow-sm" viewBox="0 0 64 64" fill="currentColor">
                        <rect x="28" y="4" width="8" height="56" rx="4"/>
                        <rect x="4" y="28" width="56" height="8" rx="4"/>
                        <rect x="28" y="4" width="8" height="56" rx="4" transform="rotate(45 32 32)"/>
                        <rect x="28" y="4" width="8" height="56" rx="4" transform="rotate(-45 32 32)"/>
                    </svg>
                </div>

                <div class="space-y-1">
                    <h1 class="text-5xl font-black text-white tracking-tight leading-none">
                        Halo
                    </h1>
                    <h2 class="text-5xl font-black text-white tracking-tight leading-tight flex items-center gap-2">
                        <span>SantriSehat!</span>
                        <span class="inline-block transform hover:rotate-12 transition-transform duration-200 text-4xl select-none">👋</span>
                    </h2>
                </div>

                <p class="text-base text-blue-100/90 font-normal leading-relaxed mt-6 max-w-sm">
                    Pelayanan kesehatan terpadu dan terintegrasi untuk santri Pondok Pesantren Darul Ulum Banyuanyar.
                </p>
            </div>

            <div class="relative z-10 pt-10 text-sm text-blue-200/80 font-normal">
                &copy; {{ date('Y') }} SantriSehat Poskestren
            </div>
        </div>

        <!-- ============================================================
             FORMULIR LOGIN (Sheet Naik di Mobile, Kolom Kanan di Desktop)
             ============================================================ -->
        <div class="bg-white -mt-6 lg:mt-0 rounded-t-[28px] lg:rounded-none px-6 pt-7 pb-6 sm:p-10 lg:p-14 flex flex-col justify-between relative z-20 flex-1">
            <div class="my-auto lg:my-0 py-2 lg:py-0">
                <!-- Brand Title (Desktop) -->
                <div class="hidden lg:flex items-center justify-between mb-10">
                    <span class="text-2xl font-black text-slate-900 tracking-tight">SantriSehat</span>
                    <span class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 text-[11px] font-bold border border-blue-100">SIM-Poskestren</span>
                </div>

                <!-- Judul & Subtitle -->
                <div class="mb-5 lg:mb-8">
                    <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                        Masuk ke Sistem
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1.5 leading-relaxed">
                        Gunakan akun petugas Anda untuk mengakses layanan Poskestren.
                    </p>
                </div>

                <!-- Notifikasi Status / Sukses -->
                @if(session('status') || session('success'))
                <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200/90 text-xs font-semibold text-emerald-800 flex items-center gap-2.5 shadow-2xs">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ session('status') ?? session('success') }}</span>
                </div>
                @endif

                <!-- Notifikasi Error -->
                @if($errors->any())
                <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200/90 text-xs font-semibold text-rose-700 shadow-2xs">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <!-- Form Login -->
                <form method="POST" action="{{ route('login') }}" id="login-form" class="space-y-3.5 lg:space-y-4" autocomplete="off">
                    @csrf

                    <!-- Input Username -->
                    <div>
                        <label for="username" class="block text-xs font-bold text-slate-700 mb-1.5">Username / ID Petugas</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            </span>
                            <input type="text" 
                                   id="username" 
                                   name="username" 
                                   value="{{ (session('just_logged_out') || session('success')) ? '' : old('username') }}" 
                                   @if(session('just_logged_out') || session('success')) readonly onfocus="this.removeAttribute('readonly');" onmousedown="this.removeAttribute('readonly');" @endif
                                   required 
                                   autocomplete="off"
                                   autocapitalize="none"
                                   spellcheck="false"
                                   placeholder="Masukkan username petugas" 
                                   class="w-full min-h-[46px] pl-10 pr-4 py-3 text-base sm:text-sm text-slate-900 bg-slate-50/80 border border-slate-200 rounded-xl focus:outline-none focus:bg-white focus:border-blue-600 focus:ring-4 focus:ring-blue-100 transition shadow-2xs placeholder:text-slate-400 font-medium">
                        </div>
                    </div>

                    <!-- Input Password -->
                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                            </span>
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   value=""
                                   @if(session('just_logged_out') || session('success')) readonly onfocus="this.removeAttribute('readonly');" onmousedown="this.removeAttribute('readonly');" @endif
                                   required 
                                   autocomplete="new-password"
                                   placeholder="••••••••" 
                                   class="w-full min-h-[46px] pl-10 pr-12 py-3 text-base sm:text-sm text-slate-900 bg-slate-50/80 border border-slate-200 rounded-xl focus:outline-none focus:bg-white focus:border-blue-600 focus:ring-4 focus:ring-blue-100 transition shadow-2xs placeholder:text-slate-400 font-medium">
                            <button type="button" 
                                    onclick="togglePasswordVisibility()" 
                                    class="absolute inset-y-0 right-0 min-w-[44px] flex items-center justify-center text-slate-400 hover:text-slate-600 transition cursor-pointer" 
                                    aria-label="Lihat kata sandi">
                                <svg id="eye-icon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-0.5">
                        <label class="inline-flex items-center gap-2.5 py-1 cursor-pointer select-none">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded text-blue-600 border-slate-300 focus:ring-blue-500 cursor-pointer">
                            <span class="text-xs text-slate-600 font-medium">Ingat sesi saya</span>
                        </label>
                    </div>

                    <!-- Tombol Login Biru Primary Konsisten -->
                    <button type="submit" 
                            id="btn-login-submit"
                            class="w-full min-h-[48px] py-3.5 px-4 rounded-xl text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 active:scale-[0.99] shadow-md shadow-blue-600/20 transition duration-150 flex items-center justify-center gap-2 cursor-pointer">
                        <span>Masuk Sekarang</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>

                    <!-- Tombol Kiosk Mandiri Sekunder -->
                    @if(Route::has('kiosk.index') || Route::has('pendaftaran.kiosk') || Route::has('kiosk.pendaftaran'))
                    @php
                        $kioskRoute = Route::has('kiosk.index') ? route('kiosk.index') : (Route::has('pendaftaran.kiosk') ? route('pendaftaran.kiosk') : route('kiosk.pendaftaran'));
                    @endphp
                    <a href="{{ $kioskRoute }}" 
                       class="w-full min-h-[46px] py-3 px-4 rounded-xl text-xs sm:text-sm font-bold text-slate-700 bg-slate-50 hover:bg-slate-100 border border-slate-200 shadow-2xs transition flex items-center justify-center gap-2.5 cursor-pointer">
                        <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                        </svg>
                        <span>Buka Kiosk Mandiri &amp; Scan QR</span>
                    </a>
                    @endif
                </form>
            </div>

            <!-- Teks Bantuan & Copyright Mobile -->
            <div class="mt-6 lg:mt-8 pt-4 border-t border-slate-100 text-center space-y-1 shrink-0">
                <p class="text-xs text-slate-500">
                    Kendala akses akun? <span class="font-bold text-slate-900">Hubungi Admin Poskestren</span>
                </p>
                <p class="lg:hidden text-[11px] text-slate-400">
                    &copy; {{ date('Y') }} SantriSehat Poskestren
                </p>
            </div>
        </div>

    </div>
</div>

<script>
// Logika Reset Form & Cegah Autofill Browser Saat Baru Logout
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.querySelector('form');
    const usernameInput = document.getElementById('username');
    const passwordInput = document.getElementById('password');

    @if(session('just_logged_out') || session('success'))
        function wipeCredentials() {
            if (loginForm) {
                loginForm.reset();
            }
            if (usernameInput) {
                usernameInput.value = '';
                usernameInput.setAttribute('autocomplete', 'off');
                usernameInput.removeAttribute('readonly');
            }
            if (passwordInput) {
                passwordInput.value = '';
                passwordInput.setAttribute('autocomplete', 'new-password');
                passwordInput.removeAttribute('readonly');
            }
        }

        wipeCredentials();
        setTimeout(wipeCredentials, 60);
        setTimeout(wipeCredentials, 250);
        setTimeout(wipeCredentials, 600);
    @endif
});

// Bersihkan juga bila pengguna kembali via navigasi browser (bfcache)
window.addEventListener('pageshow', function(event) {
    @if(session('just_logged_out') || session('success'))
        const usernameInput = document.getElementById('username');
        const passwordInput = document.getElementById('password');
        if (usernameInput) usernameInput.value = '';
        if (passwordInput) passwordInput.value = '';
    @endif
});

function togglePasswordVisibility() {
    const pass = document.getElementById('password');
    const eyeIcon = document.getElementById('eye-icon');
    if (!pass) return;
    if (pass.type === 'password') {
        pass.type = 'text';
        if (eyeIcon) {
            eyeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>';
        }
    } else {
        pass.type = 'password';
        if (eyeIcon) {
            eyeIcon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>';
        }
    }
}
</script>
@endsection
