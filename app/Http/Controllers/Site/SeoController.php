<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;

class SeoController extends Controller
{
    public function sitemap()
    {
        $urls = [];
        foreach (Page::published()->where('show_in_sitemap', true)->where('robots_index', true)->whereNotIn('template', ['post', 'service'])->get() as $p) {
            $urls[] = ['loc' => $p->canonical_url ?: $p->url(), 'lastmod' => $p->updated_at, 'priority' => $p->isHome() ? '1.0' : '0.8'];
        }
        foreach (Post::published()->where('robots_index', true)->orderByDesc('published_at')->get() as $p) {
            $urls[] = ['loc' => $p->canonical_url ?: $p->url(), 'lastmod' => $p->updated_at, 'priority' => '0.6'];
        }
        if (Page::where('template', 'service')->exists()) {
            foreach (Service::active()->ordered()->get() as $s) {
                $urls[] = ['loc' => $s->url(), 'lastmod' => $s->updated_at, 'priority' => '0.7'];
            }
        }
        // Arabic addresses of the same pages (/ar/…) when the Arabic site is on
        if (\App\Support\I18n\Locale::arabicEnabled()) {
            $base = rtrim(url('/'), '/');
            foreach ($urls as $u) {
                if (str_starts_with($u['loc'], $base)) {
                    $path = substr($u['loc'], strlen($base)) ?: '/';
                    $urls[] = ['loc' => $base . '/ar' . ($path === '/' ? '' : $path), 'lastmod' => $u['lastmod'], 'priority' => $u['priority']];
                }
            }
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>' . e($u['loc']) . '</loc><lastmod>' . $u['lastmod']?->toAtomString() . '</lastmod><priority>' . $u['priority'] . "</priority></url>\n";
        }
        return response($xml . '</urlset>', 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function robots()
    {
        $lines = ['User-agent: *'];
        if (!setting('seo.robots_index', true)) {
            $lines[] = 'Disallow: /';
        } else {
            $lines[] = 'Disallow: /' . cms_admin_path() . '/';
            $lines[] = 'Disallow: /forms/';
            $lines[] = '';
            $lines[] = 'Sitemap: ' . route('sitemap');
        }
        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain']);
    }
}
