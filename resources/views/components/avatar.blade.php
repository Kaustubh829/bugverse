@props(['user', 'size' => 'sm'])
@php
    $dim = match($size) {
        'xs' => 'w-5 h-5 text-[10px]',
        'sm' => 'w-6 h-6 text-[11px]',
        'md' => 'w-8 h-8 text-xs',
        'lg' => 'w-10 h-10 text-sm',
        default => 'w-6 h-6 text-[11px]',
    };
    $bg = $user?->avatar_color ?? '#5B5BD6';
    $initials = $user ? $user->initials() : '?';
@endphp
<span title="{{ $user?->name ?? 'Unassigned' }}"
      style="background-color: {{ $bg }}"
      {{ $attributes->merge(['class' => $dim.' inline-flex items-center justify-center rounded-full font-semibold text-white shrink-0 select-none']) }}>
    {{ $initials }}
</span>
