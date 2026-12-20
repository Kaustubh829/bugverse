@props(['icon' => 'inbox', 'title' => 'Nothing here yet', 'description' => ''])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center py-12 px-4']) }}>
    <div class="w-10 h-10 rounded-lg bg-bv-elevated border border-bv-border flex items-center justify-center text-bv-subtle mb-3">
        <i data-lucide="{{ $icon }}" class="w-5 h-5"></i>
    </div>
    <h3 class="text-sm font-medium text-bv-text">{{ $title }}</h3>
    @if($description)
        <p class="text-xs text-bv-muted mt-1 max-w-sm">{{ $description }}</p>
    @endif
    @if($slot->isNotEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
