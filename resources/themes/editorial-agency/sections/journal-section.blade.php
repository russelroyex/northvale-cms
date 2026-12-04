<section class="journal-section" data-screen-label="Journal" id="journal">
<div class="container">
<div class="journal__div nv-reveal" data-reveal="" style="--nv-d: 0.08s;"><div><div class="journal__div-2"><span class="journal__span"></span>{{ $c['t1'] ?? '' }}</div><h2 class="journal__h2">{{ $c['t2'] ?? '' }} <span class="journal__span-2">{{ $c['t3'] ?? '' }}</span></h2></div><div class="journal__div-3"><a class="journal__a" href="{{ $c['a1'] ?? '' }}">{{ $c['t4'] ?? '' }}</a></div></div>
<div class="journal__div-4">
<a class="journal__a-2 nv-reveal" data-reveal="" href="{{ $c['a2'] ?? '' }}" style="--nv-d: 0.16s;"><div class="journal__div-5"><img alt="{{ $c['a4'] ?? '' }}" class="journal__img" src="{{ $c['a3'] ?? '' }}"/></div><div class="journal__div-6"><span class="journal__span-3">{{ $c['t5'] ?? '' }}</span><span class="journal__span-4">{{ $c['t6'] ?? '' }}</span></div><div class="journal__div-7">{{ $c['t7'] ?? '' }}</div></a>
<div class="journal__div-8">@foreach(($c['g1'] ?? []) as $g1)<a class="journal__a-3 nv-reveal" data-reveal="" href="{{ $g1['a1'] ?? '' }}" @if(isset($g1['v1']))style="{{ $g1['v1'] }}"@endif><div class="journal__div-9"><img alt="{{ $g1['a3'] ?? '' }}" class="journal__img" src="{{ $g1['a2'] ?? '' }}"/></div><div><div class="journal__div-10"><b class="journal__b">{{ $g1['t1'] ?? '' }}</b> {{ $g1['t2'] ?? '' }}</div><div class="journal__div-11">{{ $g1['t3'] ?? '' }}</div></div></a>@endforeach</div>
</div>
</div></section>
