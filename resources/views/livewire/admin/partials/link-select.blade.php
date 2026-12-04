{{-- Link picker: a page of the site or any custom URL. $model wire path, $value current value --}}
<div x-data="{ custom: @js(!str_starts_with((string) $value, 'page:')) }" class="flex gap-2">
  <select class="input" x-show="!custom" @change="if ($event.target.value === '__custom') { custom = true; $wire.set('{{ $model }}', '/'); } else { $wire.set('{{ $model }}', $event.target.value) }">
    @foreach($pages as $p)<option value="page:{{ $p->id }}" @selected($value === 'page:' . $p->id)>{{ $p->title }}</option>@endforeach
    <option value="__custom">Custom URL…</option>
  </select>
  <input x-show="custom" x-cloak class="input font-mono text-[13px]" wire:model="{{ $model }}" placeholder="/contact or https://…">
  <button type="button" x-show="custom" x-cloak class="btn btn-ghost btn-sm" @click="custom = false; $wire.set('{{ $model }}', 'page:{{ $pages->first()?->id }}')" title="Pick a page instead"><x-admin.icon name="file-text"/></button>
</div>
