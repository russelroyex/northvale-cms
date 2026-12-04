<section class="hero-section" data-screen-label="Hero" id="top">
<div class="hero__div"></div>
<div class="hero__div-2"></div>
<div class="hero__div-3"></div><span class="hero__span"></span><span class="hero__span-2"></span><span class="hero__span-3"></span><span class="hero__span-4"></span><span class="hero__span-5"></span><span class="hero__span-6"></span>
<div class="hero__div-4">
<div>
<div class="hero__div-5" style="opacity: 1;"><div class="hero__div-6"><span class="hero__span-7"></span>{{ $c['t1'] ?? '' }}</div></div>
<h1 class="hero__h1"><span class="hero__span-8"><span class="hero__span-9" style="transform: none;">{{ $c['t2'] ?? '' }}</span></span><span class="hero__span-8"><span class="hero__span-10" style="transform: none;">{{ $c['t3'] ?? '' }} <span class="hero__span-11">{{ $c['t4'] ?? '' }}</span></span></span></h1>
<p class="hero__p" style="opacity: 1;">{{ $c['t5'] ?? '' }}</p>
<div class="hero__div-7" style="opacity: 1;"><a class="hero__a" href="{{ $c['a1'] ?? '' }}">{{ $c['t6'] ?? '' }}<span data-arrow="">→</span></a><a class="hero__a-2" href="{{ $c['a2'] ?? '' }}">{{ $c['t7'] ?? '' }}</a></div>
<div class="hero__div-8" style="opacity: 1;">@foreach(($c['g1'] ?? []) as $g1)<div><div class="hero__div-9">{{ $g1['t1'] ?? '' }}</div><div class="hero__div-10">{{ $g1['t2'] ?? '' }}</div></div>@endforeach</div>
</div>
<div class="hero__div-11" style="opacity: 1;">
<div class="hero__div-12"><div class="hero__div-13" data-par="0.06"><img alt="{{ $c['a4'] ?? '' }}" class="hero__img" src="{{ $c['a3'] ?? '' }}"/></div></div>
<div class="hero__div-14"><img alt="{{ $c['a6'] ?? '' }}" class="hero__img" src="{{ $c['a5'] ?? '' }}"/></div>
<div class="hero__div-15"><img alt="{{ $c['a8'] ?? '' }}" class="hero__img" src="{{ $c['a7'] ?? '' }}"/></div>
<div class="hero__div-16"><span class="hero__span-12"><span class="hero__span-13"></span></span><div><div class="hero__div-17">{{ $c['t8'] ?? '' }}</div><div class="hero__div-18">{{ $c['t9'] ?? '' }}</div></div></div>
<div class="hero__div-19"><svg class="hero__svg" viewbox="0 0 120 120"><defs><path d="M60,60 m-44,0 a44,44 0 1,1 88,0 a44,44 0 1,1 -88,0" id="h6r"></path></defs><text class="hero__text"><textpath href="#h6r">{{ $c['t10'] ?? '' }}</textpath></text></svg><span class="hero__span-14"></span></div>
</div>
</div></section>
