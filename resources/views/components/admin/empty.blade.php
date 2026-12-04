@props(['icon' => 'inbox', 'title', 'text' => null])
<div class="flex flex-col items-center justify-center text-center py-14 px-6">
  <div class="size-12 rounded-full bg-paper grid place-items-center text-navy mb-4"><x-admin.icon :name="$icon" class="size-5"/></div>
  <div class="font-semibold text-ink">{{ $title }}</div>
  @if($text)<p class="text-sm text-muted mt-1 max-w-md">{{ $text }}</p>@endif
  {{ $slot }}
</div>
