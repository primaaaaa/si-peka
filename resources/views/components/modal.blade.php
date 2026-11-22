@props([
    'id' => 'modal',
    'title' => 'Modal',
    'maxWidth' => 'max-w-lg',
])

<div id="{{ $id }}" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink/50 backdrop-blur-sm opacity-0 pointer-events-none transition-opacity duration-200">
    <div class="relative w-full {{ $maxWidth }} rounded-2xl bg-panel border border-line shadow-2xl p-6 transform scale-95 transition-transform duration-200" id="{{ $id }}-box">
        <!-- Modal Header -->
        <div class="flex items-center justify-between pb-4 border-b border-line mb-5">
            <h3 class="font-head font-bold text-lg text-ink">{{ $title }}</h3>
            <button type="button" onclick="closeModal('{{ $id }}')" class="w-8 h-8 rounded-lg flex items-center justify-center text-mut hover:text-ink hover:bg-bg transition" aria-label="Tutup modal">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Modal Body -->
        <div class="space-y-4 max-h-[75vh] overflow-y-auto pr-1">
            {{ $slot }}
        </div>

        <!-- Modal Footer -->
        @if(isset($footer))
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line mt-6">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>
