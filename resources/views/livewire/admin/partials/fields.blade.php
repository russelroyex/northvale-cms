{{-- Recursive field form generated from a section schema.
     $fields schema list · $base wire path to content · $path dotted path inside content (with trailing dot) · $values current values --}}
@php
    $visible = array_values(array_filter($fields, fn ($f) => empty($f['hidden'])));
@endphp
<div class="grid md:grid-cols-2 gap-x-5 gap-y-4">
@foreach($visible as $f)
  @php
    $k = $f['k']; $model = $base . '.' . $k; $val = $values[$k] ?? null;
    // Arabic editing: visitor-facing text goes to "<key>_ar" next to the English; links and images stay shared
    $tr = ($lang ?? 'en') !== 'en' && in_array($f['kind'], \App\Support\I18n\Localize::TEXT_KINDS, true);
    if ($tr) { $model .= '_' . $lang; }
    $trAttr = $tr ? 'dir=rtl lang=' . $lang . ' placeholder="' . e(\Illuminate\Support\Str::limit((string) $val, 120)) . '"' : '';
    $enHint = $tr && (string) $val !== '' ? '<p class="hint" dir="ltr"><span class="font-mono text-[10px] uppercase tracking-wide mr-1">EN</span>' . e(\Illuminate\Support\Str::limit((string) $val, 160)) . '</p>' : '';
    $full = in_array($f['kind'], ['textarea', 'group'], true) || ($f['kind'] === 'text' && mb_strlen((string) $val) > 60);
  @endphp
  @switch($f['kind'])
    @case('group')
      @php
        $b = $depth === 0 ? ($bind[$k] ?? null) : null;
        $isBound = $b && !in_array($k, $unbind, true);
        $items = is_array($val) ? $val : [];
        $first = collect($f['fields'])->firstWhere('kind', 'text') ?? collect($f['fields'])->firstWhere('kind', 'textarea');
      @endphp
      <div class="md:col-span-2" wire:key="grp-{{ $uid }}-{{ $path }}{{ $k }}">
        <div class="flex items-center gap-2 mb-2">
          <div class="label mb-0">{{ $f['label'] }} <span class="text-muted font-normal">({{ count($items) }})</span></div>
          <div class="flex-1"></div>
          @if($b)
            <label class="flex items-center gap-2 text-xs text-muted cursor-pointer"><input type="checkbox" class="checkbox" @checked($isBound) wire:click="toggleBinding('{{ $uid }}', '{{ $k }}')">Use live content</label>
          @endif
          @if(!$isBound)<button type="button" class="btn btn-secondary btn-sm" wire:click="addItem('{{ $uid }}', '{{ $path }}{{ $k }}')"><x-admin.icon name="plus"/>Add</button>@endif
        </div>
        @if($isBound)
          @php $route = \App\Cms\Bindings::SOURCE_ADMIN_ROUTES[$b['source']] ?? null; $mod = \App\Cms\Bindings::SOURCE_MODULE[$b['source']] ?? null; @endphp
          <div class="rounded-lg border border-navy-100 bg-navy-50/60 px-4 py-3 text-sm text-navy flex items-start gap-3">
            <x-admin.icon name="link" class="size-4 mt-0.5 shrink-0"/>
            <div>These items come from <b>{{ \App\Cms\Bindings::SOURCES[$b['source']] ?? $b['source'] }}</b>{{ !empty($b['limit']) ? ' (up to ' . $b['limit'] . ')' : '' }}, so they stay the same on every page and theme.
              @if($route)<a href="{{ route($route, $mod ? ['module' => $mod] : []) }}" wire:navigate class="underline underline-offset-2 font-medium">Manage them here</a>.@endif
              <span class="text-navy/70">Untick “Use live content” to type custom items for this section only.</span></div>
          </div>
        @else
          <div class="space-y-2" wire:sort="sortItem">
            @foreach($items as $n => $item)
              @php $title = $first ? \Illuminate\Support\Str::limit(strip_tags((string) ((($lang ?? 'en') !== 'en' && !empty($item[$first['k'] . '_' . $lang])) ? $item[$first['k'] . '_' . $lang] : ($item[$first['k']] ?? ''))), 70) : ''; @endphp
              <div wire:key="itm-{{ $uid }}-{{ $path }}{{ $k }}-{{ $n }}" wire:sort:item="{{ $uid }}|{{ $path }}{{ $k }}|{{ $n }}" x-data="{ o: false }" class="rounded-lg border border-line bg-white">
                <div class="flex items-center gap-1.5 px-2 py-1.5">
                  <button type="button" wire:sort:handle class="btn btn-ghost btn-icon cursor-grab text-muted" title="Drag to reorder"><x-admin.icon name="grip-vertical"/></button>
                  <button type="button" class="flex-1 min-w-0 text-left text-sm py-1" @click="o = !o"><span class="font-mono text-[11px] text-muted mr-2">{{ $n + 1 }}</span><span class="text-ink">{{ $title !== '' ? $title : 'Item ' . ($n + 1) }}</span></button>
                  <button type="button" class="btn btn-ghost btn-icon" wire:click="duplicateItem('{{ $uid }}', '{{ $path }}{{ $k }}', {{ $n }})" title="Duplicate"><x-admin.icon name="copy"/></button>
                  <button type="button" class="btn btn-ghost btn-icon text-danger" wire:click="removeItem('{{ $uid }}', '{{ $path }}{{ $k }}', {{ $n }})" wire:confirm="Remove this item?" title="Remove"><x-admin.icon name="trash-2"/></button>
                  <button type="button" class="btn btn-ghost btn-icon" @click="o = !o"><x-admin.icon name="chevron-down" class="size-4 transition" ::class="o && 'rotate-180'"/></button>
                </div>
                <div x-show="o" x-cloak class="border-t border-line px-4 py-4 bg-paper/20">
                  @include('livewire.admin.partials.fields', ['fields' => $f['fields'], 'base' => $base . '.' . $k . '.' . $n, 'path' => $path . $k . '.' . $n . '.', 'values' => $item, 'depth' => $depth + 1])
                </div>
              </div>
            @endforeach
            @if(!count($items))<div class="text-sm text-muted px-1">No items. Use “Add”.</div>@endif
          </div>
        @endif
      </div>
      @break
    @case('image')
      <div wire:key="f-{{ $uid }}-{{ $path }}{{ $k }}"><x-admin.image-field :value="$val" :target="'sec:' . $uid . ':' . $path . $k" :label="$f['label']"/></div>
      @break
    @case('textarea')
      <div class="md:col-span-2"><label class="label">{{ $f['label'] }}</label><textarea rows="3" class="input" {!! $trAttr !!} wire:model.live.blur="{{ $model }}"></textarea>{!! $enHint !!}</div>
      @break
    @case('link')
      <div><label class="label flex items-center gap-1.5"><x-admin.icon name="link" class="size-3.5 text-muted"/>{{ $f['label'] }}</label><input type="text" list="nv-links" class="input font-mono text-[13px]" wire:model.live.blur="{{ $model }}" placeholder="/contact or https://…"></div>
      @break
    @case('alt')
      <div><label class="label">{{ $f['label'] }}</label>@if($tr)<input type="text" class="input" {!! $trAttr !!} wire:model.live.blur="{{ $model }}">{!! $enHint !!}@else<input type="text" class="input" wire:model.live.blur="{{ $model }}" placeholder="Describe the image for screen readers">@endif</div>
      @break
    @case('embed')
      <div class="md:col-span-2"><label class="label">{{ $f['label'] }}</label><input type="url" class="input font-mono text-[13px]" wire:model.live.blur="{{ $model }}" placeholder="https://www.openstreetmap.org/export/embed.html?…"><p class="hint">Paste the “embed” URL of a map (OpenStreetMap or Google Maps).</p></div>
      @break
    @default
      <div class="{{ $full ? 'md:col-span-2' : '' }}"><label class="label">{{ $f['label'] }}</label><input type="text" class="input" {!! $trAttr !!} wire:model.live.blur="{{ $model }}">{!! $enHint !!}</div>
  @endswitch
@endforeach
</div>
