<section class="case-studies-section" data-screen-label="Case studies" id="work">
<div class="case-studies__div" data-r="r737543e" id="work-h" style="height: 900px;">
<div class="case-studies__div-2" data-r="r256be49" style="position: sticky; height: 100vh; padding: 0px;">
<div class="case-studies__div-3" data-r="r889e711" id="work-track" style="overflow-x: visible; max-width: none;">
<div class="case-studies__div-4" data-r="r551e654" style="width: 460px;">
<div>
<div class="case-studies__div-5"><span class="case-studies__span"></span>{{ $c['t1'] ?? '' }}</div>
<h2 class="case-studies__h2">{{ $c['t2'] ?? '' }} <span class="case-studies__span-2">{{ $c['t3'] ?? '' }}</span></h2>
<p class="case-studies__p">{{ $c['t4'] ?? '' }}</p>
</div>
<div class="case-studies__div-6" data-r="r61bf028">{{ $c['t5'] ?? '' }} <span class="case-studies__span-3" data-r="r61bf028"><span data-arrow="" data-r="r61bf028">→</span></span></div>
</div>
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<a class="case-studies__a" data-r="r41d7a71" href="{{ $g1['a1'] ?? '' }}" style="width: clamp(420px, 34vw, 560px); height: min(68vh, 680px);">
<img alt="{{ $g1['a3'] ?? '' }}" class="case-studies__img" loading="lazy" src="{{ $g1['a2'] ?? '' }}"/>
<div class="case-studies__div-7"></div>
<div class="case-studies__div-8">
<span class="case-studies__span-4">{{ $g1['t1'] ?? '' }}</span>
<span class="case-studies__span-5">{{ $g1['t2'] ?? '' }}</span>
</div>
<div class="case-studies__div-9">
<div class="case-studies__div-10">{{ $g1['t3'] ?? '' }}</div>
<p class="case-studies__p-2">{{ $g1['t4'] ?? '' }}</p>
<div class="case-studies__div-11">
<span><span class="case-studies__span-6">{{ $g1['t5'] ?? '' }}</span><span class="case-studies__span-7">{{ $g1['t6'] ?? '' }}</span></span>
<span class="case-studies__span-8"><span data-arrow="">↗</span></span>
</div>
</div>
</a>@endforeach
<a class="case-studies__a-2" data-r="r8a0d45e" href="{{ $c['a1'] ?? '' }}" style="width: 360px; height: min(68vh, 680px);">
<span class="case-studies__span-4">{{ $c['t6'] ?? '' }}</span>
<span class="case-studies__span-9">{{ $c['t7'] ?? '' }}</span>
<span class="case-studies__span-10">{{ $c['t8'] ?? '' }} <span class="case-studies__span-11"><span data-arrow="">→</span></span></span>
</a>
</div>
<div class="case-studies__div-12" data-r="r61bf028">
<span class="case-studies__span-12" data-r="r61bf028">{{ $c['t9'] ?? '' }}</span>
<div class="case-studies__div-13" data-r="r61bf028"><div class="case-studies__div-14" data-r="r61bf028" id="work-bar"></div></div>
<span class="case-studies__span-12" data-r="r61bf028">{{ $c['t10'] ?? '' }}</span>
</div>
</div>
</div></section>
