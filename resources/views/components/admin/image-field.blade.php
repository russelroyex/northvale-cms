@props(['value' => null, 'target', 'label' => null, 'hint' => null, 'clear' => null])
{{-- Image selector backed by the media library. Selection arrives as a "media-selected" event with this target. --}}
<div>
  @if($label)<div class="label">{{ $label }}</div>@endif
  <div class="flex items-center gap-3">
    <button type="button" class="relative shrink-0 size-16 rounded-lg border border-line-2 bg-paper overflow-hidden grid place-items-center hover:border-navy-500 transition"
            @click="$dispatch('open-media-picker', { target: @js($target) })" title="Choose image">
      @if($value)<img src="{{ $value }}" alt="" class="absolute inset-0 size-full object-cover">@else<x-admin.icon name="image-plus" class="size-5 text-muted"/>@endif
    </button>
    <div class="min-w-0 flex-1">
      <div class="text-xs text-muted truncate font-mono">{{ $value ? basename($value) : 'No image selected' }}</div>
      <div class="mt-1.5 flex gap-1.5">
        <button type="button" class="btn btn-secondary btn-sm" @click="$dispatch('open-media-picker', { target: @js($target) })">{{ $value ? 'Replace' : 'Choose' }}</button>
        @if($value && $clear)<button type="button" class="btn btn-ghost btn-sm" wire:click="{{ $clear }}">Remove</button>@endif
      </div>
    </div>
  </div>
  @if($hint)<p class="hint">{{ $hint }}</p>@endif
</div>
