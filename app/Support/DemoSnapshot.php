<?php

namespace App\Support;

use App\Cms\ThemeRegistry;
use App\Cms\ThemeStyle;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Saves and restores the demo content: every table except accounts, sessions, queues, caches, leads,
 * subscribers, analytics and logs (those are kept as they are).
 */
class DemoSnapshot
{
    public const KEEP = [
        'migrations', 'users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches',
        'failed_jobs', 'leads', 'lead_notes', 'newsletter_subscribers', 'analytics_sessions', 'analytics_pageviews',
        'activity_log', 'email_log',
    ];

    public static function path(): string
    {
        return storage_path('app/demo/snapshot.json');
    }

    public static function exists(): bool
    {
        return is_file(self::path());
    }

    /** Tables whose rows the demo restores. */
    public static function tables(): array
    {
        $prefix = DB::connection()->getTablePrefix();
        $out = [];
        // only this site's database (on MySQL a plain listing includes every database on the server)
        foreach (array_unique(Schema::getTableListing(Schema::getCurrentSchemaListing(), false)) as $t) {
            $t = $prefix && str_starts_with($t, $prefix) ? substr($t, strlen($prefix)) : $t;
            if (!in_array($t, self::KEEP, true) && !str_starts_with($t, 'sqlite_')) {
                $out[] = $t;
            }
        }
        sort($out);
        return $out;
    }

    public static function save(): int
    {
        $data = [];
        $count = 0;
        foreach (self::tables() as $t) {
            $rows = DB::table($t)->get()->map(fn ($r) => (array) $r)->all();
            $data[$t] = $rows;
            $count += count($rows);
        }
        File::ensureDirectoryExists(dirname(self::path()));
        File::put(self::path(), json_encode(['saved_at' => now()->toIso8601String(), 'tables' => $data],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
        return $count;
    }

    public static function restore(): int
    {
        $snap = json_decode(File::get(self::path()), true);
        $tables = array_intersect_key($snap['tables'] ?? [], array_flip(self::tables()));
        $count = 0;
        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($tables, &$count) {
                foreach ($tables as $t => $rows) {
                    DB::table($t)->delete();
                    foreach (array_chunk($rows, 100) as $chunk) {
                        DB::table($t)->insert($chunk);
                    }
                    $count += count($rows);
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        self::ensureUser();
        Cache::flush();
        foreach (array_keys(app(ThemeRegistry::class)->available()) as $slug) {
            ThemeStyle::clearGenerated($slug);
        }
        File::put(dirname(self::path()) . '/last-reset', now()->toIso8601String());
        ActivityLog::create(['action' => 'demo', 'description' => 'Demo content restored', 'created_at' => now()]);
        return $count;
    }

    /** The demo account, with the email and password from the configuration. */
    public static function ensureUser(): User
    {
        $email = strtolower((string) config('cms.demo.email'));
        if ((string) config('cms.demo.password') === '') {
            throw new \RuntimeException('Set CMS_DEMO_PASSWORD in .env (then php artisan config:clear) before setting up the demo.');
        }
        $user = User::where('role', User::DEMO_ROLE)->first() ?? User::where('email', $email)->first() ?? new User();
        if ($user->exists && $user->role === 'admin' && $user->email === $email) {
            throw new \RuntimeException("{$email} is an administrator account. Choose another CMS_DEMO_EMAIL.");
        }
        $user->forceFill([
            'name' => 'Demo visitor', 'email' => $email, 'role' => User::DEMO_ROLE, 'is_active' => true,
            'password' => (string) config('cms.demo.password'),
        ])->save();
        return $user;
    }
}
