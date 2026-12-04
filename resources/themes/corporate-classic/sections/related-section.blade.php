<section class="related-section" data-screen-label="Related" id="related">
<div class="container">
<div class="related__div nv-reveal" data-reveal="">
<div>
<div class="related__div-2"><span class="related__span"></span>{{ $c['t1'] ?? '' }}</div>
<h2 class="related__h2">{{ $c['t2'] ?? '' }} <span class="related__span-2">{{ $c['t3'] ?? '' }}</span></h2>
</div>
<a class="related__a" href="{{ $c['a1'] ?? '' }}">{{ $c['t4'] ?? '' }} <span data-arrow="">→</span></a>
</div>
<div class="related__div-3">
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<a class="related__a-2 nv-reveal" data-reveal="" href="{{ $g1['a1'] ?? '' }}" style="{{ $g1['v1'] ?? '' }}">
<div class="related__div-4">
<img alt="{{ $g1['a3'] ?? '' }}" class="related__img" loading="lazy" src="{{ $g1['a2'] ?? '' }}" style="transform: scale(1);"/>
<span class="related__span-3">{{ $g1['t1'] ?? '' }}</span>
</div>
<div class="related__div-5">{{ $g1['t2'] ?? '' }}<span>{{ $g1['t3'] ?? '' }}</span></div>
<h3 class="related__h3" style="color: var(--ink, #0B1320);">{{ $g1['t4'] ?? '' }}</h3>
<div class="related__div-6"><span class="related__span-4" style="transform: scaleX(0);"></span></div>
</a>@endforeach
</div>
</div></section>
