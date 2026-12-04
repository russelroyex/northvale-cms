<?php

namespace App\Http\Middleware;

use App\Support\I18n\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Public pages: English at "/", Arabic at "/ar/…" (only while Arabic is enabled in Settings). */
class SetLocale
{
    public function handle(Request $request, Closure $next, string $lang = 'en')
    {
        if ($lang !== Locale::DEFAULT && !Locale::arabicEnabled()) {
            // Arabic switched off: send visitors to the same page in English
            return redirect(Locale::switchUrl(Locale::DEFAULT), 302);
        }
        app()->setLocale($lang);
        Carbon::setLocale($lang);
        return $next($request);
    }
}
