@props([
    'variant' => 'primary', // primary, secondary, danger, outline
    'type' => 'button',
    'size' => 'md', // sm, md, lg
])

@php
$sizeClasses = match($size) {
    'sm' => 'px-3 py-1.5 text-xs rounded-xl',
    'lg' => 'px-5 py-3 text-base rounded-2xl',
    default => 'px-4 py-2.5 text-xs sm:text-sm rounded-2xl',
};

$variantClasses = match($variant) {
    'primary' => 'bg-acc text-white hover:bg-acc/90 shadow-md shadow-acc/20 active:scale-95',
    'secondary' => 'bg-surface text-ink border border-line hover:border-ink active:scale-95 shadow-2xs',
    'danger' => 'bg-red-600 text-white hover:bg-red-700 shadow-md shadow-red-600/20 active:scale-95',
    'outline' => 'bg-transparent text-ink border border-line hover:border-ink active:scale-95',
    default => 'bg-acc text-white hover:bg-acc/90 shadow-md shadow-acc/20 active:scale-95',
};
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 font-bold transition duration-200 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed {$sizeClasses} {$variantClasses}"]) }}>
    {{ $slot }}
</button>
