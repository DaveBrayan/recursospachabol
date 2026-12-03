@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'icon' => null,
    'iconRight' => null,
])

@php
    $classes = trim("btn btn-{$variant} btn-{$size} " . ($attributes->get('class') ?? ''));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->except('class')->merge(['class' => $classes]) }}>
        @if ($icon)
            <i data-lucide="{{ $icon }}" aria-hidden="true"></i>
        @endif
        <span>{{ $slot }}</span>
        @if ($iconRight)
            <i data-lucide="{{ $iconRight }}" aria-hidden="true"></i>
        @endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->except('class')->merge(['class' => $classes]) }}>
        @if ($icon)
            <i data-lucide="{{ $icon }}" aria-hidden="true"></i>
        @endif
        <span>{{ $slot }}</span>
        @if ($iconRight)
            <i data-lucide="{{ $iconRight }}" aria-hidden="true"></i>
        @endif
    </button>
@endif
