@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 min-h-11 px-5 py-2.5 rounded-lg font-semibold text-sm transition duration-200 cursor-pointer select-none disabled:opacity-50 disabled:cursor-not-allowed';
    $variants = [
        'primary' => 'bg-lime-gig text-ink hover:bg-lime-gig-hover shadow-[0_0_0_1px_rgba(200,241,9,0.2)]',
        'secondary' => 'bg-surface-raised text-cream border border-line hover:border-cream',
        'accent' => 'bg-orange-gig text-ink hover:bg-orange-gig-hover',
        'ghost' => 'text-cream-muted hover:text-cream hover:bg-surface',
    ];
    $classes = $base.' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
