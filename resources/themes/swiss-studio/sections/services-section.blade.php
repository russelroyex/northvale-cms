<section class="services-section" data-screen-label="Services" id="services">
<div class="services__div">
<div class="services__div-2 nv-reveal" data-reveal=""><span class="services__span"><span class="services__span-2"></span>{{ $c['t1'] ?? '' }}</span><h2 class="services__h2">{{ $c['t2'] ?? '' }} <span class="services__span-3">{{ $c['t3'] ?? '' }}</span></h2></div>
<div class="services__div-3" data-r="rdfa6d9e" style="grid-template-columns: repeat(3, minmax(0px, 1fr));">@foreach(($c['g1'] ?? []) as $g1)<a class="services__a nv-reveal" data-reveal="" href="{{ $g1['a1'] ?? '' }}" @if(isset($g1['v1']))style="{{ $g1['v1'] }}"@endif><span class="services__span-4"><span class="{{ $g1['v2'] ?? '' }}"></span></span><div class="services__div-4">{{ $g1['t1'] ?? '' }}</div><p class="services__p">{{ $g1['t2'] ?? '' }}</p><span class="services__span-6">{{ $g1['t3'] ?? '' }} <span data-arrow="">→</span></span></a>@endforeach</div>
</div></section>
