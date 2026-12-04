<section class="insights-section-2" data-screen-label="Insights" id="insights">
<div class="container">
<div class="insights__div nv-reveal" data-reveal="" style="--nv-d: 0.08s;">
<div>
<div class="insights__div-2"><span class="insights__span"></span>{{ $c['t1'] ?? '' }}</div>
<h2 class="insights__h2">{{ $c['t2'] ?? '' }} <span class="insights__span-2">{{ $c['t3'] ?? '' }}</span></h2>
</div>
<a class="insights__a" href="{{ $c['a1'] ?? '' }}">{{ $c['t4'] ?? '' }} <span data-arrow="">→</span></a>
</div>
<div class="insights__div-3">
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<a class="insights__a-2 nv-reveal" data-reveal="" href="{{ $g1['a1'] ?? '' }}" @if(isset($g1['v1']))style="{{ $g1['v1'] }}"@endif>
<div class="insights__div-4">
<img alt="{{ $g1['a3'] ?? '' }}" class="insights__img" loading="lazy" src="{{ $g1['a2'] ?? '' }}" style="transform: scale(1);"/>
<span class="insights__span-3">{{ $g1['t1'] ?? '' }}</span>
</div>
<div class="insights__div-5">{{ $g1['t2'] ?? '' }}<span>{{ $g1['t3'] ?? '' }}</span></div>
<h3 class="insights__h3" style="color: var(--ink, #0B1320);">{{ $g1['t4'] ?? '' }}</h3>
<div class="insights__div-6"><span class="insights__span-4" style="transform: scaleX(0);"></span></div>
</a>@endforeach
</div>
</div></section>
