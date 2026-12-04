<section class="hero-section" data-r="r45eb49d" data-screen-label="Hero" id="top" style="min-height: max(100vh, 720px);">
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<div class="hero__div" style="{{ $g1['v1'] ?? '' }}">
<div class="hero__div-2" data-par="0.3" style="transform: translate3d(0px, 135px, 0px);"><div class="hero__div-3"><img alt="{{ $g1['a2'] ?? '' }}" class="hero__img" loading="lazy" src="{{ $g1['a1'] ?? '' }}"/></div></div>
</div>@endforeach
<div class="hero__div-4"></div>
<div class="hero__div-5"></div>
<div class="container hero__div-6">
<span class="hero__span"></span><span class="hero__span"></span><span class="hero__span"></span><span class="hero__span-2"></span>
</div>
<div class="container hero__div-7" data-r="rb585809" style="padding: 140px clamp(20px, 3.4vw, 64px) 36px;">
<div class="hero__div-8"><span class="hero__span-3"></span>{{ $c['t1'] ?? '' }}</div>
<div class="hero__div-9" data-r="r13d9654" style="min-height: clamp(150px, 21vw, 390px);">
@foreach(($c['g2'] ?? []) as $g1)@if(!$loop->first)
@endif<h1 class="hero__h1">
@foreach(($g1['g1'] ?? []) as $g2)@if(!$loop->first)
@endif<span class="hero__span-4"><span class="hero__span-5" style="{{ $g2['v1'] ?? '' }}">{{ $g2['t1'] ?? '' }}</span></span>@endforeach
</h1>@endforeach
</div>
<div class="hero__div-10">
<p class="hero__p">{{ $c['t2'] ?? '' }}</p>
<div class="hero__div-11">
<a class="hero__a" href="{{ $c['a1'] ?? '' }}">{{ $c['t3'] ?? '' }} <span data-arrow="">→</span></a>
<a class="hero__a-2" href="{{ $c['a2'] ?? '' }}">{{ $c['t4'] ?? '' }}</a>
</div>
</div>
<div class="hero__div-12" data-r="r6371fcc" style="grid-template-columns: repeat(3, minmax(0px, 1fr)) minmax(0px, 1fr);">
<button class="hero__button" style="opacity: 1;">
<span class="hero__span-6">
<span class="hero__span-7"></span>
</span>
<span class="hero__span-8">{{ $c['t5'] ?? '' }}</span>
<span class="hero__span-9">{{ $c['t6'] ?? '' }}</span>
</button>
@foreach(($c['g3'] ?? []) as $g1)@if(!$loop->first)
@endif<button class="hero__button" style="opacity: 0.55;">
<span class="hero__span-6">
</span>
<span class="hero__span-8">{{ $g1['t1'] ?? '' }}</span>
<span class="hero__span-9">{{ $g1['t2'] ?? '' }}</span>
</button>@endforeach
<a class="hero__a-3" data-r="r61bf028" href="{{ $c['a3'] ?? '' }}">{{ $c['t7'] ?? '' }}<span class="hero__span-10" data-r="r61bf028"><span class="hero__span-11" data-r="r61bf028"></span></span></a>
</div>
</div></section>
