@props(['label' => null, 'description' => null])
<label class="flex items-start gap-3 cursor-pointer select-none">
  <span class="relative mt-0.5 inline-flex shrink-0">
    <input type="checkbox" {{ $attributes->merge(['class' => 'peer sr-only']) }}>
    <span class="h-5 w-9 rounded-full bg-line-2 transition peer-checked:bg-navy peer-focus-visible:ring-4 peer-focus-visible:ring-navy-500/20"></span>
    <span class="absolute left-0.5 top-0.5 size-4 rounded-full bg-white shadow transition peer-checked:translate-x-4"></span>
  </span>
  @if($label)<span><span class="block text-sm font-medium text-ink">{{ $label }}</span>@if($description)<span class="block text-xs text-muted mt-0.5">{{ $description }}</span>@endif</span>@endif
</label>
