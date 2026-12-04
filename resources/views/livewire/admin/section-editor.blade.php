@php $reg = app(\App\Cms\ThemeRegistry::class); @endphp
<div class="space-y-4">
  {{-- Toolbar --}}
  <div class="card px-4 py-3 flex flex-wrap items-center gap-3">
    @if($this->hasDraft)
      <span class="badge badge-new"><span class="size-1.5 rounded-full bg-gold-dark"></span>Unpublished changes</span>
    @else
      <span class="badge badge-done"><x-admin.icon name="check" class="size-3"/>Live version</span>
    @endif
    <span class="text-xs text-muted hidden xl:inline">Changes save automatically as a draft. Visitors see them after you publish.</span>
    <div class="flex-1"></div>
    <x-admin.lang-switch :value="$lang"/>
    <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('showHistory', true)"><x-admin.icon name="history"/>History</button>
    <a href="{{ $this->previewUrl() }}" target="_blank" class="btn btn-secondary btn-sm"><x-admin.icon name="eye"/>Preview</a>
    @if($this->hasDraft)
      <button type="button" class="btn btn-ghost btn-sm text-danger" wire:click="discard" wire:confirm="Discard all unpublished changes?">Discard</button>
    @endif
    <button type="button" class="btn btn-gold btn-sm" wire:click="publish" @disabled(!$this->hasDraft)><x-admin.icon name="send"/>Publish</button>
  </div>

  <datalist id="nv-links">@foreach($this->linkOptions as [$u, $t])<option value="{{ $u }}">{{ $t }}</option>@endforeach</datalist>

  @if($structure && !count($sections))
    <div class="card"><x-admin.empty icon="layers" title="No sections yet" text="Add sections from this theme's library to build the page.">
      <button class="btn btn-primary mt-4" wire:click="openLibrary"><x-admin.icon name="plus"/>Add section</button></x-admin.empty></div>
  @endif

  <div class="space-y-3" @if($structure) wire:sort="sortSections" @endif>
    @foreach($sections as $i => $s)
      @php $isOpen = $open === $s['uid']; $label = $s['label'] ?: $this->typeLabel($s['type']); $bind = $this->bindings[$s['type']] ?? []; @endphp
      <div wire:key="sec-{{ $s['uid'] }}" @if($structure) wire:sort:item="{{ $s['uid'] }}" @endif class="card overflow-hidden {{ $s['enabled'] ? '' : 'opacity-70' }} {{ $isOpen ? 'ring-2 ring-gold/40' : '' }}">
        <div class="flex items-center gap-2 px-3 py-2.5">
          @if($structure)<button type="button" wire:sort:handle class="btn btn-ghost btn-icon cursor-grab text-muted" title="Drag to reorder"><x-admin.icon name="grip-vertical"/></button>@endif
          <button type="button" class="flex-1 min-w-0 flex items-center gap-3 text-left" wire:click="toggleOpen('{{ $s['uid'] }}')">
            <span class="font-mono text-[11px] text-muted w-6 text-right">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="min-w-0">
              <span class="block font-medium text-ink truncate">{{ $label }}</span>
              <span class="block text-xs text-muted truncate">{{ $s['type'] }}@if($bind) · <span class="text-navy-500">live content from {{ collect($bind)->map(fn ($b) => \App\Cms\Bindings::SOURCES[$b['source']] ?? str_replace('context.', 'this ', $b['source']))->unique()->implode(', ') }}</span>@endif</span>
            </span>
          </button>
          @if(!$s['enabled'])<span class="badge badge-muted">Hidden</span>@endif
          <button type="button" class="btn btn-ghost btn-icon" wire:click="toggleEnabled('{{ $s['uid'] }}')" title="{{ $s['enabled'] ? 'Hide section' : 'Show section' }}"><x-admin.icon :name="$s['enabled'] ? 'eye' : 'eye-off'"/></button>
          @if($structure)
            <div x-data="{ m: false }" class="relative">
              <button type="button" class="btn btn-ghost btn-icon" @click="m = !m" @click.outside="m = false" aria-label="More"><x-admin.icon name="more-horizontal"/></button>
              <div x-show="m" x-cloak x-transition class="absolute right-0 top-9 z-20 w-48 card shadow-[var(--shadow-pop)] py-1 text-sm">
                <button class="w-full text-left px-3 py-2 hover:bg-paper flex gap-2" wire:click="move('{{ $s['uid'] }}', -1)" @click="m=false"><x-admin.icon name="move-up"/>Move up</button>
                <button class="w-full text-left px-3 py-2 hover:bg-paper flex gap-2" wire:click="move('{{ $s['uid'] }}', 1)" @click="m=false"><x-admin.icon name="move-down"/>Move down</button>
                <button class="w-full text-left px-3 py-2 hover:bg-paper flex gap-2" wire:click="duplicate('{{ $s['uid'] }}')" @click="m=false"><x-admin.icon name="copy"/>Duplicate</button>
                <button class="w-full text-left px-3 py-2 hover:bg-paper flex gap-2" wire:click="openLibrary('{{ $s['uid'] }}')" @click="m=false"><x-admin.icon name="plus"/>Add section below</button>
                <button class="w-full text-left px-3 py-2 hover:bg-paper flex gap-2" @click="m=false; let v = prompt('Section name (shown only in the admin)', @js($label)); if (v !== null) $wire.rename('{{ $s['uid'] }}', v)"><x-admin.icon name="pencil"/>Rename</button>
                <div class="border-t border-line my-1"></div>
                <button class="w-full text-left px-3 py-2 hover:bg-danger-50 text-danger flex gap-2" wire:click="remove('{{ $s['uid'] }}')" wire:confirm="Remove this section from the page?" @click="m=false"><x-admin.icon name="trash-2"/>Remove</button>
              </div>
            </div>
          @endif
          <button type="button" class="btn btn-ghost btn-icon" wire:click="toggleOpen('{{ $s['uid'] }}')" aria-label="Edit"><x-admin.icon :name="$isOpen ? 'chevron-up' : 'chevron-down'"/></button>
        </div>
        @if($isOpen)
          <div class="border-t border-line bg-paper/30 px-5 py-5">
            @if($lang !== 'en')<div class="mb-4 rounded-lg border border-gold/40 bg-gold/10 px-3 py-2 text-[13px] text-ink/80 flex items-start gap-2"><x-admin.icon name="languages" class="size-4 mt-0.5 shrink-0"/><span>Editing the <b>Arabic</b> text. Empty fields show the English text on the Arabic site. Links and images are shared by both languages.</span></div>@endif
            @include('livewire.admin.partials.fields', ['fields' => $this->schema($s['type']), 'base' => "sections.$i.content", 'path' => '', 'values' => $s['content'], 'uid' => $s['uid'], 'bind' => $bind, 'unbind' => $s['content']['_unbind'] ?? [], 'depth' => 0])
          </div>
        @endif
      </div>
    @endforeach
  </div>

  @if($structure && count($sections))
    <button type="button" class="w-full rounded-[var(--radius-card)] border border-dashed border-line-2 py-4 text-sm font-medium text-muted hover:text-navy hover:border-navy-500 hover:bg-white transition flex items-center justify-center gap-2" wire:click="openLibrary"><x-admin.icon name="plus"/>Add section</button>
  @endif

  {{-- Section library --}}
  <x-admin.modal show="showLibrary" title="Add a section" width="max-w-3xl">
    <div class="p-5">
      <div class="relative mb-4"><x-admin.icon name="search" class="size-4 absolute left-3 top-3 text-muted"/><input type="search" class="input pl-9" placeholder="Search sections…" wire:model.live.debounce.250ms="librarySearch"></div>
      <p class="text-xs text-muted mb-4">Every section designed for <b>{{ $reg->manifest($theme)['name'] }}</b>. It is added with its original content, ready to edit.</p>
      <div class="grid sm:grid-cols-2 gap-3">
        @forelse($this->library as $t)
          <button type="button" wire:click="addSection('{{ $t['type'] }}')" class="text-left card p-0 overflow-hidden hover:ring-2 hover:ring-gold/50 transition group">
            @php $thumb = 'themes/' . $theme . '/previews/' . $t['type'] . '.jpg'; @endphp
            <div class="aspect-[16/7] bg-paper overflow-hidden border-b border-line">
              @if(is_file(public_path($thumb)))<img src="/{{ $thumb }}" alt="" class="w-full h-full object-cover object-top group-hover:scale-[1.02] transition">@else<div class="h-full grid place-items-center text-muted"><x-admin.icon name="layout-template" class="size-6"/></div>@endif
            </div>
            <div class="p-3">
              <div class="font-medium text-ink">{{ $t['label'] }}</div>
              <div class="text-xs text-muted mt-0.5">From: {{ collect($t['from'])->map(fn ($k) => \Illuminate\Support\Str::headline(str_replace('legal:', '', $k)))->unique()->implode(', ') }}@if($t['bound']) · live content @endif</div>
            </div>
          </button>
        @empty
          <p class="text-sm text-muted">No sections match.</p>
        @endforelse
      </div>
    </div>
  </x-admin.modal>

  {{-- History --}}
  <x-admin.modal show="showHistory" title="Published versions" width="max-w-xl">
    <div class="divide-y divide-line">
      @forelse($this->revisions as $rev)
        <div class="flex items-center gap-3 px-5 py-3">
          <div class="flex-1 min-w-0">
            <div class="text-sm font-medium">{{ $rev->created_at->format('j M Y, H:i') }}</div>
            <div class="text-xs text-muted">Version replaced by {{ $rev->user?->name ?? 'system' }} · {{ count($rev->snapshot) }} sections</div>
          </div>
          <button class="btn btn-secondary btn-sm" wire:click="restore({{ $rev->id }})" wire:confirm="Load this version as a draft? Your current draft will be replaced.">Restore as draft</button>
        </div>
      @empty
        <x-admin.empty icon="history" title="No earlier versions yet" text="Each time you publish, the previous version is kept here."/>
      @endforelse
    </div>
  </x-admin.modal>
</div>
