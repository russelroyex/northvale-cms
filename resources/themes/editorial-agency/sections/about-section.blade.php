<section class="about-section" data-screen-label="About" id="about">
<div class="container about__div">
<div class="about__div-2 nv-reveal" data-reveal="" style="--nv-d: 0.24s;">
<div class="about__div-3"><img alt="{{ $c['a2'] ?? '' }}" class="about__img" src="{{ $c['a1'] ?? '' }}"/></div>
<div class="about__div-4"><img alt="{{ $c['a4'] ?? '' }}" class="about__img" src="{{ $c['a3'] ?? '' }}"/></div>
<div class="about__div-5"><span class="about__span">{{ $c['t1'] ?? '' }}</span><span class="about__span-2">{{ $c['t2'] ?? '' }}<br/>{{ $c['t3'] ?? '' }}</span></div>
</div>
<div class="nv-reveal" data-reveal=""><div class="about__div-6"><span class="about__span-3"></span>{{ $c['t4'] ?? '' }}</div><h2 class="about__h2">{{ $c['t5'] ?? '' }} <span class="about__span-4">{{ $c['t6'] ?? '' }}</span></h2>
<p class="about__p">{{ $c['t7'] ?? '' }}</p>
<div class="about__div-7">@foreach(($c['g1'] ?? []) as $g1)<div class="about__div-8"><span class="about__span-5"><span class="{{ $g1['v1'] ?? '' }}"></span></span><span><span class="about__span-7">{{ $g1['t1'] ?? '' }}</span><span class="about__span-8">{{ $g1['t2'] ?? '' }}</span></span></div>@endforeach</div>
<div class="about__div-9"><a class="about__a" href="{{ $c['a5'] ?? '' }}">{{ $c['t8'] ?? '' }}<span class="about__span-12"><span data-arrow="">→</span></span></a></div>
</div>
</div></section>
