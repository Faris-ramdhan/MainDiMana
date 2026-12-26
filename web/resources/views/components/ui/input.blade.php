@props([
    'label' => null,
    'id' => null,
    'error' => null,
])

<div class="space-y-1.5">
    @if ($label)
        <label @if($id) for="{{ $id }}" @endif class="block text-xs font-semibold uppercase tracking-wider text-cream-muted">
            {{ $label }}
        </label>
    @endif
    <input
        @if($id) id="{{ $id }}" @endif
        {{ $attributes->merge([
            'class' => 'w-full min-h-11 rounded-lg bg-ink border border-line px-3.5 py-2.5 text-sm text-cream placeholder:text-cream-muted/60 focus:border-lime-gig focus:outline-none',
        ]) }}
    >
    @if ($error)
        <p class="text-xs text-orange-gig font-medium">{{ $error }}</p>
    @endif
</div>
