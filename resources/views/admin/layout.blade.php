<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ isset($title) ? $title . ' · ' : '' }}NorthVale Partners Admin</title>
<link rel="icon" type="image/svg+xml" href="{{ setting('site.favicon') ?: '/themes/' . app(\App\Cms\ThemeRegistry::class)->activeSlug() . '/favicon.svg' }}">
<link rel="preload" href="/admin-assets/fonts/schibsted-grotesk-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
@vite(['resources/css/admin.css', 'resources/js/admin/app.js'])
@livewireStyles
</head>
@php
    $u = auth()->user();
    $newLeads = \App\Models\Lead::where('status', 'new')->count();
    $newSubscribers = \App\Models\NewsletterSubscriber::where('status', 'subscribed')->where('created_at', '>=', now()->subDays(7))->count();
    $r = request()->route()?->getName() ?? '';
    $mod = request()->route('module');
    $nav = [
        ['Overview', [
            ['Dashboard', 'layout-dashboard', 'admin.dashboard', [], str_starts_with($r, 'admin.dashboard')],
        ]],
        ['Work', [
            ['Leads', 'inbox', 'admin.leads', [], str_starts_with($r, 'admin.leads'), $newLeads],
            ['Subscribers', 'mail', 'admin.subscribers', [], str_starts_with($r, 'admin.subscribers'), $newSubscribers],
            ['Blog', 'newspaper', 'admin.blog', [], str_starts_with($r, 'admin.blog')],
        ]],
        ['Content', [
            ['Pages & SEO', 'file-text', 'admin.pages', [], str_starts_with($r, 'admin.pages')],
            ['Content blocks', 'boxes', 'admin.modules', ['module' => 'services'], $r === 'admin.modules'],
            ['FAQ', 'help-circle', 'admin.faq', [], $r === 'admin.faq'],
            ['Media', 'image', 'admin.media', [], $r === 'admin.media'],
        ]],
        ['Analysis', [
            ['Visitor analytics', 'bar-chart-3', 'admin.analytics', [], $r === 'admin.analytics'],
        ]],
        ['Design', [
            ['Themes', 'palette', 'admin.themes', [], $r === 'admin.themes'],
            ['Homepage builder', 'layers', 'admin.homepage', [], $r === 'admin.homepage'],
        ]],
        ['Settings', [
            ['Header & Footer', 'panels-top-left', 'admin.header-footer', [], $r === 'admin.header-footer'],
            ['Global settings', 'settings', 'admin.settings', [], $r === 'admin.settings', null, true],
            ['Email templates', 'mail', 'admin.email-templates', [], $r === 'admin.email-templates', null, true],
            ['Users', 'users', 'admin.users', [], $r === 'admin.users', null, true],
            ['Account', 'user', 'admin.account', [], $r === 'admin.account'],
        ]],
    ];
@endphp
<body class="h-full" x-data="{ sidebar: false }">
<div class="min-h-full lg:pl-[264px]">
  {{-- Sidebar --}}
  <div x-show="sidebar" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-ink/50 lg:hidden" @click="sidebar = false"></div>
  <aside class="fixed inset-y-0 left-0 z-50 w-[264px] flex flex-col bg-ink text-paper transition-transform lg:translate-x-0"
         :class="sidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
         style="background-image: radial-gradient(120% 60% at 0% 0%, rgba(27,49,80,.75) 0%, rgba(11,19,32,0) 60%), linear-gradient(180deg, #0B1320 0%, #0E1828 100%);">
    <div class="h-[72px] flex items-center px-6 border-b border-white/[.07]">
      <a href="{{ route('admin.dashboard') }}" wire:navigate><x-admin.logo dark class="h-8"/></a>
    </div>
    <nav class="flex-1 overflow-y-auto px-3 pb-6 [scrollbar-width:thin]">
      @foreach($nav as [$group, $items])
        @php $items = array_filter($items, fn ($i) => empty($i[6]) || $u?->isAdmin()); @endphp
        @if($items)
        <div class="nav-group">{{ $group }}</div>
        @foreach($items as $i)
          <a href="{{ route($i[2], $i[3]) }}" wire:navigate class="nav-item {{ $i[4] ? 'nav-item-active' : '' }}">
            <x-admin.icon :name="$i[1]"/><span class="flex-1 truncate">{{ $i[0] }}</span>
            @if(!empty($i[5]))<span class="min-w-5 h-5 px-1.5 rounded-full bg-gold text-ink text-[11px] font-semibold grid place-items-center">{{ $i[5] }}</span>@endif
          </a>
        @endforeach
        @endif
      @endforeach
    </nav>
    <div class="p-3 border-t border-white/[.07]">
      <div class="flex items-center gap-3 px-2 py-2">
        <div class="size-9 rounded-full bg-gold/20 text-gold-light grid place-items-center text-[13px] font-semibold">{{ $u?->initials() }}</div>
        <div class="min-w-0 flex-1">
          <div class="text-sm font-medium text-paper truncate">{{ $u?->name }}</div>
          <div class="text-[11px] text-[#8C95A3] truncate">{{ \App\Models\User::ROLES[$u?->role] ?? ($u?->isDemo() ? 'Demo account' : '') }}</div>
        </div>
        <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="p-2 rounded-lg text-[#C9D0DA] hover:text-white hover:bg-white/5" title="Sign out" aria-label="Sign out"><x-admin.icon name="log-out" class="size-4"/></button></form>
      </div>
    </div>
  </aside>

  {{-- Top bar --}}
  <header class="sticky top-0 z-30 h-16 flex items-center gap-3 px-4 sm:px-6 lg:px-8 bg-canvas/85 backdrop-blur border-b border-line">
    <button class="lg:hidden btn btn-ghost btn-icon" @click="sidebar = true" aria-label="Open menu"><x-admin.icon name="menu" class="size-5"/></button>
    <div class="flex-1 min-w-0 text-sm text-muted truncate">{{ $title ?? '' }}</div>
    <a href="{{ url('/') }}" target="_blank" class="btn btn-secondary btn-sm"><x-admin.icon name="external-link"/><span class="hidden sm:inline">View site</span></a>
  </header>

  @if(\App\Support\Demo::active($u))
  <div class="px-4 sm:px-6 lg:px-8 py-2.5 text-[13px] border-b" style="background:#FBF4E6;border-color:#EBD9B4;color:#5A4318">
    <strong class="font-semibold">Demo</strong> — try anything: edit pages, articles, content blocks and themes. Everything is restored every {{ config('cms.demo.reset_minutes') }} minutes (next at {{ \App\Support\Demo::nextReset()->format('H:i') }}). Settings, users, exports and uploads are view-only; contact details are masked.
  </div>
  @endif
  <main class="px-4 sm:px-6 lg:px-8 py-7 max-w-[1440px]">
    {{ $slot }}
  </main>
</div>

{{-- Toasts: $this->dispatch('toast', message: '…', type: 'success'|'error') --}}
<div x-data="{ items: [], add(e) { const id = Date.now() + Math.random(); this.items.push({ id, ...e.detail }); setTimeout(() => this.items = this.items.filter(i => i.id !== id), e.detail.type === 'error' ? 7000 : 3500); } }"
     @toast.window="add($event)" class="fixed bottom-5 right-5 z-[60] flex flex-col gap-2 w-[min(92vw,380px)]" aria-live="polite">
  <template x-for="t in items" :key="t.id">
    <div x-transition class="card shadow-[var(--shadow-pop)] px-4 py-3 flex items-start gap-3">
      <span class="mt-0.5 size-2 rounded-full shrink-0" :class="t.type === 'error' ? 'bg-danger' : (t.type === 'warning' ? 'bg-warning' : 'bg-success')"></span>
      <div class="text-sm text-ink" x-text="t.message"></div>
    </div>
  </template>
</div>
@if(session('toast'))<div x-data x-init="$dispatch('toast', { message: @js(session('toast')), type: 'success' })"></div>@endif
@if(session('toast_error'))<div x-data x-init="$dispatch('toast', { message: @js(session('toast_error')), type: 'error' })"></div>@endif

<livewire:admin.media-picker />
@livewireScripts
</body>
</html>
