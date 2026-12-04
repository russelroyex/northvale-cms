<?php

namespace App\Http\Controllers\Site;

use App\Cms\PageRenderer;
use App\Cms\ThemeRegistry;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    public function __construct(protected PageRenderer $renderer, protected ThemeRegistry $themes)
    {
    }

    /** Admins can preview an installed theme without activating it (?_theme=slug on a signed URL). */
    protected function applyPreview(Request $request): bool
    {
        if (!$request->has('_draft') && !$request->has('_theme')) {
            return false;
        }
        // previews need a valid short-lived signature *and* a signed-in editor
        if (!$request->hasValidSignature() || !auth()->check() || !auth()->user()->is_active) {
            abort(403, 'This preview link has expired. Open the preview again from the admin panel.');
        }
        if ($request->filled('_theme')) {
            $this->themes->useForRequest($request->query('_theme'));
        }
        return $request->boolean('_draft');
    }

    public function home(Request $request)
    {
        $draft = $this->applyPreview($request);
        $page = Page::where('template', 'home')->where('slug', '')->firstOrFail();
        abort_unless($draft || $page->status === 'published', 404);
        return $this->renderer->render($page, [], [], $draft);
    }

    public function page(Request $request, string $slug)
    {
        $draft = $this->applyPreview($request);
        $page = Page::where('slug', $slug)->whereNotIn('template', ['service', 'post'])->firstOrFail();
        abort_unless($draft || $page->status === 'published', 404);
        return $this->renderer->render($page, [], [], $draft);
    }

    public function post(Request $request, string $slug)
    {
        $draft = $this->applyPreview($request);
        $post = Post::where('slug', $slug)->with('category')->firstOrFail();
        abort_unless($post->isPublished() || auth()->check(), 404);
        $layout = Page::where('template', 'post')->firstOrFail();
        $suffix = setting_l('seo.title_suffix', '');
        $image = $post->og_image ?: $post->cover_image;
        return $this->renderer->render($layout, ['post' => $post], [
            'title' => $post->meta_title ?: $post->title . $suffix,
            'description' => $post->meta_description ?: ($post->excerpt ?: setting_l('seo.default_description')),
            'canonical' => app()->getLocale() !== 'en' ? url()->current() : ($post->canonical_url ?: $post->url()),
            'og_type' => 'article',
            'og_title' => $post->og_title ?: $post->title,
            'og_description' => $post->og_description ?: $post->excerpt,
            'image' => $image,
            'index' => $post->robots_index && $post->isPublished(),
            'published_time' => $post->published_at?->toIso8601String(),
            'jsonld' => [
                '@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $post->title,
                'description' => $post->excerpt, 'image' => $image ? url($image) : null,
                'datePublished' => $post->published_at?->toIso8601String(), 'dateModified' => $post->updated_at?->toIso8601String(),
                'author' => ['@type' => 'Person', 'name' => $post->author_name ?: setting('seo.organization_name')],
                'publisher' => ['@type' => 'Organization', 'name' => setting('seo.organization_name')],
                'mainEntityOfPage' => $post->url(),
            ],
        ], $draft);
    }

    public function service(Request $request, string $slug)
    {
        $draft = $this->applyPreview($request);
        $service = Service::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $layout = Page::where('template', 'service')->first();
        if (!$layout) {
            // themes without a service-detail design fall back to the services page
            return redirect(\App\Support\I18n\Locale::prefix() . '/services#services');
        }
        $suffix = setting_l('seo.title_suffix', '');
        return $this->renderer->render($layout, ['service' => $service], [
            'title' => $service->meta_title ?: $service->title . $suffix,
            'description' => $service->meta_description ?: ($service->summary ?: setting_l('seo.default_description')),
            'canonical' => app()->getLocale() !== 'en' ? url()->current() : $service->url(),
            'image' => $service->image,
        ], $draft);
    }
}
