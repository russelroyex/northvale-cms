<?php

namespace App\Support\Analytics;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/** Read-side queries for the first-party analytics (works on MySQL and SQLite). */
class Stats
{
    public function __construct(public CarbonImmutable $from, public CarbonImmutable $to)
    {
    }

    public static function lastDays(int $days): self
    {
        $to = CarbonImmutable::now()->endOfDay();
        return new self($to->subDays($days - 1)->startOfDay(), $to);
    }

    protected function pv()
    {
        return DB::table('analytics_pageviews')->whereBetween('viewed_at', [$this->from, $this->to]);
    }

    protected function sessions()
    {
        return DB::table('analytics_sessions')->whereBetween('started_at', [$this->from, $this->to]);
    }

    public function totals(): array
    {
        $sessions = (clone $this->sessions())->count();
        $views = (clone $this->pv())->count();
        $visitors = (int) DB::query()->fromSub((clone $this->sessions())->selectRaw('DATE(started_at) as d, visitor_hash')->distinct(), 'x')->count();
        $bounces = (clone $this->sessions())->where('pageviews', '<=', 1)->count();
        $duration = (int) (clone $this->sessions())->avg('duration_seconds');
        return [
            'visitors' => $visitors, 'views' => $views, 'sessions' => $sessions,
            'bounce_rate' => $sessions ? round($bounces / $sessions * 100, 1) : null,
            'avg_duration' => $sessions ? $duration : null,
            'pages_per_session' => $sessions ? round($views / $sessions, 2) : null,
        ];
    }

    /** @return array{labels:array,views:array,visitors:array} */
    public function daily(): array
    {
        $views = (clone $this->pv())->selectRaw('DATE(viewed_at) as d, COUNT(*) as n')->groupBy('d')->pluck('n', 'd');
        $visitors = DB::query()->fromSub((clone $this->sessions())->selectRaw('DATE(started_at) as d, visitor_hash')->distinct(), 'x')
            ->selectRaw('d, COUNT(*) as n')->groupBy('d')->pluck('n', 'd');
        $out = ['labels' => [], 'views' => [], 'visitors' => []];
        foreach (CarbonPeriod::create($this->from, $this->to) as $day) {
            $k = $day->toDateString();
            $out['labels'][] = $day->format('j M');
            $out['views'][] = (int) ($views[$k] ?? 0);
            $out['visitors'][] = (int) ($visitors[$k] ?? 0);
        }
        return $out;
    }

    public function topPages(int $limit = 10)
    {
        return (clone $this->pv())->selectRaw('path, MAX(title) as title, COUNT(*) as views, COUNT(DISTINCT session_id) as sessions')
            ->groupBy('path')->orderByDesc('views')->limit($limit)->get();
    }

    public function landing(int $limit = 10)
    {
        return (clone $this->sessions())->selectRaw('landing_path as path, COUNT(*) as n')->groupBy('landing_path')->orderByDesc('n')->limit($limit)->get();
    }

    public function exits(int $limit = 10)
    {
        return (clone $this->sessions())->selectRaw('exit_path as path, COUNT(*) as n')->groupBy('exit_path')->orderByDesc('n')->limit($limit)->get();
    }

    public function referrers(int $limit = 10)
    {
        return (clone $this->sessions())->selectRaw("COALESCE(referrer_host, '(direct)') as source, COUNT(*) as n")
            ->groupBy('source')->orderByDesc('n')->limit($limit)->get();
    }

    public function campaigns(int $limit = 10)
    {
        return (clone $this->sessions())->whereNotNull('utm_source')
            ->selectRaw("utm_source as source, COALESCE(utm_medium, '') as medium, COALESCE(utm_campaign, '') as campaign, COUNT(*) as n")
            ->groupBy('utm_source', 'utm_medium', 'utm_campaign')->orderByDesc('n')->limit($limit)->get();
    }

    public function breakdown(string $col, int $limit = 8)
    {
        return (clone $this->sessions())->selectRaw("COALESCE($col, 'Unknown') as label, COUNT(*) as n")->groupBy('label')->orderByDesc('n')->limit($limit)->get();
    }

    public function countries(int $limit = 12)
    {
        return (clone $this->sessions())->whereNotNull('country_code')
            ->selectRaw('country_code as code, MAX(country) as name, COUNT(DISTINCT visitor_hash) as n')->groupBy('country_code')->orderByDesc('n')->limit($limit)->get();
    }

    public function cities(int $limit = 10)
    {
        return (clone $this->sessions())->whereNotNull('city')
            ->selectRaw('city, MAX(country) as country, COUNT(*) as n')->groupBy('city')->orderByDesc('n')->limit($limit)->get();
    }

    public function unknownLocation(): int
    {
        return (clone $this->sessions())->whereNull('country_code')->count();
    }
}
