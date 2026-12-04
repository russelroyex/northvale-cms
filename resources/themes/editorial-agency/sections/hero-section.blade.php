<section class="hero-section" data-screen-label="Hero" id="top">
<div class="container hero__div">
<div>
<div class="hero__div-2"><span class="hero__span">{{ $c['t1'] ?? '' }}</span>{{ $c['t2'] ?? '' }}</div>
<h1 class="hero__h1"><span class="hero__span-2"><span class="hero__span-3" style="transform: none;">{{ $c['t3'] ?? '' }}</span></span><span class="hero__span-2"><span class="hero__span-4" style="transform: none;">{{ $c['t4'] ?? '' }} <span class="hero__span-5">{{ $c['t5'] ?? '' }}</span></span></span><span class="hero__span-2"><span class="hero__span-6" style="transform: none;">{{ $c['t6'] ?? '' }}</span></span></h1>
<p class="hero__p" style="opacity: 1;">{{ $c['t7'] ?? '' }}</p>
<div class="hero__div-3" style="opacity: 1;"><a class="hero__a" href="{{ $c['a1'] ?? '' }}">{{ $c['t8'] ?? '' }}<span class="hero__span-7"><span data-arrow="">→</span></span></a><a class="hero__a-2" href="{{ $c['a2'] ?? '' }}">{{ $c['t9'] ?? '' }}</a></div>
<div class="hero__div-4" style="opacity: 1;"><div class="hero__div-5"><img alt="{{ $c['a4'] ?? '' }}" class="hero__img" src="{{ $c['a3'] ?? '' }}"/>@foreach(($c['g1'] ?? []) as $g1)<img alt="{{ $g1['a2'] ?? '' }}" class="hero__img-2" src="{{ $g1['a1'] ?? '' }}"/>@endforeach</div><div><div class="hero__div-6">★★★★★</div><div class="hero__div-7"><b class="hero__b">{{ $c['t10'] ?? '' }}</b> {{ $c['t11'] ?? '' }}</div></div></div>
</div>
<div class="hero__div-8" style="opacity: 1;">
<div class="hero__div-9"><div class="hero__div-10" data-par="0.06" style="transform: translate3d(0px, 27px, 0px);"><img alt="{{ $c['a6'] ?? '' }}" class="hero__img-3" src="{{ $c['a5'] ?? '' }}"/></div></div>
<div class="hero__div-11"><img alt="{{ $c['a8'] ?? '' }}" class="hero__img-3" src="{{ $c['a7'] ?? '' }}"/></div>
<div class="hero__div-12"><span class="hero__span-8"></span><div><div class="hero__div-13">{{ $c['t12'] ?? '' }}</div><div class="hero__div-14">{{ $c['t13'] ?? '' }}</div></div></div>
<div class="hero__div-15"><span class="hero__span-9"><span class="hero__span-10"></span></span><div><div class="hero__div-16">{{ $c['t14'] ?? '' }}</div><div class="hero__div-17">{{ $c['t15'] ?? '' }}</div></div></div>
</div>
</div>
<div class="hero__div-18"><div class="hero__div-19">@foreach(($c['g2'] ?? []) as $g1)<span class="hero__span-11">{{ $g1['t1'] ?? '' }}<span class="hero__span-12"></span></span>@endforeach</div></div></section>
