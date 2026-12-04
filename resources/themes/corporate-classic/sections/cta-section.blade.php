<section class="cta-section" data-screen-label="CTA" id="cta">
<div class="cta__div"></div>
<div class="cta__div-2"><div class="cta__div-3"><span class="cta__span"></span></div></div>
<div class="container cta__div-4">
<div class="nv-reveal" data-reveal="" @if(isset($c['v1']))style="{{ $c['v1'] }}"@endif>
<div class="cta__div-5"><span class="cta__span-2"></span>{{ $c['t1'] ?? '' }}</div>
<h2 class="cta__h2">{{ $c['t2'] ?? '' }} <span class="cta__span-3">{{ $c['t3'] ?? '' }}</span></h2>
</div>
<div class="cta__div-6">
<a class="cta__a" href="{{ $c['a1'] ?? '' }}">{{ $c['t4'] ?? '' }} <span class="cta__span-4"><span data-arrow="">→</span></span></a>
<a class="cta__a-2" href="{{ $c['a2'] ?? '' }}">{{ $c['t5'] ?? '' }}</a>
</div>
</div></section>
