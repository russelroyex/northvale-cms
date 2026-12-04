<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/** Redirects an editor to a short-lived signed URL that renders the draft and/or another theme. */
class PreviewController extends Controller
{
    public function show(Request $request)
    {
        $scope = (string) $request->query('scope', '');
        $theme = (string) $request->query('theme', '');
        $params = ['_draft' => 1];
        if ($theme) {
            $params['_theme'] = $theme;
        }
        $expires = now()->addMinutes(30);
        $r = $request->query('lang') === 'ar' && \App\Support\I18n\Locale::arabicEnabled() ? 'ar.' : '';
        if (str_starts_with($scope, 'page:')) {
            $page = Page::findOrFail((int) substr($scope, 5));
            return match ($page->template) {
                'home' => redirect(URL::temporarySignedRoute($r . 'home', $expires, $params)),
                'post' => ($p = Post::published()->latest('published_at')->first())
                    ? redirect(URL::temporarySignedRoute($r . 'post', $expires, ['slug' => $p->slug] + $params)) : back(),
                'service' => ($s = Service::active()->ordered()->first())
                    ? redirect(URL::temporarySignedRoute($r . 'service', $expires, ['slug' => $s->slug] + $params)) : back(),
                default => redirect(URL::temporarySignedRoute($r . 'page', $expires, ['slug' => $page->slug] + $params)),
            };
        }
        if ($post = $request->query('post')) {
            $p = Post::findOrFail((int) $post);
            return redirect(URL::temporarySignedRoute($r . 'post', $expires, ['slug' => $p->slug] + $params));
        }
        // header/footer or theme preview: show the home page
        return redirect(URL::temporarySignedRoute($r . 'home', $expires, $params));
    }
}
