<section class="about-section" data-screen-label="About" id="about">
<div class="about__div">
<div class="about__div-2 nv-reveal" data-reveal="">
<div class="about__div-3"></div>
<div class="about__div-4"><img alt="{{ $c['a2'] ?? '' }}" class="about__img" src="{{ $c['a1'] ?? '' }}"/><div class="about__div-5"><span class="about__span"><span class="about__span-2"></span><span class="about__span-3"></span></span></div></div>
<div class="about__div-6"><div class="about__div-7">{{ $c['t1'] ?? '' }}</div><div class="about__div-8">{{ $c['t2'] ?? '' }}<br/>{{ $c['t3'] ?? '' }}</div></div>
</div>
<div class="nv-reveal" data-reveal="" style="--nv-d: 0.08s;">
<div class="about__div-9"><span class="about__span-4"></span>{{ $c['t4'] ?? '' }}</div><h2 class="about__h2">{{ $c['t5'] ?? '' }} <span class="about__span-5">{{ $c['t6'] ?? '' }}</span></h2>
<p class="about__p">{{ $c['t7'] ?? '' }}</p>
<div class="about__div-10"><span class="about__span-6">{{ $c['t8'] ?? '' }}</span>@foreach(($c['g1'] ?? []) as $g1)<span class="about__span-7">{{ $g1['t1'] ?? '' }}</span>@endforeach</div>
<p class="about__p-2">{{ $c['t9'] ?? '' }}</p>
<div class="about__div-11">@foreach(($c['g2'] ?? []) as $g1)<div class="about__div-12"><span class="about__span-8"></span>{{ $g1['t1'] ?? '' }}</div>@endforeach</div>
<div class="about__div-13"><a class="about__a" href="{{ $c['a3'] ?? '' }}">{{ $c['t10'] ?? '' }}<span data-arrow="">→</span></a><div class="about__div-14"><img alt="{{ $c['a5'] ?? '' }}" class="about__img-2" src="{{ $c['a4'] ?? '' }}"/><div><div class="about__div-15">{{ $c['t11'] ?? '' }}</div><div class="about__div-16">{{ $c['t12'] ?? '' }}</div></div></div></div>
</div>
</div></section>
