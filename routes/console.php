<?php

use App\Models\AnalyticsPageview;
use App\Models\AnalyticsSession;
use App\Models\EmailLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('cms:analytics-prune', function () {
    $days = max(30, (int) setting('analytics.retention_days', 395));
    $cutoff = now()->subDays($days);
    $views = AnalyticsPageview::where('viewed_at', '<', $cutoff)->delete();
    $sessions = AnalyticsSession::where('started_at', '<', $cutoff)->delete();
    $mails = EmailLog::where('created_at', '<', $cutoff)->delete();
    $this->info("Removed {$views} page views, {$sessions} visits and {$mails} email log entries older than {$days} days.");
})->purpose('Delete visitor analytics older than the retention period set in Settings → Analytics');

// Requires the standard cron entry on the server:  * * * * * php /path/to/artisan schedule:run
Schedule::command('cms:analytics-prune')->dailyAt('03:15');

// Public demo (CMS_DEMO_MODE=true): restore the saved content every CMS_DEMO_RESET_MINUTES, counted from midnight.
if (config('cms.demo.enabled')) {
    $every = max(5, min(1440, (int) config('cms.demo.reset_minutes', 60)));
    Schedule::command('cms:demo-reset')->everyMinute()->withoutOverlapping(10)
        ->when(fn () => (now()->hour * 60 + now()->minute) % $every === 0);
}
