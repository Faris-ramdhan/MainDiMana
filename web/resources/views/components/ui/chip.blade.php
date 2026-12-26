@props([
    'active' => false,
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-1.5 min-h-11 px-4 py-2 rounded-full text-sm font-medium border transition duration-200 whitespace-nowrap';
    $state = $active
        ? 'bg-lime-gig text-ink border-lime-gig font-semibold'
        : 'bg-surface text-cream border-line hover:border-lime-gig/60';
    $classes = $base.' '.$state;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="button" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
