<?php

namespace App\Cms;

use Illuminate\Support\Facades\File;

/**
 * Theme colour and font settings (Design → Themes → Settings).
 * Works like the original HTML's customizer, but server-side: the theme's base colours/fonts are
 * swapped in its stylesheets (written once to public/themes/<slug>/generated/) and in the page markup.
 */
class ThemeStyle
{
    public static function pairs(string $theme, array $ts): array
    {
        $base = app(ThemeRegistry::class)->manifest($theme)['colours'] ?? [];
        $pairs = [];
        foreach (['brand', 'dark', 'accent'] as $k) {
            $new = $ts['colors'][$k] ?? null;
            if ($new && isset($base[$k]) && preg_match('/^#[0-9a-f]{6}$/i', $new) && strcasecmp($new, $base[$k]) !== 0) {
                $pairs[] = [$base[$k], $new];
                if ($k === 'accent') {
                    foreach ($base['extra'] ?? [] as $x) {
                        $pairs[] = [$x, $new];
                    }
                }
            }
        }
        return $pairs;
    }

    public static function fontPairs(string $theme, array $ts): array
    {
        $base = app(ThemeRegistry::class)->manifest($theme)['colours'] ?? [];
        $out = [];
        foreach (['sans', 'serif'] as $k) {
            $new = $ts['fonts'][$k] ?? null;
            if ($new && !empty($base[$k]) && $new !== $base[$k] && preg_match('/^[A-Za-z0-9 ]+$/', $new)) {
                $out[] = [$base[$k], $new];
            }
        }
        return $out;
    }

    public static function rgb(string $hex): array
    {
        $n = hexdec(ltrim($hex, '#'));
        return [($n >> 16) & 255, ($n >> 8) & 255, $n & 255];
    }

    public static function apply(string $text, array $pairs, array $fontPairs = []): string
    {
        foreach ($pairs as [$from, $to]) {
            [$r, $g, $b] = self::rgb($from);
            [$R, $G, $B] = self::rgb($to);
            $text = str_ireplace($from, $to, $text);
            $text = str_replace(["rgb($r, $g, $b)", "rgba($r, $g, $b,", "$r, $g, $b", "$r,$g,$b"],
                ["rgb($R, $G, $B)", "rgba($R, $G, $B,", "$R, $G, $B", "$R,$G,$B"], $text);
        }
        foreach ($fontPairs as [$from, $to]) {
            $text = str_replace(["'$from'", "\"$from\"", "&quot;$from&quot;"], ["'$to'", "\"$to\"", "&quot;$to&quot;"], $text);
        }
        return $text;
    }

    /** Stylesheet to link: the original, or a generated copy with the theme settings applied. */
    public static function cssPath(string $theme, string $href, array $ts): string
    {
        $pairs = self::pairs($theme, $ts);
        $fonts = self::fontPairs($theme, $ts);
        if (!$pairs && !$fonts) {
            return $href;
        }
        $hash = substr(md5(json_encode([$pairs, $fonts, @filemtime(public_path($href))])), 0, 10);
        $out = "themes/{$theme}/generated/{$hash}/" . basename(dirname($href)) . '-' . basename($href);
        if (!is_file(public_path($out)) && is_file(public_path($href))) {
            File::ensureDirectoryExists(dirname(public_path($out)));
            File::put(public_path($out), self::apply(File::get(public_path($href)), $pairs, $fonts));
        }
        return $out;
    }

    public static function clearGenerated(string $theme): void
    {
        File::deleteDirectory(public_path("themes/{$theme}/generated"));
    }
}
