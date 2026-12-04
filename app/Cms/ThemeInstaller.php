<?php

namespace App\Cms;

use App\Models\Media;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use App\Models\Service;
use App\Models\Theme;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Installs a theme: imports its images into the media library, makes sure the pages it designs exist,
 * and creates its original section layout. Installing never changes content created for other themes.
 */
class ThemeInstaller
{
    public function __construct(protected ThemeRegistry $themes)
    {
    }

    public function install(string $slug, bool $activate = false): Theme
    {
        $m = $this->themes->manifest($slug);
        $theme = Theme::updateOrCreate(['slug' => $slug], ['name' => $m['name'], 'version' => $m['version'] ?? '1.0.0']);
        if (!$theme->installed_at) {
            $theme->forceFill(['installed_at' => now(), 'settings' => $theme->settings ?? []])->save();
        }
        $this->importMedia($slug);
        $this->ensurePages($slug);
        $this->ensureMenus();
        $store = app(SectionStore::class);
        $store->ensure('chrome:header', $slug);
        $store->ensure('chrome:footer', $slug);
        foreach (Page::all() as $page) {
            $store->ensure($page->scope(), $slug);
        }
        $this->resolvePlaceholders($slug);
        if ($activate) {
            $this->activate($slug);
        }
        return $theme;
    }

    public function activate(string $slug): void
    {
        DB::transaction(function () use ($slug) {
            Theme::query()->update(['is_active' => false]);
            Theme::where('slug', $slug)->update(['is_active' => true]);
        });
        $this->themes->forgetActive();
    }

    /** Map theme asset paths (assets/images/…) to media-library URLs. */
    public function localise($value)
    {
        if (is_array($value)) {
            return array_map(fn ($v) => $this->localise($v), $value);
        }
        if (is_string($value) && str_starts_with($value, 'assets/images/')) {
            return '/storage/media/' . substr($value, strlen('assets/images/'));
        }
        return $value;
    }

    public function importMedia(string $slug): int
    {
        $dir = $this->themes->basePath($slug) . '/media/images';
        if (!is_dir($dir)) {
            return 0;
        }
        $n = 0;
        foreach (File::allFiles($dir) as $file) {
            $rel = str_replace('\\', '/', $file->getRelativePathname());
            $path = 'media/' . $rel;
            if (!Storage::disk('public')->exists($path)) {
                Storage::disk('public')->put($path, File::get($file->getPathname()));
            }
            if (!Media::where('path', $path)->exists()) {
                $abs = Storage::disk('public')->path($path);
                $mime = File::mimeType($abs) ?: 'application/octet-stream';
                if (str_ends_with($rel, '.svg')) {
                    $mime = 'image/svg+xml';
                }
                [$w, $h] = str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml' ? (@getimagesize($abs) ?: [null, null]) : [null, null];
                Media::create([
                    'disk' => 'public', 'path' => $path, 'filename' => basename($rel),
                    'folder' => trim(dirname($rel), '.') ?: 'photos', 'mime' => $mime, 'size' => filesize($abs),
                    'width' => $w, 'height' => $h, 'hash' => hash_file('sha256', $abs),
                    'alt' => null, 'title' => pathinfo($rel, PATHINFO_FILENAME),
                ]);
                $n++;
            }
        }
        return $n;
    }

    public function ensurePages(string $slug): void
    {
        $m = $this->themes->manifest($slug);
        $seed = collect($this->themes->seed($slug)['pages'] ?? [])->keyBy('key');
        foreach ($m['pages'] as $key => $info) {
            $template = str_starts_with($key, 'legal:') ? 'legal' : $key;
            $pageSlug = match ($template) {
                'home' => '',
                'service' => '__service',
                'post' => '__post',
                default => $info['slug'] ?? $key,
            };
            $q = Page::query();
            $exists = $template === 'legal' || $template === 'custom'
                ? $q->where('slug', $pageSlug)->exists()
                : $q->where('template', $template)->exists();
            if ($exists) {
                continue;
            }
            $s = $seed[$key] ?? [];
            $metaTitle = preg_replace('/^Home 0\d/', 'Home', $s['meta_title'] ?? $info['title']);
            Page::create([
                'title' => match ($template) { 'service' => 'Service detail (layout)', 'post' => 'Blog article (layout)', default => $info['title'] },
                'slug' => $pageSlug, 'template' => $template, 'is_system' => true, 'status' => 'published', 'published_at' => now(),
                'meta_title' => $metaTitle, 'meta_description' => $s['meta_description'] ?? null,
                'show_in_sitemap' => !in_array($template, ['service', 'post'], true),
            ]);
        }
        // standard pages the theme has no HTML for but can build from its "compose" rules (e.g. Team, service detail)
        foreach (['team' => ['Our Team', 'team'], 'service' => ['Service detail (layout)', '__service']] as $template => [$title, $pageSlug]) {
            if (isset($m['compose'][$template]) && !Page::where('template', $template)->exists()) {
                Page::create(['title' => $title, 'slug' => $pageSlug, 'template' => $template, 'is_system' => true, 'status' => 'published',
                    'published_at' => now(), 'meta_title' => $title . setting('seo.title_suffix', ''),
                    'show_in_sitemap' => $template !== 'service']);
            }
        }
    }

    public function ensureMenus(): void
    {
        $header = Menu::firstOrCreate(['location' => 'header'], ['name' => 'Main navigation']);
        if ($header->allItems()->exists()) {
            return;
        }
        $pages = Page::whereIn('template', ['home', 'about', 'team', 'services', 'portfolio', 'blog', 'contact'])->get()->keyBy('template');
        $sort = 0;
        $add = function (string $label, ?Page $page, ?MenuItem $parent = null, ?string $url = null) use ($header, &$sort) {
            return MenuItem::create(['menu_id' => $header->id, 'parent_id' => $parent?->id, 'page_id' => $page?->id, 'label' => $label,
                'url' => $page ? null : $url, 'sort' => ++$sort]);
        };
        $add('Home', $pages['home'] ?? null, null, '/');
        $about = $add('About Us', $pages['about'] ?? null, null, '/about-us');
        if (isset($pages['team'])) {
            $add('About Us', $pages['about'] ?? null, $about);
            $add('Team', $pages['team'], $about);
        }
        $add('Services', $pages['services'] ?? null, null, '/services');
        $add('Portfolio', $pages['portfolio'] ?? null, null, '/portfolio');
        $add('Blog', $pages['blog'] ?? null, null, '/blog');
        $add('Contact', $pages['contact'] ?? null, null, '/contact');
    }

    /** Replace link placeholders written by the converter once modules exist. */
    public function resolvePlaceholders(?string $slug = null): void
    {
        $service = Service::where('is_active', true)->orderBy('sort')->value('slug');
        $post = Post::published()->orderByDesc('published_at')->value('slug');
        $map = [];
        if ($service) {
            $map['/services/__first_service__'] = '/services/' . $service;
        }
        if ($post) {
            $map['/blog/__first_post__'] = '/blog/' . $post;
        }
        if (!$map) {
            return;
        }
        PageSection::when($slug, fn ($q) => $q->where('theme', $slug))->chunkById(100, function ($rows) use ($map) {
            foreach ($rows as $row) {
                $json = json_encode($row->content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $new = strtr($json, $map);
                if ($new !== $json) {
                    $row->content = json_decode($new, true);
                    $row->save();
                }
            }
        });
    }
}
