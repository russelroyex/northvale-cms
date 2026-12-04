<div>
  <div class="mb-2"><a href="{{ route('admin.blog') }}" wire:navigate class="text-sm text-muted hover:text-ink inline-flex items-center gap-1"><x-admin.icon name="chevron-left"/>All articles</a></div>
  <x-admin.page-header :title="$post ? 'Edit article' : 'New article'" eyebrow="Blog">
    <x-slot:actions>
      @if($post)<a href="{{ route('admin.preview', ['post' => $post->id] + ($tab === 'arabic' ? ['lang' => 'ar'] : [])) }}" target="_blank" class="btn btn-secondary"><x-admin.icon name="eye"/>Preview{{ $tab === 'arabic' ? ' (AR)' : '' }}</a>@endif
      @if($status === 'published')
        <button class="btn btn-ghost" wire:click="save('unpublish')">Unpublish</button>
        <button class="btn btn-primary" wire:click="save"><x-admin.icon name="save"/>Update</button>
      @else
        <button class="btn btn-secondary" wire:click="save"><x-admin.icon name="save"/>Save draft</button>
        <button class="btn btn-gold" wire:click="save('publish')"><x-admin.icon name="send"/>{{ $published_at && \Illuminate\Support\Carbon::parse($published_at)->isFuture() ? 'Schedule' : 'Publish' }}</button>
      @endif
    </x-slot:actions>
  </x-admin.page-header>

  <div class="flex items-center gap-1 border-b border-line mb-5">
    <button class="tab {{ $tab === 'content' ? 'tab-active' : '' }}" wire:click="$set('tab', 'content')"><x-admin.icon name="pencil"/>Content</button>
    <button class="tab {{ $tab === 'seo' ? 'tab-active' : '' }}" wire:click="$set('tab', 'seo')"><x-admin.icon name="search"/>SEO & sharing</button>
    <button class="tab {{ $tab === 'arabic' ? 'tab-active' : '' }}" wire:click="$set('tab', 'arabic')"><x-admin.icon name="languages"/>Arabic · العربية @if(!empty($tr['title']))<span class="size-1.5 rounded-full bg-success"></span>@endif</button>
  </div>

  <div class="grid xl:grid-cols-[1fr_340px] gap-5 items-start">
    <div class="space-y-5">
      @if($tab === 'content')
        <div class="card card-body space-y-4">
          <div>
            <label class="label">Title</label>
            <input class="input h-12 text-lg font-semibold @error('title') input-error @enderror" wire:model.live.debounce.400ms="title" placeholder="A clear, specific headline">
            @error('title')<p class="error">{{ $message }}</p>@enderror
          </div>
          <div class="grid md:grid-cols-2 gap-4">
            <div><label class="label">Highlighted ending <span class="text-muted font-normal">(optional)</span></label><input class="input @error('title_highlight') input-error @enderror" wire:model="title_highlight" placeholder="e.g. mid-market deals."><p class="hint">Shown on its own line in the accent style, where the design supports it.</p>@error('title_highlight')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label">Address</label><div class="flex"><span class="h-10 px-3 grid place-items-center rounded-l-lg border border-r-0 border-line-2 bg-paper text-sm text-muted font-mono">/blog/</span><input class="input rounded-l-none font-mono text-[13px] @error('slug') input-error @enderror" wire:model.live.blur="slug"></div>@error('slug')<p class="error">{{ $message }}</p>@enderror</div>
          </div>
          <div><label class="label">Excerpt</label><textarea rows="2" class="input" wire:model="excerpt" placeholder="One or two sentences shown under the title and on cards."></textarea></div>
        </div>

        <div class="card overflow-clip" wire:key="body-en" wire:ignore x-data="richEditor($wire.entangle('body'))" data-media-target="post-body">
          <div class="flex flex-wrap items-center gap-0.5 px-2 py-1.5 border-b border-line bg-paper/50 sticky top-16 z-10">
            @foreach([['h2', 'heading-2', 'Heading'], ['h3', 'heading-3', 'Sub-heading'], ['bold', 'bold', 'Bold'], ['italic', 'italic', 'Italic'], ['link', 'link', 'Link'], ['ul', 'list', 'Bullet list'], ['ol', 'list-ordered', 'Numbered list'], ['quote', 'quote', 'Quote'], ['cite', 'user', 'Quote attribution (select text inside a quote)']] as [$cmd, $icon, $tip])
              <button type="button" class="btn btn-ghost btn-icon" :class="is('{{ ['h2' => 'heading', 'h3' => 'heading', 'ul' => 'bulletList', 'ol' => 'orderedList', 'quote' => 'blockquote'][$cmd] ?? $cmd }}'{!! $cmd === 'h2' ? ', { level: 2 }' : ($cmd === 'h3' ? ', { level: 3 }' : '') !!}) && 'bg-navy-50 text-navy'" @click="run('{{ $cmd }}')" title="{{ $tip }}"><x-admin.icon :name="$icon"/></button>
            @endforeach
            <span class="w-px h-5 bg-line mx-1"></span>
            <button type="button" class="btn btn-ghost btn-sm" @click="$dispatch('open-media-picker', { target: 'post-body' })" title="Insert image"><x-admin.icon name="image-plus"/>Image</button>
            <button type="button" class="btn btn-ghost btn-sm" @click="run('stats')" title="Insert a row of key figures"><x-admin.icon name="hash"/>Key figures</button>
            <div class="flex-1"></div>
            <button type="button" class="btn btn-ghost btn-icon" @click="run('undo')" title="Undo"><x-admin.icon name="undo-2"/></button>
            <button type="button" class="btn btn-ghost btn-icon" @click="run('redo')" title="Redo"><x-admin.icon name="redo-2"/></button>
          </div>
          <div x-ref="editor" data-placeholder="Write the article… Use headings to create the table of contents."></div>
        </div>
        <p class="text-xs text-muted -mt-2">{{ number_format($words) }} words · about {{ max(1, (int) ceil($words / 220)) }} min read. Headings become the article's table of contents.</p>
      @elseif($tab === 'arabic')
        <div class="card card-body space-y-4" dir="rtl" lang="ar">
          <p class="hint" dir="ltr">The Arabic article at <span class="font-mono">/ar/blog/{{ $slug ?: 'address' }}</span>. Empty fields show the English. Images, author name and category are shared (category names are translated under Blog → Categories).</p>
          <div><label class="label">العنوان · Title</label><input class="input h-12 text-lg font-semibold" wire:model="tr.title" placeholder="{{ $title }}">@error('tr.title')<p class="error">{{ $message }}</p>@enderror</div>
          <div class="grid md:grid-cols-2 gap-4">
            <div><label class="label">نهاية العنوان المميزة · Highlighted ending</label><input class="input" wire:model="tr.title_highlight">@error('tr.title_highlight')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label">منصب الكاتب · Author role</label><input class="input" wire:model="tr.author_role" placeholder="{{ $author_role }}"></div>
          </div>
          <div><label class="label">المقتطف · Excerpt</label><textarea rows="2" class="input" wire:model="tr.excerpt" placeholder="{{ $excerpt }}"></textarea></div>
        </div>
        <div class="card overflow-clip" wire:key="body-ar" wire:ignore x-data="richEditor($wire.entangle('tr.body'))" data-media-target="post-body-ar">
          <div class="flex flex-wrap items-center gap-0.5 px-2 py-1.5 border-b border-line bg-paper/50 sticky top-16 z-10">
            @foreach([['h2', 'heading-2', 'Heading'], ['h3', 'heading-3', 'Sub-heading'], ['bold', 'bold', 'Bold'], ['italic', 'italic', 'Italic'], ['link', 'link', 'Link'], ['ul', 'list', 'Bullet list'], ['ol', 'list-ordered', 'Numbered list'], ['quote', 'quote', 'Quote']] as [$cmd, $icon, $tip])
              <button type="button" class="btn btn-ghost btn-icon" @click="run('{{ $cmd }}')" title="{{ $tip }}"><x-admin.icon :name="$icon"/></button>
            @endforeach
            <span class="w-px h-5 bg-line mx-1"></span>
            <button type="button" class="btn btn-ghost btn-sm" @click="run('stats')" title="Insert a row of key figures"><x-admin.icon name="hash"/>Key figures</button>
          </div>
          <div x-ref="editor" dir="rtl" lang="ar" data-placeholder="اكتب المقال بالعربية…"></div>
        </div>
        <div class="card card-body grid md:grid-cols-2 gap-4" dir="rtl" lang="ar">
          <div><label class="label">النص البديل للصورة · Cover alt text</label><input class="input" wire:model="tr.cover_alt" placeholder="{{ $cover_alt }}"></div>
          <div><label class="label">تعليق الصورة · Caption</label><input class="input" wire:model="tr.cover_caption" placeholder="{{ $cover_caption }}"></div>
          <div><label class="label">عنوان الميتا · Meta title</label><input class="input" wire:model="tr.meta_title"></div>
          <div><label class="label">وصف الميتا · Meta description</label><textarea rows="2" class="input" wire:model="tr.meta_description"></textarea></div>
          <div><label class="label">عنوان المشاركة · Share title</label><input class="input" wire:model="tr.og_title"></div>
          <div><label class="label">وصف المشاركة · Share description</label><input class="input" wire:model="tr.og_description"></div>
        </div>
      @else
        <div class="card card-body space-y-5">
          <div x-data="{ v: $wire.entangle('meta_title') }"><label class="label flex justify-between">Meta title <span class="text-xs font-normal" :class="(v||'').length > 60 ? 'text-warning' : 'text-muted'" x-text="(v||'').length + ' / 60'"></span></label><input class="input" wire:model.live.debounce.400ms="meta_title" placeholder="{{ $title }}{{ setting('seo.title_suffix') }}"></div>
          <div x-data="{ v: $wire.entangle('meta_description') }"><label class="label flex justify-between">Meta description <span class="text-xs font-normal" :class="(v||'').length > 160 ? 'text-warning' : 'text-muted'" x-text="(v||'').length + ' / 160'"></span></label><textarea rows="3" class="input" wire:model.live.debounce.400ms="meta_description" placeholder="{{ $excerpt ?: 'Uses the excerpt' }}"></textarea></div>
          <div><label class="label">Canonical URL</label><input class="input font-mono text-[13px] @error('canonical_url') input-error @enderror" wire:model="canonical_url" placeholder="{{ url('/blog/' . ($slug ?: 'address')) }}">@error('canonical_url')<p class="error">{{ $message }}</p>@enderror</div>
          <div class="grid md:grid-cols-2 gap-4 border-t border-line pt-5">
            <div><label class="label">Share title</label><input class="input" wire:model="og_title" placeholder="Same as the title"></div>
            <div><label class="label">Share description</label><input class="input" wire:model="og_description" placeholder="Same as the excerpt"></div>
            <div class="md:col-span-2"><x-admin.image-field :value="$og_image" target="post-og" label="Share image" hint="Falls back to the cover image." clear="$set('og_image', null)"/></div>
          </div>
          <div class="border-t border-line pt-5"><x-admin.toggle wire:model="robots_index" label="Allow search engines to index this article"/></div>
        </div>
        <div class="card card-body">
          <div class="eyebrow mb-3">Google preview</div>
          <div class="text-[13px] text-[#4d5156]">{{ preg_replace('#^https?://#', '', url('/blog/' . $slug)) }}</div>
          <div class="text-[19px] text-[#1a0dab] mt-1">{{ $meta_title ?: ($title ?: 'Article title') . setting('seo.title_suffix') }}</div>
          <div class="text-[13.5px] text-[#4d5156] mt-1 line-clamp-2">{{ $meta_description ?: ($excerpt ?: setting('seo.default_description')) }}</div>
        </div>
      @endif
    </div>

    <div class="space-y-5 xl:sticky xl:top-20">
      <div class="card card-body space-y-4">
        <div class="card-title">Publishing</div>
        <div class="flex items-center justify-between text-sm"><span class="text-muted">Status</span>
          @if($status === 'draft')<span class="badge badge-muted">Draft</span>@elseif($published_at && \Illuminate\Support\Carbon::parse($published_at)->isFuture())<span class="badge badge-progress">Scheduled</span>@else<span class="badge badge-done">Published</span>@endif</div>
        <div><label class="label">Publish date</label><input type="datetime-local" class="input" wire:model.live="published_at"><p class="hint">Set a future date to schedule.</p>@error('published_at')<p class="error">{{ $message }}</p>@enderror</div>
        <x-admin.toggle wire:model="is_featured" label="Featured article" description="Shown in the featured slot of the blog page."/>
        @if($post)<div class="pt-3 border-t border-line"><button class="btn btn-danger btn-sm w-full" wire:click="delete" wire:confirm="Delete this article permanently?"><x-admin.icon name="trash-2"/>Delete article</button></div>@endif
      </div>
      <div class="card card-body space-y-4">
        <div class="card-title">Cover</div>
        <x-admin.image-field :value="$cover_image" target="post-cover" clear="$set('cover_image', null)"/>
        <div><label class="label">Alt text</label><input class="input" wire:model="cover_alt" placeholder="Describe the image"></div>
        <div class="grid grid-cols-2 gap-3"><div><label class="label">Caption</label><input class="input" wire:model="cover_caption"></div><div><label class="label">Credit</label><input class="input" wire:model="cover_credit" placeholder="Photo · Unsplash"></div></div>
      </div>
      <div class="card card-body space-y-4">
        <div class="card-title">Organisation</div>
        <div><label class="label">Category</label><select class="input" wire:model="category_id"><option value="">No category</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
        <div><label class="label">Tags</label><input class="input" wire:model="tags" placeholder="Private credit, M&A"><p class="hint">Separate with commas.</p></div>
        <div><label class="label">Reading time (minutes)</label><input type="number" min="1" class="input" wire:model="read_minutes" placeholder="Automatic"></div>
      </div>
      <div class="card card-body space-y-4">
        <div class="card-title">Author</div>
        <div><label class="label">Name</label><input class="input" list="team-names" wire:model.live.blur="author_name"><datalist id="team-names">@foreach($team as $n)<option value="{{ $n }}">@endforeach</datalist><p class="hint">Pick a team member to use their photo and bio.</p></div>
        <div><label class="label">Role</label><input class="input" wire:model="author_role"></div>
        <x-admin.image-field :value="$author_photo" target="post-author" label="Photo" clear="$set('author_photo', null)"/>
      </div>
    </div>
  </div>
</div>
