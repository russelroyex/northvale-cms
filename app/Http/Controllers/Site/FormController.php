<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\NewsletterSubscriber;
use App\Support\CmsMailer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FormController extends Controller
{
    /** Bots fill hidden fields or submit instantly; pretend success so they learn nothing. */
    protected function isSpam(Request $request): bool
    {
        if (filled($request->input('website'))) {
            return true;
        }
        $t = (int) $request->input('_ts', 0);
        return $t > 0 && (now()->getTimestampMs() - $t) < 2000;
    }

    protected function captchaPasses(Request $request, string $action): bool
    {
        if (!setting('recaptcha.enabled') || !setting('recaptcha.secret_key')) {
            return true;
        }
        try {
            $r = Http::asForm()->timeout(8)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => setting('recaptcha.secret_key'), 'response' => (string) $request->input('_captcha'), 'remoteip' => $request->ip(),
            ])->json();
        } catch (\Throwable $e) {
            report($e);
            return false;
        }
        return ($r['success'] ?? false) && ($r['score'] ?? 0) >= (float) setting('recaptcha.min_score', 0.5)
            && (!isset($r['action']) || $r['action'] === $action);
    }

    protected function sourceUrl(Request $request): ?string
    {
        $ref = (string) $request->headers->get('referer');
        return $ref && parse_url($ref, PHP_URL_HOST) === $request->getHost() ? mb_substr($ref, 0, 500) : null;
    }

    /** Answer in the language of the page the form was sent from. */
    protected function useLanguage(Request $request): void
    {
        $lang = $request->input('_lang');
        if ($lang === 'ar' && \App\Support\I18n\Locale::arabicEnabled()) {
            app()->setLocale('ar');
        }
    }

    public function contact(Request $request): JsonResponse
    {
        $this->useLanguage($request);
        if ($this->isSpam($request)) {
            return response()->json(['ok' => true, 'message' => setting_l('contact.success_message')]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'company' => ['nullable', 'string', 'max:190'],
            'phone' => ['nullable', 'string', 'max:60', 'regex:/^[0-9+().\-\s]*$/'],
            'message' => ['nullable', 'string', 'max:5000'],
            'service' => ['nullable', 'string', 'max:190'],
            'budget' => ['nullable', 'string', 'max:190'],
            'extra' => ['nullable', 'array', 'max:20'],
            'extra.*' => ['nullable', 'string', 'max:1000'],
            'consent' => ['nullable', 'boolean'],
        ], [
            'name.required' => __('Please enter your name.'),
            'email.required' => __('Please enter your email address.'),
            'email.email' => __('Please enter a valid email address.'),
            'phone.regex' => __('Please enter a valid phone number.'),
        ]);
        if (!$this->captchaPasses($request, 'contact')) {
            return response()->json(['ok' => false, 'message' => __('We could not verify the request. Please try again.')], 422);
        }
        $lead = Lead::create([
            'name' => strip_tags($data['name']), 'email' => $data['email'], 'company' => isset($data['company']) ? strip_tags($data['company']) : null,
            'phone' => $data['phone'] ?? null, 'message' => isset($data['message']) ? strip_tags($data['message']) : null,
            'service' => $data['service'] ?? null, 'budget' => $data['budget'] ?? null,
            'data' => array_filter(['extra' => array_map('strip_tags', $data['extra'] ?? []), 'consent' => $data['consent'] ?? null,
                'language' => app()->getLocale() === 'ar' ? 'Arabic' : null]),
            'status' => 'new', 'source_url' => $this->sourceUrl($request), 'ip' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ]);
        defer(function () use ($lead) {
            $tokens = $lead->tokens();
            if ($to = setting('contact.notify_emails')) {
                CmsMailer::send('lead_notification', $to, $tokens, $lead->email);
            }
            // never in demo mode: a public demo must not send mail to addresses typed in by strangers
            if (setting('contact.autoresponder') && !\App\Support\Demo::enabled()) {
                CmsMailer::send('lead_autoreply', $lead->email, $tokens);
            }
        });

        return response()->json(['ok' => true, 'message' => setting_l('contact.success_message')]);
    }

    public function newsletter(Request $request): JsonResponse
    {
        $this->useLanguage($request);
        if ($this->isSpam($request)) {
            return response()->json(['ok' => true, 'message' => setting_l('newsletter.success_message')]);
        }
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:190']], [
            'email.required' => __('Please enter your email address.'), 'email.email' => __('Please enter a valid email address.'),
        ]);
        if (!$this->captchaPasses($request, 'newsletter')) {
            return response()->json(['ok' => false, 'message' => __('We could not verify the request. Please try again.')], 422);
        }
        $sub = NewsletterSubscriber::firstOrCreate(['email' => Str::lower($data['email'])],
            ['status' => 'subscribed', 'source_url' => $this->sourceUrl($request), 'ip' => $request->ip(), 'language' => app()->getLocale()]);
        if ($sub->wasRecentlyCreated && !\App\Support\Demo::enabled()) {
            defer(fn () => CmsMailer::send('newsletter_welcome', $sub->email, ['email' => $sub->email]));
        } elseif ($sub->status !== 'subscribed') {
            $sub->update(['status' => 'subscribed']);
        }
        return response()->json(['ok' => true, 'message' => setting_l('newsletter.success_message')]);
    }
}
