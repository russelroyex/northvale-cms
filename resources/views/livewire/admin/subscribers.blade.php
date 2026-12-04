<div>
  <x-admin.page-header title="Subscribers" eyebrow="Work" description="Email addresses from the website's newsletter sign-up forms.">
    <x-slot:actions>
      <button class="btn btn-secondary" wire:click="$set('showAdd', true)"><x-admin.icon name="plus"/>Add subscriber</button>
      <a href="{{ $exportUrl }}" class="btn btn-secondary"><x-admin.icon name="download"/>Export CSV</a>
    </x-slot:actions>
  </x-admin.page-header>

  <div class="grid sm:grid-cols-3 gap-4 mb-5">
    <div class="kpi"><div class="flex items-center justify-between"><span class="eyebrow">Subscribed</span><x-admin.icon name="mail" class="size-4 text-gold-dark"/></div><div class="kpi-value">{{ number_format($counts['subscribed'] ?? 0) }}</div><div class="text-xs text-muted">Receiving the newsletter</div></div>
    <div class="kpi"><div class="flex items-center justify-between"><span class="eyebrow">New · 7 days</span><x-admin.icon name="trending-up" class="size-4 text-muted"/></div><div class="kpi-value">{{ number_format($week) }}</div><div class="text-xs text-muted">Sign-ups in the last week</div></div>
    <div class="kpi"><div class="flex items-center justify-between"><span class="eyebrow">Unsubscribed</span><x-admin.icon name="eye-off" class="size-4 text-muted"/></div><div class="kpi-value">{{ number_format($counts['unsubscribed'] ?? 0) }}</div><div class="text-xs text-muted">Kept on file, not emailed</div></div>
  </div>

  <div class="card">
    <div class="flex flex-wrap items-center gap-1 px-4 border-b border-line">
      @foreach(['subscribed' => ['Subscribed', $counts['subscribed'] ?? 0], 'unsubscribed' => ['Unsubscribed', $counts['unsubscribed'] ?? 0], 'all' => ['All', $total]] as $k => [$label, $n])
        <button class="tab {{ $tab === $k ? 'tab-active' : '' }}" wire:click="$set('tab', '{{ $k }}')">{{ $label }}<span class="text-xs rounded-full px-1.5 bg-ink/5 text-muted">{{ $n }}</span></button>
      @endforeach
    </div>
    <div class="flex flex-wrap items-center gap-3 p-4 border-b border-line">
      <div class="relative flex-1 min-w-[220px] max-w-sm"><x-admin.icon name="search" class="size-4 absolute left-3 top-3 text-muted"/><input type="search" class="input pl-9" placeholder="Search email" wire:model.live.debounce.300ms="search"></div>
      <select class="input w-auto" wire:model.live="period"><option value="all">Any time</option><option value="7">Last 7 days</option><option value="30">Last 30 days</option><option value="90">Last 90 days</option></select>
      @if(count($selected))
        <div class="flex items-center gap-2 ml-auto rounded-lg bg-danger-50 border border-danger/20 pl-3 pr-1 py-1">
          <span class="text-sm text-danger font-medium">{{ count($selected) }} selected</span>
          <button class="btn btn-ghost btn-sm" wire:click="$set('selected', [])">Clear</button>
          <button class="btn btn-danger btn-sm" wire:click="deleteSelected" wire:confirm="Delete {{ count($selected) }} {{ \Illuminate\Support\Str::plural('subscriber', count($selected)) }} permanently?"><x-admin.icon name="trash-2"/>Delete</button>
        </div>
      @endif
    </div>
    <div class="overflow-x-auto">
      <table class="table">
        <thead><tr>
          <th class="w-10"><input type="checkbox" class="checkbox" title="Select all on this page" @checked(count($subscribers) && count(array_intersect($selected, $subscribers->pluck('id')->map(fn ($i) => (string) $i)->all())) === count($subscribers)) wire:click="$set('selected', {{ count($selected) >= count($subscribers) ? '[]' : json_encode($subscribers->pluck('id')->map(fn ($i) => (string) $i)->all()) }})"></th>
          <th>Email</th><th>Status</th><th>Language</th><th>Signed up on</th><th>Subscribed</th><th class="w-24"></th>
        </tr></thead>
        <tbody>
          @forelse($subscribers as $s)
            <tr wire:key="s-{{ $s->id }}">
              <td><input type="checkbox" class="checkbox" value="{{ $s->id }}" wire:model.live="selected"></td>
              <td>@if(\App\Support\Demo::active())<span class="font-medium text-ink">{{ \App\Support\Demo::mask($s->email) }}</span>@else<a href="mailto:{{ $s->email }}" class="font-medium text-ink hover:text-navy-500">{{ $s->email }}</a>@endif</td>
              <td><span class="badge {{ $s->status === 'subscribed' ? 'badge-done' : 'badge-muted' }}">{{ \App\Models\NewsletterSubscriber::STATUSES[$s->status] ?? $s->status }}</span></td>
              <td class="text-muted">{{ $s->language === 'ar' ? 'العربية' : 'English' }}</td>
              <td class="text-muted font-mono text-[12px] max-w-[220px] truncate" title="{{ $s->source_url }}">{{ $s->source_url ? (parse_url($s->source_url, PHP_URL_PATH) ?: '/') : '—' }}</td>
              <td class="text-muted whitespace-nowrap" title="{{ $s->created_at->format('j M Y, H:i') }}">{{ $s->created_at->diffForHumans() }}</td>
              <td class="text-right whitespace-nowrap">
                <button class="btn btn-ghost btn-icon text-muted" wire:click="toggleStatus({{ $s->id }})" title="{{ $s->status === 'subscribed' ? 'Mark as unsubscribed' : 'Subscribe again' }}"><x-admin.icon :name="$s->status === 'subscribed' ? 'eye-off' : 'eye'"/></button>
                <button class="btn btn-ghost btn-icon text-muted hover:text-danger" wire:click="delete({{ $s->id }})" wire:confirm="Delete {{ \App\Support\Demo::mask($s->email) }} permanently?" title="Delete"><x-admin.icon name="trash-2"/></button>
              </td>
            </tr>
          @empty
            <tr><td colspan="7"><x-admin.empty icon="mail" title="{{ $search || $period !== 'all' ? 'No subscribers match these filters' : 'No subscribers yet' }}" text="Addresses entered in the newsletter forms on the website appear here."/></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if($subscribers->hasPages())<div class="px-4 py-3 border-t border-line">{{ $subscribers->links() }}</div>@endif
  </div>

  <x-admin.modal show="showAdd" title="Add subscriber" width="max-w-md">
    <form wire:submit="add" id="add-sub" class="p-5 space-y-2">
      <label class="label">Email address</label>
      <input type="email" class="input @error('newEmail') input-error @enderror" wire:model="newEmail" placeholder="name@company.com" autofocus>
      @error('newEmail')<p class="error">{{ $message }}</p>@enderror
      <p class="hint">Only add people who agreed to receive your newsletter.</p>
    </form>
    <x-slot:footer><button class="btn btn-secondary" @click="open = false">Cancel</button><button class="btn btn-primary" form="add-sub"><x-admin.icon name="plus"/>Add</button></x-slot:footer>
  </x-admin.modal>
</div>
