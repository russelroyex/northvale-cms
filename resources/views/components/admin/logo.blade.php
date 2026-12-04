@props(['dark' => false, 'class' => 'h-8'])
{{-- NorthVale Partners mark (from the supplied logo) --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
  <svg viewBox="0 0 100 100" class="{{ $class }} w-auto shrink-0" aria-hidden="true"><defs><linearGradient id="nvAdminLogo{{ $dark ? 'd' : 'l' }}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#F2CF7A"/><stop offset="1" stop-color="#C8902F"/></linearGradient></defs><path d="M77 7 H7 V93 H93 V25" fill="none" stroke="{{ $dark ? '#F2F0EA' : '#0B1320' }}" stroke-width="6"/><rect x="82" y="3" width="14" height="14" fill="url(#nvAdminLogo{{ $dark ? 'd' : 'l' }})"/><rect x="23" y="24" width="15" height="56" fill="{{ $dark ? '#F2F0EA' : '#0B1320' }}"/><rect x="62" y="24" width="15" height="56" fill="{{ $dark ? '#F2F0EA' : '#0B1320' }}"/><polygon points="23,24 40,24 77,72 77,80 60,80 23,32" fill="url(#nvAdminLogo{{ $dark ? 'd' : 'l' }})"/></svg>
  <span class="leading-none">
    <span class="block text-[17px] font-bold tracking-tight {{ $dark ? 'text-paper' : 'text-ink' }}">Northvale</span>
    <span class="block mt-1 text-[8.5px] font-semibold tracking-[.42em] text-gold">PARTNERS</span>
  </span>
</span>
