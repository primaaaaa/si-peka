@props([
    'variant' => 'normal', // normal, waspada, siaga, info, mut
    'dot' => true,
])

@php
$classes = match($variant) {
    'siaga' => 'bg-acc/12 text-acc border-acc/25 shadow-xs',
    'waspada' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/25',
    'normal', 'terverifikasi', 'aktif' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border-emerald-500/25',
    'info', 'pending' => 'bg-blue-500/15 text-blue-600 dark:text-blue-400 border-blue-500/25',
    default => 'bg-mut/10 text-mut border-line',
};

$dotColor = match($variant) {
    'siaga' => 'bg-acc radar-beacon',
    'waspada' => 'bg-amber-500',
    'normal', 'terverifikasi', 'aktif' => 'bg-emerald-600 dark:bg-emerald-400',
    'info', 'pending' => 'bg-blue-500',
    default => 'bg-mut',
};
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full border ' . $classes]) }}>
    @if($dot)
        <i class="w-1.5 h-1.5 rounded-full {{ $dotColor }}" aria-hidden="true"></i>
    @endif
    {{ $slot }}
</span>
