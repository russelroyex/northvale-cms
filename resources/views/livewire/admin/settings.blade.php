@php
  $tabs = ['general' => ['General', 'globe'], 'display' => ['Language & display', 'languages'], 'seo' => ['SEO defaults', 'search'], 'forms' => ['Contact forms', 'inbox'], 'email' => ['Email delivery', 'send'],
    'recaptcha' => ['reCAPTCHA', 'shield-check'], 'analytics' => ['Analytics', 'bar-chart-3'], 'scripts' => ['Scripts', 'code-2'], 'security' => ['Security', 'lock']];
  $status = fn ($ok, $on = 'Configured', $off = 'Not configured') => $ok ? '<span class="badge badge-done">' . $on . '</span>' : '<span class="badge badge-muted">' . $off . '</span>';
@endphp
<div>
  <x-admin.page-header title="Global settings" eyebrow="Settings" description="Site-wide details, integrations and security. Only administrators can change these."/>
  <div class="grid lg:grid-cols-[220px_1fr] gap-6 items-start">
    <nav class="card p-2 lg:sticky lg:top-20 flex lg:flex-col overflow-x-auto">
      @foreach($tabs as $k => [$label, $icon])
        <button class="flex items-center gap-2.5 px-3 h-9 rounded-lg text-sm whitespace-nowrap {{ $tab === $k ? 'bg-navy text-white' : 'text-ink/80 hover:bg-paper' }}" wire:click="$set('tab', '{{ $k }}')"><x-admin.icon :name="$icon"/>{{ $label }}</button>
      @endforeach
    </nav>
    <form wire:submit="save" class="card">
      <div class="card-body space-y-5 max-w-3xl">
      @switch($tab)
        @case('general')
          <div class="grid md:grid-cols-2 gap-4">
            <div><label class="label">Website name</label><input class="input @error('s.site__name') input-error @enderror" wire:model="s.site__name">@error('s.site__name')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label">Tagline</label><input class="input" wire:model="s.site__tagline"></div>
            <div><label class="label">Website URL</label><input class="input font-mono text-[13px] @error('s.site__url') input-error @enderror" wire:model="s.site__url" placeholder="https://northvale.co">@error('s.site__url')<p class="error">{{ $message }}</p>@enderror<p class="hint">Used in emails and links. Set APP_URL in .env to the same value.</p></div>
            <div><label class="label">Time zone</label><select class="input" wire:model="s.site__timezone">@foreach($timezones as $tz)<option>{{ $tz }}</option>@endforeach</select></div>
          </div>
          <x-admin.image-field :value="$s['site__favicon']" target="set-favicon" label="Favicon" hint="Square SVG or PNG (at least 64×64). Logos are managed under Header & Footer." clear="$set('s.site__favicon', null)"/>
          @break
        @case('display')
          <div class="rounded-lg border border-line p-4 space-y-3">
            <x-admin.toggle wire:model="s.i18n__arabic_enabled" label="Arabic version of the website" description="Adds the Arabic, right-to-left site at /ar/… and the EN / عربي button in the header. Arabic text is edited next to the English in every editor (use the English | العربية switch). Empty Arabic fields show the English text."/>
            @if($s['i18n__arabic_enabled'] ?? false)<p class="text-sm"><a href="{{ url('/ar') }}" target="_blank" class="text-navy-500 underline inline-flex items-center gap-1">Open the Arabic site <x-admin.icon name="external-link" class="size-3.5"/></a></p>@endif
          </div>
          <div class="rounded-lg border border-line p-4">
            <x-admin.toggle wire:model="s.site__dark_mode" label="Dark mode button" description="Shows the moon / sun button in the header so visitors can switch the site to dark colours. When off, the button is hidden and everyone sees the normal colours."/>
          </div>
          @break
        @case('seo')
          <div><label class="label">Title suffix</label><input class="input" wire:model="s.seo__title_suffix"><p class="hint">Added after page titles that don't set their own meta title, e.g. “About | Northvale”.</p></div>
          <div><label class="label">Default meta description</label><textarea rows="3" class="input" wire:model="s.seo__default_description"></textarea></div>
          <div class="grid md:grid-cols-2 gap-4 rounded-lg border border-line p-4" dir="rtl">
            <div class="md:col-span-2 text-xs font-semibold text-muted" dir="ltr">Arabic site</div>
            <div><label class="label">لاحقة العنوان (Title suffix)</label><input class="input" wire:model="s.seo__title_suffix_ar"></div>
            <div><label class="label">الوصف الافتراضي (Default description)</label><textarea rows="2" class="input" wire:model="s.seo__default_description_ar"></textarea></div>
          </div>
          <div><label class="label">Organisation name (structured data)</label><input class="input" wire:model="s.seo__organization_name"></div>
          <x-admin.image-field :value="$s['seo__default_og_image']" target="set-og" label="Default share image" hint="1200 × 630 px. Used when a page or article has no share image." clear="$set('s.seo__default_og_image', null)"/>
          <div class="rounded-lg border border-line p-4"><x-admin.toggle wire:model="s.seo__robots_index" label="Allow search engines to index the website" description="Switch off while the site is in development. robots.txt and every page then tell search engines to stay away."/></div>
          <p class="text-sm text-muted">Sitemap: <a href="{{ url('/sitemap.xml') }}" target="_blank" class="text-navy-500 underline">{{ url('/sitemap.xml') }}</a></p>
          @break
        @case('forms')
          <div><label class="label">Send new enquiries to</label><input class="input @error('s.contact__notify_emails') input-error @enderror" wire:model="s.contact__notify_emails" placeholder="hello@northvale.co, partners@northvale.co">@error('s.contact__notify_emails')<p class="error">{{ $message }}</p>@enderror<p class="hint">Separate several addresses with commas. Requires email delivery to be configured.</p></div>
          <div class="grid md:grid-cols-2 gap-4">
            <div><label class="label">Contact form thank-you text</label><input class="input" wire:model="s.contact__success_message"></div>
            <div><label class="label">Newsletter thank-you text</label><input class="input" wire:model="s.newsletter__success_message"></div>
            <div><label class="label">Contact thank-you text · العربية</label><input class="input" dir="rtl" wire:model="s.contact__success_message_ar"></div>
            <div><label class="label">Newsletter thank-you text · العربية</label><input class="input" dir="rtl" wire:model="s.newsletter__success_message_ar"></div>
          </div>
          <x-admin.toggle wire:model="s.contact__autoresponder" label="Send an automatic reply to the visitor" description="Edit its wording under Email templates → Enquiry auto-reply."/>
          <div class="max-w-xs"><label class="label">Max submissions per minute (per visitor)</label><input type="number" class="input" wire:model="s.contact__rate_limit"></div>
          <div class="rounded-lg bg-paper/60 border border-line p-4 text-sm text-muted">Spam protection always on: hidden honeypot field, minimum fill time and rate limiting. Add reCAPTCHA for extra protection.</div>
          @break
        @case('email')
          <div class="flex items-center justify-between rounded-lg border border-line p-4">
            <div><div class="font-medium text-sm">Status</div><div class="text-xs text-muted">Without delivery, enquiries are still saved in Leads — no emails are sent.</div></div>{!! $status($mailReady, 'Ready to send', 'Not configured') !!}
          </div>
          <x-admin.toggle wire:model="s.mail__enabled" label="Send emails through SMTP"/>
          <div class="grid md:grid-cols-3 gap-4">
            <div class="md:col-span-2"><label class="label">SMTP host</label><input class="input" wire:model="s.mail__host" placeholder="smtp.postmarkapp.com"></div>
            <div><label class="label">Port</label><input type="number" class="input" wire:model="s.mail__port"></div>
            <div><label class="label">Encryption</label><select class="input" wire:model="s.mail__encryption"><option value="tls">TLS (587)</option><option value="ssl">SSL (465)</option><option value="none">None</option></select></div>
            <div><label class="label">Username</label><input class="input" wire:model="s.mail__username" autocomplete="off"></div>
            <div><label class="label">Password</label><input type="password" class="input" wire:model="password" autocomplete="new-password" placeholder="{{ $hasPassword ? '•••••••• (saved)' : 'Not set' }}"><p class="hint">Stored encrypted.@if($hasPassword) <button type="button" class="underline" wire:click="clearSecret('mail')">Remove</button>@endif</p></div>
            <div class="md:col-span-2"><label class="label">From address</label><input class="input @error('s.mail__from_address') input-error @enderror" wire:model="s.mail__from_address" placeholder="no-reply@northvale.co">@error('s.mail__from_address')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label">From name</label><input class="input" wire:model="s.mail__from_name"></div>
          </div>
          <div class="rounded-lg border border-line p-4 flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[220px]"><label class="label">Send a test email to</label><input class="input" wire:model="testTo"></div>
            <button type="button" class="btn btn-secondary" wire:click="sendTest" wire:loading.attr="disabled"><x-admin.icon name="send"/>Send test</button>
          </div>
          <p class="text-xs text-muted">Save first, then send a test. Delivery results are recorded and shown under Email templates.</p>
          @break
        @case('recaptcha')
          <div class="flex items-center justify-between rounded-lg border border-line p-4"><div class="text-sm">Google reCAPTCHA v3 (invisible) on all website forms.</div>{!! $status(setting('recaptcha.enabled') && setting('recaptcha.site_key') && $hasSecret, 'Active', 'Off') !!}</div>
          <x-admin.toggle wire:model="s.recaptcha__enabled" label="Enable reCAPTCHA v3"/>
          <div><label class="label">Site key</label><input class="input font-mono text-[13px]" wire:model="s.recaptcha__site_key"></div>
          <div><label class="label">Secret key</label><input type="password" class="input font-mono text-[13px]" wire:model="secret" autocomplete="new-password" placeholder="{{ $hasSecret ? '•••••••• (saved)' : 'Not set' }}"><p class="hint">Stored encrypted.@if($hasSecret) <button type="button" class="underline" wire:click="clearSecret('recaptcha')">Remove</button>@endif</p></div>
          <div class="max-w-xs"><label class="label">Minimum score (0–1)</label><input type="number" step="0.1" class="input" wire:model="s.recaptcha__min_score"><p class="hint">0.5 is Google's recommended threshold.</p></div>
          <p class="text-xs text-muted">Create keys at google.com/recaptcha/admin (choose “Score based (v3)” and add your domain).</p>
          @break
        @case('analytics')
          <x-admin.toggle wire:model="s.analytics__enabled" label="Built-in visitor analytics" description="First-party and cookie-less: no consent banner needed for it, nothing personal is stored."/>
          <x-admin.toggle wire:model="s.analytics__exclude_admins" label="Don't count signed-in editors"/>
          <div class="grid md:grid-cols-2 gap-4">
            <div><label class="label">Google Analytics 4 ID <span class="font-normal text-muted">(optional)</span></label><input class="input font-mono @error('s.analytics__ga4_id') input-error @enderror" wire:model="s.analytics__ga4_id" placeholder="G-XXXXXXXXXX">@error('s.analytics__ga4_id')<p class="error">{{ $message }}</p>@enderror<p class="hint">Adds the GA4 tag. GA4 sets cookies — you may need a consent banner.</p></div>
            <div><label class="label">Keep data for (days)</label><input type="number" class="input" wire:model="s.analytics__retention_days"></div>
          </div>
          <div>
            <label class="label flex items-center gap-2">GeoLite2 database file {!! $status($geoReady, 'Locations on', 'Locations off') !!}</label>
            <input class="input font-mono text-[13px] @error('s.analytics__geoip_path') input-error @enderror" wire:model="s.analytics__geoip_path" placeholder="{{ storage_path('app/geoip/GeoLite2-City.mmdb') }}">
            @error('s.analytics__geoip_path')<p class="error">{{ $message }}</p>@enderror
            <p class="hint">Download the free GeoLite2-City database from MaxMind (requires a free licence key), upload it to the server and enter its path. Without it, countries come from Cloudflare's header if you use Cloudflare, otherwise they show as unknown.</p>
          </div>
          @break
        @case('scripts')
          <div class="rounded-lg border border-warning/30 bg-warning-50 px-4 py-3 text-sm text-warning flex gap-2"><x-admin.icon name="alert-triangle" class="size-4 mt-0.5 shrink-0"/>Scripts run on every public page with full access. Only paste code from sources you trust (e.g. analytics or chat widgets). They are not loaded in previews or the admin panel.</div>
          <div><label class="label">Before &lt;/head&gt;</label><textarea rows="7" class="input font-mono text-xs" wire:model="s.scripts__head" placeholder="<script>…</script>"></textarea></div>
          <div><label class="label">Before &lt;/body&gt;</label><textarea rows="7" class="input font-mono text-xs" wire:model="s.scripts__body"></textarea></div>
          @break
        @case('security')
          <div><label class="label">Admin panel address</label><div class="flex"><span class="h-10 px-3 grid place-items-center rounded-l-lg border border-r-0 border-line-2 bg-paper text-sm text-muted font-mono">{{ rtrim(url('/'), '/') }}/</span><input class="input rounded-l-none font-mono @error('s.security__admin_path') input-error @enderror" wire:model="s.security__admin_path" placeholder="{{ config('cms.admin_path') }}"></div>
            @error('s.security__admin_path')<p class="error">{{ $message }}</p>@enderror<p class="hint">A less obvious address reduces automated login attempts. You will be redirected to the new address after saving — bookmark it.</p></div>
          <div class="rounded-lg bg-paper/60 border border-line p-4 text-sm text-muted space-y-1">
            <div>• Sign-in is limited to 5 attempts per minute per account.</div>
            <div>• Sessions end when a password is changed (Account).</div>
            <div>• Administrators manage settings, users and themes; editors manage content.</div>
          </div>
          @break
      @endswitch
      </div>
      <div class="px-5 py-3.5 border-t border-line flex justify-end bg-paper/30 rounded-b-[var(--radius-card)]"><button class="btn btn-primary"><x-admin.icon name="save"/>Save {{ strtolower($tabs[$tab][0]) }}</button></div>
    </form>
  </div>
</div>
