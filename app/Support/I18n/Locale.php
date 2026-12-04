<?php

namespace App\Support\I18n;

/**
 * Site languages. English is the main language at "/", Arabic (right-to-left) at "/ar/…" when enabled in
 * Settings → Language.
 */
class Locale
{
    public const DEFAULT = 'en';
    public const LANGS = ['en' => ['name' => 'English', 'native' => 'English', 'dir' => 'ltr'], 'ar' => ['name' => 'Arabic', 'native' => 'العربية', 'dir' => 'rtl']];

    public static function current(): string
    {
        $l = app()->getLocale();
        return isset(self::LANGS[$l]) ? $l : self::DEFAULT;
    }

    public static function isRtl(): bool
    {
        return self::LANGS[self::current()]['dir'] === 'rtl';
    }

    public static function arabicEnabled(): bool
    {
        try {
            return (bool) setting('i18n.arabic_enabled', false);
        } catch (\Throwable) {
            return false;
        }
    }

    /** Path prefix for the current language: "" or "/ar". */
    public static function prefix(?string $lang = null): string
    {
        $lang ??= self::current();
        return $lang === self::DEFAULT ? '' : '/' . $lang;
    }

    /** The same address in another language (path only, keeps the query string). */
    public static function switchUrl(string $lang): string
    {
        $path = '/' . ltrim(request()->path(), '/');
        if (preg_match('#^/ar(/|$)#', $path)) {
            $path = substr($path, 3) ?: '/';
        }
        $path = $lang === self::DEFAULT ? $path : rtrim('/' . $lang . ($path === '/' ? '' : $path), '/');
        $q = request()->getQueryString();
        $q = $q ? preg_replace('/(^|&)(_draft|_theme|expires|signature)=[^&]*/', '', $q) : '';
        $q = trim((string) $q, '&');
        return ($path ?: '/') . ($q ? '?' . $q : '');
    }
}
