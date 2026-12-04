@php
  $delta = function ($now, $before) {
      if (!$before) return null;
      return round(($now - $before) / $before * 100);
  };
  $hasTraffic = array_sum($daily['views']) > 0;
  $hour = (int) now()->format('G');
@endphp
<div>
  <div class="mb-7">
    <div class="eyebrow mb-2">{{ now()->format('l, j F Y') }}</div>
    <h1 class="text-[30px] leading-tight font-semibold tracking-tight">Good {{ $hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening') }}, {{ explode(' ', auth()->user()->name)[0] }}<span class="font-serif italic font-light text-gold-dark">.</span></h1>
    <p class="text-sm text-muted mt-1.5">Live theme: <b class="text-ink font-medium">{{ $themeName }}</b> · {{ $newLeads }} new {{ \Illuminate\Support\Str::plural('enquiry', $newLeads) }} waiting</p>
  </div>

  @if($newLeads > 0)
    {{-- Highlighted: enquiries nobody has picked up yet --}}
    <div class="mb-5 rounded-[var(--radius-card)] border border-gold/50 bg-gradient-to-r from-gold/20 via-gold/10 to-white shadow-[var(--shadow-card)] overflow-hidden" wire:poll.60s>
      <div class="flex flex-wrap items-center gap-3 px-5 py-4 border-b border-gold/30">
        <span class="relative grid place-items-center size-10 rounded-full bg-gold text-ink"><x-admin.icon name="bell-ring" class="size-5"/><span class="absolute -top-0.5 -right-0.5 size-3 rounded-full bg-danger ring-2 ring-white animate-pulse"></span></span>
        <div class="min-w-0">
          <div class="text-[17px] font-semibold text-ink">{{ $newLeads }} new {{ \Illuminate\Support\Str::plural('lead', $newLeads) }} waiting for a reply</div>
          <div class="text-xs text-ink/70">Newest {{ $latestLeads->first()?->created_at->diffForHumans() }} · {{ $leadsWeek }} received in the last 7 days</div>
        </div>
        <a href="{{ route('admin.leads', ['tab' => 'new']) }}" wire:navigate class="btn btn-primary btn-sm ml-auto">View all new leads<x-admin.icon name="chevron-right" class="size-4"/></a>
      </div>
      <div class="grid md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-gold/20">
        @foreach($latestLeads->take(3) as $l)
          <a href="{{ route('admin.leads', ['lead' => $l->id]) }}" wire:navigate class="flex items-start gap-3 px-5 py-4 hover:bg-white/70 transition">
            <div class="size-9 rounded-full bg-white text-gold-dark grid place-items-center text-sm font-semibold shrink-0 ring-1 ring-gold/40">{{ mb_strtoupper(mb_substr($l->name ?: $l->email, 0, 1)) }}</div>
            <div class="min-w-0 flex-1">
              <div class="font-medium text-sm truncate">{{ $l->name ?: \App\Support\Demo::mask($l->email) }}</div>
              <div class="text-xs text-ink/70 truncate">{{ $l->service ?: ($l->company ?: \App\Support\Demo::mask($l->email)) }}</div>
              <div class="text-xs text-muted line-clamp-2 mt-1">{{ \Illuminate\Support\Str::limit($l->message, 110) ?: 'No message' }}</div>
              <div class="text-[11px] text-muted-2 mt-1">{{ $l->created_at->diffForHumans() }}@if(($l->data['language'] ?? null) === 'Arabic') · <span class="font-medium">العربية</span>@endif</div>
            </div>
          </a>
        @endforeach
      </div>
    </div>
  @endif

  <div class="grid sm:grid-cols-2 xl:grid-cols-5 gap-4 mb-5">
    <a href="{{ route('admin.leads', ['tab' => 'new']) }}" wire:navigate class="kpi hover:ring-2 hover:ring-gold/40 transition">
      <div class="flex items-center justify-between"><span class="eyebrow">New enquiries</span><x-admin.icon name="inbox" class="size-4 text-gold-dark"/></div>
      <div class="kpi-value">{{ $newLeads }}</div><div class="text-xs text-muted">{{ $leadsWeek }} received in the last 7 days</div>
    </a>
    <div class="kpi">
      <div class="flex items-center justify-between"><span class="eyebrow">Visitors · 30 days</span><x-admin.icon name="users" class="size-4 text-muted"/></div>
      <div class="kpi-value">{{ number_format($totals['visitors']) }}</div>
      @php $d = $delta($totals['visitors'], $prev['visitors']); @endphp
      <div class="text-xs {{ $d === null ? 'text-muted' : ($d >= 0 ? 'text-success' : 'text-danger') }}">{{ $d === null ? 'No earlier period to compare' : ($d >= 0 ? '▲ ' : '▼ ') . abs($d) . '% vs previous 30 days' }}</div>
    </div>
    <div class="kpi">
      <div class="flex items-center justify-between"><span class="eyebrow">Page views · 30 days</span><x-admin.icon name="eye" class="size-4 text-muted"/></div>
      <div class="kpi-value">{{ number_format($totals['views']) }}</div>
      @php $d = $delta($totals['views'], $prev['views']); @endphp
      <div class="text-xs {{ $d === null ? 'text-muted' : ($d >= 0 ? 'text-success' : 'text-danger') }}">{{ $d === null ? 'No earlier period to compare' : ($d >= 0 ? '▲ ' : '▼ ') . abs($d) . '% vs previous 30 days' }}</div>
    </div>
    <a href="{{ route('admin.pages') }}" wire:navigate class="kpi hover:ring-2 hover:ring-gold/40 transition">
      <div class="flex items-center justify-between"><span class="eyebrow">Published pages</span><x-admin.icon name="file-text" class="size-4 text-muted"/></div>
      <div class="kpi-value">{{ $pages }}</div><div class="text-xs text-muted">{{ $drafts }} {{ \Illuminate\Support\Str::plural('draft', $drafts) }}</div>
    </a>
    <a href="{{ route('admin.blog') }}" wire:navigate class="kpi hover:ring-2 hover:ring-gold/40 transition">
      <div class="flex items-center justify-between"><span class="eyebrow">Published articles</span><x-admin.icon name="newspaper" class="size-4 text-muted"/></div>
      <div class="kpi-value">{{ $posts }}</div><div class="text-xs text-muted">{{ $postDrafts }} draft or scheduled</div>
    </a>
  </div>

  <div class="grid xl:grid-cols-[1fr_380px] gap-5 mb-5">
    <div class="card">
      <div class="card-head"><div class="card-title">Website traffic</div><a href="{{ route('admin.analytics') }}" wire:navigate class="text-sm text-navy-500 hover:underline">Full analytics →</a></div>
      <div class="card-body">
        @if($hasTraffic)
          <div class="h-[260px]" wire:ignore x-data="nvChart(@js([
            'type' => 'line',
            'data' => ['labels' => $daily['labels'], 'datasets' => [
              ['label' => 'Page views', 'data' => $daily['views'], 'borderColor' => '#1B3150', 'backgroundColor' => 'rgba(27,49,80,.08)', 'fill' => true, 'tension' => .35, 'pointRadius' => 0, 'borderWidth' => 2],
              ['label' => 'Visitors', 'data' => $daily['visitors'], 'borderColor' => '#D4A24C', 'backgroundColor' => 'transparent', 'tension' => .35, 'pointRadius' => 0, 'borderWidth' => 2],
            ]],
            'options' => ['maintainAspectRatio' => false, 'interaction' => ['mode' => 'index', 'intersect' => false], 'plugins' => ['legend' => ['position' => 'bottom', 'labels' => ['boxWidth' => 10, 'boxHeight' => 10]]],
              'scales' => ['x' => ['grid' => ['display' => false], 'ticks' => ['maxTicksLimit' => 8]], 'y' => ['beginAtZero' => true, 'grid' => ['color' => '#EFEDE6'], 'ticks' => ['precision' => 0]]]],
          ]))"><canvas x-ref="canvas"></canvas></div>
        @else
          <x-admin.empty icon="bar-chart-3" title="No visits recorded yet" :text="$tracking ? 'Tracking is on. Visits appear here as soon as people browse the live site (your own visits while signed in are not counted).' : 'Visitor tracking is switched off in Settings → Global → Analytics.'"/>
        @endif
      </div>
    </div>
    <div class="card">
      <div class="card-head"><div class="card-title">New leads</div><a href="{{ route('admin.leads') }}" wire:navigate class="text-sm text-navy-500 hover:underline">All leads →</a></div>
      <div class="divide-y divide-line">
        @forelse($latestLeads as $l)
          <a href="{{ route('admin.leads', ['lead' => $l->id]) }}" wire:navigate class="flex items-start gap-3 px-5 py-3.5 hover:bg-paper/50">
            <div class="size-9 rounded-full bg-gold-50 text-gold-dark grid place-items-center text-sm font-semibold shrink-0">{{ mb_strtoupper(mb_substr($l->name ?: $l->email, 0, 1)) }}</div>
            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-2"><span class="font-medium text-sm truncate">{{ $l->name ?: \App\Support\Demo::mask($l->email) }}</span><span class="badge badge-new ml-auto">New</span></div>
              <div class="text-xs text-muted truncate">{{ $l->company ? $l->company . ' · ' : '' }}{{ $l->service ?: \Illuminate\Support\Str::limit($l->message, 50) }}</div>
              <div class="text-[11px] text-muted-2 mt-0.5">{{ $l->created_at->diffForHumans() }}</div>
            </div>
          </a>
        @empty
          <x-admin.empty icon="check" title="You're all caught up" text="New enquiries from the contact forms appear here."/>
        @endforelse
      </div>
    </div>
  </div>

  <div class="grid xl:grid-cols-[1fr_380px] gap-5">
    <div class="card">
      <div class="card-head"><div class="card-title">Top pages · 30 days</div></div>
      @if(count($top))
        <table class="table"><thead><tr><th>Page</th><th class="text-right">Views</th><th class="text-right">Sessions</th></tr></thead><tbody>
          @php $max = max(1, $top->max('views')); @endphp
          @foreach($top as $row)
            <tr><td><div class="text-sm font-medium truncate max-w-md">{{ $row->title ?: $row->path }}</div><div class="mt-1 h-1 rounded bg-paper"><div class="h-1 rounded bg-navy" style="width: {{ $row->views / $max * 100 }}%"></div></div><div class="font-mono text-[11px] text-muted mt-1">{{ $row->path }}</div></td>
              <td class="text-right font-medium">{{ number_format($row->views) }}</td><td class="text-right text-muted">{{ number_format($row->sessions) }}</td></tr>
          @endforeach
        </tbody></table>
      @else
        <x-admin.empty icon="trending-up" title="No page views yet" text="Your most-visited pages will be listed here."/>
      @endif
    </div>
    <div class="card">
      <div class="card-head"><div class="card-title">Quick actions</div></div>
      <div class="p-3 grid gap-1">
        @foreach([['New article', 'plus', route('admin.blog.create')], ['Edit the homepage', 'layers', route('admin.homepage')], ['Upload media', 'upload', route('admin.media')], ['Edit navigation', 'menu', route('admin.header-footer')], ['Change theme', 'palette', route('admin.themes')], ['Add a FAQ', 'help-circle', route('admin.faq')]] as [$label, $icon, $url])
          <a href="{{ $url }}" wire:navigate class="flex items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-paper text-sm font-medium"><span class="size-8 rounded-lg bg-navy-50 text-navy grid place-items-center"><x-admin.icon :name="$icon"/></span>{{ $label }}<x-admin.icon name="chevron-right" class="size-4 ml-auto text-muted"/></a>
        @endforeach
      </div>
    </div>
  </div>
</div>
