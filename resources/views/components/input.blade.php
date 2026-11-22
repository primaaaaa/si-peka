@props([
    'label' => null,
    'id' => null,
    'type' => 'text',
    'error' => null,
    'hint' => null,
])

<div class="space-y-1.5 w-full">
    @if($label)
        <label @if($id) for="{{ $id }}" @endif class="block text-xs font-semibold text-mut">
            {{ $label }}
        </label>
    @endif

    @if($type === 'textarea')
        <textarea
            @if($id) id="{{ $id }}" name="{{ $id }}" @endif
            {{ $attributes->merge(['class' => 'w-full px-3.5 py-2.5 rounded-xl bg-bg border border-line text-ink text-sm placeholder:text-mut/50 focus:border-acc focus:ring-1 focus:ring-acc transition duration-150 resize-y']) }}
        >{{ $slot }}</textarea>
    @elseif($type === 'select')
        <select
            @if($id) id="{{ $id }}" name="{{ $id }}" @endif
            {{ $attributes->merge(['class' => 'w-full px-3.5 py-2.5 rounded-xl bg-bg border border-line text-ink text-sm focus:border-acc focus:ring-1 focus:ring-acc transition duration-150 cursor-pointer']) }}
        >
            {{ $slot }}
        </select>
    @else
        <input
            type="{{ $type }}"
            @if($id) id="{{ $id }}" name="{{ $id }}" @endif
            {{ $attributes->merge(['class' => 'w-full px-3.5 py-2.5 rounded-xl bg-bg border border-line text-ink text-sm placeholder:text-mut/50 focus:border-acc focus:ring-1 focus:ring-acc transition duration-150']) }}
        />
    @endif

    @if($hint)
        <p class="text-[11px] text-mut">{{ $hint }}</p>
    @endif
    @if($error)
        <p class="text-xs text-red-500 font-medium">{{ $error }}</p>
    @endif
</div>
