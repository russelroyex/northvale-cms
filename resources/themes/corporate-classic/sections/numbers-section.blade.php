<section class="numbers-section" data-screen-label="Numbers" id="numbers">
<div class="numbers__div"></div>
<div class="numbers__div-2"><div class="numbers__div-3"><span class="numbers__span"></span></div></div>
<div class="container numbers__div-4">
<div class="numbers__div-5 nv-reveal" data-reveal="" style="grid-template-columns: minmax(0px, 1.3fr) minmax(0px, 0.7fr); --nv-d: 0.16s;">
<h2 class="numbers__h2">{{ $c['t1'] ?? '' }} <span class="numbers__span-2">{{ $c['t2'] ?? '' }}</span></h2>
<p class="numbers__p">{{ $c['t3'] ?? '' }}</p>
</div>
<div class="numbers__div-6">
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<div class="numbers__div-7">
<span class="numbers__span-3" style="{{ $g1['v1'] ?? '' }}"></span>
<div class="numbers__div-8">{{ $g1['t1'] ?? '' }}</div>
<div class="numbers__div-9">{{ $g1['t2'] ?? '' }}</div>
<div class="numbers__div-10">{{ $g1['t3'] ?? '' }}</div>
</div>@endforeach
</div>
</div>
<div class="numbers__div-11">
<div class="numbers__div-12">
@foreach(($c['g2'] ?? []) as $g1)@if(!$loop->first)
@endif<span class="numbers__span-4"><img alt="{{ $g1['a2'] ?? '' }}" class="numbers__img" loading="lazy" src="{{ $g1['a1'] ?? '' }}"/><span class="numbers__span-5">{{ $g1['t1'] ?? '' }}</span></span>@endforeach
</div>
</div></section>
