@extends('layouts.app')

@section('title', 'Layanan Tidak Tersedia — MainDiMana')

@section('content')
    <div class="max-w-lg mx-auto bg-surface border border-line rounded-2xl p-8 text-center space-y-4 my-12 bg-halftone">
        <p class="font-display text-7xl font-extrabold text-lime-gig leading-none">503</p>
        <h1 class="font-display text-3xl font-bold uppercase text-cream">Layanan tidak tersedia</h1>
        <p class="text-sm text-cream-muted">Kami sedang melakukan pemeliharaan atau layanan sedang sibuk. Silakan coba lagi nanti.</p>
        <x-ui.button href="{{ url('/') }}" variant="primary">Kembali ke Beranda</x-ui.button>
    </div>
@endsection
