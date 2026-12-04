<section class="contact-section" data-r="r7cb49b8" data-screen-label="Contact" id="contact" style="min-height: 100vh;">
<div class="contact__div" data-par="0.25" style="transform: translate3d(0px, 112.5px, 0px);"><img alt="{{ $c['a2'] ?? '' }}" class="contact__img" src="{{ $c['a1'] ?? '' }}"/></div>
<div class="contact__div-2"></div>
<div class="container contact__div-3" data-r="rdfa6d9e" style="grid-template-columns: minmax(0px, 1.3fr) minmax(0px, 0.7fr);">
<div class="nv-reveal" data-reveal="">
<div class="contact__div-4"><span class="contact__span"></span>{{ $c['t1'] ?? '' }}</div>
<h2 class="contact__h2">{{ $c['t2'] ?? '' }} <span class="contact__span-2">{{ $c['t3'] ?? '' }}</span></h2>
<div class="contact__div-5">
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<a class="contact__a" href="{{ $g1['a1'] ?? '' }}"><span class="contact__span-3">{{ $g1['t1'] ?? '' }}</span><span class="contact__span-4">{{ $g1['t2'] ?? '' }}</span></a>@endforeach
</div>
</div>
<div class="contact__div-6 nv-reveal" data-reveal="" style="--nv-d: 0.08s;">
<form class="contact__form" novalidate="">
<div class="contact__div-10">{{ $c['t4'] ?? '' }}</div>
@foreach(($c['g2'] ?? []) as $g1)@if(!$loop->first)
@endif<label class="contact__label">
<span class="contact__span-5" style="color: rgb(77, 88, 102);">{{ $g1['t1'] ?? '' }}</span>
<input class="contact__input" placeholder="{{ $g1['a1'] ?? '' }}" style="border-bottom: 1.5px solid rgb(181, 190, 202);" type="{{ $g1['v1'] ?? '' }}" value=""/>
<span class="contact__span-6"></span>
</label>@endforeach
<label class="contact__label-2">
<span class="contact__span-5" style="color: rgb(77, 88, 102);">{{ $c['t5'] ?? '' }}</span>
<textarea class="contact__textarea" placeholder="{{ $c['a3'] ?? '' }}" rows="3" style="border-bottom: 1.5px solid rgb(181, 190, 202);"></textarea>
<span class="contact__span-6"></span>
</label>
<button class="contact__button-2" style="opacity: 1;" type="submit">{{ $c['t6'] ?? '' }}<span class="contact__span-7"><span data-arrow="">→</span></span></button>
</form>
</div>
</div></section>
