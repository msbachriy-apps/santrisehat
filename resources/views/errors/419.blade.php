@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Halaman Berakhir')
@section('icon-bg', 'bg-amber-50 text-amber-600 border border-amber-100')
@section('icon')
<svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
</svg>
@endsection
@section('message', 'Sesi formulir Anda telah kedaluwarsa karena terlalu lama tidak aktif. Silakan muat ulang halaman dan coba kirim kembali.')
@section('actions')
<button type="button"
        onclick="window.location.reload()"
        class="min-h-[46px] px-5 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-md shadow-blue-600/20 transition flex items-center justify-center gap-2 cursor-pointer">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
    </svg>
    <span>Muat Ulang Halaman</span>
</button>
@endsection
