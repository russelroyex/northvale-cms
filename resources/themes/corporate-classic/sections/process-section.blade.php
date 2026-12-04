<section class="process-section" data-screen-label="Process" id="process">
<div class="container">
<div class="process__div nv-reveal" data-reveal="" style="--nv-d: 0.08s;">
<div><div class="process__div-2"><span class="process__span"></span>{{ $c['t1'] ?? '' }}</div><h2 class="process__h2">{{ $c['t2'] ?? '' }} <span class="process__span-2">{{ $c['t3'] ?? '' }}</span></h2></div>
<p class="process__p">{{ $c['t4'] ?? '' }}</p>
</div>
<div class="process__div-3">
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<div class="process__div-4" style="{{ $g1['v1'] ?? '' }}">
<div class="process__div-5"><div class="process__div-6" style="{{ $g1['v2'] ?? '' }}"></div></div>
<div class="process__div-7" style="{{ $g1['v3'] ?? '' }}">{{ $g1['t1'] ?? '' }}</div>
<div class="process__div-8">{{ $g1['t2'] ?? '' }}</div>
<p class="process__p-2">{{ $g1['t3'] ?? '' }}</p>
<span class="process__span-3">{{ $g1['t4'] ?? '' }}</span>
</div>@endforeach
</div>
</div></section>
