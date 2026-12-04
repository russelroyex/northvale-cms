<?php

namespace App\Support;

use App\Models\EmailLog;
use App\Models\EmailTemplate;
use Illuminate\Support\Facades\Mail;

/**
 * Sends the editable email templates through the SMTP account configured in Settings → Global → Email delivery.
 * When delivery is not configured nothing is sent and the attempt is logged as "skipped" (never reported as sent).
 */
class CmsMailer
{
    public static function configured(): bool
    {
        return (bool) setting('mail.enabled') && setting('mail.host') && setting('mail.from_address');
    }

    protected static function mailer()
    {
        config(['mail.mailers.cms' => [
            'transport' => 'smtp',
            'host' => setting('mail.host'),
            'port' => (int) setting('mail.port', 587),
            'encryption' => setting('mail.encryption') === 'none' ? null : setting('mail.encryption'),
            'username' => setting('mail.username') ?: null,
            'password' => setting('mail.password') ?: null,
            'timeout' => 15,
        ]]);
        app('mail.manager')->purge('cms');
        return Mail::mailer('cms');
    }

    public static function render(EmailTemplate $t, array $tokens): array
    {
        $tokens += ['site_name' => setting('site.name'), 'site_url' => url('/')];
        $subject = preg_replace_callback('/\{\{\s*(\w+)\s*\}\}/', fn ($m) => (string) ($tokens[$m[1]] ?? ''), $t->subject);
        $body = preg_replace_callback('/\{\{\s*(\w+)\s*\}\}/', fn ($m) => e((string) ($tokens[$m[1]] ?? '')), $t->body);
        return [$subject, $body];
    }

    /** @return array{ok:bool,status:string,error:?string} */
    public static function send(string $key, string|array $to, array $tokens, ?string $replyTo = null, bool $force = false): array
    {
        $t = EmailTemplate::where('key', $key)->first();
        if (!$t || (!$t->is_active && !$force)) {
            return ['ok' => false, 'status' => 'inactive', 'error' => null];
        }
        [$subject, $body] = self::render($t, $tokens);
        $recipients = array_values(array_filter(array_map('trim', is_array($to) ? $to : preg_split('/[,;\s]+/', $to)),
            fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
        if (!$recipients) {
            return ['ok' => false, 'status' => 'no_recipients', 'error' => null];
        }
        if (!self::configured()) {
            foreach ($recipients as $r) {
                EmailLog::create(['template_key' => $key, 'to' => $r, 'subject' => $subject, 'status' => 'skipped',
                    'error' => 'Email delivery is not configured', 'created_at' => now()]);
            }
            return ['ok' => false, 'status' => 'not_configured', 'error' => 'Email delivery is not configured (Settings → Global → Email delivery).'];
        }
        try {
            self::mailer()->html($body, function ($m) use ($recipients, $subject, $replyTo) {
                $m->to($recipients)->subject($subject)->from(setting('mail.from_address'), setting('mail.from_name') ?: setting('site.name'));
                if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                    $m->replyTo($replyTo);
                }
            });
            foreach ($recipients as $r) {
                EmailLog::create(['template_key' => $key, 'to' => $r, 'subject' => $subject, 'status' => 'sent', 'created_at' => now()]);
            }
            return ['ok' => true, 'status' => 'sent', 'error' => null];
        } catch (\Throwable $e) {
            foreach ($recipients as $r) {
                EmailLog::create(['template_key' => $key, 'to' => $r, 'subject' => $subject, 'status' => 'failed',
                    'error' => mb_substr($e->getMessage(), 0, 1000), 'created_at' => now()]);
            }
            report($e);
            return ['ok' => false, 'status' => 'failed', 'error' => $e->getMessage()];
        }
    }
}
