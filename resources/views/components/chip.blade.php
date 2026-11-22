@props([
    'active' => false,
])

<button type="button" {{ $attributes->merge(['class' => 'chip px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-medium cursor-pointer transition ' . ($active ? 'on' : '')]) }}>
    {{ $slot }}
</button>
