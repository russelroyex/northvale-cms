{{-- Demo mode only: switch design, go back to the overview or open the admin. Self-contained (no theme CSS). --}}
@php
  $reg = app(\App\Cms\ThemeRegistry::class);
  $all = $reg->available();
  $cur = $reg->current();
  $ar = ($lang ?? 'en') === 'ar';
  $path = trim(preg_replace('#^ar(/|$)#', '', trim(request()->path(), '/')), '/');
  $base = ($ar ? '/ar' : '') . ($path !== '' ? '/' . $path : ($ar ? '' : '/'));
@endphp
<div id="nv-demo" dir="ltr" lang="en">
<style>
#nv-demo{position:fixed;left:16px;bottom:16px;z-index:2147483000;font:500 14px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#1B2433}
#nv-demo button,#nv-demo a{font:inherit}
#nv-demo .t{display:inline-flex;align-items:center;gap:8px;height:40px;padding:0 14px 0 12px;border-radius:999px;border:0;background:#13243C;color:#fff;cursor:pointer;box-shadow:0 8px 24px -6px rgba(19,36,60,.45)}
#nv-demo .t i{width:9px;height:9px;border-radius:2px;background:#D4A24C;display:block}
#nv-demo .p{position:absolute;left:0;bottom:50px;width:264px;padding:8px;border-radius:12px;background:#fff;border:1px solid #D8DEE7;box-shadow:0 18px 48px -12px rgba(19,36,60,.35)}
#nv-demo .p[hidden]{display:none}
#nv-demo .h{padding:8px 10px 6px;color:#5E6A7B;font-size:12.5px}
#nv-demo .p a{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 10px;border-radius:8px;color:#1B2433;text-decoration:none}
#nv-demo .p a:hover,#nv-demo .p a:focus-visible{background:#EEF1F5;outline:none}
#nv-demo .p a[aria-current] {font-weight:700;color:#13243C}
#nv-demo .p a[aria-current]::after{content:"";width:8px;height:8px;border-radius:2px;background:#D4A24C}
#nv-demo hr{border:0;border-top:1px solid #D8DEE7;margin:6px 4px}
@media print{#nv-demo{display:none}}
</style>
<div class="p" id="nv-demo-p" hidden>
  <div class="h">Design</div>
  @foreach($reg->installed() as $slug)
    <a href="{{ $base }}?theme={{ $slug }}" @if($slug === $cur) aria-current="true" @endif>{{ $all[$slug]['name'] ?? $slug }}</a>
  @endforeach
  <hr>
  <a href="/landing">All designs</a>
  <a href="{{ route('admin.login') }}" target="_blank" rel="noopener">Admin panel (new tab)</a>
</div>
<button class="t" type="button" aria-expanded="false" aria-controls="nv-demo-p"><i></i>Demo · {{ $all[$cur]['name'] ?? $cur }}</button>
<script>
(function(){var r=document.getElementById('nv-demo'),b=r.querySelector('.t'),p=document.getElementById('nv-demo-p');
b.addEventListener('click',function(){var o=p.hidden;p.hidden=!o;b.setAttribute('aria-expanded',o?'true':'false')});
document.addEventListener('click',function(e){if(!r.contains(e.target)&&!p.hidden){p.hidden=true;b.setAttribute('aria-expanded','false')}});
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!p.hidden){p.hidden=true;b.setAttribute('aria-expanded','false');b.focus()}});})();
</script>
</div>
