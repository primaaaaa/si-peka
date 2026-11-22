@props([
    'variant' => 'normal', // normal, waspada, siaga, info, mut
    'dot' => true,
])

@php
$classes = match($variant) {
    'siaga' => 'bg-[color-mix(in_srgb,var(--acc)_15%,transparent)] text-acc border-acc/20',
    'waspada' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/20',
    'normal', 'terverifikasi', 'aktif' => 'bg-[color-mix(in_srgb,var(--grn)_15%,transparent)] text-grn border-grn/20',
    'info', 'pending' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400 border-blue-500/20',
    default => 'bg-mut/10 text-mut border-line',
};

$dotColor = match($variant) {
    'siaga' => 'bg-acc',
    'waspada' => 'bg-amber-500',
    'normal', 'terverifikasi', 'aktif' => 'bg-grn',
    'info', 'pending' => 'bg-blue-500',
    default => 'bg-mut',
};
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full border ' . $classes]) }}>
    @if($dot)
        <i class="w-1.5 h-1.5 rounded-full {{ $dotColor }}" aria-hidden="true"></i>
    @endif
    {{ $slot }}
</span>
