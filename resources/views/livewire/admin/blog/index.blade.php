<div>
  <x-admin.page-header title="Blog" eyebrow="Work" description="Articles shown on the blog, the homepage insights and related-reading sections.">
    <x-slot:actions>
      <button class="btn btn-secondary" wire:click="openCategories"><x-admin.icon name="folder"/>Categories</button>
      <a href="{{ route('admin.blog.create') }}" wire:navigate class="btn btn-primary"><x-admin.icon name="plus"/>New article</a>
    </x-slot:actions>
  </x-admin.page-header>
  <div class="card">
    <div class="flex flex-wrap items-center gap-1 px-4 border-b border-line">
      @foreach(['all' => 'All', 'published' => 'Published', 'drafts' => 'Drafts', 'scheduled' => 'Scheduled', 'featured' => 'Featured'] as $k => $label)
        <button class="tab {{ $tab === $k ? 'tab-active' : '' }}" wire:click="$set('tab', '{{ $k }}')">{{ $label }}<span class="text-xs rounded-full px-1.5 bg-ink/5 text-muted">{{ $counts[$k] }}</span></button>
      @endforeach
    </div>
    <div class="flex flex-wrap gap-3 p-4 border-b border-line">
      <div class="relative flex-1 min-w-[220px] max-w-sm"><x-admin.icon name="search" class="size-4 absolute left-3 top-3 text-muted"/><input type="search" class="input pl-9" placeholder="Search articles" wire:model.live.debounce.300ms="search"></div>
      <select class="input w-auto" wire:model.live="category"><option value="">All categories</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ $c->posts_count }})</option>@endforeach</select>
    </div>
    <div class="overflow-x-auto">
      <table class="table">
        <thead><tr><th class="w-16"></th><th>Article</th><th>Category</th><th>Status</th><th>Date</th><th></th></tr></thead>
        <tbody>
        @forelse($posts as $p)
          <tr wire:key="post-{{ $p->id }}">
            <td><div class="size-12 rounded-md bg-paper overflow-hidden border border-line">@if($p->cover_image)<img src="{{ $p->cover_image }}" class="w-full h-full object-cover" alt="" loading="lazy">@endif</div></td>
            <td><a href="{{ route('admin.blog.edit', $p) }}" wire:navigate class="font-medium text-ink hover:text-navy-500 line-clamp-2">{{ $p->title }}</a><div class="text-xs text-muted mt-0.5">{{ $p->author_name ?: 'No author' }} · {{ $p->readMinutes() }} min read</div></td>
            <td class="text-muted">{{ $p->category?->name ?? '—' }}</td>
            <td>
              @if($p->status === 'draft')<span class="badge badge-muted">Draft</span>
              @elseif($p->published_at && $p->published_at->isFuture())<span class="badge badge-progress" title="{{ $p->published_at->format('j M Y H:i') }}"><x-admin.icon name="clock" class="size-3"/>Scheduled</span>
              @else<span class="badge badge-done">Published</span>@endif
              @if($p->is_featured)<span class="badge badge-new ml-1"><x-admin.icon name="star" class="size-3"/>Featured</span>@endif
            </td>
            <td class="text-muted whitespace-nowrap">{{ $p->published_at?->format('j M Y') ?? '—' }}</td>
            <td class="text-right whitespace-nowrap">
              <button class="btn btn-ghost btn-icon {{ $p->is_featured ? 'text-gold-dark' : '' }}" wire:click="toggleFeatured({{ $p->id }})" title="Featured"><x-admin.icon name="star"/></button>
              <a href="{{ route('admin.preview', ['post' => $p->id]) }}" target="_blank" class="btn btn-ghost btn-icon" title="Preview"><x-admin.icon name="eye"/></a>
              <a href="{{ route('admin.blog.edit', $p) }}" wire:navigate class="btn btn-ghost btn-icon" title="Edit"><x-admin.icon name="pencil"/></a>
              <button class="btn btn-ghost btn-icon text-danger" wire:click="delete({{ $p->id }})" wire:confirm="Delete “{{ $p->title }}”?" title="Delete"><x-admin.icon name="trash-2"/></button>
            </td>
          </tr>
        @empty
          <tr><td colspan="6"><x-admin.empty icon="newspaper" title="No articles here" text="Write your first article to fill the blog and the homepage insights."><a href="{{ route('admin.blog.create') }}" wire:navigate class="btn btn-primary mt-4"><x-admin.icon name="plus"/>New article</a></x-admin.empty></td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
    @if($posts->hasPages())<div class="px-4 py-3 border-t border-line">{{ $posts->links() }}</div>@endif
  </div>

  <x-admin.modal show="showCategories" title="Categories">
    <div class="p-5 space-y-3">
      <form wire:submit="addCategory" class="flex gap-2"><input class="input" wire:model="newCategory" placeholder="New category name"><button class="btn btn-primary">Add</button></form>
      @error('newCategory')<p class="error">{{ $message }}</p>@enderror
      <div class="divide-y divide-line border border-line rounded-lg">
        @foreach($categoryNames as $id => $name)
          <div class="flex items-center gap-2 p-2" wire:key="cat-{{ $id }}">
            <input class="input h-9" wire:model="categoryNames.{{ $id }}" wire:blur="saveCategory({{ $id }})">
            <input class="input h-9" dir="rtl" lang="ar" wire:model="categoryNamesAr.{{ $id }}" wire:blur="saveCategory({{ $id }})" placeholder="بالعربية">
            <button class="btn btn-ghost btn-icon text-danger" wire:click="deleteCategory({{ $id }})" wire:confirm="Delete this category? Its articles stay, without a category."><x-admin.icon name="trash-2"/></button>
          </div>
        @endforeach
      </div>
    </div>
  </x-admin.modal>
</div>
