<section class="testimonials-section-2" data-screen-label="Testimonials" id="voices">
<div class="container testimonials__div" data-r="rdfa6d9e" style="grid-template-columns: minmax(0px, 0.8fr) minmax(0px, 1.2fr);">
<div class="testimonials__div-2">
<div class="testimonials__div-3">
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<img alt="{{ $g1['a2'] ?? '' }}" class="testimonials__img" loading="lazy" src="{{ $g1['a1'] ?? '' }}" style="{{ $g1['v1'] ?? '' }}"/>@endforeach
</div>
<div class="testimonials__div-4">
<div class="testimonials__div-5">★★★★★</div>
<div class="testimonials__div-6">{{ $c['t1'] ?? '' }}</div>
<div class="testimonials__div-7">{{ $c['t2'] ?? '' }}</div>
</div>
</div>
<div>
<div class="testimonials__div-8"><span class="testimonials__span"></span>{{ $c['t3'] ?? '' }}</div>
<div class="testimonials__div-9" data-r="r450d551" style="min-height: 330px;">
@foreach(($c['g2'] ?? []) as $g1)@if(!$loop->first)
@endif<figure class="testimonials__figure" style="{{ $g1['v1'] ?? '' }}">
<blockquote class="testimonials__blockquote">{{ $g1['t1'] ?? '' }}</blockquote>
<figcaption class="testimonials__figcaption"><span class="testimonials__span-2"></span><span class="testimonials__span-3">{{ $g1['t2'] ?? '' }}</span><span class="testimonials__span-4">{{ $g1['t3'] ?? '' }}</span></figcaption>
</figure>@endforeach
</div>
<div class="testimonials__div-10">
<button aria-label="Previous" class="testimonials__button"><span data-arrow="">←</span></button>
<button aria-label="Next" class="testimonials__button-2"><span data-arrow="">→</span></button>
<div class="testimonials__div-11">
<button aria-label="Quote" class="testimonials__button-3" style="width: 36px; background: var(--ink, #0B1320);"></button><button aria-label="Quote" class="testimonials__button-3" style="width: 14px; background: rgba(var(--inkrgb, 11,19,32),.25);"></button><button aria-label="Quote" class="testimonials__button-3" style="width: 14px; background: rgba(var(--inkrgb, 11,19,32),.25);"></button>
</div>
</div>
</div>
</div></section>
