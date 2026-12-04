<section class="leadership-section" data-screen-label="Leadership" id="team">
<div class="container">
<div class="leadership__div nv-reveal" data-reveal="" style="--nv-d: 0.24s;">
<div>
<div class="leadership__div-2"><span class="leadership__span"></span>{{ $c['t1'] ?? '' }}</div>
<h2 class="leadership__h2">{{ $c['t2'] ?? '' }} <span class="leadership__span-2">{{ $c['t3'] ?? '' }}</span></h2>
</div>
<a class="leadership__a" href="{{ $c['a1'] ?? '' }}">{{ $c['t4'] ?? '' }} <span data-arrow="">→</span></a>
</div>
<div class="leadership__div-3">
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<div class="nv-reveal" data-reveal="" style="{{ $g1['v1'] ?? '' }}">
<div class="leadership__div-4">
<img alt="{{ $g1['a2'] ?? '' }}" class="leadership__img" loading="lazy" src="{{ $g1['a1'] ?? '' }}" style="transform: scale(1); filter: grayscale(1);"/>
<div class="leadership__div-5" style="transform: translateY(16px); opacity: 0;">
@foreach(($g1['g1'] ?? []) as $g2)@if(!$loop->first)
@endif<a class="leadership__a-2" href="{{ $g2['a1'] ?? '' }}">{{ $g2['t1'] ?? '' }}</a>@endforeach
</div>
</div>
<div class="leadership__div-6">
<span class="leadership__span-3">{{ $g1['t1'] ?? '' }}</span>
<span class="leadership__span-4">{{ $g1['t2'] ?? '' }}</span>
</div>
</div>@endforeach
</div>
</div></section>
