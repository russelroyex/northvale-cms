<?php

namespace App\Cms;

use App\Models\Menu;
use App\Models\Page;
use App\Models\Theme;
use App\Support\I18n\Locale;
use App\Support\I18n\Localize;
use Illuminate\Support\Facades\Cache;

/**
 * Builds everything a theme layout needs to render one page: sections (with module bindings applied),
 * header/footer content, menus, SEO tags, stylesheets and theme settings.
 */
class PageRenderer
{
    public function __construct(protected ThemeRegistry $themes, protected SectionStore $store, protected Bindings $bindings)
    {
    }

    public function render(Page $page, array $context = [], array $seo = [], bool $draft = false)
    {
        $theme = $this->themes->current();
        $manifest = $this->themes->manifest($theme);
        $scope = $page->scope();
        $list = $draft ? $this->store->working($scope, $theme) : $this->store->live($scope, $theme);
        $sections = [];
        foreach ($list as $s) {
            if (!($s['enabled'] ?? true) || !$this->themes->sectionExists($theme, $s['type'])) {
                continue;
            }
            $sections[] = [
                'view' => $this->themes->viewName($theme, $s['type']),
                'c' => $this->bindings->resolve($theme, $s['type'], Localize::content($s['content'] ?? []), $context + ['page' => $page]),
            ];
        }
        $chrome = fn ($area) => Localize::content(($draft ? $this->store->working('chrome:' . $area, $theme) : $this->store->live('chrome:' . $area, $theme))[0]['content'] ?? []);

        $tSettings = Theme::where('slug', $theme)->value('settings') ?? [];
        if (is_string($tSettings)) {
            $tSettings = json_decode($tSettings, true) ?: [];
        }

        $html = view('site.layout', [
            'theme' => $theme,
            'manifest' => $manifest,
            'page' => $page,
            'template' => $page->template,
            'sections' => $sections,
            'header' => $chrome('header'),
            'footer' => $chrome('footer'),
            'menus' => ['header' => $this->menu('header')],
            'brand' => [
                'name' => setting('site.name'),
                'logo_header' => setting('site.logo_header'),
                'logo_footer' => setting('site.logo_footer') ?: setting('site.logo_header'),
            ],
            'seo' => $this->seo($page, $seo),
            'css' => $this->themes->cssFor($theme, $page->template === 'post' || $page->template === 'service' ? 'inner' : $page->template),
            'themeSettings' => $tSettings,
            'isPreview' => $draft || $this->themes->isPreviewing(),
            'currentPath' => '/' . ltrim(request()->path(), '/'),
            'extraFonts' => $this->extraFonts($theme, $tSettings),
            'ctx' => $context + ['page' => $page],
            'lang' => Locale::current(),
            'dir' => Locale::isRtl() ? 'rtl' : 'ltr',
            'i18n' => [
                'arabic' => Locale::arabicEnabled(),
                'dark_mode' => (bool) setting('site.dark_mode', true),
                'alternates' => Locale::arabicEnabled() ? ['en' => url(Locale::switchUrl('en')), 'ar' => url(Locale::switchUrl('ar'))] : [],
                'switch' => Locale::switchUrl(Locale::current() === 'ar' ? 'en' : 'ar'),
            ],
        ])->render();
        $html = Localize::links($html);
        $html = UrlGuard::html($html);

        // cards of hand-written lists that have no module record left (anchors cannot nest, so the match is exact)
        $html = preg_replace('#<a\b[^>]*\bhref="\#nv-empty"[^>]*>.*?</a>#s', '', $html);

        $pairs = ThemeStyle::pairs($theme, $tSettings);
        $fonts = ThemeStyle::fontPairs($theme, $tSettings);
        if ($pairs || $fonts) {
            $html = ThemeStyle::apply($html, $pairs, $fonts);
        }
        $resp = response($html);
        if ($draft || $this->themes->isPreviewing()) {
            $resp->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'no-store');
        }
        return $resp;
    }

    /** Font files for families chosen in theme settings that come from another installed theme. */
    protected function extraFonts(string $theme, array $ts): array
    {
        $want = array_filter([$ts['fonts']['sans'] ?? null, $ts['fonts']['serif'] ?? null]);
        if (!$want) {
            return [];
        }
        $out = [];
        foreach ($this->themes->available() as $slug => $m) {
            if ($slug === $theme || empty($m['fonts_css']) || !is_file(public_path($m['fonts_css']))) {
                continue;
            }
            $css = file_get_contents(public_path($m['fonts_css']));
            foreach ($want as $f) {
                if (str_contains($css, "font-family:'$f'")) {
                    $out[$m['fonts_css']] = true;
                }
            }
        }
        return array_keys($out);
    }

    public function menu(string $location): array
    {
        $key = 'cms.menu.' . $location . (Locale::current() === Locale::DEFAULT ? '' : '.' . Locale::current());
        return Cache::rememberForever($key, function () use ($location) {
            $menu = Menu::where('location', $location)->with(['items.children.page', 'items.page'])->first();
            if (!$menu) {
                return [];
            }
            return $menu->items->map(fn ($i) => [
                'label' => $i->label, 'sub' => $i->sublabel, 'url' => $i->href(), 'new_tab' => $i->new_tab,
                'children' => $i->children->map(fn ($c) => ['label' => $c->label, 'sub' => $c->sublabel, 'url' => $c->href(), 'new_tab' => $c->new_tab])->all(),
            ])->all();
        });
    }

    protected function seo(Page $page, array $o): array
    {
        $suffix = setting_l('seo.title_suffix', '');
        $title = $o['title'] ?? ($page->meta_title ?: ($page->title . $suffix));
        $desc = $o['description'] ?? ($page->meta_description ?: setting_l('seo.default_description'));
        $siteIndex = (bool) setting('seo.robots_index', true);
        $index = $siteIndex && ($o['index'] ?? $page->robots_index);
        $follow = $o['follow'] ?? $page->robots_follow;
        $image = $o['image'] ?? ($page->og_image ?: setting('seo.default_og_image'));
        $canonical = $o['canonical'] ?? (Locale::current() === Locale::DEFAULT && $page->canonical_url ? $page->canonical_url : url()->current());
        return [
            'title' => $title,
            'description' => $desc,
            'robots' => ($index ? 'index' : 'noindex') . ', ' . ($follow ? 'follow' : 'nofollow') . ($index ? ', max-image-preview:large' : ''),
            'canonical' => $canonical,
            'og_type' => $o['og_type'] ?? 'website',
            'og_title' => $o['og_title'] ?? ($page->og_title ?: $title),
            'og_description' => $o['og_description'] ?? ($page->og_description ?: $desc),
            'og_image' => $image ? (str_starts_with($image, 'http') ? $image : url($image)) : null,
            'published_time' => $o['published_time'] ?? null,
            'jsonld' => $o['jsonld'] ?? null,
        ];
    }
}
