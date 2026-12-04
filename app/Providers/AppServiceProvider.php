<?php

namespace App\Providers;

use App\Cms\Bindings;
use App\Cms\PageRenderer;
use App\Cms\SectionStore;
use App\Cms\ThemeInstaller;
use App\Cms\ThemeRegistry;
use App\Support\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
        $this->app->singleton(ThemeRegistry::class);
        $this->app->singleton(Bindings::class);
        $this->app->singleton(SectionStore::class);
        $this->app->singleton(ThemeInstaller::class);
        $this->app->singleton(PageRenderer::class);
    }

    public function boot(): void
    {
        View::addNamespace('themes', resource_path('themes'));
        View::addNamespace('nv', resource_path('views/site/partials'));

        // Administrators manage settings, users and themes; editors manage content.
        Gate::define('admin', fn ($user) => $user->is_active && $user->isAdmin());
        Gate::define('edit-content', fn ($user) => $user->is_active);

        // Site timezone from Settings → General (publish dates, reports and the dashboard use it).
        try {
            $tz = setting('site.timezone');
            if ($tz && $tz !== config('app.timezone') && in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
                config(['app.timezone' => $tz]);
                date_default_timezone_set($tz);
            }
        } catch (\Throwable) {
            // settings table not migrated yet (fresh install)
        }

        // Livewire update requests re-run the admin middleware of the page the component lives on.
        \Livewire\Livewire::addPersistentMiddleware([\App\Http\Middleware\EnsureAdmin::class]);

        // Demo account: block the actions listed in Demo::BLOCKED with a friendly message instead of running them.
        \Livewire\on('call', function ($component, $method, $params, $componentContext, $returnEarly) {
            if (!\App\Support\Demo::active() || !\App\Support\Demo::blocks($component, (string) $method)) {
                return;
            }
            if ($method === '_startUpload') {
                $component->dispatch('upload:errored', name: $params[0] ?? '')->self();
            }
            $component->dispatch('toast', message: \App\Support\Demo::MESSAGE, type: 'error');
            $returnEarly();
        });

        RateLimiter::for('forms', fn (Request $r) => [
            Limit::perMinute((int) setting('contact.rate_limit', 5))->by($r->ip()),
            Limit::perDay(50)->by($r->ip()),
        ]);
        RateLimiter::for('analytics', fn (Request $r) => Limit::perMinute(120)->by($r->ip()));
        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by(strtolower((string) $r->input('email')) . '|' . $r->ip()),
            Limit::perMinute(20)->by($r->ip()),
        ]);
    }
}
