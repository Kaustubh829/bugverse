@props(['size' => 'md'])
@php
    $dim = match($size) {
        'sm' => 'w-6 h-6',
        'lg' => 'w-9 h-9',
        default => 'w-7 h-7',
    };
@endphp
<svg {{ $attributes->merge(['class' => $dim.' shrink-0']) }} viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Bugverse logo">
    <rect width="32" height="32" rx="7" class="fill-bv-accent"/>
    <path d="M10 11.5C10 9.84315 11.3431 8.5 13 8.5H19C20.6569 8.5 22 9.84315 22 11.5V16.5C22 19.8137 19.3137 22.5 16 22.5C12.6863 22.5 10 19.8137 10 16.5V11.5Z" stroke="white" stroke-width="1.8"/>
    <path d="M16 12.5V22.5" stroke="white" stroke-width="1.6" stroke-linecap="round"/>
    <path d="M7 13H10M22 13H25M7.5 19H10.5M21.5 19H24.5" stroke="white" stroke-width="1.6" stroke-linecap="round"/>
    <circle cx="16" cy="8.5" r="2" fill="white"/>
</svg>
