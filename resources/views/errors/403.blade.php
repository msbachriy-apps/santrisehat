@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses Ditolak')
@section('icon-bg', 'bg-rose-50 text-rose-600 border border-rose-100')
@section('icon')
<svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
</svg>
@endsection
@section('message', ($exception->getMessage() ?: 'Maaf, akun Anda tidak memiliki izin untuk mengakses halaman atau modul ini. Silakan hubungi Admin Poskestren jika Anda memerlukan akses.'))
