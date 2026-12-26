@extends('layouts.app')

@section('title', 'Akses Ditolak — MainDiMana')

@section('content')
    <div class="max-w-lg mx-auto bg-surface border border-line rounded-2xl p-8 text-center space-y-4 my-12 bg-halftone">
        <p class="font-display text-7xl font-extrabold text-orange-gig leading-none">403</p>
        <h1 class="font-display text-3xl font-bold uppercase text-cream">Akses ditolak</h1>
        <p class="text-sm text-cream-muted">Kamu tidak memiliki izin untuk membuka halaman ini.</p>
        <x-ui.button href="{{ url('/') }}" variant="primary">Kembali ke Beranda</x-ui.button>
    </div>
@endsection
