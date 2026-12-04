<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use App\Models\Page;
use App\Support\Analytics\Geo;
use App\Support\CmsMailer;
use App\Support\Settings as SettingsStore;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('admin.layout'), Title('Global settings')]
class Settings extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    use \App\Livewire\Admin\Concerns\RequiresAdmin;
    #[Url]
    public string $tab = 'general';
    public array $s = [];
    public string $password = '';     // SMTP password: never sent to the browser
    public string $secret = '';        // reCAPTCHA secret: never sent to the browser
    public string $testTo = '';

    protected const KEYS = [
        'general' => ['site.name', 'site.tagline', 'site.url', 'site.favicon', 'site.timezone'],
        'display' => ['i18n.arabic_enabled', 'site.dark_mode'],
        'seo' => ['seo.title_suffix', 'seo.default_description', 'seo.default_og_image', 'seo.organization_name', 'seo.robots_index', 'seo.title_suffix_ar', 'seo.default_description_ar'],
        'forms' => ['contact.notify_emails', 'contact.success_message', 'contact.autoresponder', 'contact.rate_limit', 'newsletter.success_message', 'contact.success_message_ar', 'newsletter.success_message_ar'],
        'email' => ['mail.enabled', 'mail.host', 'mail.port', 'mail.encryption', 'mail.username', 'mail.from_address', 'mail.from_name'],
        'recaptcha' => ['recaptcha.enabled', 'recaptcha.site_key', 'recaptcha.min_score'],
        'analytics' => ['analytics.enabled', 'analytics.ga4_id', 'analytics.geoip_path', 'analytics.exclude_admins', 'analytics.retention_days'],
        'scripts' => ['scripts.head', 'scripts.body'],
        'security' => ['security.admin_path'],
    ];

    public function mount(): void
    {
        foreach (self::KEYS as $keys) {
            foreach ($keys as $k) {
                $this->s[str_replace('.', '__', $k)] = setting($k);
            }
        }
        $this->testTo = auth()->user()->email;
        if (\App\Support\Demo::active()) {
            // the owner's mail server and addresses are not shown to demo visitors
            foreach (['mail.host', 'mail.username', 'mail.from_address', 'contact.notify_emails', 'analytics.geoip_path'] as $k) {
                if (filled($this->s[str_replace('.', '__', $k)] ?? null)) {
                    $this->s[str_replace('.', '__', $k)] = '(hidden in the demo)';
                }
            }
        }
    }

    protected function rulesFor(string $tab): array
    {
        $r = [
            'general' => ['s.site__name' => 'required|string|max:120', 's.site__tagline' => 'nullable|string|max:160', 's.site__url' => 'required|url|max:190',
                's.site__favicon' => 'nullable|string|max:255', 's.site__timezone' => 'required|timezone'],
            'display' => ['s.i18n__arabic_enabled' => 'boolean', 's.site__dark_mode' => 'boolean'],
            'seo' => ['s.seo__title_suffix_ar' => 'nullable|string|max:120', 's.seo__default_description_ar' => 'nullable|string|max:500', 's.seo__title_suffix' => 'nullable|string|max:120', 's.seo__default_description' => 'nullable|string|max:500',
                's.seo__default_og_image' => 'nullable|string|max:255', 's.seo__organization_name' => 'required|string|max:120', 's.seo__robots_index' => 'boolean'],
            'forms' => ['s.contact__notify_emails' => ['nullable', 'string', 'max:500', function ($a, $v, $fail) {
                foreach (array_filter(preg_split('/[,;\s]+/', (string) $v)) as $e) {
                    if (!filter_var($e, FILTER_VALIDATE_EMAIL)) {
                        $fail("“$e” is not a valid email address.");
                    }
                }
            }], 's.contact__success_message' => 'required|string|max:160', 's.contact__autoresponder' => 'boolean',
                's.contact__rate_limit' => 'required|integer|min:1|max:60', 's.newsletter__success_message' => 'required|string|max:160',
                's.contact__success_message_ar' => 'nullable|string|max:160', 's.newsletter__success_message_ar' => 'nullable|string|max:160'],
            'email' => ['s.mail__enabled' => 'boolean', 's.mail__host' => 'nullable|string|max:190', 's.mail__port' => 'nullable|integer|min:1|max:65535',
                's.mail__encryption' => 'nullable|in:tls,ssl,none', 's.mail__username' => 'nullable|string|max:190', 's.mail__from_address' => 'nullable|email|max:190',
                's.mail__from_name' => 'nullable|string|max:120', 'password' => 'nullable|string|max:255'],
            'recaptcha' => ['s.recaptcha__enabled' => 'boolean', 's.recaptcha__site_key' => 'nullable|string|max:120', 's.recaptcha__min_score' => 'required|numeric|min:0|max:1',
                'secret' => 'nullable|string|max:120'],
            'analytics' => ['s.analytics__enabled' => 'boolean', 's.analytics__ga4_id' => ['nullable', 'regex:/^G-[A-Z0-9]{4,16}$/'],
                's.analytics__geoip_path' => ['nullable', 'string', 'max:255', function ($a, $v, $fail) {
                    if ($v && (!is_readable($v) || !str_ends_with($v, '.mmdb'))) {
                        $fail('The file was not found or is not a .mmdb database.');
                    }
                }], 's.analytics__exclude_admins' => 'boolean', 's.analytics__retention_days' => 'required|integer|min:30|max:3650'],
            'scripts' => ['s.scripts__head' => 'nullable|string|max:20000', 's.scripts__body' => 'nullable|string|max:20000'],
            'security' => ['s.security__admin_path' => ['nullable', 'regex:/^[a-z0-9][a-z0-9-]{2,40}$/', function ($a, $v, $fail) {
                if ($v && (Page::where('slug', $v)->exists() || in_array($v, ['blog', 'services', 'forms', 'storage', 'themes', 'cms', 'build', 'admin-assets', 'livewire'], true))) {
                    $fail('This path is already used by the website.');
                }
            }]],
        ];
        return $r[$tab] ?? [];
    }

    public function save(): void
    {
        $this->validate($this->rulesFor($this->tab), [
            's.analytics__ga4_id.regex' => 'Use a GA4 measurement ID like G-ABC123XYZ.',
            's.security__admin_path.regex' => 'Use 3–40 lowercase letters, numbers or hyphens.',
        ]);
        $pairs = [];
        foreach (self::KEYS[$this->tab] as $k) {
            $v = $this->s[str_replace('.', '__', $k)] ?? null;
            if (is_string($v)) {
                $v = trim($v);
            }
            if (in_array($k, ['contact.rate_limit', 'mail.port', 'analytics.retention_days'], true) && $v !== null && $v !== '') {
                $v = (int) $v;
            }
            if ($k === 'recaptcha.min_score') {
                $v = (float) $v;
            }
            $pairs[$k] = $v === '' ? null : $v;
        }
        if ($this->tab === 'email' && $this->password !== '') {
            $pairs['mail.password'] = $this->password;
        }
        if ($this->tab === 'recaptcha' && $this->secret !== '') {
            $pairs['recaptcha.secret_key'] = $this->secret;
        }
        $oldPath = cms_admin_path();
        app(SettingsStore::class)->set($pairs);
        $this->password = '';
        $this->secret = '';
        ActivityLog::record('settings', 'Updated ' . $this->tab . ' settings');
        if ($this->tab === 'display') {
            \Illuminate\Support\Facades\Cache::forget('cms.menu.header'); \Illuminate\Support\Facades\Cache::forget('cms.menu.header.ar');
        }
        if ($this->tab === 'security' && cms_admin_path() !== $oldPath) {
            session()->flash('toast', 'Admin address changed to /' . cms_admin_path());
            $this->redirect(url('/' . cms_admin_path() . '/settings?tab=security'));
            return;
        }
        $this->toast('Settings saved.');
    }

    public function clearSecret(string $which): void
    {
        app(SettingsStore::class)->set([$which === 'mail' ? 'mail.password' : 'recaptcha.secret_key' => null]);
        $this->toast('Removed.');
    }

    public function sendTest(): void
    {
        $this->validate(['testTo' => 'required|email']);
        $r = CmsMailer::send('lead_notification', $this->testTo, [
            'name' => 'Test Sender', 'first_name' => 'Test', 'email' => 'test@example.com', 'company' => 'Example Ltd', 'phone' => '+1 000 000 0000',
            'message' => 'This is a test message from the admin panel.', 'service' => 'Strategy', 'budget' => '—', 'admin_url' => route('admin.leads'),
        ], null, true);
        $this->toast($r['ok'] ? 'Test email sent to ' . $this->testTo . '.' : 'Not sent: ' . ($r['error'] ?? $r['status']), $r['ok'] ? 'success' : 'error');
    }

    #[On('media-selected')]
    public function mediaSelected(string $target, string $url, ?string $alt = null): void
    {
        if ($target === 'set-favicon') {
            $this->s['site__favicon'] = $url;
        } elseif ($target === 'set-og') {
            $this->s['seo__default_og_image'] = $url;
        }
    }

    public function render()
    {
        return view('livewire.admin.settings', [
            'hasPassword' => (bool) setting('mail.password'),
            'hasSecret' => (bool) setting('recaptcha.secret_key'),
            'mailReady' => CmsMailer::configured(),
            'geoReady' => Geo::available(),
            'timezones' => \DateTimeZone::listIdentifiers(),
        ]);
    }
}
