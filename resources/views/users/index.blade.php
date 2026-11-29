@extends('layouts.app')

@section('title', 'Manajemen Pengguna Sistem')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav class="flex text-xs text-slate-400 gap-2 items-center mb-1">
                <span>Laporan &amp; Audit</span>
                <span>/</span>
                <span class="text-blue-600 font-medium">Pengguna Sistem</span>
            </nav>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Manajemen Pengguna Sistem</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola akun petugas, hak akses dokter, perawat, apoteker, dan administrator poskestren.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="bukaModalTambah()" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm shadow-blue-500/20 transition-all">
                <span>Tambah Pengguna Baru</span>
            </button>
        </div>
    </div>

    <!-- Statistics Overview Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-6 gap-3.5">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Total User</span>
                <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </span>
            </div>
            <div class="text-xl font-bold text-slate-900">{{ number_format($stats['total']) }}</div>
            <p class="text-[10px] text-slate-400 mt-0.5">Semua Pengguna</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] font-semibold text-rose-500 uppercase tracking-wider">Super Admin</span>
                <span class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center font-bold text-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </span>
            </div>
            <div class="text-xl font-bold text-slate-900">{{ number_format($stats['admin']) }}</div>
            <p class="text-[10px] text-slate-400 mt-0.5">Hak Akses Penuh</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] font-semibold text-indigo-500 uppercase tracking-wider">Admin Master</span>
                <span class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </span>
            </div>
            <div class="text-xl font-bold text-slate-900">{{ number_format($stats['admin_master'] ?? 0) }}</div>
            <p class="text-[10px] text-slate-400 mt-0.5">Data Santri Saja</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] font-semibold text-blue-500 uppercase tracking-wider">Medis</span>
                <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                </span>
            </div>
            <div class="text-xl font-bold text-slate-900">{{ number_format($stats['medis']) }}</div>
            <p class="text-[10px] text-slate-400 mt-0.5">Dokter &amp; Perawat</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] font-semibold text-amber-500 uppercase tracking-wider">Farmasi</span>
                <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                    </svg>
                </span>
            </div>
            <div class="text-xl font-bold text-slate-900">{{ number_format($stats['farmasi']) }}</div>
            <p class="text-[10px] text-slate-400 mt-0.5">Apoteker Aktif</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] font-semibold text-emerald-500 uppercase tracking-wider">Status Aktif</span>
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>
            <div class="text-xl font-bold text-emerald-600">{{ number_format($stats['aktif']) }}</div>
            <p class="text-[10px] text-slate-400 mt-0.5">Dapat Login</p>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
        <form method="GET" action="{{ route('users.index') }}" data-live-search data-live-target="#users-table-container" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5">
                <label for="q" class="block text-xs font-semibold text-slate-700 mb-1">Cari Pengguna</label>
                <div class="relative">
                    <input type="text" name="q" id="q" value="{{ $search }}" placeholder="Ketik nama lengkap atau username..." 
                           class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
            </div>

            <div class="sm:col-span-3">
                <label for="role" class="block text-xs font-semibold text-slate-700 mb-1">Peran (Role)</label>
                <select name="role" id="role" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <option value="">Semua Peran</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->value }}" {{ $roleFilter === $role->value ? 'selected' : '' }}>
                            {{ $role->value }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="status" class="block text-xs font-semibold text-slate-700 mb-1">Status Akun</label>
                <select name="status" id="status" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" {{ $statusFilter === $st->value ? 'selected' : '' }}>
                            {{ $st->value }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2 flex items-center gap-2">
                <button type="submit" class="w-full py-2 px-3 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-all text-center">
                    Terapkan
                </button>
                @if($search || $roleFilter || $statusFilter)
                <a href="{{ route('users.index') }}" class="p-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg transition-all" title="Reset Filter">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Data Table Container -->
    <div id="users-table-container" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-700 text-[11px] font-semibold uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3 px-4 w-px whitespace-nowrap text-center">No</th>
                        <th class="py-3 px-4 min-w-[200px]">Nama Lengkap &amp; Identitas</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Username Login</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Role Akses</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-center">Status</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap">Terdaftar</th>
                        <th class="py-3 px-4 w-px whitespace-nowrap text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-xs text-slate-700">
                    @forelse($users as $index => $item)
                    @php
                        $roleVal = is_object($item->role) ? $item->role->value : (string)$item->role;
                        $statusVal = is_object($item->status) ? $item->status->value : (string)$item->status;
                    @endphp
                    <tr class="hover:bg-slate-50/75 transition-colors">
                        <td class="py-3.5 px-4 w-px whitespace-nowrap text-center text-slate-400 font-mono">
                            {{ $users->firstItem() + $index }}
                        </td>
                        <td class="py-3.5 px-4 min-w-[200px]">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center flex-shrink-0 shadow-sm">
                                    {{ strtoupper(substr($item->nama_lengkap, 0, 2)) }}
                                </div>
                                <div>
                                    <span class="font-bold text-slate-900 block leading-tight">{{ $item->nama_lengkap }}</span>
                                    @if($item->sip || $item->spesialisasi)
                                        <span class="text-[10px] text-slate-500 block mt-0.5">
                                            @if($item->sip)<span class="font-mono text-blue-700 font-semibold">{{ $item->sip }}</span>@endif
                                            @if($item->sip && $item->spesialisasi) &bull; @endif
                                            @if($item->spesialisasi)<span class="text-emerald-700 font-medium">{{ $item->spesialisasi }}</span>@endif
                                        </span>
                                    @endif
                                    @if(auth()->id() === $item->id_user)
                                        <span class="text-[10px] text-blue-600 font-semibold">(Akun Anda Sendiri)</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 w-px whitespace-nowrap font-mono text-slate-600">
                            {{ '@' . $item->username }}
                        </td>
                        <td class="py-3.5 px-4 w-px whitespace-nowrap">
                            @switch($roleVal)
                                @case('ADMIN')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                                        ADMIN (SUPER)
                                    </span>
                                    @break
                                @case('ADMIN_MASTER')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-200" title="Khusus update & kelola data santri">
                                        ADMIN MASTER
                                    </span>
                                    @break
                                @case('DOKTER')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                        DOKTER
                                    </span>
                                    @break
                                @case('PERAWAT')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-cyan-100 text-cyan-800 border border-cyan-200">
                                        PERAWAT
                                    </span>
                                    @break
                                @case('APOTEKER')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        APOTEKER
                                    </span>
                                    @break
                                @case('FO')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        FRONT OFFICE
                                    </span>
                                    @break
                                @case('PENGURUS')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">
                                        PENGURUS
                                    </span>
                                    @break
                                @default
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-800">
                                        {{ $roleVal }}
                                    </span>
                            @endswitch
                        </td>
                        <td class="py-3.5 px-4 w-px whitespace-nowrap text-center">
                            @if($statusVal === 'AKTIF')
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                    Nonaktif
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 w-px whitespace-nowrap text-slate-500 text-[11px]">
                            {{ $item->created_at ? $item->created_at->format('d/m/Y') : '-' }}
                        </td>
                        <td class="py-3.5 px-4 w-px whitespace-nowrap text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" 
                                        onclick="bukaModalEdit({{ json_encode([
                                            'id_user' => $item->id_user,
                                            'nama_lengkap' => $item->nama_lengkap,
                                            'username' => $item->username,
                                            'role' => $roleVal,
                                            'status' => $statusVal,
                                        ]) }})"
                                        class="p-1.5 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-all" 
                                        title="Ubah Data Pengguna">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                    </svg>
                                </button>

                                @if(auth()->id() !== $item->id_user)
                                <form action="{{ route('users.destroy', $item->id_user) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menonaktifkan/menghapus pengguna {{ $item->nama_lengkap }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-all" title="Hapus Pengguna">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400 text-xs">
                            Tidak ada data pengguna sistem yang sesuai filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50/50">
            {{ $users->links() }}
        </div>
        @endif
    </div>

</div>

<!-- MODAL TAMBAH PENGGUNA -->
<div id="modalTambah" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm hidden p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-md overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Tambah Pengguna Baru</h3>
                    <p class="text-[11px] text-slate-500">Buat akun petugas atau tenaga medis baru</p>
                </div>
            </div>
            <button type="button" onclick="tutupModalTambah()" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form action="{{ route('users.store') }}" method="POST" class="p-6 space-y-4">
            @csrf

            <div>
                <label for="create_nama_lengkap" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap &amp; Gelar <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_lengkap" id="create_nama_lengkap" required placeholder="Contoh: dr. Muhammad Rizky, Sp.A" 
                       class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-medium">
            </div>

            <div>
                <label for="create_username" class="block text-xs font-semibold text-slate-700 mb-1">Username Login <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-3 top-2 text-xs font-bold text-slate-400">@</span>
                    <input type="text" name="username" id="create_username" required placeholder="dr_rizky" 
                           class="w-full pl-8 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-mono">
                </div>
                <p class="text-[10px] text-slate-400 mt-1">Gunakan huruf kecil tanpa spasi (boleh tanda hubung atau underscore).</p>
            </div>

            <div>
                <label for="create_password" class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi (Password) <span class="text-rose-500">*</span></label>
                <input type="password" name="password" id="create_password" required minlength="6" placeholder="Minimal 6 karakter" 
                       class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="create_role" class="block text-xs font-semibold text-slate-700 mb-1">Peran (Role) <span class="text-rose-500">*</span></label>
                    <select name="role" id="create_role" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-medium">
                        @foreach($roles as $role)
                            <option value="{{ $role->value }}">{{ method_exists($role, 'label') ? $role->label() : $role->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="create_status" class="block text-xs font-semibold text-slate-700 mb-1">Status Akun</label>
                    <select name="status" id="create_status" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-medium">
                        <option value="AKTIF">AKTIF</option>
                        <option value="NONAKTIF">NONAKTIF</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                <div>
                    <label for="create_sip" class="block text-[11px] font-semibold text-slate-700 mb-1">No. SIP / STR <span class="text-slate-400 font-normal">(Medis)</span></label>
                    <input type="text" name="sip" id="create_sip" placeholder="Nomor SIP / STR" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-mono">
                </div>
                <div>
                    <label for="create_spesialisasi" class="block text-[11px] font-semibold text-slate-700 mb-1">Spesialisasi / Bidang</label>
                    <input type="text" name="spesialisasi" id="create_spesialisasi" placeholder="Misal: Dokter Umum" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>
            </div>

            <div>
                <label for="create_no_hp" class="block text-[11px] font-semibold text-slate-700 mb-1">No. HP / WhatsApp (Opsional)</label>
                <input type="text" name="no_hp" id="create_no_hp" placeholder="08xxxxxxxxxx" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-mono">
            </div>

            <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="tutupModalTambah()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-all">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm shadow-blue-500/20 transition-all">
                    Simpan Pengguna
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT PENGGUNA -->
<div id="modalEdit" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm hidden p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-md overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center font-bold">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Ubah Data Pengguna</h3>
                    <p class="text-[11px] text-slate-500">Perbarui profil atau atur ulang kata sandi</p>
                </div>
            </div>
            <button type="button" onclick="tutupModalEdit()" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formEditUser" method="POST" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="edit_nama_lengkap" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap &amp; Gelar <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_lengkap" id="edit_nama_lengkap" required 
                       class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-medium">
            </div>

            <div>
                <label for="edit_username" class="block text-xs font-semibold text-slate-700 mb-1">Username Login <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-3 top-2 text-xs font-bold text-slate-400">@</span>
                    <input type="text" name="username" id="edit_username" required 
                           class="w-full pl-8 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-mono">
                </div>
            </div>

            <div>
                <label for="edit_password" class="block text-xs font-semibold text-slate-700 mb-1">Password Baru (Opsional)</label>
                <input type="password" name="password" id="edit_password" minlength="6" placeholder="Kosongkan bila tidak ingin diubah" 
                       class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                <p class="text-[10px] text-slate-400 mt-0.5">Isi hanya jika ingin mereset password akun pengguna ini.</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="edit_role" class="block text-xs font-semibold text-slate-700 mb-1">Peran (Role) <span class="text-rose-500">*</span></label>
                    <select name="role" id="edit_role" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-medium">
                        @foreach($roles as $role)
                            <option value="{{ $role->value }}">{{ method_exists($role, 'label') ? $role->label() : $role->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="edit_status" class="block text-xs font-semibold text-slate-700 mb-1">Status Akun</label>
                    <select name="status" id="edit_status" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-medium">
                        <option value="AKTIF">AKTIF</option>
                        <option value="NONAKTIF">NONAKTIF</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                <div>
                    <label for="edit_sip" class="block text-[11px] font-semibold text-slate-700 mb-1">No. SIP / STR <span class="text-slate-400 font-normal">(Medis)</span></label>
                    <input type="text" name="sip" id="edit_sip" placeholder="Nomor SIP / STR" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-mono">
                </div>
                <div>
                    <label for="edit_spesialisasi" class="block text-[11px] font-semibold text-slate-700 mb-1">Spesialisasi / Bagian</label>
                    <input type="text" name="spesialisasi" id="edit_spesialisasi" placeholder="Misal: Dokter Umum" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all">
                </div>
            </div>

            <div>
                <label for="edit_no_hp" class="block text-[11px] font-semibold text-slate-700 mb-1">No. HP / WhatsApp (Opsional)</label>
                <input type="text" name="no_hp" id="edit_no_hp" placeholder="08xxxxxxxxxx" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all font-mono">
            </div>

            <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" onclick="tutupModalEdit()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition-all">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm shadow-amber-500/20 transition-all">
                    Perbarui Pengguna
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function bukaModalTambah() {
        document.getElementById('modalTambah').classList.remove('hidden');
    }
    function tutupModalTambah() {
        document.getElementById('modalTambah').classList.add('hidden');
    }

    function bukaModalEdit(user) {
        const form = document.getElementById('formEditUser');
        form.action = `/users/${user.id_user}`;
        document.getElementById('edit_nama_lengkap').value = user.nama_lengkap;
        document.getElementById('edit_username').value = user.username;
        document.getElementById('edit_role').value = user.role;
        document.getElementById('edit_status').value = user.status;
        document.getElementById('edit_password').value = '';
        document.getElementById('edit_sip').value = user.sip || '';
        document.getElementById('edit_spesialisasi').value = user.spesialisasi || '';
        document.getElementById('edit_no_hp').value = user.no_hp || '';
        document.getElementById('modalEdit').classList.remove('hidden');
    }
    function tutupModalEdit() {
        document.getElementById('modalEdit').classList.add('hidden');
    }
</script>
@endpush
@endsection
