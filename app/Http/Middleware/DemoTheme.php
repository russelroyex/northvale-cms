<?php

namespace App\Http\Middleware;

use App\Cms\ThemeRegistry;
use App\Support\Demo;
use Closure;
use Illuminate\Http\Request;

/**
 * Demo mode only: visitors can look at every installed theme without signing in. "?theme=<slug>" picks one for the
 * rest of the visit (kept in the session), "?theme=default" goes back to the active theme. The site's active theme
 * and its content are not changed.
 */
class DemoTheme
{
    public function __construct(protected ThemeRegistry $themes)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        if (!Demo::enabled() || !$request->hasSession()) {
            return $next($request);
        }
        $installed = $this->themes->installed();
        if ($request->filled('theme')) {
            $pick = (string) $request->query('theme');
            if (in_array($pick, $installed, true)) {
                $request->session()->put('demo_theme', $pick);
            } else {
                $request->session()->forget('demo_theme');
            }
        }
        $slug = $request->session()->get('demo_theme');
        $this->themes->useForVisitor($slug && in_array($slug, $installed, true) ? $slug : null);
        return $next($request);
    }
}
