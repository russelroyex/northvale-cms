<section class="contact-form-section" data-screen-label="Contact form" id="contact">
<div class="container contact-form__div" data-r="rdfa6d9e" style="grid-template-columns: minmax(0px, 0.8fr) minmax(0px, 1.2fr);">
<div class="contact-form__div-2 nv-reveal" data-reveal="" style="position:sticky">
<div>
<div class="contact-form__div-3"><span class="contact-form__span"></span>{{ $c['t1'] ?? '' }}</div>
<h2 class="contact-form__h2">{{ $c['t2'] ?? '' }} <span class="contact-form__span-2">{{ $c['t3'] ?? '' }}</span></h2>
<p class="contact-form__p">{{ $c['t4'] ?? '' }}</p>
</div>
<div class="contact-form__div-4">
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<a class="contact-form__a" href="{{ $g1['a1'] ?? '' }}">
<span class="contact-form__span-3"><span class="contact-form__span-4" style="{{ $g1['v1'] ?? '' }}"></span></span>
<span class="contact-form__span-5"><span class="contact-form__span-6">{{ $g1['t1'] ?? '' }}</span><span class="contact-form__span-7">{{ $g1['t2'] ?? '' }}</span></span>
<span class="contact-form__span-8"><span data-arrow="">↗</span></span>
</a>@endforeach
</div>
<div class="contact-form__div-5">
<div><div class="contact-form__div-6">{{ $c['t5'] ?? '' }}</div><div class="contact-form__div-7">{{ $c['t6'] ?? '' }}</div></div>
<div class="contact-form__div-8"><img alt="{{ $c['a2'] ?? '' }}" class="contact-form__img" src="{{ $c['a1'] ?? '' }}"/>@foreach(($c['g2'] ?? []) as $g1)<img alt="{{ $g1['a2'] ?? '' }}" class="contact-form__img-2" src="{{ $g1['a1'] ?? '' }}"/>@endforeach</div>
</div>
</div>
<div class="contact-form__div-9 nv-reveal" data-reveal="" style="--nv-d: 0.08s;">
<form class="contact-form__form" novalidate="">
<div class="contact-form__div-13">
<span class="contact-form__span-10">{{ $c['t7'] ?? '' }}</span>
<span class="contact-form__span-11">{{ $c['t8'] ?? '' }}</span>
</div>
<div class="contact-form__div-14"><span class="contact-form__span-12">{{ $c['t9'] ?? '' }}</span><div class="contact-form__div-15">@foreach(($c['g3'] ?? []) as $g1)<button class="contact-form__button-2" style="{{ $g1['v1'] ?? '' }}" type="button"><span class="contact-form__span-13" style="{{ $g1['v2'] ?? '' }}"></span>{{ $g1['t1'] ?? '' }}</button>@endforeach</div></div>
<div class="contact-form__div-16">
<span class="contact-form__span-14">{{ $c['t10'] ?? '' }}</span>
<div class="contact-form__div-17">
@foreach(($c['g4'] ?? []) as $g1)@if(!$loop->first)
@endif<label class="contact-form__label">
<span class="contact-form__span-15" style="color: rgb(77, 88, 102);">{{ $g1['t1'] ?? '' }}</span>
<input class="contact-form__input" placeholder="{{ $g1['a1'] ?? '' }}" style="border: 1px solid rgb(181, 190, 202);" type="{{ $g1['v1'] ?? '' }}" value=""/>
<span class="contact-form__span-16"></span>
</label>@endforeach
</div>
</div>
<div class="contact-form__div-14"><span class="contact-form__span-12">{{ $c['t11'] ?? '' }}</span><div class="contact-form__div-15">@foreach(($c['g5'] ?? []) as $g1)<button class="contact-form__button-2" style="{{ $g1['v1'] ?? '' }}" type="button"><span class="contact-form__span-13" style="{{ $g1['v2'] ?? '' }}"></span>{{ $g1['t1'] ?? '' }}</button>@endforeach</div></div>
<label class="contact-form__label">
<span class="contact-form__span-17" style="color: rgb(77, 88, 102);">{{ $c['t12'] ?? '' }}</span>
<textarea class="contact-form__textarea" placeholder="{{ $c['a3'] ?? '' }}" rows="5" style="border: 1px solid rgb(181, 190, 202);"></textarea>
<span class="contact-form__span-16"></span>
</label>
<div>
<button class="contact-form__button-3" type="button">
<span class="contact-form__span-18" style="border: 1.5px solid rgb(136, 146, 160); background: transparent;"></span>
<span>{{ $c['t13'] ?? '' }} <a class="contact-form__a-2" href="{{ $c['a4'] ?? '' }}">{{ $c['t14'] ?? '' }}</a>.</span>
</button>
<span class="contact-form__span-19"></span>
</div>
<div class="contact-form__div-18">
<span class="contact-form__span-20"><span class="contact-form__span-21"></span>{{ $c['t15'] ?? '' }}</span>
<button class="contact-form__button-4" style="opacity: 1;" type="submit">{{ $c['t16'] ?? '' }}<span class="contact-form__span-22"><span data-arrow="">→</span></span></button>
</div>
</form>
</div>
</div></section>
