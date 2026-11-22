@props([
    'label' => 'Metrik',
    'value' => '0',
    'unit' => '',
    'id' => null,
    'color' => 'text-ink',
    'note' => null,
])

<div {{ $attributes->merge(['class' => 'p-4 sm:p-5 border-line bg-panel']) }}>
    <div class="text-xs font-medium text-mut">{{ $label }}</div>
    <div class="font-head font-extrabold text-2xl sm:text-3xl mt-1 num {{ $color }}">
        <span @if($id) id="{{ $id }}" @endif>{{ $value }}</span>
        @if($unit)
            <span class="text-sm font-semibold text-mut">{{ $unit }}</span>
        @endif
    </div>
    @if($note)
        <div class="text-[11px] text-mut mt-1">{{ $note }}</div>
    @endif
</div>
