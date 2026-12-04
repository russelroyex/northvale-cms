<div>
  <x-admin.page-header title="Pages & SEO" eyebrow="Content" description="Every page of the website. Open a page to edit its sections, search-engine details and settings.">
    <x-slot:actions><button class="btn btn-primary" wire:click="$set('showCreate', true)"><x-admin.icon name="plus"/>New page</button></x-slot:actions>
  </x-admin.page-header>

  <div class="card">
    <div class="card-head">
      <div class="relative w-full max-w-xs"><x-admin.icon name="search" class="size-4 absolute left-3 top-3 text-muted"/><input type="search" class="input pl-9" placeholder="Search pages" wire:model.live.debounce.250ms="search"></div>
    </div>
    <div class="overflow-x-auto">
      <table class="table">
        <thead><tr><th>Page</th><th>Address</th><th>Type</th><th>Sections</th><th>Status</th><th>SEO</th><th>Updated</th><th></th></tr></thead>
        <tbody>
          @foreach($pages as $p)
            @php $layoutOnly = in_array($p->template, ['post', 'service']); $seoOk = $p->meta_title && $p->meta_description; @endphp
            <tr wire:key="p-{{ $p->id }}">
              <td><a href="{{ route('admin.pages.edit', $p) }}" wire:navigate class="font-medium text-ink hover:text-navy-500">{{ $p->title }}</a></td>
              <td class="font-mono text-[12.5px] text-muted">{{ $layoutOnly ? ($p->template === 'post' ? '/blog/…' : '/services/…') : '/' . $p->slug }}</td>
              <td><span class="text-muted">{{ \App\Models\Page::TEMPLATES[$p->template] ?? $p->template }}</span></td>
              <td class="text-muted">{{ $counts[$p->id] ?? '—' }}</td>
              <td>@if($p->status === 'published')<span class="badge badge-done">Published</span>@else<span class="badge badge-muted">Draft</span>@endif</td>
              <td>@if($layoutOnly)<span class="text-muted text-xs">per item</span>@elseif($seoOk)<span class="badge badge-done"><x-admin.icon name="check" class="size-3"/>Complete</span>@else<span class="badge badge-warn">Missing</span>@endif</td>
              <td class="text-muted whitespace-nowrap">{{ $p->updated_at->diffForHumans() }}</td>
              <td class="text-right whitespace-nowrap">
                @unless($layoutOnly)<a href="{{ $p->url() }}" target="_blank" class="btn btn-ghost btn-icon" title="View"><x-admin.icon name="external-link"/></a>@endunless
                <a href="{{ route('admin.pages.edit', $p) }}" wire:navigate class="btn btn-ghost btn-icon" title="Edit"><x-admin.icon name="pencil"/></a>
                @unless($p->is_system)<button class="btn btn-ghost btn-icon text-danger" wire:click="delete({{ $p->id }})" wire:confirm="Delete “{{ $p->title }}”? This removes its sections in every theme." title="Delete"><x-admin.icon name="trash-2"/></button>@endunless
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <x-admin.modal show="showCreate" title="New page">
    <form wire:submit="create" class="p-5 space-y-4" id="new-page">
      <div><label class="label">Title</label><input class="input @error('newTitle') input-error @enderror" wire:model.live.debounce.300ms="newTitle" autofocus>@error('newTitle')<p class="error">{{ $message }}</p>@enderror</div>
      <div><label class="label">Address</label><div class="flex items-center"><span class="h-10 px-3 grid place-items-center rounded-l-lg border border-r-0 border-line-2 bg-paper text-sm text-muted font-mono">{{ rtrim(url('/'), '/') }}/</span><input class="input rounded-l-none font-mono @error('newSlug') input-error @enderror" wire:model="newSlug"></div>@error('newSlug')<p class="error">{{ $message }}</p>@enderror</div>
      <p class="hint">The page starts with a page header and a call-to-action from the active theme. Add any other section afterwards.</p>
    </form>
    <x-slot:footer><button class="btn btn-secondary" @click="open = false">Cancel</button><button class="btn btn-primary" form="new-page">Create page</button></x-slot:footer>
  </x-admin.modal>
</div>
