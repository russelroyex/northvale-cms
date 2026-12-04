@php $ts = $themeSettings ?? []; $rules = []; @endphp
@if(isset($ts['dark_toggle']) && !$ts['dark_toggle'])@php $rules[] = 'header button[aria-label="Toggle dark mode"]{display:none!important}'; @endphp @endif
@if(isset($ts['lang_toggle']) && !$ts['lang_toggle'])@php $rules[] = 'header button[aria-label*="anguage"]{display:none!important}'; @endphp @endif
@php $rules[] = '.nv-logo-img{object-fit:contain}'; @endphp
<style>{!! implode("\n", $rules) !!}</style>
