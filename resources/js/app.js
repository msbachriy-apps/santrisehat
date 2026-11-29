/**
 * SantriSehat V2 - Global UX State & Notification Helpers
 * Compliant with docs/CODE_STYLE.md
 */

const spinnerHtml = '<span class="inline-block w-4 h-4 border-2 border-current border-t-transparent rounded-full animate-spin mr-2 align-middle"></span>';

export function getLoadingText(button) {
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

export function setButtonLoading(button, customText = null) {
    if (!button || button.dataset.loadingActive === 'true') return;

    button.dataset.originalHtml = button.innerHTML;
    button.dataset.originalDisabled = button.disabled ? 'true' : 'false';
    button.dataset.loadingActive = 'true';

    const loadingText = customText || getLoadingText(button);
    button.innerHTML = '<span class="inline-flex items-center justify-center">' + spinnerHtml + '<span>' + loadingText + '</span></span>';
    button.disabled = true;
    button.classList.add('opacity-75', 'cursor-not-allowed');
}

export function resetButtonLoading(button) {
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
}

export function dismissToast(el) {
    if (!el) return;
    el.classList.add('opacity-0', 'translate-x-4');
    setTimeout(() => {
        if (el && el.parentNode) {
            el.remove();
        }
    }, 300);
}

export function showToast(message, type = 'success', duration = null) {
    const container = document.getElementById('global-toast-container');
    if (!container) return null;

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
        <button type="button" class="text-white/80 hover:text-white font-bold text-xl leading-none transition-colors p-1 -mr-1 cursor-pointer focus:outline-none shrink-0" aria-label="Tutup">&times;</button>
    `;

    const closeBtn = toast.querySelector('button');
    if (closeBtn) {
        closeBtn.addEventListener('click', () => dismissToast(toast));
    }

    container.appendChild(toast);

    requestAnimationFrame(() => {
        toast.classList.remove('opacity-0', 'translate-x-4');
        toast.classList.add('opacity-100', 'translate-x-0');
    });

    if (timeoutMs > 0) {
        setTimeout(() => dismissToast(toast), timeoutMs);
    }

    return toast;
}

// Bind to window for global inline accessibility
if (typeof window !== 'undefined') {
    window.setButtonLoading = setButtonLoading;
    window.resetButtonLoading = resetButtonLoading;
    window.dismissToast = dismissToast;
    window.showToast = showToast;
}
