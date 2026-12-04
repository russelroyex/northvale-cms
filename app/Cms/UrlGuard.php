<?php

namespace App\Cms;

/**
 * Neutralises script URLs in rendered pages. Link and embed fields are typed in the admin and printed escaped,
 * but escaping does not stop "javascript:" in an href/src, so any such value is replaced with "#".
 */
class UrlGuard
{
    public static function html(string $html): string
    {
        return preg_replace_callback('/(\s(?:href|src|action|formaction|data|poster|xlink:href)\s*=\s*)(["\'])(.*?)\2/is', function ($m) {
            return self::unsafe($m[3]) ? $m[1] . $m[2] . '#' . $m[2] : $m[0];
        }, $html) ?? $html;
    }

    public static function unsafe(string $url): bool
    {
        $u = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $u = strtolower(preg_replace('/[\x00-\x20\x7f]+/', '', $u));
        if (str_starts_with($u, 'javascript:') || str_starts_with($u, 'vbscript:')) {
            return true;
        }
        // data: URLs only as images
        return str_starts_with($u, 'data:') && !preg_match('#^data:image/(png|jpe?g|gif|webp|avif);#', $u);
    }
}
