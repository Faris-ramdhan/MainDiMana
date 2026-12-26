@extends('layouts.app')

@section('title', 'Halaman Tidak Ditemukan — MainDiMana')

@section('content')
    <div class="max-w-lg mx-auto bg-surface border border-line rounded-2xl p-8 text-center space-y-4 my-12 bg-halftone">
        <p class="font-display text-7xl font-extrabold text-lime-gig leading-none">404</p>
        <h1 class="font-display text-3xl font-bold uppercase text-cream">Halaman tidak ditemukan</h1>
        <p class="text-sm text-cream-muted">Event atau halaman yang kamu cari tidak tersedia atau belum dipublikasikan.</p>
        <x-ui.button href="{{ url('/') }}" variant="primary">Kembali ke Beranda</x-ui.button>
    </div>
@endsection
