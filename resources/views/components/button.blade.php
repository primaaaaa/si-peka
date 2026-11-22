@props([
    'variant' => 'primary', // primary, secondary, danger, outline
    'type' => 'button',
    'size' => 'md', // sm, md, lg
])

@php
$sizeClasses = match($size) {
    'sm' => 'px-3 py-1.5 text-xs',
    'lg' => 'px-5 py-3 text-base',
    default => 'px-4 py-2.5 text-sm',
};

$variantClasses = match($variant) {
    'primary' => 'bg-acc text-white hover:opacity-90 active:scale-[0.98]',
    'secondary' => 'bg-bg text-ink border border-line hover:bg-line/40 active:scale-[0.98]',
    'danger' => 'bg-red-600 text-white hover:bg-red-700 active:scale-[0.98]',
    'outline' => 'bg-transparent text-ink border border-line hover:border-ink/50',
    default => 'bg-acc text-white hover:opacity-90',
};
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 font-medium rounded-xl transition duration-150 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed {$sizeClasses} {$variantClasses}"]) }}>
    {{ $slot }}
</button>
