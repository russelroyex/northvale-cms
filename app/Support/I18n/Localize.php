<?php

namespace App\Support\I18n;

/**
 * Applies a language to rendered content.
 *  - Section content: every text field "t3" can have a translation "t3_ar" stored next to it (also inside
 *    repeatable items, so reordering keeps them together). Empty translations fall back to the English text.
 *  - Links: internal links get the language prefix (/about-us → /ar/about-us).
 *  - Phrases: fixed words used by theme bindings ("min read", "SERVICES") come from lang/<lang>.json.
 */
class Localize
{
    /** Field kinds that hold visitor-facing text (links, images and design values are shared by all languages). */
    public const TEXT_KINDS = ['text', 'textarea', 'alt', 'placeholder'];

    public static function content(array $c, ?string $lang = null): array
    {
        $lang ??= Locale::current();
        if ($lang === Locale::DEFAULT) {
            return $c;
        }
        $suffix = '_' . $lang;
        foreach ($c as $k => $v) {
            if (is_array($v)) {
                if ($k === '_variants') {
                    foreach ($v as $vk => $vv) {
                        $c[$k][$vk] = is_array($vv) ? self::content($vv, $lang) : $vv;
                    }
                } elseif ($k !== '_unbind' && $k !== '_limit') {
                    $c[$k] = array_is_list($v) ? array_map(fn ($i) => is_array($i) ? self::content($i, $lang) : $i, $v) : self::content($v, $lang);
                }
                continue;
            }
            if (is_string($k) && !str_contains($k, '_') && isset($c[$k . $suffix]) && is_string($c[$k . $suffix]) && trim($c[$k . $suffix]) !== '') {
                $c[$k] = $c[$k . $suffix];
            }
        }
        return $c;
    }

    /** Prefix internal links of a rendered page with the language path. */
    public static function links(string $html, ?string $lang = null): string
    {
        $lang ??= Locale::current();
        if ($lang === Locale::DEFAULT) {
            return $html;
        }
        $base = rtrim(url('/'), '/');
        $admin = '/' . trim(cms_admin_path(), '/');
        $skip = '#^/(?:' . preg_quote($lang, '#') . '(?:/|$|\?|\#)|storage/|themes/|build/|cms/|admin-assets/|livewire|forms/|_t$|landing(?:$|/|\?|\#)|sitemap\.xml|robots\.txt|favicon)#';
        $rewrite = function ($m) use ($lang, $base, $admin, $skip) {
            $href = $m[1];
            $abs = false;
            if ($base !== '' && str_starts_with($href, $base . '/')) {
                $href = substr($href, strlen($base));
                $abs = true;
            } elseif ($href === $base) {
                $href = '/';
                $abs = true;
            }
            if (!str_starts_with($href, '/') || str_starts_with($href, '//') || preg_match($skip, $href)
                || str_starts_with($href, $admin . '/') || $href === $admin
                || preg_match('#\.(?:pdf|jpe?g|png|gif|webp|svg|ico|css|js|xml|txt|zip|mp4|woff2?)(?:[?\#]|$)#i', $href)) {
                return $m[0];
            }
            // "/" → "/ar", "/?x" or "/#x" → "/ar?x", "/about" → "/ar/about"
            $new = '/' . $lang . ($href === '/' || $href[1] === '?' || $href[1] === '#' ? substr($href, 1) : $href);
            return 'href="' . ($abs ? $base : '') . $new . '"';
        };
        // every tag with an href, except the hreflang alternates (they point at each language on purpose)
        return preg_replace_callback('#<[a-zA-Z][^>]*\shref="[^"]*"[^>]*>#', function ($tag) use ($rewrite) {
            if (str_contains($tag[0], 'hreflang=')) {
                return $tag[0];
            }
            return preg_replace_callback('#\bhref="([^"]*)"#', $rewrite, $tag[0]);
        }, $html);
    }

    /** Translate the fixed words inside a binding template (e.g. "{read_minutes} min read"). */
    public static function phrase(string $text, ?string $lang = null): string
    {
        $lang ??= Locale::current();
        if ($lang === Locale::DEFAULT || trim($text) === '') {
            return $text;
        }
        $dict = self::dict($lang);
        if (!$dict) {
            return $text;
        }
        // longest phrases first, case-insensitive on whole words
        foreach ($dict as $en => $tr) {
            $text = preg_replace('/(?<![\p{L}])' . preg_quote($en, '/') . '(?![\p{L}])/iu', $tr, $text);
        }
        return $text;
    }

    protected static array $dicts = [];

    protected static function dict(string $lang): array
    {
        if (!isset(self::$dicts[$lang])) {
            $f = lang_path($lang . '.json');
            $d = is_file($f) ? (json_decode(file_get_contents($f), true) ?: []) : [];
            // only short phrases are used for binding templates
            $d = array_filter($d, fn ($v, $k) => mb_strlen($k) <= 40 && !str_contains($k, ':'), ARRAY_FILTER_USE_BOTH);
            uksort($d, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
            self::$dicts[$lang] = $d;
        }
        return self::$dicts[$lang];
    }
}
