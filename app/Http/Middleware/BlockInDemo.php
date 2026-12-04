<?php

namespace App\Http\Middleware;

use App\Support\Demo;
use Closure;
use Illuminate\Http\Request;

/** Routes the demo account may not use (e.g. exports of leads and subscribers). */
class BlockInDemo
{
    public function handle(Request $request, Closure $next)
    {
        if (Demo::active($request->user())) {
            return redirect()->back(fallback: route('admin.dashboard'))->with('toast_error', Demo::MESSAGE);
        }
        return $next($request);
    }
}
