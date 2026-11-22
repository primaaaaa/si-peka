@props([
    'label' => null,
    'id' => null,
    'type' => 'text',
    'error' => null,
    'hint' => null,
])

<div class="space-y-1.5 w-full">
    @if($label)
        <label @if($id) for="{{ $id }}" @endif class="block text-xs font-bold text-ink">
            {{ $label }}
        </label>
    @endif

    @if($type === 'textarea')
        <textarea
            @if($id) id="{{ $id }}" name="{{ $id }}" @endif
            {{ $attributes->merge(['class' => 'w-full px-3.5 py-2.5 rounded-2xl bg-surface border border-line text-ink text-xs sm:text-sm placeholder:text-mut focus:border-acc focus:ring-1 focus:ring-acc transition duration-150 resize-y outline-none']) }}
        >{{ $slot }}</textarea>
    @elseif($type === 'select')
        <select
            @if($id) id="{{ $id }}" name="{{ $id }}" @endif
            {{ $attributes->merge(['class' => 'w-full px-3.5 py-2.5 rounded-2xl bg-surface border border-line text-ink text-xs sm:text-sm focus:border-acc focus:ring-1 focus:ring-acc transition duration-150 cursor-pointer outline-none font-medium']) }}
        >
            {{ $slot }}
        </select>
    @else
        <input
            type="{{ $type }}"
            @if($id) id="{{ $id }}" name="{{ $id }}" @endif
            {{ $attributes->merge(['class' => 'w-full px-3.5 py-2.5 rounded-2xl bg-surface border border-line text-ink text-xs sm:text-sm placeholder:text-mut focus:border-acc focus:ring-1 focus:ring-acc transition duration-150 outline-none']) }}
        />
    @endif

    @if($hint)
        <p class="text-[11px] text-mut font-medium">{{ $hint }}</p>
    @endif
    @if($error)
        <p class="text-xs text-red-500 font-bold">{{ $error }}</p>
    @endif
</div>
