<div>
  <x-admin.page-header title="Themes" eyebrow="Design" description="Choose how the website looks. Switching themes changes the design only — pages, articles, leads, media, SEO and settings are never touched, and each theme remembers its own layout."/>
  <div class="grid md:grid-cols-2 2xl:grid-cols-3 gap-5">
    @foreach($themes as $slug => $m)
      @php $isActive = $slug === $active; $isInstalled = $installed->has($slug); @endphp
      <div wire:key="t-{{ $slug }}" class="card overflow-hidden flex flex-col {{ $isActive ? 'ring-2 ring-gold' : '' }}">
        <div class="relative aspect-[16/10] bg-paper overflow-hidden border-b border-line">
          @if(is_file(public_path('themes/' . $slug . '/preview.jpg')))<img src="/themes/{{ $slug }}/preview.jpg?v={{ filemtime(public_path('themes/' . $slug . '/preview.jpg')) }}" alt="{{ $m['name'] }} preview" class="w-full h-full object-cover object-top" loading="lazy">
          @else<div class="h-full grid place-items-center text-muted"><x-admin.icon name="palette" class="size-8"/></div>@endif
          <div class="absolute top-3 left-3 flex gap-1.5">
            @if($isActive)<span class="badge bg-gold text-ink shadow"><x-admin.icon name="check" class="size-3"/>Live</span>
            @elseif($isInstalled)<span class="badge bg-white/90 text-ink shadow">Installed</span>
            @else<span class="badge bg-white/90 text-muted shadow">Not installed</span>@endif
          </div>
        </div>
        <div class="p-5 flex-1 flex flex-col">
          <div class="flex items-start justify-between gap-3">
            <div><div class="eyebrow">{{ strtoupper(str_replace('home-', 'Home ', $m['source_prefix'] ?? '')) }}</div><div class="text-lg font-semibold mt-1">{{ $m['name'] }}</div></div>
            <div class="flex gap-1.5 mt-1">@foreach(['brand', 'dark', 'accent'] as $c)@if(!empty($m['colours'][$c]))<span class="size-5 rounded-full ring-1 ring-ink/10" style="background: {{ $m['colours'][$c] }}" title="{{ $c }}"></span>@endif @endforeach</div>
          </div>
          <p class="text-sm text-muted mt-2 flex-1">{{ $m['description'] ?? '' }}</p>
          <div class="text-xs text-muted mt-3">{{ count($m['sections']) }} section designs · {{ count($m['pages']) }} page layouts{{ !empty($m['colours']['sans']) ? ' · ' . $m['colours']['sans'] . ' / ' . $m['colours']['serif'] : '' }}</div>
          <div class="flex flex-wrap gap-2 mt-4">
            @if($isActive)
              <a href="{{ route('admin.homepage', ['theme' => $slug]) }}" wire:navigate class="btn btn-primary btn-sm"><x-admin.icon name="layers"/>Edit homepage</a>
            @elseif(auth()->user()->isAdmin())
              <button class="btn btn-gold btn-sm" wire:click="askActivate('{{ $slug }}')"><x-admin.icon name="power"/>Activate</button>
            @endif
            @if($isInstalled || $isActive)
              <a href="{{ $this->previewUrl($slug) }}" target="_blank" class="btn btn-secondary btn-sm"><x-admin.icon name="eye"/>Preview</a>
              @if(!$isActive)<a href="{{ route('admin.homepage', ['theme' => $slug]) }}" wire:navigate class="btn btn-secondary btn-sm"><x-admin.icon name="layers"/>Arrange</a>@endif
              @if(auth()->user()->isAdmin())<button class="btn btn-ghost btn-sm" wire:click="openSettings('{{ $slug }}')"><x-admin.icon name="settings"/>Settings</button>@endif
            @elseif(auth()->user()->isAdmin())
              <button class="btn btn-secondary btn-sm" wire:click="install('{{ $slug }}')"><x-admin.icon name="download"/>Install</button>
            @endif
          </div>
        </div>
      </div>
    @endforeach
  </div>
  <p class="text-xs text-muted mt-6 max-w-3xl">Themes are installed from the application's <span class="font-mono">resources/themes</span> folder by your developer — for security, theme code cannot be uploaded through the admin panel.</p>

  <x-admin.modal show="showConfirm" title="Activate theme?">
    @if($confirming)
    <div class="p-5 space-y-3 text-sm">
      <p>The live website will switch to <b>{{ $themes[$confirming]['name'] }}</b>.</p>
      <ul class="space-y-1.5 text-muted">
        <li class="flex gap-2"><x-admin.icon name="check" class="size-4 text-success mt-0.5"/>Pages, articles, leads, media, FAQs, SEO and settings stay exactly as they are.</li>
        <li class="flex gap-2"><x-admin.icon name="check" class="size-4 text-success mt-0.5"/>The current theme's layout is kept — switch back at any time.</li>
        <li class="flex gap-2"><x-admin.icon name="info" class="size-4 text-navy mt-0.5"/>Pages this theme has not designed yet start from its original layout.</li>
      </ul>
    </div>
    @endif
    <x-slot:footer><button class="btn btn-secondary" @click="open = false">Cancel</button><button class="btn btn-gold" wire:click="activate"><x-admin.icon name="power"/>Activate</button></x-slot:footer>
  </x-admin.modal>

  <x-admin.modal show="showSettings" :title="$settingsFor ? ($themes[$settingsFor]['name'] . ' settings') : 'Theme settings'" width="max-w-xl">
    <form wire:submit="saveSettings" id="theme-settings" class="p-5 space-y-5">
      <div>
        <div class="flex items-center justify-between mb-2"><div class="label mb-0">Colours</div><button type="button" class="text-xs text-navy-500 hover:underline" wire:click="resetColours">Reset to original</button></div>
        <div class="grid grid-cols-3 gap-3">
          @foreach(['brand' => 'Brand', 'dark' => 'Dark', 'accent' => 'Accent'] as $k => $label)
            <div><div class="text-xs text-muted mb-1">{{ $label }}</div><div class="flex items-center gap-2 rounded-lg border border-line-2 p-1.5"><input type="color" class="size-8 rounded cursor-pointer border-0 bg-transparent" wire:model.live="ts.{{ $k }}"><input class="w-full text-sm font-mono outline-none uppercase" wire:model.live.debounce.400ms="ts.{{ $k }}"></div>@error('ts.' . $k)<p class="error">{{ $message }}</p>@enderror</div>
          @endforeach
        </div>
        <p class="hint">Replaces the theme's original colours everywhere in its design.</p>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Main font</label><select class="input" wire:model="ts.sans">@foreach($fonts as $f)<option>{{ $f }}</option>@endforeach</select></div>
        <div><label class="label">Accent font</label><select class="input" wire:model="ts.serif">@foreach($fonts as $f)<option>{{ $f }}</option>@endforeach</select></div>
      </div>
      <div class="space-y-3 border-t border-line pt-4">
        <x-admin.toggle wire:model="ts.dark_toggle" label="Show the dark-mode button" description="Visitors can switch the site to dark colours."/>
        <x-admin.toggle wire:model="ts.lang_toggle" label="Show the EN / Arabic button" description="Switches the layout to right-to-left. Text is not translated."/>
        <x-admin.toggle wire:model="ts.preloader" label="Show the loading screen"/>
      </div>
    </form>
    <x-slot:footer><button class="btn btn-secondary" @click="open = false">Cancel</button><button class="btn btn-primary" form="theme-settings">Save settings</button></x-slot:footer>
  </x-admin.modal>
</div>
