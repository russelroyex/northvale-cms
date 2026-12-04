<section class="faq-section" data-screen-label="FAQ" id="faq">
<div class="container faq__div">
<div class="nv-reveal" data-reveal="" style="--nv-d: 0.24s;">
<div class="faq__div-2"><span class="faq__span"></span>{{ $c['t1'] ?? '' }}</div><h2 class="faq__h2">{{ $c['t2'] ?? '' }} <span class="faq__span-2">{{ $c['t3'] ?? '' }}</span></h2>
<p class="faq__p">{{ $c['t4'] ?? '' }}</p>
<a class="faq__a" href="{{ $c['a1'] ?? '' }}">{{ $c['t5'] ?? '' }} <span data-arrow="">→</span></a>
</div>
<div class="faq__div-3">
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<div class="faq__div-4">
<button class="faq__button">
<span class="faq__span-3">{{ $g1['t1'] ?? '' }}</span>
<span class="faq__span-4" style="{{ $g1['v1'] ?? '' }}">+</span>
</button>
<div class="faq__div-5" style="{{ $g1['v2'] ?? '' }}"><div class="faq__div-6"><p class="faq__p-2">{{ $g1['t2'] ?? '' }}</p></div></div>
</div>@endforeach
</div>
</div></section>
