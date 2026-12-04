<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsPageview;
use App\Models\AnalyticsSession;
use App\Support\Analytics\Geo;
use App\Support\Analytics\UserAgent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * First-party, cookie-less analytics. A visitor is an anonymous hash of (daily rotating salt + IP + user agent),
 * so nothing personal is stored and visitors cannot be followed across days. Bots and logged-in editors are ignored.
 */
class TrackController extends Controller
{
    public function collect(Request $request)
    {
        if (!setting('analytics.enabled')) {
            return response()->noContent();
        }
        $data = json_decode($request->getContent(), true) ?: $request->all();
        $ua = (string) $request->userAgent();
        if (UserAgent::isBot($ua) || ($request->user() && setting('analytics.exclude_admins'))
            || $request->header('Purpose') === 'prefetch' || $request->header('Sec-Purpose')) {
            return response()->noContent();
        }
        $type = $data['t'] ?? 'pv';
        if ($type === 'ping') {
            $pv = AnalyticsPageview::find((int) ($data['id'] ?? 0));
            if ($pv && hash_equals((string) ($data['k'] ?? ''), $this->pvKey($pv->id))) {
                $secs = max(0, min(3600, (int) ($data['d'] ?? 0)));
                if ($secs > $pv->duration_seconds) {
                    $pv->update(['duration_seconds' => $secs]);
                    $s = $pv->session;
                    $s->update(['duration_seconds' => max($s->duration_seconds, $pv->viewed_at->diffInSeconds($s->started_at, true) + $secs)]);
                }
            }
            return response()->noContent();
        }

        $path = '/' . ltrim(Str::limit((string) parse_url((string) ($data['u'] ?? '/'), PHP_URL_PATH), 480, ''), '/');
        $salt = Cache::remember('analytics.salt.' . now()->toDateString(), 90000, fn () => Str::random(32));
        $visitor = hash('sha256', $salt . '|' . $request->ip() . '|' . $ua . '|' . $request->getHost());
        $now = now();
        $session = AnalyticsSession::where('visitor_hash', $visitor)->where('last_seen_at', '>=', $now->copy()->subMinutes(30))
            ->orderByDesc('last_seen_at')->first();
        if (!$session) {
            $ref = (string) ($data['r'] ?? '');
            $refHost = $ref ? parse_url($ref, PHP_URL_HOST) : null;
            if ($refHost === $request->getHost()) {
                $refHost = null;
                $ref = '';
            }
            $parsed = UserAgent::parse($ua);
            $geo = Geo::lookup($request);
            parse_str((string) parse_url((string) ($data['u'] ?? ''), PHP_URL_QUERY), $q);
            $session = AnalyticsSession::create([
                'session_hash' => hash('sha256', $visitor . '|' . $now->timestamp . '|' . Str::random(8)),
                'visitor_hash' => $visitor, 'started_at' => $now, 'last_seen_at' => $now,
                'landing_path' => $path, 'exit_path' => $path,
                'referrer_host' => $refHost ? Str::limit(preg_replace('/^www\./', '', $refHost), 250, '') : null,
                'referrer_url' => $ref ? Str::limit($ref, 990, '') : null,
                'utm_source' => isset($q['utm_source']) ? Str::limit((string) $q['utm_source'], 110, '') : null,
                'utm_medium' => isset($q['utm_medium']) ? Str::limit((string) $q['utm_medium'], 110, '') : null,
                'utm_campaign' => isset($q['utm_campaign']) ? Str::limit((string) $q['utm_campaign'], 110, '') : null,
                'device' => $parsed['device'], 'browser' => $parsed['browser'], 'os' => $parsed['os'],
                'country_code' => $geo['code'], 'country' => $geo['country'], 'city' => $geo['city'],
                'pageviews' => 0,
            ]);
        }
        $pv = AnalyticsPageview::create(['session_id' => $session->id, 'path' => $path,
            'title' => Str::limit(strip_tags((string) ($data['ti'] ?? '')), 250, ''), 'viewed_at' => $now]);
        $session->update(['last_seen_at' => $now, 'exit_path' => $path, 'pageviews' => $session->pageviews + 1]);
        return response()->json(['id' => $pv->id, 'k' => $this->pvKey($pv->id)]);
    }

    protected function pvKey(int $id): string
    {
        return substr(hash_hmac('sha256', 'pv' . $id, config('app.key')), 0, 16);
    }
}
