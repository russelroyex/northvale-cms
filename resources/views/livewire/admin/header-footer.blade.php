<div>
  <x-admin.page-header title="Header & Footer" eyebrow="Settings" description="Navigation, logos, footer columns, contact details, social links and copyright — shown on every page."/>
  <div class="flex items-center gap-1 border-b border-line mb-5">
    <button class="tab {{ $tab === 'menu' ? 'tab-active' : '' }}" wire:click="$set('tab', 'menu')"><x-admin.icon name="menu"/>Navigation</button>
    <button class="tab {{ $tab === 'logos' ? 'tab-active' : '' }}" wire:click="$set('tab', 'logos')"><x-admin.icon name="image"/>Logos</button>
    <button class="tab {{ $tab === 'header' ? 'tab-active' : '' }}" wire:click="$set('tab', 'header')"><x-admin.icon name="panels-top-left"/>Header</button>
    <button class="tab {{ $tab === 'footer' ? 'tab-active' : '' }}" wire:click="$set('tab', 'footer')"><x-admin.icon name="layout-template"/>Footer</button>
  </div>

  @if($tab === 'menu')
    <div class="card max-w-4xl">
      <div class="card-head"><div><div class="card-title">Main navigation</div><p class="text-xs text-muted mt-0.5">Desktop menu and mobile menu. Drag to reorder; add sub-links for a dropdown.</p></div>
        <button class="btn btn-secondary btn-sm" wire:click="addItem"><x-admin.icon name="plus"/>Add link</button></div>
      <div class="p-4 space-y-2" wire:sort="sortMenu">
        @foreach($items as $i => $it)
          <div wire:key="mi-{{ $it['key'] }}" wire:sort:item="top:{{ $i }}" class="rounded-lg border border-line bg-white">
            <div class="flex flex-wrap items-start gap-2 p-2.5">
              <button type="button" wire:sort:handle class="btn btn-ghost btn-icon cursor-grab text-muted mt-1"><x-admin.icon name="grip-vertical"/></button>
              <div class="flex-1 grid sm:grid-cols-[1fr_1fr_1.3fr] gap-2 min-w-[240px]">
                <div><input class="input @error('items.'.$i.'.label') input-error @enderror" wire:model="items.{{ $i }}.label" placeholder="Label"></div>
                <div><input class="input" dir="rtl" lang="ar" wire:model="items.{{ $i }}.label_ar" placeholder="بالعربية" title="Arabic label"></div>
                <div>@include('livewire.admin.partials.link-select', ['model' => "items.$i.link", 'value' => $it['link']])</div>
              </div>
              <label class="flex items-center gap-1.5 text-xs text-muted mt-2.5"><input type="checkbox" class="checkbox" wire:model="items.{{ $i }}.new_tab">New tab</label>
              <button class="btn btn-ghost btn-sm mt-1" wire:click="addItem({{ $i }})" title="Add sub-link"><x-admin.icon name="plus"/>Sub-link</button>
              <button class="btn btn-ghost btn-icon text-danger mt-1" wire:click="removeItem({{ $i }})" wire:confirm="Remove this link and its sub-links?"><x-admin.icon name="trash-2"/></button>
            </div>
            @if(count($it['children']))
              <div class="pl-12 pr-3 pb-3 space-y-2" wire:sort="sortMenu">
                @foreach($it['children'] as $c => $ch)
                  <div wire:key="mc-{{ $ch['key'] }}" wire:sort:item="sub:{{ $i }}.{{ $c }}" class="flex flex-wrap items-start gap-2 rounded-lg border border-line bg-paper/40 p-2">
                    <button type="button" wire:sort:handle class="btn btn-ghost btn-icon cursor-grab text-muted mt-1"><x-admin.icon name="grip-vertical"/></button>
                    <div class="flex-1 grid sm:grid-cols-2 gap-2 min-w-[240px]">
                      <input class="input" wire:model="items.{{ $i }}.children.{{ $c }}.label" placeholder="Label">
                      <input class="input" dir="rtl" lang="ar" wire:model="items.{{ $i }}.children.{{ $c }}.label_ar" placeholder="بالعربية" title="Arabic label">
                      <input class="input" wire:model="items.{{ $i }}.children.{{ $c }}.sublabel" placeholder="Small caption (optional)">
                      @include('livewire.admin.partials.link-select', ['model' => "items.$i.children.$c.link", 'value' => $ch['link']])
                    </div>
                    <button class="btn btn-ghost btn-icon text-danger mt-1" wire:click="removeItem({{ $i }}, {{ $c }})"><x-admin.icon name="trash-2"/></button>
                  </div>
                @endforeach
              </div>
            @endif
          </div>
        @endforeach
      </div>
      <div class="px-4 py-3 border-t border-line flex justify-end"><button class="btn btn-primary" wire:click="saveMenu"><x-admin.icon name="save"/>Save navigation</button></div>
    </div>
  @elseif($tab === 'logos')
    <div class="grid md:grid-cols-2 gap-5 max-w-4xl">
      <div class="card card-body space-y-4">
        <div class="card-title">Header logo</div>
        <x-admin.image-field :value="$logoHeader" target="logo-header" hint="SVG or transparent PNG. Leave empty to use the built-in NorthVale logo, which adapts to light and dark headers." clear="clearLogo('header')"/>
        <div class="rounded-lg bg-ink p-5"><x-admin.logo dark class="h-9"/></div>
      </div>
      <div class="card card-body space-y-4">
        <div class="card-title">Footer logo</div>
        <x-admin.image-field :value="$logoFooter" target="logo-footer" hint="Optional. Falls back to the header logo, then the built-in logo." clear="clearLogo('footer')"/>
      </div>
    </div>
  @else
    <div class="flex flex-wrap items-center gap-3 mb-4">
      <label class="text-sm text-muted">Theme</label>
      <select class="input w-auto h-9" wire:model.live="theme">@foreach($themes as $slug => $m)<option value="{{ $slug }}">{{ $m['name'] }}{{ $slug === $active ? ' (active)' : '' }}</option>@endforeach</select>
      <span class="text-xs text-muted">Each theme has its own header and footer design.</span>
    </div>
    <livewire:admin.section-editor :scope="'chrome:' . $tab" :theme="$theme" :structure="false" :key="'chrome-' . $tab . '-' . $theme"/>
  @endif
</div>
