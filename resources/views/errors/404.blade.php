@extends('errors.layout')

@section('code', '404')
@section('title', 'Halaman Tidak Ditemukan')
@section('icon-bg', 'bg-blue-50 text-blue-600 border border-blue-100')
@section('icon')
<svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
</svg>
@endsection
@section('message', 'Halaman atau data yang Anda cari tidak tersedia, telah dipindahkan, atau alamat URL yang dimasukkan kurang tepat.')
