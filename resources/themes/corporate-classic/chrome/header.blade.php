<header class="header-section" data-h="h9fd9e16" style="background: rgba(11, 19, 32, 0); border-bottom: 1px solid rgba(242, 240, 234, 0.14); color: rgb(242, 240, 234); backdrop-filter: none;"><div class="nv-navhost" style="position: absolute; left: 50%; top: 50%; width: 0px; height: 0px; z-index: 2;">@include('nv::nav', ['menu' => $menus['header'] ?? []])</div>
<div class="container header__div" data-h="hc79dbd8" style="padding: 22px clamp(20px, 3.4vw, 64px);">
<a class="header__a" data-h="h52f390e" href="{{ !empty($c['a1']) && !str_starts_with($c['a1'], '#') ? $c['a1'] : '/' }}" style="color: rgb(242, 240, 234);">
@if(!empty($brand['logo_header']))<img src="{{ $brand['logo_header'] }}" alt="{{ $brand['name'] ?? '' }}" class="header__svg nv-logo-img">@else<svg aria-hidden="true" class="header__svg" viewbox="0 0 100 100"><defs><lineargradient id="nvLogoH" x1="0" x2="1" y1="0" y2="1"><stop offset="0" stop-color="#F2CF7A"></stop><stop offset="1" stop-color="#C8902F"></stop></lineargradient></defs><path d="M77 7 H7 V93 H93 V25" fill="none" stroke="currentColor" stroke-width="6"></path><rect fill="url(#nvLogoH)" height="14" width="14" x="82" y="3"></rect><rect fill="currentColor" height="56" width="15" x="23" y="24"></rect><rect fill="currentColor" height="56" width="15" x="62" y="24"></rect><polygon fill="url(#nvLogoH)" points="23,24 40,24 77,72 77,80 60,80 23,32"></polygon></svg>@endif
<span class="header__span"><span class="header__span-2">{{ $c['t1'] ?? '' }}</span><span class="header__span-3">{{ $c['t2'] ?? '' }}</span></span>
</a>
<div class="header__div-2">
<div class="header__div-3">
<button aria-label="Language" class="header__button" data-h="h8deb438" style="border: 1px solid rgba(242, 240, 234, 0.3); color: rgb(242, 240, 234);">
<span class="header__span-4"></span>EN<span class="header__span-5" style="transform: none;">▾</span>
</button>
</div>
<button aria-label="Toggle dark mode" class="header__button-3" data-h="h8deb438" style="border: 1px solid rgba(242, 240, 234, 0.3); color: rgb(242, 240, 234);">
<span class="header__span-9" style="transform: rotate(0deg); mask: url(data:image/svg+xml,%3Csvg%20class%3D%22lucide%20lucide-moon%22%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2224%22%20height%3D%2224%22%20viewBox%3D%220%200%2024%2024%22%20fill%3D%22none%22%20stroke%3D%22currentColor%22%20stroke-width%3D%222%22%20stroke-linecap%3D%22round%22%20stroke-linejoin%3D%22round%22%3E%20%3Cpath%20d%3D%22M12%203a6%206%200%200%200%209%209%209%209%200%201%201-9-9Z%22%3E%3C%2Fpath%3E%20%3C%2Fsvg%3E) center center / contain no-repeat;"></span>
</button>
<a class="header__a-2" href="{{ $c['a2'] ?? '' }}">{{ $c['t3'] ?? '' }} <span><span data-arrow="">→</span></span></a>
</div>
</div>
</header>
