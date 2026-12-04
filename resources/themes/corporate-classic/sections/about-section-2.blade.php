<section class="about-section-2" data-screen-label="About" id="about">
<div class="container">
<div class="about__div" data-r="rdfa6d9e" style="grid-template-columns: minmax(0px, 1.3fr) minmax(0px, 0.7fr);">
<div class="nv-reveal" data-reveal="">
<div class="about__div-2"><span class="about__span"></span>{{ $c['t1'] ?? '' }}</div>
<h2 class="about__h2">{{ $c['t2'] ?? '' }} <span class="about__span-2">{{ $c['t3'] ?? '' }}</span></h2>
</div>
<div class="about__div-3 nv-reveal" data-reveal="" style="--nv-d: 0.08s;">
<p class="about__p">{{ $c['t4'] ?? '' }}</p>
<div class="about__div-4">
<img alt="{{ $c['a2'] ?? '' }}" class="about__img" src="{{ $c['a1'] ?? '' }}"/>
<div><div class="about__div-5">{{ $c['t5'] ?? '' }}</div><div class="about__div-6">{{ $c['t6'] ?? '' }}</div></div>
</div>
</div>
</div>
</div>
<div class="about__div-19">
<div class="about__div-8" data-expand="" data-r="re4393f6" style="height: 78vh; clip-path: inset(0px 0%);">
<div class="about__div-9" data-par="0.12" style="transform: translate3d(0px, 54px, 0px);"><img alt="{{ $c['a4'] ?? '' }}" class="about__img-2" src="{{ $c['a3'] ?? '' }}"/></div>
<div class="about__div-10"></div>
<div class="about__div-11">
<div class="about__div-12">
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<div class="about__div-13">
<div class="about__div-14">{{ $g1['t1'] ?? '' }}</div>
<div class="about__div-15">{{ $g1['t2'] ?? '' }}</div>
</div>@endforeach
</div>
<div class="about__div-16">{{ $c['t7'] ?? '' }}</div>
</div>
</div>
</div>
<div class="about__div-20">
@foreach(($c['g2'] ?? []) as $g1)@if(!$loop->first)
@endif<div class="about__div-18 nv-reveal" data-reveal="" @if(isset($g1['v1']))style="{{ $g1['v1'] }}"@endif>
<span class="about__span-3">{{ $g1['t1'] ?? '' }}</span>
<span class="about__span-4">{{ $g1['t2'] ?? '' }}</span>
<span class="about__span-5">{{ $g1['t3'] ?? '' }}</span>
</div>@endforeach
</div></section>
