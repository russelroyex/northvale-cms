<section class="process-section" data-screen-label="Process" id="process">
<div class="process__div">
<div class="process__div-2 nv-reveal" data-reveal=""><span class="process__span"><span class="process__span-2"></span>{{ $c['t1'] ?? '' }}</span><h2 class="process__h2">{{ $c['t2'] ?? '' }} <span class="process__span-3">{{ $c['t3'] ?? '' }}</span></h2></div>
<div class="process__div-3">@foreach(($c['g1'] ?? []) as $g1)<div class="process__div-4 nv-reveal" data-reveal="" @if(isset($g1['v1']))style="{{ $g1['v1'] }}"@endif><div class="process__div-5"><span class="{{ $g1['v2'] ?? '' }}"><span class="{{ $g1['v3'] ?? '' }}"></span></span><span class="process__span-6">{{ $g1['t1'] ?? '' }}</span></div><div class="process__div-6">{{ $g1['t2'] ?? '' }}</div><p class="process__p">{{ $g1['t3'] ?? '' }}</p></div>@endforeach</div>
</div></section>
