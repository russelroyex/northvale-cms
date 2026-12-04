@php
    $path = '/' . ltrim(request()->path(), '/');
    $flat = [];
    foreach ($menu as $item) {
        if (count($item['children'])) { foreach ($item['children'] as $c) { $flat[] = $c; } } else { $flat[] = $item; }
    }
@endphp
<div class="nv-mnav" aria-hidden="true"><div class="nv-mnav__inner"><button class="nv-mnav__close" aria-label="Close menu">✕</button><div class="nv-mnav__links">@foreach($flat as $l)<a href="{{ $l['url'] }}" class="{{ ('/' . ltrim(parse_url($l['url'], PHP_URL_PATH) ?? '', '/')) === $path ? 'on' : '' }}">{{ $l['label'] }}</a>@endforeach</div></div></div>
