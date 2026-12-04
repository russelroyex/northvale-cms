<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Live demo · {{ $siteName }}</title>
<link rel="icon" type="image/svg+xml" href="/themes/{{ $themes[0]['slug'] ?? 'corporate-classic' }}/favicon.svg">
<link rel="preload" href="/admin-assets/fonts/schibsted-grotesk-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<style>
@font-face { font-family: "Schibsted Grotesk"; font-weight: 400 900; font-display: swap; src: url("/admin-assets/fonts/schibsted-grotesk-latin-wght-normal.woff2") format("woff2-variations"); }
:root {
  --navy: #1B3150; --navy-deep: #13243C; --gold: #D4A24C; --gold-deep: #A9781F;
  --page: #FFFFFF; --stone: #EEF1F5; --rule: #D8DEE7; --text: #1B2433; --quiet: #5E6A7B;
}
* { box-sizing: border-box; }
html { -webkit-text-size-adjust: 100%; }
body { margin: 0; background: var(--page); color: var(--text); font: 400 16px/1.55 "Schibsted Grotesk", ui-sans-serif, system-ui, sans-serif; }
a { color: inherit; }
img { display: block; max-width: 100%; }
:focus-visible { outline: 2px solid var(--gold); outline-offset: 3px; border-radius: 4px; }
.wrap { width: min(1180px, 100% - 32px); margin-inline: auto; }

/* top */
.top { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-block: 22px; }
.logo { display: inline-flex; align-items: center; gap: 10px; text-decoration: none; }
.logo svg { width: 34px; height: 34px; }
.logo b { display: block; font-size: 18px; font-weight: 700; letter-spacing: -.01em; line-height: 1; color: var(--navy-deep); }
.logo small { display: block; margin-top: 4px; font-size: 8.5px; font-weight: 600; letter-spacing: .42em; color: var(--gold-deep); }

.btn { display: inline-flex; align-items: center; gap: 8px; height: 44px; padding: 0 18px; border-radius: 8px; font: 600 15px/1 inherit; font-family: inherit; text-decoration: none; cursor: pointer; border: 1px solid transparent; white-space: nowrap; }
.btn-dark { background: var(--navy); color: #fff; }
.btn-dark:hover { background: var(--navy-deep); }
.btn-line { border-color: var(--rule); background: #fff; color: var(--navy); }
.btn-line:hover { border-color: var(--navy); }
.btn svg { width: 16px; height: 16px; }

/* intro */
.intro { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: end; gap: 32px; padding-block: 40px 36px; border-bottom: 1px solid var(--rule); }
h1 { margin: 0; font-size: clamp(36px, 5.4vw, 64px); line-height: 1.02; letter-spacing: -.03em; font-weight: 700; color: var(--navy-deep); max-width: 13ch; }
.intro p { margin: 18px 0 0; max-width: 56ch; font-size: 18px; color: var(--quiet); }
.count { text-align: right; color: var(--quiet); font-size: 15px; }
.count strong { display: block; font-size: 64px; line-height: 1; letter-spacing: -.04em; color: var(--gold-deep); font-weight: 700; }

/* designs */
.designs { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 40px 28px; padding-block: 40px 56px; }
.design { display: flex; flex-direction: column; }
.shot { position: relative; display: block; aspect-ratio: 16 / 10; overflow: hidden; border-radius: 10px; background: var(--stone); border: 1px solid var(--rule); }
.shot img { width: 100%; height: 100%; object-fit: cover; object-position: top; transition: transform .6s cubic-bezier(.2,.7,.2,1); }
.shot:hover img { transform: scale(1.025); }
.tag { position: absolute; left: 12px; top: 12px; padding: 5px 10px; border-radius: 999px; background: var(--navy-deep); color: #fff; font-size: 12.5px; font-weight: 600; }
.design h3 { margin: 16px 0 4px; font-size: 21px; letter-spacing: -.015em; color: var(--navy-deep); }
.design p { margin: 0; color: var(--quiet); font-size: 15px; max-width: 46ch; flex: 1; }
.links { display: flex; flex-wrap: wrap; gap: 6px 20px; margin-top: 14px; font-size: 15px; font-weight: 600; }
.links a { color: var(--navy); text-decoration: underline; text-decoration-color: var(--gold); text-decoration-thickness: 2px; text-underline-offset: 5px; }
.links a:hover { color: var(--gold-deep); }

/* admin */
.admin { display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: 0; border-radius: 14px; overflow: hidden; background: var(--navy-deep); color: #E9EDF3; margin-bottom: 40px; }
.admin-main { padding: 44px; }
.admin h2 { margin: 0; font-size: clamp(28px, 3.4vw, 40px); line-height: 1.08; letter-spacing: -.025em; color: #fff; max-width: 16ch; }
.admin-main > p { margin: 14px 0 28px; color: #B7C2D2; max-width: 46ch; }
.cred { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: 10px 16px; padding: 18px 20px; border-radius: 10px; background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.12); max-width: 460px; }
.cred dt { color: #B7C2D2; font-size: 14px; }
.cred dd { margin: 0; font-size: 17px; font-weight: 600; color: #fff; overflow-wrap: anywhere; }
.copy { font: 600 13px/1 inherit; font-family: inherit; color: var(--gold); background: none; border: 0; padding: 6px 0; cursor: pointer; }
.copy:hover { color: #F2CF7A; }
.admin .btn-gold { margin-top: 24px; background: var(--gold); color: var(--navy-deep); }
.admin .btn-gold:hover { background: #E2B462; }
.note { margin: 12px 0 0; font-size: 13.5px; color: #93A1B5; }
.try { padding: 44px; background: var(--navy); }
.try h3 { margin: 0 0 18px; font-size: 18px; color: #fff; }
.try ul { margin: 0; padding: 0; list-style: none; display: grid; gap: 14px; }
.try li { position: relative; padding-left: 22px; color: #D3DBE6; }
.try li::before { content: ""; position: absolute; left: 0; top: .62em; width: 8px; height: 8px; border-radius: 2px; background: var(--gold); }

footer { padding-block: 0 40px; color: var(--quiet); font-size: 14px; }

@media (max-width: 960px) {
  .designs { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .admin { grid-template-columns: 1fr; }
}
@media (max-width: 640px) {
  .intro { grid-template-columns: 1fr; padding-block: 24px 28px; }
  .count { text-align: left; }
  .count strong { font-size: 48px; }
  .designs { grid-template-columns: 1fr; gap: 36px; }
  .admin-main, .try { padding: 28px 22px; }
  .top .btn span { display: none; }
}
@media (prefers-reduced-motion: reduce) { .shot img { transition: none; } }
</style>
</head>
<body>
@php
  $logo = '<svg viewBox="0 0 100 100" aria-hidden="true"><defs><linearGradient id="nvl" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#F2CF7A"/><stop offset="1" stop-color="#C8902F"/></linearGradient></defs><path d="M77 7 H7 V93 H93 V25" fill="none" stroke="#13243C" stroke-width="6"/><rect x="82" y="3" width="14" height="14" fill="url(#nvl)"/><rect x="23" y="24" width="15" height="56" fill="#13243C"/><rect x="62" y="24" width="15" height="56" fill="#13243C"/><polygon points="23,24 40,24 77,72 77,80 60,80 23,32" fill="url(#nvl)"/></svg>';
  $ext = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6M10 14 21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>';
@endphp
<div class="wrap">
  <header class="top">
    <a class="logo" href="/?theme=default">{!! $logo !!}<span><b>Northvale</b><small>PARTNERS</small></span></a>
    <a class="btn btn-line" href="{{ $adminUrl }}" target="_blank" rel="noopener">{!! $ext !!}<span>Open the admin panel</span></a>
  </header>

  <section class="intro">
    <div>
      <h1>Six designs, one admin panel</h1>
      <p>This is a working website and content management system for NorthVale Partners. Open any design to browse the live site, then sign in to the admin panel to change it.</p>
    </div>
    <div class="count" aria-hidden="true"><strong>{{ count($themes) }}</strong>homepage designs</div>
  </section>

  <section class="designs" aria-label="Designs">
    @foreach($themes as $t)
    <article class="design">
      <a class="shot" href="/?theme={{ $t['slug'] }}" aria-label="View {{ $t['name'] }}">
        @if($t['preview'])<img src="{{ $t['preview'] }}" alt="{{ $t['name'] }} homepage" loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}" width="1200" height="750">@endif
        @if($t['active'])<span class="tag">Active on the site</span>@endif
      </a>
      <h3>{{ $t['name'] }}</h3>
      <p>{{ $t['description'] }}</p>
      <div class="links">
        <a href="/?theme={{ $t['slug'] }}">View design</a>
        @if($arabic)<a href="/ar?theme={{ $t['slug'] }}" lang="ar">النسخة العربية</a>@endif
      </div>
    </article>
    @endforeach
  </section>

  <section class="admin" aria-labelledby="admin-title">
    <div class="admin-main">
      <h2 id="admin-title">Try the admin panel</h2>
      <p>Sign in with the demo account and edit the site the way its owner would.</p>
      <dl class="cred">
        <dt>Email</dt><dd id="demo-email">{{ $demo['email'] }}</dd><button class="copy" type="button" data-copy="demo-email">Copy</button>
        <dt>Password</dt><dd id="demo-password">{{ $demo['password'] }}</dd><button class="copy" type="button" data-copy="demo-password">Copy</button>
      </dl>
      <a class="btn btn-gold" href="{{ $adminUrl }}" target="_blank" rel="noopener">{!! $ext !!}Open the admin panel</a>
      <p class="note">Opens in a new tab. Everything you change is undone every {{ $demo['reset_minutes'] }} minutes.</p>
    </div>
    <div class="try">
      <h3>Things to try</h3>
      <ul>
        <li>Change a heading, an image or a list in any section, preview it, then publish.</li>
        <li>Switch the homepage design under Themes and change its colours.</li>
        <li>Write a blog article with headings, images and quotes.</li>
        @if($arabic)<li>Edit the Arabic text and view the right-to-left site.</li>@endif
        <li>Send the contact form on the site, then find the enquiry under Leads.</li>
        <li>Reorder, hide or add sections with the homepage builder.</li>
      </ul>
    </div>
  </section>

  <footer>In the demo, settings, users, exports and uploads are view-only, and contact details are masked.</footer>
</div>
<script>
document.querySelectorAll('[data-copy]').forEach(function (b) {
  b.addEventListener('click', function () {
    var text = document.getElementById(b.dataset.copy).textContent.trim();
    var done = function () { b.textContent = 'Copied'; setTimeout(function () { b.textContent = 'Copy'; }, 1600); };
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(done, function () {}); }
    else { var r = document.createRange(); r.selectNodeContents(document.getElementById(b.dataset.copy)); var s = getSelection(); s.removeAllRanges(); s.addRange(r); try { document.execCommand('copy'); done(); } catch (e) {} }
  });
});
</script>
</body>
</html>
