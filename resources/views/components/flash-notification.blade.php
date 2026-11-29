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
