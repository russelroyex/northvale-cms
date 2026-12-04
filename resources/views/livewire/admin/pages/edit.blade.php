<div>
  <div class="mb-2"><a href="{{ route('admin.pages') }}" wire:navigate class="text-sm text-muted hover:text-ink inline-flex items-center gap-1"><x-admin.icon name="chevron-left"/>All pages</a></div>
  <x-admin.page-header :title="$page->title" :eyebrow="\App\Models\Page::TEMPLATES[$page->template] ?? 'Page'">
    <x-slot:actions>
      @if(!in_array($page->template, ['post', 'service']))<a href="{{ $page->url() }}" target="_blank" class="btn btn-secondary"><x-admin.icon name="external-link"/>View live</a>@endif
    </x-slot:actions>
  </x-admin.page-header>

  @if(in_array($page->template, ['post', 'service']))
    <div class="mb-5 rounded-lg border border-navy-100 bg-navy-50/60 px-4 py-3 text-sm text-navy">
      This is the shared layout for every {{ $page->template === 'post' ? 'blog article' : 'service detail page' }}. The article/service itself fills the highlighted parts; other sections (call-to-action, related items…) are edited here once for all of them.
    </div>
  @endif

  <div class="flex items-center gap-1 border-b border-line mb-5">
    <button class="tab {{ $tab === 'content' ? 'tab-active' : '' }}" wire:click="$set('tab', 'content')"><x-admin.icon name="layers"/>Content</button>
    <button class="tab {{ $tab === 'seo' ? 'tab-active' : '' }}" wire:click="$set('tab', 'seo')"><x-admin.icon name="search"/>SEO</button>
    <button class="tab {{ $tab === 'arabic' ? 'tab-active' : '' }}" wire:click="$set('tab', 'arabic')"><x-admin.icon name="languages"/>Arabic · العربية</button>
    <button class="tab {{ $tab === 'settings' ? 'tab-active' : '' }}" wire:click="$set('tab', 'settings')"><x-admin.icon name="settings"/>Settings</button>
  </div>

  @if($tab === 'content')
    <div class="flex flex-wrap items-center gap-3 mb-4">
      <label class="text-sm text-muted">Layout for theme</label>
      <select class="input w-auto h-9" wire:model.live="theme">
        @foreach($themes as $slug => $m)<option value="{{ $slug }}">{{ $m['name'] }}{{ $slug === $active ? ' (active)' : '' }}</option>@endforeach
      </select>
      @if($theme !== $active)<span class="text-xs text-warning">You are editing a theme that is not live. Changes appear when it is activated.</span>@endif
    </div>
    @if($page->template === 'legal')
      <div class="card mb-5">
        <div class="card-head"><div><div class="card-title">Page text</div><p class="text-xs text-muted mt-0.5">The policy itself. Every theme shows it in its own design; each “Heading” becomes a numbered section in the table of contents.</p></div>
          <button class="btn btn-primary btn-sm" wire:click="saveBody"><x-admin.icon name="save"/>Save text</button></div>
        <div class="p-5 border-b border-line"><label class="label">Introduction</label><input class="input" wire:model="excerpt" placeholder="One sentence shown under the page title"></div>
        <div wire:key="body-en" wire:ignore x-data="richEditor($wire.entangle('body'))" data-media-target="page-body">
          <div class="flex flex-wrap items-center gap-0.5 px-2 py-1.5 border-b border-line bg-paper/50">
            @foreach([['h2', 'heading-2', 'Section heading'], ['bold', 'bold', 'Bold'], ['italic', 'italic', 'Italic'], ['link', 'link', 'Link'], ['ul', 'list', 'Bullet list'], ['ol', 'list-ordered', 'Numbered list']] as [$cmd, $icon, $tip])
              <button type="button" class="btn btn-ghost btn-icon" @click="run('{{ $cmd }}')" title="{{ $tip }}"><x-admin.icon :name="$icon"/></button>
            @endforeach
            <div class="flex-1"></div>
            <button type="button" class="btn btn-ghost btn-icon" @click="run('undo')"><x-admin.icon name="undo-2"/></button><button type="button" class="btn btn-ghost btn-icon" @click="run('redo')"><x-admin.icon name="redo-2"/></button>
          </div>
          <div x-ref="editor" data-placeholder="Write the policy… start each part with a heading."></div>
        </div>
      </div>
      <div class="eyebrow mb-3">Page sections</div>
    @endif
    <livewire:admin.section-editor :scope="$page->scope()" :theme="$theme" :key="'ed-' . $page->id . '-' . $theme"/>
  @elseif($tab === 'seo')
    <div class="grid lg:grid-cols-[1fr_380px] gap-5">
      <form wire:submit="saveSeo" class="card card-body space-y-5">
        <div x-data="{ v: $wire.entangle('seo.meta_title') }">
          <label class="label flex justify-between">Meta title <span class="font-normal text-xs" :class="(v||'').length > 60 ? 'text-warning' : 'text-muted'" x-text="(v||'').length + ' / 60'"></span></label>
          <input class="input" wire:model.live.debounce.400ms="seo.meta_title" placeholder="{{ $page->title }}{{ setting('seo.title_suffix') }}">@error('seo.meta_title')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div x-data="{ v: $wire.entangle('seo.meta_description') }">
          <label class="label flex justify-between">Meta description <span class="font-normal text-xs" :class="(v||'').length > 160 ? 'text-warning' : 'text-muted'" x-text="(v||'').length + ' / 160'"></span></label>
          <textarea rows="3" class="input" wire:model.live.debounce.400ms="seo.meta_description" placeholder="{{ setting('seo.default_description') }}"></textarea>
        </div>
        <div><label class="label">Canonical URL</label><input class="input font-mono text-[13px]" wire:model="seo.canonical_url" placeholder="{{ $page->url() }}"><p class="hint">Leave empty to use the page's own address.</p>@error('seo.canonical_url')<p class="error">{{ $message }}</p>@enderror</div>
        <div class="border-t border-line pt-5 grid md:grid-cols-2 gap-5">
          <div class="md:col-span-2 eyebrow">Social sharing (Open Graph)</div>
          <div><label class="label">Share title</label><input class="input" wire:model.live.debounce.400ms="seo.og_title" placeholder="Same as meta title"></div>
          <div><label class="label">Share description</label><input class="input" wire:model.live.debounce.400ms="seo.og_description" placeholder="Same as meta description"></div>
          <div class="md:col-span-2"><x-admin.image-field :value="$seo['og_image']" target="page-og" label="Share image" hint="1200 × 630 px works best. Falls back to the default share image." clear="$set('seo.og_image', null)"/></div>
        </div>
        <div class="border-t border-line pt-5 space-y-3">
          <div class="eyebrow">Indexing</div>
          <x-admin.toggle wire:model="seo.robots_index" label="Allow search engines to index this page"/>
          <x-admin.toggle wire:model="seo.robots_follow" label="Allow search engines to follow its links"/>
          <x-admin.toggle wire:model="seo.show_in_sitemap" label="Include in sitemap.xml"/>
        </div>
        <div class="flex justify-end"><button class="btn btn-primary"><x-admin.icon name="save"/>Save SEO</button></div>
      </form>
      <div class="space-y-4">
        <div class="card card-body">
          <div class="eyebrow mb-3">Google preview</div>
          <div class="text-[13px] text-[#4d5156] truncate">{{ preg_replace('#^https?://#', '', $page->url()) }}</div>
          <div class="text-[19px] leading-snug text-[#1a0dab] mt-1 line-clamp-2">{{ $seo['meta_title'] ?: $page->title . setting('seo.title_suffix') }}</div>
          <div class="text-[13.5px] text-[#4d5156] mt-1 line-clamp-2">{{ $seo['meta_description'] ?: setting('seo.default_description') }}</div>
        </div>
        <div class="card overflow-hidden">
          <div class="aspect-[1200/630] bg-paper">@if($seo['og_image'] ?: setting('seo.default_og_image'))<img src="{{ $seo['og_image'] ?: setting('seo.default_og_image') }}" class="w-full h-full object-cover" alt="">@else<div class="h-full grid place-items-center text-muted text-sm">No share image</div>@endif</div>
          <div class="p-4 border-t border-line">
            <div class="text-[11px] uppercase text-muted">{{ parse_url(url('/'), PHP_URL_HOST) }}</div>
            <div class="font-semibold text-sm mt-0.5 line-clamp-1">{{ $seo['og_title'] ?: ($seo['meta_title'] ?: $page->title) }}</div>
            <div class="text-xs text-muted line-clamp-2 mt-0.5">{{ $seo['og_description'] ?: ($seo['meta_description'] ?: setting('seo.default_description')) }}</div>
          </div>
        </div>
      </div>
    </div>
  @elseif($tab === 'arabic')
    <div class="space-y-5 max-w-4xl">
      <div class="rounded-lg border border-gold/40 bg-gold/10 px-4 py-3 text-sm text-ink/80">The page title, SEO texts{{ $page->template === 'legal' ? ' and policy text' : '' }} for <span class="font-mono">/ar{{ $page->template === 'home' ? '' : '/' . $page->slug }}</span>. The text inside the page's sections is translated in the <b>Content</b> tab: switch the editor to <b>العربية</b>. Empty fields show the English.</div>
      <form wire:submit="saveArabic" class="card card-body grid md:grid-cols-2 gap-4" dir="rtl" lang="ar">
        <div><label class="label">عنوان الصفحة · Page title</label><input class="input" wire:model="tr.title" placeholder="{{ $page->title }}"></div>
        <div><label class="label">عنوان الميتا · Meta title</label><input class="input" wire:model="tr.meta_title" placeholder="{{ $seo['meta_title'] }}"></div>
        <div class="md:col-span-2"><label class="label">وصف الميتا · Meta description</label><textarea rows="2" class="input" wire:model="tr.meta_description" placeholder="{{ $seo['meta_description'] }}"></textarea></div>
        <div><label class="label">عنوان المشاركة · Share title</label><input class="input" wire:model="tr.og_title"></div>
        <div><label class="label">وصف المشاركة · Share description</label><input class="input" wire:model="tr.og_description"></div>
        @if($page->template === 'legal')
          <div class="md:col-span-2"><label class="label">المقدمة · Introduction</label><input class="input" wire:model="tr.excerpt" placeholder="{{ $excerpt }}"></div>
          <div class="md:col-span-2"><label class="label">نص السياسة · Policy text</label>
            <div class="rounded-lg border border-line-2 overflow-hidden" wire:key="body-ar" wire:ignore x-data="richEditor($wire.entangle('tr.body'))">
              <div class="flex flex-wrap items-center gap-0.5 px-2 py-1.5 border-b border-line bg-paper/50" dir="ltr">
                @foreach([['h2', 'heading-2', 'Section heading'], ['bold', 'bold', 'Bold'], ['italic', 'italic', 'Italic'], ['link', 'link', 'Link'], ['ul', 'list', 'Bullet list'], ['ol', 'list-ordered', 'Numbered list']] as [$cmd, $icon, $tip])
                  <button type="button" class="btn btn-ghost btn-icon" @click="run('{{ $cmd }}')" title="{{ $tip }}"><x-admin.icon :name="$icon"/></button>
                @endforeach
              </div>
              <div x-ref="editor" data-placeholder="اكتب نص السياسة… ابدأ كل جزء بعنوان."></div>
            </div></div>
        @endif
        <div class="md:col-span-2 flex justify-start"><button class="btn btn-primary"><x-admin.icon name="save"/>حفظ · Save Arabic</button></div>
      </form>
    </div>
  @else
    <form wire:submit="saveSettings" class="card card-body max-w-2xl space-y-5">
      <div><label class="label">Page title (admin and default meta title)</label><input class="input" wire:model="settings.title">@error('settings.title')<p class="error">{{ $message }}</p>@enderror</div>
      @if(!in_array($page->template, ['home', 'post', 'service']))
        <div><label class="label">Address</label><div class="flex"><span class="h-10 px-3 grid place-items-center rounded-l-lg border border-r-0 border-line-2 bg-paper text-sm text-muted font-mono">/</span><input class="input rounded-l-none font-mono" wire:model="settings.slug"></div>@error('settings.slug')<p class="error">{{ $message }}</p>@enderror
        @if($page->is_system)<p class="hint">Changing the address of a built-in page also changes links to it in menus that point to the page.</p>@endif</div>
      @endif
      <div><label class="label">Status</label>
        <select class="input w-auto" wire:model="settings.status"><option value="published">Published — visible to everyone</option><option value="draft">Draft — hidden from visitors</option></select>@error('settings.status')<p class="error">{{ $message }}</p>@enderror</div>
      <div class="flex justify-end"><button class="btn btn-primary"><x-admin.icon name="save"/>Save settings</button></div>
    </form>
  @endif
</div>
