<section class="services-section" data-screen-label="Services" id="services">
<div class="container">
<div class="services__div nv-reveal" data-reveal="" style="--nv-d: 0.08s;">
<div>
<div class="services__div-2"><span class="services__span"></span>{{ $c['t1'] ?? '' }}</div>
<h2 class="services__h2">{{ $c['t2'] ?? '' }} <span class="services__span-2">{{ $c['t3'] ?? '' }}</span></h2>
</div>
<p class="services__p">{{ $c['t4'] ?? '' }}</p>
</div>
<div class="services__div-3" data-r="rfd06f36" style="gap: 28px;">
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<article class="services__article" data-r="rb31da28" style="{{ $g1['v1'] ?? '' }}">
<div class="services__div-4">
<div class="services__div-5"><span style="{{ $g1['v2'] ?? '' }}">{{ $g1['t1'] ?? '' }}</span><span class="services__span-3">{{ $g1['t2'] ?? '' }}</span></div>
<div>
<h3 class="services__h3">{{ $g1['t3'] ?? '' }}</h3>
<p class="services__p-2">{{ $g1['t4'] ?? '' }}</p>
<div class="services__div-6">
@foreach(($g1['g1'] ?? []) as $g2)<div class="services__div-7"><span class="services__span-4" style="{{ $g2['v1'] ?? '' }}"></span>{{ $g2['t1'] ?? '' }}</div>@endforeach
</div>
</div>
<a class="services__a scp0" href="{{ $g1['a1'] ?? '' }}" style="{{ $g1['v3'] ?? '' }}">{{ $g1['t5'] ?? '' }} <span data-arrow="">→</span></a>
</div>
<div class="services__div-8" data-r="r60a7ea9" style="min-height: 100%;">
<img alt="{{ $g1['a3'] ?? '' }}" class="services__img" loading="lazy" src="{{ $g1['a2'] ?? '' }}"/>
<div class="services__div-9">
<div class="services__div-10">{{ $g1['t6'] ?? '' }}</div>
<div class="services__div-11">{{ $g1['t7'] ?? '' }}</div>
</div>
</div>
</article>@endforeach
</div>
</div></section>
