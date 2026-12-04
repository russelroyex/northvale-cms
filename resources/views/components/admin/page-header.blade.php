@props(['title', 'eyebrow' => null, 'description' => null])
<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
  <div class="min-w-0">
    @if($eyebrow)<div class="eyebrow mb-2">{{ $eyebrow }}</div>@endif
    <h1 class="text-[26px] leading-tight font-semibold tracking-tight text-ink">{{ $title }}</h1>
    @if($description)<p class="mt-1.5 text-sm text-muted max-w-2xl">{{ $description }}</p>@endif
  </div>
  @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
</div>
