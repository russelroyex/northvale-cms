<section class="article-body-section" data-screen-label="Article body" id="article">
<div class="article-body__div" data-r="rdfa6d9e" style="grid-template-columns: 300px minmax(0px, 1fr);">
<aside class="article-body__aside" data-r="r87f490e" style="position: sticky;">
<div class="article-body__div-2">
<div class="article-body__div-3">{{ $c['t1'] ?? '' }}</div>
@foreach(($c['g1'] ?? []) as $g1)<a class="article-body__a" href="{{ $g1['a1'] ?? '' }}"><span class="article-body__span">{{ $g1['t1'] ?? '' }}</span>{{ $g1['t2'] ?? '' }}</a>@endforeach
<div class="article-body__div-4"><div class="article-body__div-5">@foreach(($c['g2'] ?? []) as $g1)<span>{{ $g1['t1'] ?? '' }}</span>@endforeach</div><div class="article-body__div-6"><div class="article-body__div-7" style="width: 0%;"></div></div></div>
</div>
<div class="article-body__div-8">
<div class="article-body__div-9">{{ $c['t2'] ?? '' }}</div>
<p class="article-body__p">{{ $c['t3'] ?? '' }}</p>
<a class="article-body__a-2" href="{{ $c['a1'] ?? '' }}">{{ $c['t4'] ?? '' }} <span data-arrow="">→</span></a>
</div>
</aside>
<article class="article-body__article">
<p class="article-body__p-2"><span class="article-body__span-2">{{ $c['t5'] ?? '' }}</span>{{ $c['t6'] ?? '' }}</p>
<h2 class="article-body__h2" id="art-1"><span class="article-body__span-3">{{ $c['t7'] ?? '' }}</span>{{ $c['t8'] ?? '' }}</h2>
@foreach(($c['g3'] ?? []) as $g1)@if(!$loop->first)
@endif<p class="article-body__p-3">{{ $g1['t1'] ?? '' }}</p>@endforeach
<blockquote class="article-body__blockquote">{{ $c['t9'] ?? '' }}<span class="article-body__span-4">{{ $c['t10'] ?? '' }}</span></blockquote>
<h2 class="article-body__h2" id="art-2"><span class="article-body__span-3">{{ $c['t11'] ?? '' }}</span>{{ $c['t12'] ?? '' }}</h2>
<p class="article-body__p-3">{{ $c['t13'] ?? '' }}</p>
<ul class="article-body__ul">
@foreach(($c['g4'] ?? []) as $g1)<li class="article-body__li"><span class="article-body__span-5"></span>{{ $g1['t1'] ?? '' }}</li>@endforeach
</ul>
<figure class="article-body__figure"><div class="article-body__div-10"><img alt="{{ $c['a3'] ?? '' }}" class="article-body__img" src="{{ $c['a2'] ?? '' }}"/></div><figcaption class="article-body__figcaption">{{ $c['t14'] ?? '' }}</figcaption></figure>
<h2 class="article-body__h2" id="art-3"><span class="article-body__span-3">{{ $c['t15'] ?? '' }}</span>{{ $c['t16'] ?? '' }}</h2>
<p class="article-body__p-3">{{ $c['t17'] ?? '' }}</p>
<div class="article-body__div-11">
@foreach(($c['g5'] ?? []) as $g1)<div class="article-body__div-12"><div class="article-body__div-13">{{ $g1['t1'] ?? '' }}</div><div class="article-body__div-14">{{ $g1['t2'] ?? '' }}</div></div>@endforeach
</div>
<h2 class="article-body__h2" id="art-4"><span class="article-body__span-3">{{ $c['t18'] ?? '' }}</span>{{ $c['t19'] ?? '' }}</h2>
@foreach(($c['g6'] ?? []) as $g1)@if(!$loop->first)
@endif<p class="article-body__p-3">{{ $g1['t1'] ?? '' }}</p>@endforeach
<div class="article-body__div-15">
@foreach(($c['g7'] ?? []) as $g1)<a class="article-body__a-3" href="{{ $g1['a1'] ?? '' }}">{{ $g1['t1'] ?? '' }}</a>@endforeach
</div>
<div class="article-body__div-16">
<img alt="{{ $c['a5'] ?? '' }}" class="article-body__img-2" src="{{ $c['a4'] ?? '' }}"/>
<div class="article-body__div-17">
<div class="article-body__div-18">{{ $c['t20'] ?? '' }}</div>
<div class="article-body__div-19">{{ $c['t21'] ?? '' }}</div>
<p class="article-body__p-4">{{ $c['t22'] ?? '' }}</p>
</div>
<a class="article-body__a-4" href="{{ $c['a6'] ?? '' }}">{{ $c['t23'] ?? '' }}</a>
</div>
<div class="article-body__div-20">
<a class="article-body__a-5" href="{{ $c['a7'] ?? '' }}"><span class="article-body__span-6"><span data-arrow="">←</span> {{ $c['t24'] ?? '' }}</span><span class="article-body__span-7">{{ $c['t25'] ?? '' }}</span></a>
<a class="article-body__a-6" href="{{ $c['a8'] ?? '' }}"><span class="article-body__span-6">{{ $c['t26'] ?? '' }} <span data-arrow="">→</span></span><span class="article-body__span-7">{{ $c['t27'] ?? '' }}</span></a>
</div>
</article>
</div></section>
