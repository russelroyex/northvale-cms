@props(['show', 'title' => null, 'width' => 'max-w-lg'])
{{-- Livewire-driven modal: <x-admin.modal show="showForm" title="…"> --}}
<div x-data="{ open: $wire.entangle('{{ $show }}') }" x-show="open" x-cloak class="fixed inset-0 z-50 flex items-start sm:items-center justify-center p-4 sm:p-6" @keydown.escape.window="open = false" role="dialog" aria-modal="true">
  <div x-show="open" x-transition.opacity class="absolute inset-0 bg-ink/45 backdrop-blur-[2px]" @click="open = false"></div>
  <div x-show="open" x-transition class="relative w-full {{ $width }} card shadow-[var(--shadow-pop)] max-h-[calc(100vh-3rem)] flex flex-col">
    @if($title)<div class="card-head"><div class="card-title">{{ $title }}</div><button type="button" class="btn btn-ghost btn-icon" @click="open = false" aria-label="Close"><x-admin.icon name="x"/></button></div>@endif
    <div class="overflow-y-auto">{{ $slot }}</div>
    @isset($footer)<div class="flex items-center justify-end gap-2 px-5 py-3.5 border-t border-line bg-paper/40 rounded-b-[var(--radius-card)]">{{ $footer }}</div>@endisset
  </div>
</div>
