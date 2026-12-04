<footer class="footer-section">
<div class="footer__div"><div class="footer__div-2">{{ $c['t1'] ?? '' }}</div></div>
<div class="container footer__div-3">
<div data-r="ra14e664" style="grid-column: span 2;">
<a href="/" class="nv-home-link" aria-label="{{ $brand['name'] ?? 'Home' }}" style="display:contents;color:inherit;text-decoration:none"><div class="footer__div-4">@if(!empty($brand['logo_footer']))<img src="{{ $brand['logo_footer'] }}" alt="{{ $brand['name'] ?? '' }}" class="footer__svg nv-logo-img">@else<svg aria-hidden="true" class="footer__svg" viewbox="0 0 100 100"><defs><lineargradient id="nvLogoF" x1="0" x2="1" y1="0" y2="1"><stop offset="0" stop-color="#F2CF7A"></stop><stop offset="1" stop-color="#C8902F"></stop></lineargradient></defs><path d="M77 7 H7 V93 H93 V25" fill="none" stroke="currentColor" stroke-width="6"></path><rect fill="url(#nvLogoF)" height="14" width="14" x="82" y="3"></rect><rect fill="currentColor" height="56" width="15" x="23" y="24"></rect><rect fill="currentColor" height="56" width="15" x="62" y="24"></rect><polygon fill="url(#nvLogoF)" points="23,24 40,24 77,72 77,80 60,80 23,32"></polygon></svg>@endif<span class="footer__span">{{ $c['t2'] ?? '' }}</span></div></a>
<p class="footer__p">{{ $c['t3'] ?? '' }}</p>
<form class="footer__form" novalidate="" style="border-bottom: 1.5px solid rgba(242, 240, 234, 0.3);">
<input class="footer__input" placeholder="{{ $c['a1'] ?? '' }}" type="email" value=""/>
<button class="footer__button" type="submit">{{ $c['t4'] ?? '' }} <span data-arrow="">→</span></button>
</form>
</div>
@foreach(($c['g1'] ?? []) as $g1)@if(!$loop->first)
@endif<div class="footer__div-6">
<span class="footer__span-2">{{ $g1['t1'] ?? '' }}</span>
@foreach(($g1['g1'] ?? []) as $g2)<a class="footer__a" href="{{ $g2['a1'] ?? '' }}">{{ $g2['t1'] ?? '' }}</a>@endforeach
</div>@endforeach
</div>
<div class="footer__div-7">
<span>{{ $c['t5'] ?? '' }}</span>
<div class="footer__div-8">@foreach(($c['g2'] ?? []) as $g1)<a class="footer__a-2" href="{{ $g1['a1'] ?? '' }}">{{ $g1['t1'] ?? '' }}</a>@endforeach</div>
</div></footer>
