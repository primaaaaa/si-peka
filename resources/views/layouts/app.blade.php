{{-- 
    Layout Wrapper / Alias.
    Layout utama aplikasi SiPeka menggunakan Blade Component modern di: 
    resources/views/components/layouts/app.blade.php (<x-layouts.app>)
--}}
<x-layouts.app {{ $attributes ?? '' }}>
    {{ $slot ?? '' }}
</x-layouts.app>
