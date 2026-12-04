<section class="hero-section" data-screen-label="Hero" id="top">
<div class="hero__div"></div>
<div class="hero__div-2"></div>
<div class="hero__div-3">
<div>
<div class="hero__div-4" style="opacity: 1;"><span class="hero__span"><span class="hero__span-2"></span>{{ $c['t1'] ?? '' }}</span></div>
<h1 class="hero__h1"><span class="hero__span-3"><span class="hero__span-4" style="transform: none;">{{ $c['t2'] ?? '' }}</span></span><span class="hero__span-3"><span class="hero__span-5" style="transform: none;"><span class="hero__span-6">{{ $c['t3'] ?? '' }}</span> {{ $c['t4'] ?? '' }}</span></span></h1>
<p class="hero__p" style="opacity: 1;">{{ $c['t5'] ?? '' }}</p>
<div class="hero__div-5" style="opacity: 1;"><a class="hero__a" href="{{ $c['a1'] ?? '' }}">{{ $c['t6'] ?? '' }}<span class="hero__span-7"><span data-arrow="">→</span></span></a><a class="hero__a-2" href="{{ $c['a2'] ?? '' }}">{{ $c['t7'] ?? '' }}</a></div>
<div class="hero__div-6" style="opacity: 1;">@foreach(($c['g1'] ?? []) as $g1)<span class="hero__span-8"><span class="hero__span-9"><span class="hero__span-10"></span></span>{{ $g1['t1'] ?? '' }}</span>@endforeach</div>
</div>
<div class="hero__div-7" style="opacity: 1;">
<div class="hero__div-8"><div class="hero__div-9" data-par="0.06" style="transform: translate3d(0px, 27px, 0px);"><img alt="{{ $c['a4'] ?? '' }}" class="hero__img" src="{{ $c['a3'] ?? '' }}"/></div></div>
<div class="hero__div-10"><div class="hero__div-11"><span class="hero__span-11">{{ $c['t8'] ?? '' }}</span><span class="hero__span-12">{{ $c['t9'] ?? '' }}</span></div><div class="hero__div-12">{{ $c['t10'] ?? '' }}</div><div class="hero__div-13"><span class="hero__span-13"></span><span class="hero__span-14"></span><span class="hero__span-15"></span><span class="hero__span-16"></span><span class="hero__span-17"></span><span class="hero__span-18"></span><span class="hero__span-19"></span><span class="hero__span-20"></span></div></div>
<div class="hero__div-14"><span class="hero__span-21"><span class="hero__span-22"></span></span><div><div class="hero__div-15">{{ $c['t11'] ?? '' }}</div><div class="hero__div-16">{{ $c['t12'] ?? '' }}</div></div></div>
</div>
</div></section>
