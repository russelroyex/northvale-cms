<section class="article-header-section" data-screen-label="Article header" id="top">
<div class="container article-header__div"><span class="article-header__span"></span><span class="article-header__span"></span><span class="article-header__span"></span><span class="article-header__span-2"></span></div>
<div class="article-header__div-2"></div>
<div class="article-header__div-3">
<div class="article-header__div-4"><a class="article-header__a" href="{{ $c['a1'] ?? '' }}">{{ $c['t1'] ?? '' }}</a><span class="article-header__span-3"></span><a class="article-header__a" href="{{ $c['a2'] ?? '' }}">{{ $c['t2'] ?? '' }}</a><span class="article-header__span-3"></span><span class="article-header__span-4">{{ $c['t3'] ?? '' }}</span></div>
<h1 class="article-header__h1">
<span class="article-header__span-5"><span class="article-header__span-6" style="transform: none;">{{ $c['t4'] ?? '' }}</span></span>
<span class="article-header__span-7"><span class="article-header__span-8" style="transform: none;">{{ $c['t5'] ?? '' }}</span></span>
</h1>
<p class="article-header__p" style="opacity: 1;">{{ $c['t6'] ?? '' }}</p>
<div class="article-header__div-5" style="opacity: 1;">
<div class="article-header__div-6"><img alt="{{ $c['a4'] ?? '' }}" class="article-header__img" src="{{ $c['a3'] ?? '' }}"/><div><div class="article-header__div-7">{{ $c['t7'] ?? '' }}</div><div class="article-header__div-8">{{ $c['t8'] ?? '' }}</div></div></div>
<div class="article-header__div-9">@foreach(($c['g1'] ?? []) as $g1)<a aria-label="{{ $g1['v1'] ?? '' }}" class="article-header__a-2" href="#"><span class="{{ $g1['v2'] ?? '' }}"></span></a>@endforeach</div>
</div>
</div></section>
