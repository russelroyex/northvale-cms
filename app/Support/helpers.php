<?php

use App\Support\Settings;

if (!function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return app(Settings::class)->get($key, $default);
    }
}

if (!function_exists('cms_admin_path')) {
    function cms_admin_path(): string
    {
        $p = null;
        try {
            $p = setting('security.admin_path');
        } catch (\Throwable) {
        }
        return trim($p ?: config('cms.admin_path', 'admin'), '/');
    }
}

if (!function_exists('setting_l')) {
    /** A setting in the current site language: "key_ar" while the site renders in Arabic, falling back to "key". */
    function setting_l(string $key, $default = null)
    {
        $lang = \App\Support\I18n\Locale::current();
        if ($lang !== \App\Support\I18n\Locale::DEFAULT) {
            $v = setting($key . '_' . $lang);
            if ($v !== null && $v !== '') {
                return $v;
            }
        }
        return setting($key, $default);
    }
}
