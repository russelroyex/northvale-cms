<section class="offices-section" data-screen-label="Offices" id="offices">
<div class="container">
<div class="offices__div nv-reveal" data-reveal="" style="--nv-d: 0.16s;"><div class="offices__div-2"><span class="offices__span"></span>{{ $c['t1'] ?? '' }}</div><h2 class="offices__h2">{{ $c['t2'] ?? '' }} <span class="offices__span-2">{{ $c['t3'] ?? '' }}</span></h2></div>
<div class="offices__div-3">
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<div class="offices__div-4 nv-reveal" data-reveal="" @if(isset($g1['v1']))style="{{ $g1['v1'] }}"@endif>
<div class="offices__div-5"><img alt="{{ $g1['a2'] ?? '' }}" class="offices__img" loading="lazy" src="{{ $g1['a1'] ?? '' }}"/><span class="offices__span-3">{{ $g1['t1'] ?? '' }}</span></div>
<div class="offices__div-6">
<div class="offices__div-7">{{ $g1['t2'] ?? '' }}</div>
<p class="offices__p">{{ $g1['t3'] ?? '' }}</p>
<div class="offices__div-8"><a class="offices__a" href="{{ $g1['a3'] ?? '' }}">{{ $g1['t4'] ?? '' }}</a><span class="offices__span-4">{{ $g1['t5'] ?? '' }}</span></div>
</div>
</div>@endforeach
</div>
<div class="offices__div-9 nv-reveal" data-reveal="" style="--nv-d: 0.16s;">
<iframe class="offices__iframe" src="{{ $c['a1'] ?? '' }}" title="New York office map"></iframe>
<div class="offices__div-10">
<div class="offices__div-11">{{ $c['t4'] ?? '' }}</div>
<div class="offices__div-12">{{ $c['t5'] ?? '' }}</div>
<div class="offices__div-13">{{ $c['t6'] ?? '' }}</div>
</div>
</div>
</div></section>
