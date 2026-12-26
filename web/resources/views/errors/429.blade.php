@extends('layouts.app')

@section('title', 'Terlalu Banyak Permintaan — MainDiMana')

@section('content')
    <div class="max-w-lg mx-auto bg-surface border border-line rounded-2xl p-8 text-center space-y-4 my-12 bg-halftone">
        <p class="font-display text-7xl font-extrabold text-orange-gig leading-none">429</p>
        <h1 class="font-display text-3xl font-bold uppercase text-cream">Terlalu banyak permintaan</h1>
        <p class="text-sm text-cream-muted">Mohon tunggu beberapa saat sebelum mencoba lagi.</p>
        <x-ui.button href="{{ url('/') }}" variant="primary">Kembali ke Beranda</x-ui.button>
    </div>
@endsection
