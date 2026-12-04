<section class="page-header-section" data-screen-label="Page header" id="top">
<div class="page-header__div" data-par="0.3" style="transform: translate3d(0px, 135px, 0px);"><div class="page-header__div-2"><img alt="{{ $c['a2'] ?? '' }}" class="page-header__img" src="{{ $c['a1'] ?? '' }}"/></div></div>
<div class="page-header__div-3"></div>
<div class="page-header__div-4"></div>
<div class="container page-header__div-5"><span class="page-header__span"></span><span class="page-header__span"></span><span class="page-header__span"></span><span class="page-header__span-2"></span></div>
<div class="container page-header__div-6">
<div class="page-header__div-7"><a class="page-header__a" href="{{ $c['a3'] ?? '' }}">{{ $c['t1'] ?? '' }}</a><span class="page-header__span-3"></span><span class="page-header__span-4">{{ $c['t2'] ?? '' }}</span></div>
<h1 class="page-header__h1">
<span class="page-header__span-5"><span class="page-header__span-6" style="transform: none;">{{ $c['t3'] ?? '' }}</span></span>
<span class="page-header__span-7"><span class="page-header__span-8" style="transform: none;">{{ $c['t4'] ?? '' }}</span></span>
</h1>
<div class="page-header__div-8" style="opacity: 1;">
<p class="page-header__p">{{ $c['t5'] ?? '' }}</p>
<div class="page-header__div-9">@foreach(($c['g1'] ?? []) as $g1)<a class="page-header__a-2" href="{{ $g1['a1'] ?? '' }}">{{ $g1['t1'] ?? '' }}</a>@endforeach</div>
</div>
</div></section>
