<section class="milestones-section" data-screen-label="Milestones" id="milestones">
<div class="container">
<div class="milestones__div nv-reveal" data-reveal="" style="--nv-d: 0.08s;"><div class="milestones__div-2"><span class="milestones__span"></span>{{ $c['t1'] ?? '' }}</div><h2 class="milestones__h2">{{ $c['t2'] ?? '' }} <span class="milestones__span-2">{{ $c['t3'] ?? '' }}</span></h2></div>
<div class="milestones__div-3">
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<div class="milestones__div-4 nv-reveal" data-reveal="" @if(isset($g1['v1']))style="{{ $g1['v1'] }}"@endif>
<span class="milestones__span-3"></span>
<div class="milestones__div-5">{{ $g1['t1'] ?? '' }}</div>
<div class="milestones__div-6">{{ $g1['t2'] ?? '' }}</div>
<p class="milestones__p">{{ $g1['t3'] ?? '' }}</p>
<div class="milestones__div-7"><img alt="{{ $g1['a2'] ?? '' }}" class="milestones__img" loading="lazy" src="{{ $g1['a1'] ?? '' }}"/></div>
</div>@endforeach
</div>
</div></section>
