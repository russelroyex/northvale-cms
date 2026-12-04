@php
  $fmtDur = fn ($s) => $s === null ? '—' : (floor($s / 60) . 'm ' . str_pad($s % 60, 2, '0', STR_PAD_LEFT) . 's');
  $empty = $totals['views'] === 0;
  $list = function ($rows, $labelKey, $valueKey = 'n', $mono = false) {
      $max = max(1, collect($rows)->max($valueKey));
      $html = '';
      foreach ($rows as $r) {
          $w = round($r->$valueKey / $max * 100);
          $html .= '<div class="relative px-4 py-2 text-sm flex justify-between gap-3"><div class="absolute inset-y-1 left-2 rounded bg-navy-50" style="width:calc(' . $w . '% - 16px)"></div><span class="relative truncate ' . ($mono ? 'font-mono text-[12.5px]' : '') . '">' . e($r->$labelKey) . '</span><span class="relative font-medium">' . number_format($r->$valueKey) . '</span></div>';
      }
      return $html ?: '<div class="px-4 py-6 text-sm text-muted">No data in this period.</div>';
  };
@endphp
<div>
  <x-admin.page-header title="Visitor analytics" eyebrow="Analysis" description="First-party, cookie-less statistics from your own server. Visitors are counted once per day; nothing personal is stored.">
    <x-slot:actions>
      <select class="input w-auto" wire:model.live="range"><option value="7">Last 7 days</option><option value="30">Last 30 days</option><option value="90">Last 90 days</option><option value="365">Last 12 months</option><option value="custom">Custom…</option></select>
      @if($range === 'custom')<input type="date" class="input w-auto" wire:model.live="from"><input type="date" class="input w-auto" wire:model.live="to">@endif
    </x-slot:actions>
  </x-admin.page-header>

  @if(!$enabled)<div class="mb-5 rounded-lg border border-warning/30 bg-warning-50 px-4 py-3 text-sm text-warning">Tracking is switched off — no new visits are recorded. Turn it on in Settings → Global → Analytics.</div>@endif

  <div class="grid sm:grid-cols-3 xl:grid-cols-6 gap-4 mb-5">
    @foreach([['Visitors', number_format($totals['visitors'])], ['Page views', number_format($totals['views'])], ['Sessions', number_format($totals['sessions'])], ['Pages / session', $totals['pages_per_session'] ?? '—'], ['Avg. session', $fmtDur($totals['avg_duration'])], ['Bounce rate', $totals['bounce_rate'] === null ? '—' : $totals['bounce_rate'] . '%']] as [$l, $v])
      <div class="kpi"><span class="eyebrow">{{ $l }}</span><div class="kpi-value text-[26px]">{{ $v }}</div></div>
    @endforeach
  </div>

  <div class="card mb-5">
    <div class="card-head"><div class="card-title">Traffic trend</div><span class="text-xs text-muted">{{ $s->from->format('j M Y') }} – {{ $s->to->format('j M Y') }}</span></div>
    <div class="card-body">
      @if($empty)
        <x-admin.empty icon="bar-chart-3" title="No visits in this period" text="Statistics appear as soon as people visit the live website. Visits by signed-in editors and bots are not counted."/>
      @else
        <div class="h-[300px]" wire:ignore wire:key="chart-{{ $range }}-{{ $from }}-{{ $to }}" x-data="nvChart(@js([
          'type' => 'line',
          'data' => ['labels' => $daily['labels'], 'datasets' => [
            ['label' => 'Page views', 'data' => $daily['views'], 'borderColor' => '#1B3150', 'backgroundColor' => 'rgba(27,49,80,.08)', 'fill' => true, 'tension' => .35, 'pointRadius' => 0, 'borderWidth' => 2],
            ['label' => 'Visitors', 'data' => $daily['visitors'], 'borderColor' => '#D4A24C', 'backgroundColor' => 'transparent', 'tension' => .35, 'pointRadius' => 0, 'borderWidth' => 2]]],
          'options' => ['maintainAspectRatio' => false, 'interaction' => ['mode' => 'index', 'intersect' => false], 'plugins' => ['legend' => ['position' => 'bottom', 'labels' => ['boxWidth' => 10, 'boxHeight' => 10]]],
            'scales' => ['x' => ['grid' => ['display' => false], 'ticks' => ['maxTicksLimit' => 10]], 'y' => ['beginAtZero' => true, 'grid' => ['color' => '#EFEDE6'], 'ticks' => ['precision' => 0]]]],
        ]))"><canvas x-ref="canvas"></canvas></div>
      @endif
    </div>
  </div>

  <div class="grid xl:grid-cols-2 gap-5 mb-5">
    <div class="card"><div class="card-head"><div class="card-title">Top pages</div><span class="text-xs text-muted">views</span></div><div class="py-2">{!! $list($top, 'path', 'views', true) !!}</div></div>
    <div class="card"><div class="card-head"><div class="card-title">Referral sources</div><span class="text-xs text-muted">sessions</span></div><div class="py-2">{!! $list($referrers, 'source') !!}</div></div>
    <div class="card"><div class="card-head"><div class="card-title">Landing pages</div><span class="text-xs text-muted">sessions starting here</span></div><div class="py-2">{!! $list($landing, 'path', 'n', true) !!}</div></div>
    <div class="card"><div class="card-head"><div class="card-title">Exit pages</div><span class="text-xs text-muted">sessions ending here</span></div><div class="py-2">{!! $list($exits, 'path', 'n', true) !!}</div></div>
  </div>

  <div class="card mb-5">
    <div class="card-head"><div class="card-title">Where visitors are</div>
      @if(!$geoReady)<a href="{{ route('admin.settings', ['tab' => 'analytics']) }}" wire:navigate class="text-xs text-navy-500 hover:underline">Add a GeoLite2 database for city-level data →</a>@endif</div>
    <div class="grid lg:grid-cols-[1fr_320px]">
      <div class="p-4 border-b lg:border-b-0 lg:border-r border-line">
        @if(count($mapValues))
          <div wire:ignore wire:key="map-{{ $range }}-{{ $from }}-{{ $to }}" x-data="nvMap(@js($mapValues))"><div x-ref="map" class="h-[360px]"></div></div>
        @else
          <x-admin.empty icon="globe" title="No location data yet" :text="$geoReady ? 'Locations appear as visits come in.' : 'Countries are detected from Cloudflare (if used) or a MaxMind GeoLite2 database configured in Settings. Without either, location stays unknown — it is never guessed.'"/>
        @endif
      </div>
      <div class="py-2">
        <div class="px-4 py-1 eyebrow">Countries</div>{!! $list($countries->take(8), 'name') !!}
        @if(count($cities))<div class="px-4 pt-3 pb-1 eyebrow">Cities</div>{!! $list($cities, 'city') !!}@endif
        @if($unknown)<div class="px-4 py-2 text-xs text-muted">{{ number_format($unknown) }} sessions with unknown location</div>@endif
      </div>
    </div>
  </div>

  <div class="grid md:grid-cols-3 gap-5 mb-5">
    <div class="card"><div class="card-head"><div class="card-title">Devices</div></div><div class="py-2">{!! $list($devices, 'label') !!}</div></div>
    <div class="card"><div class="card-head"><div class="card-title">Browsers</div></div><div class="py-2">{!! $list($browsers, 'label') !!}</div></div>
    <div class="card"><div class="card-head"><div class="card-title">Operating systems</div></div><div class="py-2">{!! $list($os, 'label') !!}</div></div>
  </div>

  <div class="card">
    <div class="card-head"><div class="card-title">Campaigns (UTM)</div></div>
    @if(count($campaigns))
      <table class="table"><thead><tr><th>Source</th><th>Medium</th><th>Campaign</th><th class="text-right">Sessions</th></tr></thead><tbody>
        @foreach($campaigns as $c)<tr><td>{{ $c->source }}</td><td class="text-muted">{{ $c->medium ?: '—' }}</td><td class="text-muted">{{ $c->campaign ?: '—' }}</td><td class="text-right font-medium">{{ number_format($c->n) }}</td></tr>@endforeach
      </tbody></table>
    @else
      <div class="px-5 py-6 text-sm text-muted">No tagged campaign traffic. Add <span class="font-mono">?utm_source=…&utm_medium=…&utm_campaign=…</span> to links in newsletters and ads to see them here.</div>
    @endif
  </div>
</div>
