<section class="results-section" data-screen-label="Results" id="numbers">
<div class="results__div">
<div class="results__div-2 nv-reveal" data-reveal="" style="--nv-d: 0.24s;">
<div class="results__div-3"></div>
<div class="results__div-4">
<div><span class="results__span"><span class="results__span-2"></span>{{ $c['t1'] ?? '' }}</span><h2 class="results__h2">{{ $c['t2'] ?? '' }} <span class="results__span-3">{{ $c['t3'] ?? '' }}</span></h2><p class="results__p">{{ $c['t4'] ?? '' }}</p></div>
<div class="results__div-5">@foreach(($c['g1'] ?? []) as $g1)<div class="results__div-6"><span class="results__span-4"><span class="{{ $g1['v1'] ?? '' }}"></span></span><div class="results__div-7">{{ $g1['t1'] ?? '' }}</div><div class="results__div-8">{{ $g1['t2'] ?? '' }}</div></div>@endforeach</div>
</div>
</div>
</div></section>
