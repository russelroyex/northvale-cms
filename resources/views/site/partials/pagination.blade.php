{{-- Theme-neutral pagination: inherits the page's colours and fonts. --}}
@php $rtl = \App\Support\I18n\Locale::isRtl(); $newer = $rtl ? '→ ' . __('Newer') : '← ' . __('Newer'); $older = $rtl ? __('Older') . ' ←' : __('Older') . ' →'; @endphp
<nav class="container nv-pager" aria-label="Pagination" style="display:flex;justify-content:center;align-items:center;gap:8px;padding:8px clamp(20px,3.4vw,64px) 72px;font-size:14px;letter-spacing:.04em">
  @if($pager->onFirstPage())<span style="opacity:.35;padding:10px 14px">{{ $newer }}</span>@else<a href="{{ $pager->previousPageUrl() }}" style="padding:10px 14px;color:inherit;text-decoration:none;border:1px solid currentColor;opacity:.85">{{ $newer }}</a>@endif
  @foreach($pager->getUrlRange(max(1, $pager->currentPage() - 2), min($pager->lastPage(), $pager->currentPage() + 2)) as $n => $url)
    @if($n === $pager->currentPage())<span aria-current="page" style="min-width:40px;text-align:center;padding:10px 0;background:var(--ac,#D4A24C);color:#0B1320;font-weight:600">{{ $n }}</span>@else<a href="{{ $url }}" style="min-width:40px;text-align:center;padding:10px 0;color:inherit;text-decoration:none;opacity:.75">{{ $n }}</a>@endif
  @endforeach
  @if($pager->hasMorePages())<a href="{{ $pager->nextPageUrl() }}" style="padding:10px 14px;color:inherit;text-decoration:none;border:1px solid currentColor;opacity:.85">{{ $older }}</a>@else<span style="opacity:.35;padding:10px 14px">{{ $older }}</span>@endif
</nav>
