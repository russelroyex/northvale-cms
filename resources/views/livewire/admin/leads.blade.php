@php
  $badge = ['new' => 'badge-new', 'in_progress' => 'badge-progress', 'resolved' => 'badge-done'];
@endphp
<div>
  <x-admin.page-header title="Leads" eyebrow="Work" description="Enquiries from the website's contact forms.">
    <x-slot:actions><a href="{{ $exportUrl }}" class="btn btn-secondary"><x-admin.icon name="download"/>Export CSV</a></x-slot:actions>
  </x-admin.page-header>

  <div class="card">
    <div class="flex flex-wrap items-center gap-1 px-4 border-b border-line">
      @foreach(['all' => ['All', $total], 'new' => ['New', $counts['new'] ?? 0], 'in_progress' => ['In progress', $counts['in_progress'] ?? 0], 'resolved' => ['Resolved', $counts['resolved'] ?? 0]] as $k => [$label, $n])
        <button class="tab {{ $tab === $k ? 'tab-active' : '' }}" wire:click="$set('tab', '{{ $k }}')">{{ $label }}<span class="text-xs rounded-full px-1.5 {{ $k === 'new' && $n ? 'bg-gold text-ink' : 'bg-ink/5 text-muted' }}">{{ $n }}</span></button>
      @endforeach
    </div>
    <div class="flex flex-wrap items-center gap-3 p-4 border-b border-line">
      <div class="relative flex-1 min-w-[220px] max-w-sm"><x-admin.icon name="search" class="size-4 absolute left-3 top-3 text-muted"/><input type="search" class="input pl-9" placeholder="Search name, email, company, message" wire:model.live.debounce.300ms="search"></div>
      <select class="input w-auto" wire:model.live="period"><option value="all">Any time</option><option value="7">Last 7 days</option><option value="30">Last 30 days</option><option value="90">Last 90 days</option></select>
      @if(count($services))<select class="input w-auto" wire:model.live="service"><option value="">Any interest</option>@foreach($services as $s)<option>{{ $s }}</option>@endforeach</select>@endif
      @if(count($selected))
        <div class="flex items-center gap-2 ml-auto rounded-lg bg-danger-50 border border-danger/20 pl-3 pr-1 py-1">
          <span class="text-sm text-danger font-medium">{{ count($selected) }} selected</span>
          <button class="btn btn-ghost btn-sm" wire:click="$set('selected', [])">Clear</button>
          <button class="btn btn-danger btn-sm" wire:click="deleteSelected" wire:confirm="Delete {{ count($selected) }} {{ \Illuminate\Support\Str::plural('lead', count($selected)) }} permanently? This cannot be undone."><x-admin.icon name="trash-2"/>Delete</button>
        </div>
      @endif
    </div>
    <div class="overflow-x-auto">
      <table class="table">
        <thead><tr><th class="w-10"><input type="checkbox" class="checkbox" title="Select all on this page" @checked(count($leads) && count(array_intersect($selected, $leads->pluck('id')->map(fn ($i) => (string) $i)->all())) === count($leads)) wire:click="$set('selected', {{ count($selected) >= count($leads) ? '[]' : json_encode($leads->pluck('id')->map(fn ($i) => (string) $i)->all()) }})"></th><th>Contact</th><th>Company</th><th>Interest</th><th>Message</th><th>Status</th><th>Received</th><th class="w-10"></th></tr></thead>
        <tbody>
          @forelse($leads as $l)
            <tr wire:key="l-{{ $l->id }}" class="cursor-pointer group {{ !$l->read_at ? 'bg-gold-50/40' : '' }}" wire:click="open({{ $l->id }})">
              <td wire:click.stop><input type="checkbox" class="checkbox" value="{{ $l->id }}" wire:model.live="selected"></td>
              <td><div class="flex items-center gap-2">@if(!$l->read_at)<span class="size-2 rounded-full bg-gold shrink-0" title="Unread"></span>@endif<div><div class="font-medium {{ !$l->read_at ? 'text-ink' : 'text-ink/85' }}">{{ $l->name ?: '—' }}</div><div class="text-xs text-muted">{{ \App\Support\Demo::mask($l->email) }}</div></div></div></td>
              <td class="text-muted">{{ $l->company ?: '—' }}</td>
              <td class="text-muted">{{ $l->service ?: '—' }}@if($l->budget)<div class="text-xs">{{ $l->budget }}</div>@endif</td>
              <td class="text-muted max-w-xs"><div class="truncate">{{ $l->message ?: '—' }}</div></td>
              <td><span class="badge {{ $badge[$l->status] ?? 'badge-muted' }}">{{ \App\Models\Lead::STATUSES[$l->status] ?? $l->status }}</span></td>
              <td class="text-muted whitespace-nowrap" title="{{ $l->created_at->format('j M Y, H:i') }}">{{ $l->created_at->diffForHumans() }}</td>
              <td wire:click.stop><button class="btn btn-ghost btn-icon text-muted hover:text-danger" title="Delete lead" wire:click="delete({{ $l->id }})" wire:confirm="Delete the lead from {{ $l->name ?: \App\Support\Demo::mask($l->email) }} permanently?"><x-admin.icon name="trash-2"/></button></td>
            </tr>
          @empty
            <tr><td colspan="8"><x-admin.empty icon="inbox" title="{{ $search || $period !== 'all' || $service ? 'No leads match these filters' : 'No enquiries yet' }}" text="Submissions from every contact form on the site land here."/></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if($leads->hasPages())<div class="px-4 py-3 border-t border-line">{{ $leads->links() }}</div>@endif
  </div>

  {{-- Drawer --}}
  @if($this->current)
    @php $c = $this->current; @endphp
    <div class="fixed inset-0 z-40 bg-ink/40" wire:click="close"></div>
    <aside class="fixed inset-y-0 right-0 z-50 w-full max-w-lg bg-white shadow-[var(--shadow-pop)] flex flex-col" wire:key="drawer-{{ $c->id }}" @keydown.escape.window="$wire.close()">
      <div class="flex items-start gap-3 px-6 py-5 border-b border-line">
        <div class="size-11 rounded-full bg-gold-50 text-gold-dark grid place-items-center font-semibold">{{ mb_strtoupper(mb_substr($c->name ?: $c->email, 0, 1)) }}</div>
        <div class="min-w-0 flex-1"><div class="text-lg font-semibold truncate">{{ $c->name ?: \App\Support\Demo::mask($c->email) }}</div><div class="text-xs text-muted">Received {{ $c->created_at->format('j M Y \a\t H:i') }}</div></div>
        <button class="btn btn-ghost btn-icon" wire:click="close" aria-label="Close"><x-admin.icon name="x"/></button>
      </div>
      <div class="flex-1 overflow-y-auto px-6 py-5 space-y-6">
        <div class="flex flex-wrap gap-2">
          @foreach(\App\Models\Lead::STATUSES as $k => $label)
            <button class="btn btn-sm {{ $c->status === $k ? 'btn-primary' : 'btn-secondary' }}" wire:click="setStatus({{ $c->id }}, '{{ $k }}')">{{ $label }}</button>
          @endforeach
        </div>
        <dl class="grid grid-cols-[120px_1fr] gap-y-2.5 text-sm">
          <dt class="text-muted">Email</dt><dd>@if(\App\Support\Demo::active()){{ \App\Support\Demo::mask($c->email) }}@else<a href="mailto:{{ $c->email }}" class="text-navy-500 hover:underline">{{ $c->email }}</a>@endif</dd>
          <dt class="text-muted">Phone</dt><dd>@if($c->phone && \App\Support\Demo::active()){{ \App\Support\Demo::mask($c->phone, 'phone') }}@elseif($c->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $c->phone) }}" class="text-navy-500 hover:underline">{{ $c->phone }}</a>@else — @endif</dd>
          <dt class="text-muted">Company</dt><dd>{{ $c->company ?: '—' }}</dd>
          <dt class="text-muted">Interest</dt><dd>{{ $c->service ?: '—' }}</dd>
          <dt class="text-muted">Budget</dt><dd>{{ $c->budget ?: '—' }}</dd>
          @foreach(($c->data['extra'] ?? []) as $k => $v)<dt class="text-muted">{{ $k }}</dt><dd>{{ $v }}</dd>@endforeach
          @if(!empty($c->data['language']))<dt class="text-muted">Language</dt><dd>{{ $c->data['language'] }}</dd>@endif
          <dt class="text-muted">Page</dt><dd class="truncate">{{ $c->source_url ? parse_url($c->source_url, PHP_URL_PATH) : '—' }}</dd>
        </dl>
        <div><div class="eyebrow mb-2">Message</div><div class="rounded-lg bg-paper/60 border border-line p-4 text-sm leading-relaxed whitespace-pre-line">{{ $c->message ?: 'No message.' }}</div></div>
        <div class="flex gap-2"><a href="{{ \App\Support\Demo::active() ? '#' : 'mailto:' . $c->email }}?subject={{ rawurlencode('Re: your enquiry to ' . setting('site.name')) }}" class="btn btn-gold"><x-admin.icon name="mail"/>Reply by email</a></div>
        <div>
          <div class="eyebrow mb-2">Internal notes</div>
          <form wire:submit="addNote" class="flex gap-2 mb-3"><input class="input" wire:model="note" placeholder="Add a note for your team"><button class="btn btn-secondary">Add</button></form>
          @error('note')<p class="error">{{ $message }}</p>@enderror
          <div class="space-y-2">
            @forelse($c->notes as $n)
              <div class="rounded-lg border border-line p-3 text-sm"><div class="whitespace-pre-line">{{ $n->body }}</div><div class="text-[11px] text-muted mt-1.5">{{ $n->user?->name ?? 'Someone' }} · {{ $n->created_at->diffForHumans() }}</div></div>
            @empty<p class="text-sm text-muted">No notes yet.</p>@endforelse
          </div>
        </div>
        <div class="text-[11px] text-muted-2 font-mono break-all">IP {{ \App\Support\Demo::mask($c->ip ?: '—', 'ip') }} · {{ \Illuminate\Support\Str::limit($c->user_agent, 120) }}</div>
      </div>
      <div class="px-6 py-3 border-t border-line flex justify-between">
        <button class="btn btn-danger btn-sm" wire:click="delete({{ $c->id }})" wire:confirm="Delete this lead permanently?"><x-admin.icon name="trash-2"/>Delete</button>
        <button class="btn btn-secondary btn-sm" wire:click="close">Close</button>
      </div>
    </aside>
  @endif
</div>
