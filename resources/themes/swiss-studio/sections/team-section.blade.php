<section class="team-section" data-screen-label="Team" id="team">
<div class="team__div">
<div class="team__div-2 nv-reveal" data-reveal="" style="--nv-d: 0.16s;"><span class="team__span"><span class="team__span-2"></span>{{ $c['t1'] ?? '' }}</span><h2 class="team__h2">{{ $c['t2'] ?? '' }} <span class="team__span-3">{{ $c['t3'] ?? '' }}</span></h2></div>
<div class="team__div-3" data-r="rdfa6d9e" style="grid-template-columns: repeat(4, minmax(0px, 1fr));">@foreach(($c['g1'] ?? []) as $g1)<div class="team__div-4 nv-reveal" data-reveal="" @if(isset($g1['v1']))style="{{ $g1['v1'] }}"@endif><div class="team__div-5"><img alt="{{ $g1['a2'] ?? '' }}" class="team__img" src="{{ $g1['a1'] ?? '' }}"/></div><div class="team__div-6"><div><div class="team__div-7">{{ $g1['t1'] ?? '' }}</div><div class="team__div-8">{{ $g1['t2'] ?? '' }}</div></div><a aria-label="LinkedIn" class="team__a" href="#"><span class="team__span-4"></span></a></div></div>@endforeach</div>
</div></section>
