@props([
    'variant' => 'light', // light | dark | mono
])

@php
    $palette = match ($variant) {
        'dark' => ['indigo' => '#6366F1', 'arch' => '#FFFFFF', 'dot' => '#10B981'],
        'mono' => ['indigo' => '#475569', 'arch' => '#0F172A', 'dot' => '#0F172A'],
        default => ['indigo' => '#4F46E5', 'arch' => '#0F172A', 'dot' => '#10B981'],
    };
@endphp

<svg {{ $attributes->merge(['viewBox' => '0 0 128 92', 'fill' => 'none', 'xmlns' => 'http://www.w3.org/2000/svg', 'aria-hidden' => 'true']) }}>
    <circle cx="63" cy="21" r="7.4" fill="{{ $palette['dot'] }}"/>
    <path d="M10 82 C19 46 37 33 56.5 38.2 L50 48.8 C39 46.8 30.5 54.8 25.4 71.2 L38 71.2 C34.2 77.2 30.6 82 25.2 82 Z" fill="{{ $palette['indigo'] }}"/>
    <path d="M71.5 52 C77.8 58.8 84 69 89.6 82 L76.6 82 C72.2 72.4 67.8 64.5 63.8 59.5 Z" fill="{{ $palette['indigo'] }}"/>
    <path d="M24 82 C36.5 82 42.5 71 52 56.8 C61 43.2 70.5 36.2 82 37 C95.5 38 105.5 54 114 82 L100.5 82 C94 61 87.2 48.2 78.8 47.6 C71 47 64.2 54.8 55 68.4 C48.2 78.2 42.8 82 32.5 82 Z" fill="{{ $palette['arch'] }}"/>
</svg>
