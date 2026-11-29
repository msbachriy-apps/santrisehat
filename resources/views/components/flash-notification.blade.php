{{-- Pop-up Besar Selamat Datang Setelah Login --}}
@if(session('login_welcome'))
    @php
        $welcome = session('login_welcome');
    @endphp
    <div id="login-welcome-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="login-welcome-title"
         onclick="if (event.target === this) window.closeLoginWelcomeModal()"
         class="fixed inset-0 z-[10000] bg-slate-950/65 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6 transition-opacity duration-200">
        <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl shadow-black/30 border border-slate-200 overflow-hidden">
            <div class="bg-gradient-to-br from-blue-700 via-blue-600 to-indigo-800 px-6 pt-7 pb-8 text-white text-center relative">
                <button type="button"
                        onclick="window.closeLoginWelcomeModal()"
                        aria-label="Tutup"
                        class="absolute top-3 right-3 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-xl font-bold transition cursor-pointer">
                    &times;
                </button>
                <div class="w-16 h-16 mx-auto mb-3.5 rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center shadow-sm">
                    <svg class="w-9 h-9 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-[11px] font-bold tracking-wider uppercase text-blue-100">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    Login Berhasil
                </span>
            </div>

            <div class="px-6 py-6 sm:px-7 sm:py-7 text-center">
                <h2 id="login-welcome-title" class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                    Selamat Datang, {{ $welcome['nama'] ?? 'Petugas' }}!
                </h2>
                <div class="mt-2 inline-flex items-center px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-blue-700 text-xs font-bold">
                    {{ $welcome['role'] ?? 'Petugas Poskestren' }}
                </div>
                <p class="mt-3 text-sm text-slate-500 leading-relaxed">
                    Sistem SantriSehat Poskestren siap digunakan. Semoga pelayanan kesehatan hari ini berjalan lancar.
                </p>

                <button type="button"
                        onclick="window.closeLoginWelcomeModal()"
                        class="mt-6 w-full min-h-[48px] px-5 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-md shadow-blue-600/25 transition cursor-pointer">
                    Mulai Bekerja
                </button>
            </div>
        </div>
    </div>
    <script>
        window.closeLoginWelcomeModal = function() {
            const modal = document.getElementById('login-welcome-modal');
            if (!modal) return;
            modal.classList.add('opacity-0');
            setTimeout(function() {
                if (modal && modal.parentNode) modal.remove();
            }, 200);
        };
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') window.closeLoginWelcomeModal();
        }, { once: true });
    </script>
@endif

<div id="global-toast-container" class="fixed top-5 right-5 z-[9999] flex flex-col gap-3 pointer-events-none max-w-md w-full px-4 sm:px-0">
    {{-- Notifikasi Sukses --}}
    @if(session('success') || session('status'))
        <div data-toast="success" data-timeout="4000" role="alert" class="pointer-events-auto bg-emerald-600 text-white px-5 py-3.5 rounded-xl shadow-lg border border-emerald-500 flex items-center justify-between gap-4 max-w-md transition-all duration-300">
            <div class="flex-1 text-sm leading-snug">
                <strong class="font-bold mr-1.5">Berhasil</strong>
                <span class="font-medium">{{ session('success') ?? session('status') }}</span>
            </div>
            <button type="button" onclick="window.dismissToast(this.closest('[data-toast]'))" class="text-white/80 hover:text-white font-bold text-xl leading-none transition-colors min-w-[44px] min-h-[44px] flex items-center justify-center -mr-2 cursor-pointer focus:outline-none focus:ring-2 focus:ring-white/80 rounded-lg shrink-0" aria-label="Tutup">&times;</button>
        </div>
    @endif

    {{-- Notifikasi Gagal / Error --}}
    @if(session('error') || (isset($errors) && $errors->any()))
        @php
            $errorMsg = session('error') ?? $errors->first();
        @endphp
        <div data-toast="error" data-timeout="6000" role="alert" class="pointer-events-auto bg-rose-600 text-white px-5 py-3.5 rounded-xl shadow-lg border border-rose-500 flex items-start justify-between gap-4 max-w-md transition-all duration-300">
            <div class="flex-1 text-sm leading-snug">
                <strong class="font-bold mr-1.5">Gagal:</strong>
                <span class="font-medium">{{ $errorMsg }}</span>
            </div>
            <button type="button" onclick="window.dismissToast(this.closest('[data-toast]'))" class="text-white/80 hover:text-white font-bold text-xl leading-none transition-colors min-w-[44px] min-h-[44px] flex items-center justify-center -mr-2 cursor-pointer focus:outline-none focus:ring-2 focus:ring-white/80 rounded-lg shrink-0" aria-label="Tutup">&times;</button>
        </div>
    @endif

    {{-- Notifikasi Peringatan (Opsional) --}}
    @if(session('warning'))
        <div data-toast="warning" data-timeout="5000" role="alert" class="pointer-events-auto bg-amber-600 text-white px-5 py-3.5 rounded-xl shadow-lg border border-amber-500 flex items-start justify-between gap-4 max-w-md transition-all duration-300">
            <div class="flex-1 text-sm leading-snug">
                <strong class="font-bold mr-1.5">Peringatan:</strong>
                <span class="font-medium">{{ session('warning') }}</span>
            </div>
            <button type="button" onclick="window.dismissToast(this.closest('[data-toast]'))" class="text-white/80 hover:text-white font-bold text-xl leading-none transition-colors min-w-[44px] min-h-[44px] flex items-center justify-center -mr-2 cursor-pointer focus:outline-none focus:ring-2 focus:ring-white/80 rounded-lg shrink-0" aria-label="Tutup">&times;</button>
        </div>
    @endif

    {{-- Notifikasi Info --}}
    @if(session('info'))
        <div data-toast="info" data-timeout="4000" role="alert" class="pointer-events-auto bg-blue-600 text-white px-5 py-3.5 rounded-xl shadow-lg border border-blue-500 flex items-center justify-between gap-4 max-w-md transition-all duration-300">
            <div class="flex-1 text-sm leading-snug">
                <strong class="font-bold mr-1.5">Info:</strong>
                <span class="font-medium">{{ session('info') }}</span>
            </div>
            <button type="button" onclick="window.dismissToast(this.closest('[data-toast]'))" class="text-white/80 hover:text-white font-bold text-xl leading-none transition-colors min-w-[44px] min-h-[44px] flex items-center justify-center -mr-2 cursor-pointer focus:outline-none focus:ring-2 focus:ring-white/80 rounded-lg shrink-0" aria-label="Tutup">&times;</button>
        </div>
    @endif
</div>

<script>
    if (typeof window.dismissToast !== 'function') {
        window.dismissToast = function(el) {
            if (!el) return;
            el.classList.add('opacity-0', 'translate-x-4');
            setTimeout(function() {
                if (el && el.parentNode) {
                    el.remove();
                }
            }, 300);
        };
    }

    if (typeof window.showToast !== 'function') {
        window.showToast = function(message, type = 'success', duration = null) {
            const container = document.getElementById('global-toast-container');
            if (!container) return;

            const isSuccess = type === 'success';
            const isWarning = type === 'warning';
            const isInfo = type === 'info';
            const bgClass = isSuccess 
                ? 'bg-emerald-600 border-emerald-500' 
                : (isWarning ? 'bg-amber-600 border-amber-500' : (isInfo ? 'bg-blue-600 border-blue-500' : 'bg-rose-600 border-rose-500'));
            const alignClass = (isSuccess || isInfo) ? 'items-center' : 'items-start';
            const titleText = isSuccess ? 'Berhasil' : (isWarning ? 'Peringatan:' : (isInfo ? 'Panggilan Antrean:' : 'Gagal:'));
            const defaultTimeout = (isSuccess || isInfo) ? 4000 : 6000;
            const timeoutMs = duration !== null ? duration : defaultTimeout;

            const toast = document.createElement('div');
            toast.setAttribute('data-toast', type);
            toast.setAttribute('role', 'alert');
            toast.className = `pointer-events-auto ${bgClass} text-white px-5 py-3.5 rounded-xl shadow-lg border flex ${alignClass} justify-between gap-4 max-w-md transition-all duration-300 opacity-0 translate-x-4`;
            
            toast.innerHTML = `
                <div class="flex-1 text-sm leading-snug">
                    <strong class="font-bold mr-1.5">${titleText}</strong>
                    <span class="font-medium">${message}</span>
                </div>
                <button type="button" onclick="window.dismissToast(this.closest('[data-toast]'))" class="text-white/80 hover:text-white font-bold text-xl leading-none transition-colors min-w-[44px] min-h-[44px] flex items-center justify-center -mr-2 cursor-pointer focus:outline-none focus:ring-2 focus:ring-white/80 rounded-lg shrink-0" aria-label="Tutup">&times;</button>
            `;

            container.appendChild(toast);

            requestAnimationFrame(function() {
                toast.classList.remove('opacity-0', 'translate-x-4');
                toast.classList.add('opacity-100', 'translate-x-0');
            });

            if (timeoutMs > 0) {
                setTimeout(function() {
                    window.dismissToast(toast);
                }, timeoutMs);
            }

            return toast;
        };
    }

    // Auto-dismiss inisial server-side alerts
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('#global-toast-container [data-toast]').forEach(function(toast) {
            const timeout = parseInt(toast.getAttribute('data-timeout') || '4000', 10);
            if (timeout > 0) {
                setTimeout(function() {
                    window.dismissToast(toast);
                }, timeout);
            }
        });
    });
</script>
