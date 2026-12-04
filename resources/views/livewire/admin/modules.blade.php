<div>
  <x-admin.page-header title="Content blocks" eyebrow="Content" description="Shared content used across pages and themes. Edit once — every section that shows it updates.">
    <x-slot:actions><button class="btn btn-primary" wire:click="create"><x-admin.icon name="plus"/>Add {{ $def['singular'] }}</button></x-slot:actions>
  </x-admin.page-header>
  <div class="flex gap-1.5 overflow-x-auto pb-1 mb-5">
    @foreach($all as $key => $m)
      <a href="{{ route('admin.modules', ['module' => $key]) }}" wire:navigate class="shrink-0 inline-flex items-center gap-2 h-9 px-3.5 rounded-full text-sm font-medium border transition {{ $key === $module ? 'bg-navy text-white border-navy' : 'bg-white text-ink/80 border-line hover:border-line-2' }}"><x-admin.icon :name="$m['icon']" class="size-4"/>{{ $m['label'] }}</a>
    @endforeach
  </div>
  <div class="card">
    <div class="card-head">
      <div><div class="card-title">{{ $def['label'] }}</div><p class="text-xs text-muted mt-0.5">{{ $def['description'] }}</p></div>
      <div class="relative w-56"><x-admin.icon name="search" class="size-4 absolute left-3 top-3 text-muted"/><input type="search" class="input pl-9" placeholder="Search" wire:model.live.debounce.250ms="search"></div>
    </div>
    <div class="divide-y divide-line" wire:sort="sort">
      @forelse($records as $r)
        <div wire:key="r-{{ $r->id }}" wire:sort:item="{{ $r->id }}" class="flex items-center gap-3 px-4 py-3 {{ $r->is_active ? '' : 'opacity-60' }}">
          <button type="button" wire:sort:handle class="btn btn-ghost btn-icon cursor-grab text-muted" title="Drag to reorder"><x-admin.icon name="grip-vertical"/></button>
          @if($def['image'])<div class="size-12 rounded-lg bg-paper border border-line overflow-hidden shrink-0 {{ $module === 'clients' ? 'bg-ink' : '' }}">@if($r->{$def['image']})<img src="{{ $r->{$def['image']} }}" alt="" class="w-full h-full {{ $module === 'clients' ? 'object-contain p-1.5' : 'object-cover' }}" loading="lazy">@endif</div>@endif
          <button class="flex-1 min-w-0 text-left" wire:click="edit({{ $r->id }})">
            <div class="font-medium text-ink truncate">{{ $r->{$def['title']} }}</div>
            <div class="text-xs text-muted truncate">{{ $r->{$def['subtitle']} }}</div>
          </button>
          @if(!$r->is_active)<span class="badge badge-muted">Hidden</span>@endif
          <button class="btn btn-ghost btn-icon" wire:click="toggleActive({{ $r->id }})" title="{{ $r->is_active ? 'Hide' : 'Show' }}"><x-admin.icon :name="$r->is_active ? 'eye' : 'eye-off'"/></button>
          <button class="btn btn-ghost btn-icon" wire:click="edit({{ $r->id }})" title="Edit"><x-admin.icon name="pencil"/></button>
          <button class="btn btn-ghost btn-icon text-danger" wire:click="delete({{ $r->id }})" wire:confirm="Delete this {{ $def['singular'] }}?" title="Delete"><x-admin.icon name="trash-2"/></button>
        </div>
      @empty
        <x-admin.empty :icon="$def['icon']" title="Nothing here yet" text="Add the first {{ $def['singular'] }}."/>
      @endforelse
    </div>
  </div>

  <x-admin.modal show="showForm" :title="($editing ? 'Edit ' : 'Add ') . $def['singular']" width="max-w-2xl">
    <form wire:submit="save" id="module-form" class="p-5 grid md:grid-cols-2 gap-4">
      @foreach($def['fields'] as $f)
        @php [$key, $label, $type] = $f; $hint = $f[4] ?? null; $err = 'form.' . $key; @endphp
        @switch($type)
          @case('image')
            <div class="md:col-span-2"><x-admin.image-field :value="$form[$key] ?? null" :target="'mod:' . $key" :label="$label" :hint="$hint" clear="$set('form.{{ $key }}', null)"/></div>@break
          @case('textarea')
            <div class="md:col-span-2"><label class="label">{{ $label }}</label><textarea rows="3" class="input @error($err) input-error @enderror" wire:model="form.{{ $key }}"></textarea>@if($hint)<p class="hint">{{ $hint }}</p>@endif @error($err)<p class="error">{{ $message }}</p>@enderror</div>@break
          @case('list')
            <div class="md:col-span-2"><label class="label">{{ $label }}</label><textarea rows="4" class="input @error($err) input-error @enderror" wire:model="form.{{ $key }}"></textarea>@if($hint)<p class="hint">{{ $hint }}</p>@endif</div>@break
          @case('svg')
            <div class="md:col-span-2"><label class="label">{{ $label }}</label><textarea rows="3" class="input font-mono text-xs" wire:model="form.{{ $key }}"></textarea>@if($hint)<p class="hint">{{ $hint }}</p>@endif</div>@break
          @case('richtext')
            <div class="md:col-span-2"><label class="label">{{ $label }}</label>
              <div class="rounded-lg border border-line-2 overflow-hidden" wire:key="rt-en-{{ $key }}" wire:ignore x-data="richEditor($wire.entangle('form.{{ $key }}'))" data-media-target="mod-body">
                <div class="flex gap-0.5 px-1.5 py-1 border-b border-line bg-paper/50">
                  @foreach([['h2', 'heading-2'], ['bold', 'bold'], ['italic', 'italic'], ['link', 'link'], ['ul', 'list'], ['quote', 'quote']] as [$cmd, $icon])<button type="button" class="btn btn-ghost btn-icon" @click="run('{{ $cmd }}')"><x-admin.icon :name="$icon"/></button>@endforeach
                </div>
                <div x-ref="editor" data-placeholder="Describe the service…" class="[&_.prose-editor]:min-h-[180px]"></div>
              </div>@if($hint)<p class="hint">{{ $hint }}</p>@endif</div>@break
          @case('toggle')
            <div class="md:col-span-2"><x-admin.toggle wire:model="form.{{ $key }}" :label="$label"/></div>@break
          @default
            <div><label class="label">{{ $label }}</label><input type="{{ in_array($type, ['email', 'url', 'tel', 'number']) ? ($type === 'url' ? 'text' : $type) : 'text' }}" class="input @error($err) input-error @enderror" wire:model="form.{{ $key }}">@if($hint)<p class="hint">{{ $hint }}</p>@endif @error($err)<p class="error">{{ $message }}</p>@enderror</div>
        @endswitch
      @endforeach
      @if(count($trFields = $this->trFields()))
        <div class="md:col-span-2 mt-2 rounded-xl border border-gold/40 bg-gold/5 p-4" x-data="{ o: {{ collect($tr)->filter()->isNotEmpty() ? 'true' : 'false' }} }">
          <button type="button" class="w-full flex items-center gap-2 text-sm font-semibold text-ink" @click="o = !o"><x-admin.icon name="languages" class="size-4"/>Arabic version <span class="font-normal text-muted">· العربية</span><span class="flex-1"></span><span class="text-xs font-normal text-muted">{{ collect($tr)->filter()->count() }}/{{ count($trFields) }} translated</span><x-admin.icon name="chevron-down" class="size-4 transition" ::class="o && 'rotate-180'"/></button>
          <div x-show="o" x-cloak class="grid md:grid-cols-2 gap-4 mt-4">
            @foreach($trFields as $f)
              @php [$key, $label, $type] = $f; $en = $form[$key] ?? ''; $enS = \Illuminate\Support\Str::limit(strip_tags(is_array($en) ? implode(', ', $en) : (string) $en), 120); @endphp
              @if($type === 'richtext')
                <div class="md:col-span-2"><label class="label">{{ $label }} · العربية</label>
                  <div class="rounded-lg border border-line-2 overflow-hidden bg-white" wire:key="rt-ar-{{ $key }}" wire:ignore x-data="richEditor($wire.entangle('tr.{{ $key }}'))" dir="rtl">
                    <div class="flex gap-0.5 px-1.5 py-1 border-b border-line bg-paper/50" dir="ltr">
                      @foreach([['h2', 'heading-2'], ['bold', 'bold'], ['italic', 'italic'], ['link', 'link'], ['ul', 'list'], ['quote', 'quote']] as [$cmd, $icon])<button type="button" class="btn btn-ghost btn-icon" @click="run('{{ $cmd }}')"><x-admin.icon :name="$icon"/></button>@endforeach
                    </div>
                    <div x-ref="editor" data-placeholder="النص بالعربية…" class="[&_.prose-editor]:min-h-[160px]"></div>
                  </div></div>
              @elseif(in_array($type, ['textarea', 'list'], true))
                <div class="md:col-span-2"><label class="label">{{ $label }} · العربية</label><textarea rows="{{ $type === 'list' ? 4 : 3 }}" class="input" dir="rtl" lang="ar" wire:model="tr.{{ $key }}" placeholder="{{ $enS }}"></textarea>@if($type === 'list')<p class="hint">One per line, in the same order as the English.</p>@endif</div>
              @else
                <div><label class="label">{{ $label }} · العربية</label><input class="input" dir="rtl" lang="ar" wire:model="tr.{{ $key }}" placeholder="{{ $enS }}"></div>
              @endif
            @endforeach
            <p class="md:col-span-2 hint">Leave a field empty to show the English text on the Arabic site.</p>
          </div>
        </div>
      @endif
    </form>
    <x-slot:footer><button class="btn btn-secondary" @click="open = false">Cancel</button><button class="btn btn-primary" form="module-form"><x-admin.icon name="save"/>Save</button></x-slot:footer>
  </x-admin.modal>
</div>
