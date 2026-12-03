<!-- Sidebar Brand Header -->
<div class="sidebar-brand-header h-16 flex items-center px-6 bg-slate-950/60 border-b border-slate-800 gap-3 m-0 overflow-hidden shrink-0">
    <button type="button" onclick="if(isSidebarCollapsed()) toggleSidebar()" aria-label="Buka atau Tutup Sidebar" class="flex items-center gap-3 cursor-pointer overflow-hidden text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 rounded-xl">
        @if(isset($pengaturanKlinik->logo) && $pengaturanKlinik->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($pengaturanKlinik->logo))
            <img src="{{ \Illuminate\Support\Facades\Storage::url($pengaturanKlinik->logo) }}" alt="Logo" class="w-9 h-9 rounded-xl object-contain bg-white p-0.5 shadow-lg shadow-blue-500/20 shrink-0">
        @else
            <div class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-white font-black text-lg shadow-sm shrink-0">
                S+
            </div>
        @endif
        <div class="sidebar-hide-on-collapse flex flex-col truncate">
            <span class="font-bold text-white text-base tracking-tight leading-tight truncate">SANTRISEHAT</span>
            <span class="text-[10px] text-blue-400 font-medium tracking-wide uppercase">Poskestren V2</span>
        </div>
    </button>
    <!-- Desktop Collapse Button inside Sidebar Header -->
    <button type="button" 
            onclick="toggleSidebar()" 
            class="sidebar-hide-on-collapse p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800/80 transition-colors ml-auto focus:outline-none cursor-pointer" 
            aria-label="Kecilkan Sidebar"
            title="Kecilkan Sidebar">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
        </svg>
    </button>
</div>

<!-- Role Badge Info -->
<a href="{{ route('profil.index') }}" title="Pengaturan Profil Akun Saya" class="sidebar-user-card px-5 py-3.5 mx-3 mt-3 rounded-xl bg-slate-800/60 hover:bg-slate-800 border border-slate-700/50 flex items-center justify-between transition-colors group shrink-0">
    <div class="flex items-center gap-2.5 overflow-hidden">
        <div class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></div>
        <div class="sidebar-hide-on-collapse truncate">
            <p class="text-xs font-semibold text-white truncate leading-none group-hover:text-blue-400 transition-colors">{{ $currentUser?->nama_lengkap ?? 'Administrator' }}</p>
            <p class="text-[10px] text-slate-400 mt-1 uppercase font-medium tracking-wider">{{ $userRole }}</p>
        </div>
    </div>
</a>

<!-- Navigation Links (Dynamic by Role) -->
<nav class="flex-1 overflow-y-auto sidebar-scroll px-3 py-4 space-y-6 sidebar-nav-container">

    <!-- 1. UTAMA -->
    <div>
        <p class="sidebar-hide-on-collapse px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Utama</p>
        <div class="sidebar-show-on-collapse hidden w-6 h-px bg-slate-800 mx-auto my-2"></div>
        <div class="space-y-1">
            <a href="{{ route('dashboard') }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Dashboard"
               title="Dashboard">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Dashboard</span>
            </a>
        </div>
    </div>

    <!-- 2. PELAYANAN KLINIS -->
    @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'pendaftaran') || \App\Models\Pengaturan::canRoleAccess($userRole, 'pemeriksaan') || \App\Models\Pengaturan::canRoleAccess($userRole, 'rawat_inap') || \App\Models\Pengaturan::canRoleAccess($userRole, 'rekam_medis'))
    <div>
        <p class="sidebar-hide-on-collapse px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Pelayanan Klinis</p>
        <div class="sidebar-show-on-collapse hidden w-6 h-px bg-slate-800 mx-auto my-2"></div>
        <div class="space-y-1">
            @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'pendaftaran'))
            <a href="{{ Route::has('pendaftaran.index') ? route('pendaftaran.index') : (Route::has('pendaftaran.antrean') ? route('pendaftaran.antrean') : '#') }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ request()->is('pendaftaran*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Pendaftaran Pasien"
               title="Pendaftaran Pasien">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Pendaftaran Pasien</span>
            </a>
            @endif

            @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'pemeriksaan'))
            <a href="{{ Route::has('pemeriksaan.index') ? route('pemeriksaan.index') : (Route::has('rawat-jalan.index') ? route('rawat-jalan.index') : '#') }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ request()->is('pemeriksaan*') || request()->is('rawat-jalan*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Pemeriksaan Medis (SOAP)"
               title="Pemeriksaan Medis (SOAP)">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Pemeriksaan Medis</span>
            </a>
            @endif

            @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'rawat_inap'))
            <a href="{{ Route::has('rawat-inap.index') ? route('rawat-inap.index') : '#' }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ request()->is('rawat-inap*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Rawat Inap"
               title="Rawat Inap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Rawat Inap</span>
            </a>
            @endif

            @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'rekam_medis'))
            <a href="{{ Route::has('rekam-medis.index') ? route('rekam-medis.index') : '#' }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ request()->is('rekam-medis*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Rekam Medis Santri"
               title="Rekam Medis Santri">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Rekam Medis Santri</span>
            </a>
            @endif
        </div>
    </div>
    @endif

    <!-- 3. FARMASI & LOGISTIK -->
    @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'apotek') || \App\Models\Pengaturan::canRoleAccess($userRole, 'farmasi') || \App\Models\Pengaturan::canRoleAccess($userRole, 'resep'))
    <div>
        <p class="sidebar-hide-on-collapse px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Farmasi &amp; Apotek</p>
        <div class="sidebar-show-on-collapse hidden w-6 h-px bg-slate-800 mx-auto my-2"></div>
        <div class="space-y-1">
            <a href="{{ Route::has('apotek.index') ? route('apotek.index') : (Route::has('apotek.antrean') ? route('apotek.antrean') : (Route::has('resep.index') ? route('resep.index') : (Route::has('farmasi.index') ? route('farmasi.index') : '#'))) }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ (request()->is('apotek*') || request()->is('resep*') || request()->is('farmasi*')) ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Antrean Resep Farmasi"
               title="Antrean Resep Farmasi">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Antrean Resep &amp; Obat</span>
            </a>
        </div>
    </div>
    @endif

    <!-- 4. ADMINISTRASI & KASIR -->
    @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'kasir') || \App\Models\Pengaturan::canRoleAccess($userRole, 'surat'))
    <div>
        <p class="sidebar-hide-on-collapse px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Kasir &amp; Dokumen</p>
        <div class="sidebar-show-on-collapse hidden w-6 h-px bg-slate-800 mx-auto my-2"></div>
        <div class="space-y-1">
            @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'kasir'))
            <a href="{{ Route::has('pembayaran.index') ? route('pembayaran.index') : (Route::has('kasir.index') ? route('kasir.index') : '#') }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ request()->is('pembayaran*') || request()->is('kasir*') || request()->is('keuangan*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Kasir & Tagihan Pembayaran"
               title="Kasir & Tagihan Pembayaran">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Kasir &amp; Tagihan</span>
            </a>
            @endif

            @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'surat'))
            <a href="{{ Route::has('surat.index') ? route('surat.index') : '#' }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ request()->is('surat*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Surat Medis & Izin"
               title="Surat Medis & Izin">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Surat Medis &amp; Izin</span>
            </a>
            @endif
        </div>
    </div>
    @endif

    <!-- 5. MASTER DATA -->
    @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'master_santri') || \App\Models\Pengaturan::canRoleAccess($userRole, 'master_obat') || \App\Models\Pengaturan::canRoleAccess($userRole, 'master_penyakit') || \App\Models\Pengaturan::canRoleAccess($userRole, 'master_tindakan'))
    <div>
        <p class="sidebar-hide-on-collapse px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Master Data</p>
        <div class="sidebar-show-on-collapse hidden w-6 h-px bg-slate-800 mx-auto my-2"></div>
        <div class="space-y-1">
            @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'master_santri'))
            <a href="{{ Route::has('santri.index') ? route('santri.index') : (Route::has('master.santri.index') ? route('master.santri.index') : '#') }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ (request()->is('santri*') || request()->is('master/santri*')) ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Data Santri"
               title="Data Santri">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Data Santri</span>
            </a>
            @endif

            @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'master_obat'))
            <a href="{{ Route::has('master.obat.index') ? route('master.obat.index') : (Route::has('obat.index') ? route('obat.index') : '#') }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ (request()->is('obat*') || request()->is('master/obat*')) ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Master Obat & Alkes"
               title="Master Obat & Alkes">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Master Obat &amp; Alkes</span>
            </a>
            @endif

            @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'master_penyakit'))
            <a href="{{ Route::has('master.penyakit.index') ? route('master.penyakit.index') : (Route::has('penyakit.index') ? route('penyakit.index') : '#') }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ (request()->is('penyakit*') || request()->is('master/penyakit*')) ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Penyakit ICD-10"
               title="Penyakit ICD-10">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Penyakit ICD-10</span>
            </a>
            @endif

            @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'master_tindakan'))
            <a href="{{ Route::has('master.tindakan.index') ? route('master.tindakan.index') : (Route::has('tindakan.index') ? route('tindakan.index') : '#') }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ (request()->is('tindakan*') || request()->is('master/tindakan*')) ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Tarif Tindakan Medis"
               title="Tarif Tindakan Medis">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Tarif Tindakan Medis</span>
            </a>
            @endif
        </div>
    </div>
    @endif

    <!-- 6. LAPORAN & AUDIT -->
    @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'laporan') || \App\Models\Pengaturan::canRoleAccess($userRole, 'users'))
    <div>
        <p class="sidebar-hide-on-collapse px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Laporan &amp; Audit</p>
        <div class="sidebar-show-on-collapse hidden w-6 h-px bg-slate-800 mx-auto my-2"></div>
        <div class="space-y-1">
            @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'laporan'))
            <a href="{{ route('laporan.index') }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ request()->is('laporan*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Laporan & Statistik"
               title="Laporan & Statistik">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Laporan &amp; Statistik</span>
            </a>
            @endif

            @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'users'))
            <a href="{{ route('users.index') }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ request()->is('users*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Pengguna Sistem"
               title="Pengguna Sistem">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Pengguna Sistem</span>
            </a>
            @endif
        </div>
    </div>
    @endif

    <!-- 7. PENGATURAN KLINIK -->
    @if(\App\Models\Pengaturan::canRoleAccess($userRole, 'pengaturan'))
    <div>
        <p class="sidebar-hide-on-collapse px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Sistem</p>
        <div class="sidebar-show-on-collapse hidden w-6 h-px bg-slate-800 mx-auto my-2"></div>
        <div class="space-y-1">
            <a href="{{ route('pengaturan.index') }}" 
               class="sidebar-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-xs font-medium transition-all {{ request()->is('pengaturan*') ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
               data-tooltip="Pengaturan Sistem"
               title="Pengaturan Sistem">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span class="sidebar-hide-on-collapse truncate">Pengaturan Sistem</span>
            </a>
        </div>
    </div>
    @endif

</nav>

<!-- Sidebar Footer Action (Logout) -->
<div class="sidebar-footer p-4 border-t border-slate-800 bg-slate-950/40 shrink-0">
    <form action="{{ route('logout') }}" method="POST" id="sidebar-logout-form">
        @csrf
        <button type="submit" 
                class="sidebar-logout-btn w-full flex items-center justify-center gap-2.5 px-3 py-2.5 rounded-lg text-xs font-semibold text-rose-400 bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/20 transition-all cursor-pointer"
                data-tooltip="Keluar Sistem"
                title="Keluar Sistem">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
            <span class="sidebar-hide-on-collapse">Keluar Sistem</span>
        </button>
    </form>
</div>
