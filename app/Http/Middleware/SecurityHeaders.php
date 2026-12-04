<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Adds the security headers configured in config/security.php to every web response. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        foreach ((array) config('security.headers', []) as $name => $value) {
            if ($value !== null && $value !== '') {
                $response->headers->set($name, $value);
            }
        }

        $allowed = self::framingOrigins();
        if ($allowed) {
            $response->headers->remove('X-Frame-Options');
            $response->headers->set('Content-Security-Policy', "frame-ancestors 'self' " . implode(' ', $allowed));
        } else {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
            $response->headers->set('Content-Security-Policy', "frame-ancestors 'self'");
        }

        if ($request->secure() && ($hsts = (string) config('security.hsts'))) {
            $response->headers->set('Strict-Transport-Security', $hsts);
        }
        return $response;
    }

    /** Valid origins from ALLOW_FRAMING_FROM ("https://a.com https://www.a.com"); anything else is ignored. */
    public static function framingOrigins(): array
    {
        $out = [];
        foreach (preg_split('/[\s,]+/', (string) config('security.allow_framing_from', ''), -1, PREG_SPLIT_NO_EMPTY) as $o) {
            $o = rtrim($o, '/');
            if (preg_match('#^https?://(\*\.)?[a-z0-9.-]+(:\d+)?$#i', $o)) {
                $out[] = strtolower($o);
            }
        }
        return array_values(array_unique($out));
    }
}
