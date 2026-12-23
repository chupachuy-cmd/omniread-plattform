@props(['variant' => 'light', 'class' => 'h-12 w-auto'])

@php
    $logoSrc = match ($variant) {
        'dark' => 'images/log-omniread-dark.svg',
        default => 'images/log-omniread.svg',
    };
@endphp

<img
    src="{{ asset($logoSrc) }}"
    alt="OmniRead Studio"
    width="350"
    height="145"
    decoding="async"
    {{ $attributes->merge(['class' => $class]) }}
>
