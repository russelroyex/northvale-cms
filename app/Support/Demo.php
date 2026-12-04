<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Public demo mode (config cms.demo). The demo account can look at every screen and try the content tools; what
 * could harm the site, its owner or its visitors is blocked, and personal data is masked.
 */
class Demo
{
    /**
     * Livewire actions the demo account may not run (component class => methods, '*' = every component).
     * Content edits are allowed: they are undone by cms:demo-reset.
     */
    public const BLOCKED = [
        '*' => ['_startUpload', '_finishUpload'],
        \App\Livewire\Admin\Account::class => ['saveProfile', 'changePassword'],
        \App\Livewire\Admin\Settings::class => ['save', 'clearSecret', 'sendTest'],
        \App\Livewire\Admin\EmailTemplates::class => ['save', 'resetDefault', 'sendTest'],
        \App\Livewire\Admin\Users::class => ['save', 'resetPassword', 'toggleActive'],
        \App\Livewire\Admin\Leads::class => ['delete', 'deleteSelected'],
        \App\Livewire\Admin\Subscribers::class => ['delete', 'deleteSelected'],
        \App\Livewire\Admin\Media::class => ['delete'],
    ];

    public const MESSAGE = 'This is switched off in the demo.';

    public static function enabled(): bool
    {
        return (bool) config('cms.demo.enabled');
    }

    /** Is the signed-in user the demo account? */
    public static function active(?User $user = null): bool
    {
        $user ??= auth()->user();
        return $user !== null && $user->role === 'demo';
    }

    public static function blocks(object $component, string $method): bool
    {
        if (in_array($method, self::BLOCKED['*'], true)) {
            return true;
        }
        foreach (self::BLOCKED as $class => $methods) {
            if ($class !== '*' && $component instanceof $class && in_array($method, $methods, true)) {
                return true;
            }
        }
        return false;
    }

    /** When the content is next restored (resets run on the clock: every N minutes from the top of the hour). */
    public static function nextReset(): Carbon
    {
        $every = max(5, min(1440, (int) config('cms.demo.reset_minutes', 60)));
        $now = now();
        $minutes = $now->hour * 60 + $now->minute;
        $next = (intdiv($minutes, $every) + 1) * $every;
        return $now->copy()->startOfDay()->addMinutes($next);
    }

    /**
     * Personal data shown to the demo account: "jane.doe@gmail.com" → "j•••@g••••.com", "+971 50 123 4567" →
     * "+971 •• ••• ••67". Other users see the value unchanged.
     */
    public static function mask(?string $value, string $type = 'email'): ?string
    {
        if ($value === null || $value === '' || !self::active()) {
            return $value;
        }
        return match ($type) {
            'email' => preg_replace_callback('/([^\s@])[^\s@]*@([^\s@.])[^\s@]*(\.[a-z]{2,})(?=\s|$|[,;])/iu',
                fn ($m) => $m[1] . '•••@' . $m[2] . '••••' . $m[3], $value),
            'phone' => preg_replace('/\d(?=(?:\D*\d){2})/', '•', $value),
            'ip' => '•••',
            default => '•••',
        };
    }
}
