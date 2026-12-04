<section class="newsletter-section" data-screen-label="Newsletter" id="newsletter">
<div class="container newsletter__div">
<div><div class="newsletter__div-2"><span class="newsletter__span"></span>{{ $c['t1'] ?? '' }}</div><h2 class="newsletter__h2">{{ $c['t2'] ?? '' }} <span class="newsletter__span-2">{{ $c['t3'] ?? '' }}</span></h2></div>
<div>
<form class="newsletter__form" novalidate="">
<input class="newsletter__input" placeholder="{{ $c['a1'] ?? '' }}" style="border-bottom: 1.5px solid rgba(242, 240, 234, 0.4);" type="email" value=""/>
<button class="newsletter__button" type="submit">{{ $c['t4'] ?? '' }} <span data-arrow="">→</span></button>
</form>
<p class="newsletter__p">{{ $c['t5'] ?? '' }}</p>
</div>
</div></section>
