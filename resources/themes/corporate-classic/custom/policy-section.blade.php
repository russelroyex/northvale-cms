{{-- Legal pages: the page's own text (Pages → Content → Page text) in this theme's policy design. --}}
@php
    $page = $ctx['page'] ?? null;
    $prose = app(\App\Cms\Prose::class);
    $secs = $page && $page->body ? array_values(array_filter($prose->sections($page->body), fn ($s) => $s['title'] !== null)) : [];
    $map = ['p' => 'policy__p-2', 'ul' => 'policy__div-10', 'ol' => 'policy__div-10', 'ul_tag' => 'div', 'li_tag' => 'div', 'li' => 'policy__div-11',
        'li_prefix' => '<span class="policy__span-5"></span>', 'h3' => 'policy__p-2'];
@endphp
@if(!$secs)
@include('themes::corporate-classic.sections.policy-section')
@else
<section class="policy-section" data-screen-label="Policy" id="legal">
<div class="container policy__div" data-r="rdfa6d9e" style="grid-template-columns: 320px minmax(0px, 1fr);">
<aside class="policy__aside" data-r="r87f490e" style="position: sticky;">
<div class="policy__div-2">
<div class="policy__div-3">{{ $c['t1'] ?? '' }}</div>
@foreach($secs as $i => $s)@if(!$loop->first)
@endif<a class="policy__a" href="#sec-{{ $i + 1 }}"><span class="policy__span">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>{{ $s['title'] }}</a>@endforeach
</div>
<div class="policy__div-4">
<div class="policy__div-5">{{ $c['t2'] ?? '' }}</div>
<p class="policy__p">{{ $c['t3'] ?? '' }}</p>
<a class="policy__a-2" href="{{ $c['a1'] ?? '' }}">{{ $c['t4'] ?? '' }}</a>
</div>
</aside>
<div class="policy__div-6">
<div class="policy__div-7"><span class="policy__span-2">{{ __('LAST UPDATED') }} · {{ mb_strtoupper($page->updated_at->translatedFormat('j F Y')) }}</span><span class="policy__span-3">{{ $c['t6'] ?? '' }}</span></div>
@foreach($secs as $i => $s)
@php $html = $prose->decorate($s['html'], $map)['html']; @endphp
<div class="policy__div-8" id="sec-{{ $i + 1 }}">
<div class="policy__div-9"><span class="policy__span-4">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span><h2 class="policy__h2">{{ $s['title'] }}</h2></div>
{!! $html !!}
@if(!str_contains($html, 'policy__div-10'))<div class="policy__div-10">
</div>@endif
</div>
@endforeach
<div class="policy__div-12">
@foreach(($c['g4'] ?? []) as $g1)<a class="policy__a-3" href="{{ $g1['a1'] ?? '' }}">{{ $g1['t1'] ?? '' }} <span data-arrow="">→</span></a>@endforeach
</div>
</div>
</div></section>
@endif
