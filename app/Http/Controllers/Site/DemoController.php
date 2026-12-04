<?php

namespace App\Http\Controllers\Site;

use App\Cms\ThemeRegistry;
use App\Http\Controllers\Controller;
use App\Support\Demo;
use App\Support\I18n\Locale;

/**
 * /landing
 *  1. If public/landing/index.html exists, that static page is shown (edit the folder freely: index.html, css/, js/,
 *     assets/). Apache and Nginx normally serve the folder directly; this route covers servers that pass /landing
 *     to Laravel (e.g. php artisan serve) and adds <base href="/landing/"> so relative paths still work.
 *  2. Otherwise, in demo mode, the built-in overview page (designs + demo login). Without demo mode: 404.
 */
class DemoController extends Controller
{
    public function landing(ThemeRegistry $themes)
    {
        $static = public_path('landing/index.html');
        if (is_file($static)) {
            $html = file_get_contents($static);
            if (!preg_match('/<base\s/i', $html)) {
                $html = preg_replace('/<head([^>]*)>/i', '<head$1><base href="/landing/">', $html, 1);
            }
            return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
        }

        abort_unless(Demo::enabled(), 404);
        $all = $themes->available();
        $list = [];
        foreach ($themes->installed() as $slug) {
            $m = $all[$slug];
            $img = 'themes/' . $slug . '/preview.jpg';
            $list[] = [
                'slug' => $slug,
                'name' => $m['name'] ?? $slug,
                'description' => $m['description'] ?? '',
                'preview' => is_file(public_path($img)) ? '/' . $img . '?v=' . filemtime(public_path($img)) : null,
                'active' => $slug === $themes->activeSlug(),
            ];
        }
        return response()->view('demo.landing', [
            'themes' => $list,
            'arabic' => Locale::arabicEnabled(),
            'demo' => config('cms.demo'),
            'adminUrl' => route('admin.login'),
            'siteName' => setting('site.name', 'NorthVale Partners'),
        ])->header('X-Robots-Tag', 'noindex');
    }
}
