<?php

namespace App\Console\Commands;

use App\Support\DemoSnapshot;
use Illuminate\Console\Command;

/** Restores the demo content saved by cms:demo (run by the scheduler every CMS_DEMO_RESET_MINUTES). */
class CmsDemoReset extends Command
{
    protected $signature = 'cms:demo-reset {--force : Run even when demo mode is off}';

    protected $description = 'Restore the demo site to the content saved with cms:demo';

    public function handle(): int
    {
        if (!config('cms.demo.enabled') && !$this->option('force')) {
            $this->warn('Demo mode is off (CMS_DEMO_MODE). Nothing was changed.');
            return self::SUCCESS;
        }
        if (!DemoSnapshot::exists()) {
            $this->error('No saved demo content yet. Run php artisan cms:demo first.');
            return self::FAILURE;
        }
        $n = DemoSnapshot::restore();
        $this->info("Demo restored ({$n} rows).");
        return self::SUCCESS;
    }
}
