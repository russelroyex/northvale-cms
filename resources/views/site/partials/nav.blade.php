{{-- Desktop navigation. Markup mirrors the source theme so its CSS applies unchanged. --}}
@php
    $path = '/' . ltrim(request()->path(), '/');
    $isActive = function ($url) use ($path) {
        $u = '/' . ltrim(parse_url($url, PHP_URL_PATH) ?? '', '/');
        return $u === '/' ? $path === '/' : ($path === $u || str_starts_with($path, rtrim($u, '/') . '/'));
    };
    $ac = $themeSettings['nav_active'] ?? '#D4A24C';
@endphp
<nav class="nav__nav nv-desk-nav">@foreach($menu as $item)@php $active = $isActive($item['url']) || collect($item['children'])->contains(fn ($c) => $isActive($c['url'])); @endphp<div class="nav__div"><a href="{{ $item['url'] }}" style="opacity:{{ $active ? '1' : '0.8' }};color:{{ $active ? $ac : 'inherit' }}" class="nav__a"@if($item['new_tab']) target="_blank" rel="noopener"@endif>{{ $item['label'] }}<span class="nav__span">{{ count($item['children']) ? '▾' : '' }}</span></a>@if(count($item['children']))<div class="nav__div-2 nv-drop"><div class="nav__div-3">@foreach($item['children'] as $child)@php $ca = $isActive($child['url']); @endphp<a href="{{ $child['url'] }}" style="background:{{ $ca ? '#F3F4F6' : 'transparent' }};font-weight:{{ $ca ? '700' : '500' }}" class="nav__a-2"@if($child['new_tab']) target="_blank" rel="noopener"@endif><span class="nav__span-3"><span>{{ $child['label'] }}</span><span class="nav__span-4">{{ $child['sub'] }}</span></span><span style="background:{{ $ca ? 'var(--ac, #D4A24C)' : 'transparent' }}" class="nav__span-5"></span></a>@endforeach</div></div>@endif</div>@endforeach</nav>
