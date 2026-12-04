<section class="hero-section" data-screen-label="Hero" id="top">
<div class="hero__div"></div>
<div class="hero__div-2">
<div class="hero__div-3" style="opacity: 1;"><span class="hero__span"><span class="hero__span-2">{{ $c['t1'] ?? '' }}</span>{{ $c['t2'] ?? '' }} <span data-arrow="">→</span></span></div>
<h1 class="hero__h1"><span class="hero__span-3"><span class="hero__span-4" style="transform: none;">{{ $c['t3'] ?? '' }}</span></span><span class="hero__span-3"><span class="hero__span-5" style="transform: none;">{{ $c['t4'] ?? '' }} <span class="hero__span-6">{{ $c['t5'] ?? '' }}</span></span></span></h1>
<p class="hero__p" style="opacity: 1;">{{ $c['t6'] ?? '' }}</p>
<div class="hero__div-4" style="opacity: 1;"><a class="hero__a" href="{{ $c['a1'] ?? '' }}">{{ $c['t7'] ?? '' }}<span data-arrow="">→</span></a><a class="hero__a-2" href="{{ $c['a2'] ?? '' }}">{{ $c['t8'] ?? '' }}</a></div>
<div class="hero__div-5" style="opacity: 1;"><div class="hero__div-6"><img alt="{{ $c['a4'] ?? '' }}" class="hero__img" src="{{ $c['a3'] ?? '' }}"/>@foreach(($c['g1'] ?? []) as $g1)<img alt="{{ $g1['a2'] ?? '' }}" class="hero__img-2" src="{{ $g1['a1'] ?? '' }}"/>@endforeach</div><span><b class="hero__b">{{ $c['t9'] ?? '' }}</b> {{ $c['t10'] ?? '' }}</span></div>
</div>
<div class="hero__div-7" style="opacity: 1;">
<div class="hero__div-8"><div class="hero__div-9"><span class="hero__span-7"></span><span class="hero__span-8"></span><span class="hero__span-9"></span></div><div class="hero__div-10"><img alt="{{ $c['a6'] ?? '' }}" class="hero__img-3" src="{{ $c['a5'] ?? '' }}"/></div></div>
<div class="hero__div-11"><span class="hero__span-10"><span class="hero__span-11"></span></span><div class="hero__div-12"><div class="hero__div-13">{{ $c['t11'] ?? '' }}</div><div class="hero__div-14">{{ $c['t12'] ?? '' }}</div></div></div>
<div class="hero__div-15"><div class="hero__div-16">{{ $c['t13'] ?? '' }}</div><div class="hero__div-17"><span class="hero__span-12"></span><span class="hero__span-13"></span><span class="hero__span-14"></span><span class="hero__span-15"></span><span class="hero__span-16"></span><span class="hero__span-17"></span></div></div>
</div>
<div class="hero__div-18">@foreach(($c['g2'] ?? []) as $g1)<span class="hero__span-18">{{ $g1['t1'] ?? '' }}</span>@endforeach</div></section>
