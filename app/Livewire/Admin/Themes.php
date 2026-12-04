<?php

namespace App\Livewire\Admin;

use App\Cms\ThemeInstaller;
use App\Cms\ThemeRegistry;
use App\Cms\ThemeStyle;
use App\Models\ActivityLog;
use App\Models\Theme;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('admin.layout'), Title('Themes')]
class Themes extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    public ?string $confirming = null;
    public bool $showConfirm = false;
    public bool $showSettings = false;
    public ?string $settingsFor = null;
    public array $ts = [];

    public function previewUrl(string $slug): string
    {
        return URL::temporarySignedRoute('home', now()->addMinutes(30), ['_theme' => $slug]);
    }

    public function askActivate(string $slug): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        abort_unless(app(ThemeRegistry::class)->exists($slug), 404);
        $this->confirming = $slug;
        $this->showConfirm = true;
    }

    public function activate(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $slug = $this->confirming;
        if (!$slug || !app(ThemeRegistry::class)->exists($slug)) {
            return;
        }
        $installer = app(ThemeInstaller::class);
        $installer->install($slug, true);
        ActivityLog::record('theme', 'Activated theme ' . app(ThemeRegistry::class)->manifest($slug)['name']);
        $this->showConfirm = false;
        $this->toast(app(ThemeRegistry::class)->manifest($slug)['name'] . ' is now live. Your content is unchanged.');
    }

    public function install(string $slug): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        app(ThemeInstaller::class)->install($slug, false);
        ActivityLog::record('theme', 'Installed theme ' . app(ThemeRegistry::class)->manifest($slug)['name']);
        $this->toast('Theme installed. Preview it or arrange its pages before activating.');
    }

    public function openSettings(string $slug): void
    {
        $theme = Theme::where('slug', $slug)->first();
        $m = app(ThemeRegistry::class)->manifest($slug);
        $s = $theme?->settings ?? [];
        $base = $m['colours'] ?? [];
        $this->settingsFor = $slug;
        $this->ts = [
            'brand' => $s['colors']['brand'] ?? ($base['brand'] ?? '#1B3150'),
            'dark' => $s['colors']['dark'] ?? ($base['dark'] ?? '#0B1320'),
            'accent' => $s['colors']['accent'] ?? ($base['accent'] ?? '#D4A24C'),
            'sans' => $s['fonts']['sans'] ?? ($base['sans'] ?? ''),
            'serif' => $s['fonts']['serif'] ?? ($base['serif'] ?? ''),
            'dark_toggle' => $s['dark_toggle'] ?? true,
            'lang_toggle' => $s['lang_toggle'] ?? true,
            'preloader' => $s['preloader'] ?? true,
        ];
        $this->resetValidation();
        $this->showSettings = true;
    }

    public function resetColours(): void
    {
        $base = app(ThemeRegistry::class)->manifest($this->settingsFor)['colours'] ?? [];
        foreach (['brand', 'dark', 'accent', 'sans', 'serif'] as $k) {
            $this->ts[$k] = $base[$k] ?? $this->ts[$k];
        }
    }

    public function saveSettings(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $fonts = $this->fontChoices();
        $this->validate([
            'ts.brand' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'ts.dark' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'ts.accent' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'ts.sans' => ['required', 'in:' . implode(',', $fonts)], 'ts.serif' => ['required', 'in:' . implode(',', $fonts)],
        ], ['regex' => 'Use a hex colour like #1B3150.'], ['ts.brand' => 'brand colour', 'ts.dark' => 'dark colour', 'ts.accent' => 'accent colour']);
        $theme = Theme::firstOrCreate(['slug' => $this->settingsFor], ['name' => app(ThemeRegistry::class)->manifest($this->settingsFor)['name']]);
        $theme->settings = array_merge($theme->settings ?? [], [
            'colors' => ['brand' => strtoupper($this->ts['brand']), 'dark' => strtoupper($this->ts['dark']), 'accent' => strtoupper($this->ts['accent'])],
            'fonts' => ['sans' => $this->ts['sans'], 'serif' => $this->ts['serif']],
            'dark_toggle' => (bool) $this->ts['dark_toggle'], 'lang_toggle' => (bool) $this->ts['lang_toggle'], 'preloader' => (bool) $this->ts['preloader'],
        ]);
        $theme->save();
        ThemeStyle::clearGenerated($this->settingsFor);
        ActivityLog::record('theme', 'Updated settings of theme ' . $theme->name);
        $this->showSettings = false;
        $this->toast('Theme settings saved.');
    }

    /** Families available to pick: every font bundled by an installed theme. */
    public function fontChoices(): array
    {
        $out = [];
        foreach (app(ThemeRegistry::class)->available() as $m) {
            $css = @file_get_contents(public_path($m['fonts_css'] ?? ''));
            if ($css && preg_match_all("/font-family:'([^']+)'/", $css, $mm)) {
                $out = array_merge($out, $mm[1]);
            }
        }
        $out = array_values(array_unique(array_filter($out, fn ($f) => $f !== 'Noto Kufi Arabic')));
        sort($out);
        return $out;
    }

    public function render()
    {
        $reg = app(ThemeRegistry::class);
        return view('livewire.admin.themes', [
            'themes' => $reg->available(),
            'installed' => Theme::pluck('is_active', 'slug'),
            'active' => $reg->activeSlug(),
            'fonts' => $this->fontChoices(),
        ]);
    }
}
