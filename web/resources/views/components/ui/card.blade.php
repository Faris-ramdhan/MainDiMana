@props([
    'padding' => 'p-5',
])

<div {{ $attributes->merge(['class' => "bg-surface border border-line rounded-xl {$padding}"]) }}>
    {{ $slot }}
</div>
