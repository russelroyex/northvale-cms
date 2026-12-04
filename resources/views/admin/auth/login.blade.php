<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Sign in · NorthVale Partners</title>
@vite(['resources/css/admin.css'])
</head>
<body class="h-full">
<div class="min-h-full grid lg:grid-cols-[1.05fr_1fr]">
  <div class="relative hidden lg:flex flex-col justify-between p-12 text-paper overflow-hidden"
       style="background: radial-gradient(90% 70% at 10% 0%, #22406A 0%, rgba(27,49,80,0) 60%), linear-gradient(160deg, #1B3150 0%, #0B1320 70%);">
    <div class="absolute inset-0 opacity-[.07]" style="background-image: linear-gradient(#F2F0EA 1px, transparent 1px), linear-gradient(90deg, #F2F0EA 1px, transparent 1px); background-size: 64px 64px;"></div>
    <x-admin.logo dark class="h-10 relative"/>
    <div class="relative max-w-md">
      <div class="font-mono text-[11px] tracking-[.2em] text-gold-light/80 uppercase mb-5">Content management</div>
      <h1 class="text-[44px] leading-[1.05] font-semibold tracking-tight">Shape what the world sees<br><span class="font-serif italic font-light text-gold-light">of NorthVale.</span></h1>
      <p class="mt-6 text-[15px] text-paper/70 leading-relaxed">Pages, articles, enquiries and design — in one place, without touching code.</p>
    </div>
    <div class="relative font-mono text-[11px] tracking-[.14em] text-paper/45 uppercase">© {{ date('Y') }} NorthVale Partners</div>
  </div>
  <div class="flex items-center justify-center p-6 sm:p-12 bg-canvas">
    <div class="w-full max-w-sm">
      <x-admin.logo class="h-9 lg:hidden mb-10"/>
      <h2 class="text-2xl font-semibold tracking-tight">Sign in</h2>
      <p class="text-sm text-muted mt-1.5 mb-8">Use your NorthVale admin account.</p>
      @if(\App\Support\Demo::enabled())
      <div class="mb-8 rounded-xl p-4" style="background:#FBF4E6;border:1px solid #EBD9B4">
        <div class="text-sm font-semibold text-ink">Demo account</div>
        <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
          <dt class="text-muted">Email</dt><dd class="font-medium text-ink break-all">{{ config('cms.demo.email') }}</dd>
          <dt class="text-muted">Password</dt><dd class="font-medium text-ink">{{ config('cms.demo.password') }}</dd>
        </dl>
        <form method="POST" action="{{ route('admin.login.attempt') }}" class="mt-3">
          @csrf
          <input type="hidden" name="email" value="{{ config('cms.demo.email') }}">
          <input type="hidden" name="password" value="{{ config('cms.demo.password') }}">
          <button class="btn btn-gold w-full h-10">Sign in to the demo</button>
        </form>
      </div>
      @endif
      <form method="POST" action="{{ route('admin.login.attempt') }}" class="space-y-5">
        @csrf
        <div>
          <label class="label" for="email">Email</label>
          <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required autofocus class="input @error('email') input-error @enderror">
          @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
          <label class="label" for="password">Password</label>
          <input id="password" name="password" type="password" autocomplete="current-password" required class="input">
        </div>
        <label class="flex items-center gap-2 text-sm text-muted"><input type="checkbox" name="remember" value="1" class="checkbox"> Keep me signed in</label>
        <button class="btn btn-primary w-full h-11 text-[15px]">Sign in</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
