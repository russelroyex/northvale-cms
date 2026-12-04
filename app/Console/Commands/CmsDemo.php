<?php

namespace App\Console\Commands;

use App\Cms\ThemeRegistry;
use App\Models\User;
use App\Support\DemoSnapshot;
use Illuminate\Console\Command;

/**
 * Sets up the public demo: creates (or repairs) the demo account and saves the current content as the state that
 * cms:demo-reset restores. Run it once after installing, and again whenever you change the demo content yourself.
 *
 *   php artisan cms:demo
 */
class CmsDemo extends Command
{
    protected $signature = 'cms:demo {--no-snapshot : Only create or repair the demo account}';

    protected $description = 'Create the demo account and save the content that the demo resets to';

    public function handle(ThemeRegistry $themes): int
    {
        if (!config('cms.demo.enabled')) {
            $this->warn('Demo mode is off. Set CMS_DEMO_MODE=true in .env (then php artisan config:clear) to show the demo account.');
        }
        $user = DemoSnapshot::ensureUser();
        $this->info("Demo account: {$user->email} / " . config('cms.demo.password'));

        $missing = array_diff(array_keys($themes->available()), $themes->installed());
        if ($missing) {
            $this->warn('Not installed (not shown in the demo): ' . implode(', ', $missing) . '. Install them with php artisan cms:install --all-themes.');
        }

        if (!$this->option('no-snapshot')) {
            $n = DemoSnapshot::save();
            $this->info("Saved {$n} rows of content to restore every " . config('cms.demo.reset_minutes') . ' minutes.');
        }
        $this->line('Overview page: ' . url('/landing'));
        $this->line('Resets run from the scheduler: * * * * * php ' . base_path('artisan') . ' schedule:run');
        return self::SUCCESS;
    }
}
