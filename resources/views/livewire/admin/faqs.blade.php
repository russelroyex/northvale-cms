<div>
  <x-admin.page-header title="FAQ" eyebrow="Content" description="Questions shown in the FAQ sections. Drag to reorder; hidden questions are not shown on the site.">
    <x-slot:actions><button class="btn btn-primary" wire:click="create"><x-admin.icon name="plus"/>Add question</button></x-slot:actions>
  </x-admin.page-header>
  <div class="card">
    <div class="card-head">
      <div class="flex gap-1.5">
        <button class="btn btn-sm {{ $group === '' ? 'btn-primary' : 'btn-secondary' }}" wire:click="$set('group', '')">All</button>
        @foreach($groups as $g)<button class="btn btn-sm {{ $group === $g ? 'btn-primary' : 'btn-secondary' }}" wire:click="$set('group', '{{ $g }}')">{{ ucfirst($g) }}</button>@endforeach
      </div>
      <span class="text-xs text-muted">{{ $faqs->where('is_active', true)->count() }} visible · {{ $faqs->where('is_active', false)->count() }} hidden</span>
    </div>
    <div class="divide-y divide-line" wire:sort="sort">
      @forelse($faqs as $f)
        <div wire:key="faq-{{ $f->id }}" wire:sort:item="{{ $f->id }}" class="flex items-start gap-3 px-4 py-3.5 {{ $f->is_active ? '' : 'opacity-60' }}" x-data="{ o: false }">
          <button type="button" wire:sort:handle class="btn btn-ghost btn-icon cursor-grab text-muted"><x-admin.icon name="grip-vertical"/></button>
          <div class="flex-1 min-w-0">
            <button class="text-left font-medium text-ink w-full" @click="o = !o">{{ $f->question }}</button>
            <div x-show="o" x-cloak class="text-sm text-muted mt-2 leading-relaxed whitespace-pre-line">{{ $f->answer }}</div>
            <div class="mt-1"><span class="badge badge-muted">{{ $f->group }}</span>@if(!$f->is_active)<span class="badge badge-muted ml-1">Hidden</span>@endif</div>
          </div>
          <button class="btn btn-ghost btn-icon" wire:click="toggle({{ $f->id }})" title="{{ $f->is_active ? 'Hide' : 'Show' }}"><x-admin.icon :name="$f->is_active ? 'eye' : 'eye-off'"/></button>
          <button class="btn btn-ghost btn-icon" wire:click="edit({{ $f->id }})"><x-admin.icon name="pencil"/></button>
          <button class="btn btn-ghost btn-icon text-danger" wire:click="delete({{ $f->id }})" wire:confirm="Delete this question?"><x-admin.icon name="trash-2"/></button>
        </div>
      @empty
        <x-admin.empty icon="help-circle" title="No questions yet" text="Add the questions your clients ask most."/>
      @endforelse
    </div>
  </div>
  <x-admin.modal show="showForm" :title="$editing ? 'Edit question' : 'Add question'" width="max-w-xl">
    <form wire:submit="save" id="faq-form" class="p-5 space-y-4">
      <div><label class="label">Question</label><input class="input @error('question') input-error @enderror" wire:model="question">@error('question')<p class="error">{{ $message }}</p>@enderror</div>
      <div><label class="label">Answer</label><textarea rows="5" class="input @error('answer') input-error @enderror" wire:model="answer"></textarea>@error('answer')<p class="error">{{ $message }}</p>@enderror</div>
      <div class="rounded-lg border border-gold/40 bg-gold/5 p-3 space-y-3">
        <div class="text-sm font-semibold flex items-center gap-2"><x-admin.icon name="languages" class="size-4"/>Arabic · العربية</div>
        <div><label class="label">Question · السؤال</label><input class="input" dir="rtl" lang="ar" wire:model="questionAr" placeholder="{{ $question }}"></div>
        <div><label class="label">Answer · الإجابة</label><textarea rows="4" class="input" dir="rtl" lang="ar" wire:model="answerAr"></textarea><p class="hint">Leave empty to show the English on the Arabic site.</p></div>
      </div>
      <div><label class="label">Group</label><input class="input" list="faq-groups" wire:model="faqGroup"><datalist id="faq-groups">@foreach($groups as $g)<option value="{{ $g }}">@endforeach</datalist><p class="hint">Use groups to show different questions on different pages (e.g. “general”, “services”).</p>@error('faqGroup')<p class="error">{{ $message }}</p>@enderror</div>
    </form>
    <x-slot:footer><button class="btn btn-secondary" @click="open = false">Cancel</button><button class="btn btn-primary" form="faq-form">Save</button></x-slot:footer>
  </x-admin.modal>
</div>
