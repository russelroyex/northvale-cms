<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Only active CMS users reach the admin panel. Deactivated accounts are signed out immediately. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next, ?string $role = null)
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('admin.login');
        }
        if (!$user->is_active || ($user->isDemo() && !\App\Support\Demo::enabled())) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('admin.login')->withErrors(['email' => 'Your account has been deactivated.']);
        }
        if ($role === 'admin' && !$user->isAdmin()) {
            abort(403, 'Only administrators can open this page.');
        }
        return $next($request);
    }
}
