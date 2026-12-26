@props([
    'tone' => 'dark',
])

@php
    $tones = [
        'lime' => 'bg-lime-gig text-ink',
        'orange' => 'bg-orange-gig text-ink',
        'dark' => 'bg-surface-raised text-cream border border-line',
        'muted' => 'bg-ink text-cream-muted border border-line',
    ];
    $classes = 'inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold tracking-wide '.($tones[$tone] ?? $tones['dark']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>
