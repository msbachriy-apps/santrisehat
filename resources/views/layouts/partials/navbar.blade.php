<!-- Left Info: Toggle Button, Klinik Info & Tanggal Aktif -->
<div class="flex items-center gap-3 min-w-0">
    <!-- Sidebar Toggle Button (Collapse on Desktop / Open Drawer on Mobile) -->
    <button id="sidebar-toggle-btn" 
            type="button" 
            onclick="toggleSidebar()" 
            class="p-2.5 rounded-xl text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500/20 shrink-0 cursor-pointer" 
            aria-label="Toggle Sidebar"
            title="Kecilkan / Luaskan Sidebar">
        <svg id="sidebar-toggle-icon" class="w-5 h-5 text-slate-600 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
    </button>

    <div class="flex flex-col min-w-0 truncate">
        <span class="text-sm font-bold text-slate-900 leading-tight truncate">
            {{ $pengaturanKlinik->nama_klinik ?? 'POSKESTREN SANTRISEHAT' }}
        </span>
        <div class="flex items-center gap-2 mt-0.5">
            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800 shrink-0">
                Aktif
            </span>
            <span class="text-[11px] sm:text-xs text-slate-500 font-medium truncate">
                <span class="sm:hidden">{{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d M Y') }}</span>
                <span class="hidden sm:inline">{{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('l, d F Y') }}</span>
            </span>
        </div>
    </div>
</div>

<!-- Indikator Deteksi Status Jaringan (1 Ikon Ringkas) -->
<div id="network-status-container" class="flex items-center shrink-0">
    <button type="button"
         id="network-status-badge" 
         class="w-9 h-9 inline-flex items-center justify-center rounded-full border transition-all duration-300 shadow-xs select-none bg-emerald-50 text-emerald-600 border-emerald-200/80 hover:bg-emerald-100/60 cursor-pointer"
         onclick="checkNetworkNow(true)"
         aria-label="Status Koneksi Jaringan"
         title="Status Jaringan: Terhubung (Online) • Klik untuk mengecek ulang">
        <span id="network-status-icon" class="flex items-center justify-center">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.14 0M1.393 9.393c5.857-5.857 15.355-5.857 21.213 0"/>
            </svg>
        </span>
    </button>
</div>
