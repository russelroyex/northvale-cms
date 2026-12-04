<?php

namespace App\Support\Analytics;

use Illuminate\Http\Request;
use MaxMind\Db\Reader;

/**
 * Country/city lookup. Uses a MaxMind GeoLite2-City (or -Country) .mmdb file when its path is set in
 * Settings → Global → Analytics, otherwise the CDN country header (Cloudflare CF-IPCountry) if present.
 * Without either, location is stored as unknown — it is never guessed.
 */
class Geo
{
    protected static ?Reader $reader = null;

    public static function available(): bool
    {
        $p = setting('analytics.geoip_path');
        return $p && is_readable($p);
    }

    public static function lookup(Request $request): array
    {
        $out = ['code' => null, 'country' => null, 'city' => null];
        if (self::available()) {
            try {
                self::$reader ??= new Reader(setting('analytics.geoip_path'));
                $r = self::$reader->get($request->ip());
                if ($r) {
                    $out['code'] = $r['country']['iso_code'] ?? null;
                    $out['country'] = $r['country']['names']['en'] ?? null;
                    $out['city'] = $r['city']['names']['en'] ?? null;
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
        if (!$out['code'] && ($cc = $request->header('CF-IPCountry')) && preg_match('/^[A-Z]{2}$/', $cc) && !in_array($cc, ['XX', 'T1'], true)) {
            $out['code'] = $cc;
            $out['country'] = \Locale::getDisplayRegion('-' . $cc, 'en') ?: $cc;
        }
        return $out;
    }
}
