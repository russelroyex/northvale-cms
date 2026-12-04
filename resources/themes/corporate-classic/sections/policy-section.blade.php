<section class="policy-section" data-screen-label="Policy" id="legal">
<div class="container policy__div" data-r="rdfa6d9e" style="grid-template-columns: 320px minmax(0px, 1fr);">
<aside class="policy__aside" data-r="r87f490e" style="position: sticky;">
<div class="policy__div-2">
<div class="policy__div-3">{{ $c['t1'] ?? '' }}</div>
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<a class="policy__a" href="{{ $g1['a1'] ?? '' }}"><span class="policy__span">{{ $g1['t1'] ?? '' }}</span>{{ $g1['t2'] ?? '' }}</a>@endforeach
</div>
<div class="policy__div-4">
<div class="policy__div-5">{{ $c['t2'] ?? '' }}</div>
<p class="policy__p">{{ $c['t3'] ?? '' }}</p>
<a class="policy__a-2" href="{{ $c['a1'] ?? '' }}">{{ $c['t4'] ?? '' }}</a>
</div>
</aside>
<div class="policy__div-6">
<div class="policy__div-7"><span class="policy__span-2">{{ $c['t5'] ?? '' }}</span><span class="policy__span-3">{{ $c['t6'] ?? '' }}</span></div>
<div class="policy__div-8" id="sec-1">
<div class="policy__div-9"><span class="policy__span-4">{{ $c['t7'] ?? '' }}</span><h2 class="policy__h2">{{ $c['t8'] ?? '' }}</h2></div>
<p class="policy__p-2">{{ $c['t9'] ?? '' }}</p>
<div class="policy__div-10">
</div>
</div>
<div class="policy__div-8" id="sec-2">
<div class="policy__div-9"><span class="policy__span-4">{{ $c['t10'] ?? '' }}</span><h2 class="policy__h2">{{ $c['t11'] ?? '' }}</h2></div>
<p class="policy__p-2">{{ $c['t12'] ?? '' }}</p>
<div class="policy__div-10">
@foreach(($c['g2'] ?? []) as $g1)<div class="policy__div-11"><span class="policy__span-5"></span>{{ $g1['t1'] ?? '' }}</div>@endforeach
</div>
</div>
@foreach(($c['g3'] ?? []) as $g1)@if(!$loop->first)
@endif<div class="policy__div-8" id="{{ $g1['v1'] ?? '' }}">
<div class="policy__div-9"><span class="policy__span-4">{{ $g1['t1'] ?? '' }}</span><h2 class="policy__h2">{{ $g1['t2'] ?? '' }}</h2></div>
<p class="policy__p-2">{{ $g1['t3'] ?? '' }}</p>
<div class="policy__div-10">
</div>
</div>@endforeach
<div class="policy__div-12">
@foreach(($c['g4'] ?? []) as $g1)<a class="policy__a-3" href="{{ $g1['a1'] ?? '' }}">{{ $g1['t1'] ?? '' }} <span data-arrow="">→</span></a>@endforeach
</div>
</div>
</div></section>
