<section class="about-section" data-screen-label="About" id="about">
<div class="about__div">
<div class="nv-reveal" data-reveal="" style="--nv-d: 0.24s;"><span class="about__span"><span class="about__span-2"></span>{{ $c['t1'] ?? '' }}</span><h2 class="about__h2">{{ $c['t2'] ?? '' }} <span class="about__span-3">{{ $c['t3'] ?? '' }}</span></h2><p class="about__p">{{ $c['t4'] ?? '' }}</p>
<div class="about__div-2">@foreach(($c['g1'] ?? []) as $g1)<div class="about__div-3"><div class="about__div-4"><div class="about__div-5">{{ $g1['t1'] ?? '' }}</div><span class="about__span-4"><span class="{{ $g1['v1'] ?? '' }}"></span></span></div><div class="about__div-6">{{ $g1['t2'] ?? '' }}</div></div>@endforeach</div>
<div class="about__div-7"><a class="about__a" href="{{ $c['a1'] ?? '' }}">{{ $c['t5'] ?? '' }}<span data-arrow="">→</span></a></div></div>
<div class="about__div-8 nv-reveal" data-reveal="">
<div class="about__div-9"><img alt="{{ $c['a3'] ?? '' }}" class="about__img" src="{{ $c['a2'] ?? '' }}"/></div>
<div class="about__div-10"><div class="about__div-11"><img alt="{{ $c['a5'] ?? '' }}" class="about__img" src="{{ $c['a4'] ?? '' }}"/></div><div class="about__div-12"><div class="about__div-13">★★★★★</div><div class="about__div-14">{{ $c['t6'] ?? '' }}</div><div class="about__div-15">{{ $c['t7'] ?? '' }}</div></div></div>
</div>
</div></section>
