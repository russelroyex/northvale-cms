<section class="numbers-section" data-screen-label="Numbers" id="numbers">
<div class="numbers__div" data-par="0.2" style="transform: translate3d(0px, 90px, 0px);"><img alt="{{ $c['a2'] ?? '' }}" class="numbers__img" src="{{ $c['a1'] ?? '' }}"/></div>
<div class="numbers__div-2"></div>
<div class="numbers__div-3" data-r="rdfa6d9e" style="grid-template-columns: repeat(4, minmax(0px, 1fr));">@foreach(($c['g1'] ?? []) as $g1)<div class="numbers__div-4 nv-reveal" data-reveal="" @if(isset($g1['v1']))style="{{ $g1['v1'] }}"@endif><div class="numbers__div-5"><span class="{{ $g1['v2'] ?? '' }}"></span></div><div class="numbers__div-6">{{ $g1['t1'] ?? '' }}</div><div class="numbers__div-7">{{ $g1['t2'] ?? '' }}</div></div>@endforeach</div></section>
