@props([
    'id' => 'modal',
    'title' => 'Modal',
    'maxWidth' => 'max-w-lg',
])

<div id="{{ $id }}"
     role="dialog"
     aria-modal="true"
     onclick="if(event.target === this) closeModal('{{ $id }}')"
     class="modal-backdrop fixed inset-0 z-[9999] flex items-center justify-center p-4 sm:p-6 opacity-0 pointer-events-none transition-all duration-200"
     style="background-color: rgba(15, 23, 21, 0.70); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);">
    <div class="relative w-full {{ $maxWidth }} rounded-3xl bg-white dark:bg-[#141D19] text-ink border border-line shadow-2xl p-6 sm:p-7 transform scale-95 transition-all duration-200 max-h-[90vh] flex flex-col m-auto select-auto"
         id="{{ $id }}-box"
         onclick="event.stopPropagation()">
        <!-- Modal Header -->
        <div class="flex items-center justify-between pb-4 border-b border-line mb-5 shrink-0">
            <h3 class="font-head font-extrabold text-lg sm:text-xl text-ink tracking-tight">{{ $title }}</h3>
            <button type="button"
                    onclick="closeModal('{{ $id }}')"
                    class="w-8 h-8 rounded-xl flex items-center justify-center text-mut hover:text-ink hover:bg-surface transition"
                    aria-label="Tutup modal">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Modal Body -->
        <div class="space-y-4 overflow-y-auto pr-1 flex-1">
            {{ $slot }}
        </div>

        <!-- Modal Footer -->
        @if(isset($footer))
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-line mt-6 shrink-0">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>
