<section class="process-section" data-screen-label="Process" id="process">
<div class="process__div"></div>
<div class="process__div-2">
<div class="process__div-3 nv-reveal" data-reveal=""><div class="process__div-4"><span class="process__span"></span>{{ $c['t1'] ?? '' }}</div><h2 class="process__h2">{{ $c['t2'] ?? '' }} <span class="process__span-2">{{ $c['t3'] ?? '' }}</span></h2></div>
<div class="process__div-5" data-r="rdfa6d9e" style="grid-template-columns: repeat(4, minmax(0px, 1fr));"><div class="process__div-6"><div class="process__div-7"></div></div>@foreach(($c['g1'] ?? []) as $g1)<div class="process__div-8 nv-reveal" data-reveal="" @if(isset($g1['v1']))style="{{ $g1['v1'] }}"@endif><span class="{{ $g1['v2'] ?? '' }}"><span class="{{ $g1['v3'] ?? '' }}"></span></span><div class="{{ $g1['v4'] ?? '' }}">{{ $g1['t1'] ?? '' }}</div><p class="process__p">{{ $g1['t2'] ?? '' }}</p></div>@endforeach</div>
</div></section>
