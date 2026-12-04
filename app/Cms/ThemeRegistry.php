<?php

namespace App\Cms;

use App\Models\Theme;
use Illuminate\Support\Facades\Schema;

/**
 * Locates trusted, locally installed themes (resources/themes/<slug>/theme.json) and exposes
 * their manifest, section schemas and seed content. Themes contain Blade templates only;
 * nothing is ever uploaded or executed from outside the application.
 */
class ThemeRegistry
{
    protected array $manifests = [];
    protected array $schemas = [];
    protected array $seeds = [];
    protected ?string $override = null;
    protected ?string $visitor = null;
    protected ?string $activeSlug = null;

    public function basePath(?string $slug = null): string
    {
        return resource_path('themes' . ($slug ? '/' . $slug : ''));
    }

    /** @return array<string,array> slug => manifest */
    public function available(): array
    {
        $out = [];
        foreach (glob($this->basePath() . '/*/theme.json') ?: [] as $file) {
            $slug = basename(dirname($file));
            $out[$slug] = $this->manifest($slug);
        }
        uasort($out, fn ($a, $b) => strcmp($a['source_prefix'] ?? $a['name'], $b['source_prefix'] ?? $b['name']));
        return $out;
    }

    public function exists(string $slug): bool
    {
        return preg_match('/^[a-z0-9-]+$/', $slug) && is_file($this->basePath($slug) . '/theme.json');
    }

    public function manifest(string $slug): array
    {
        if (!isset($this->manifests[$slug])) {
            if (!$this->exists($slug)) {
                throw new \InvalidArgumentException("Theme [$slug] is not installed.");
            }
            $this->manifests[$slug] = json_decode(file_get_contents($this->basePath($slug) . '/theme.json'), true);
        }
        return $this->manifests[$slug];
    }

    /** Temporarily render with another theme (admin preview). */
    public function useForRequest(?string $slug): void
    {
        $this->override = $slug && $this->exists($slug) ? $slug : null;
    }

    public function isPreviewing(): bool
    {
        return $this->override !== null && $this->override !== $this->activeSlug();
    }

    public function current(): string
    {
        return $this->override ?? $this->visitor ?? $this->activeSlug();
    }

    /** Demo mode: the theme a visitor picked in the demo theme switcher (not a preview: indexing and analytics stay on). */
    public function useForVisitor(?string $slug): void
    {
        $this->visitor = $slug && $this->exists($slug) ? $slug : null;
    }

    public function visitorTheme(): ?string
    {
        return $this->visitor;
    }

    /** Installed themes (their content is in the database), in the order of available(). */
    public function installed(): array
    {
        try {
            $slugs = \App\Models\Theme::whereNotNull('installed_at')->pluck('slug')->all();
        } catch (\Throwable) {
            $slugs = [];
        }
        return array_values(array_filter(array_keys($this->available()), fn ($s) => in_array($s, $slugs, true)));
    }

    public function activeSlug(): string
    {
        if ($this->activeSlug === null) {
            $slug = null;
            try {
                if (Schema::hasTable('themes')) {
                    $slug = Theme::where('is_active', true)->value('slug');
                }
            } catch (\Throwable) {
            }
            $this->activeSlug = ($slug && $this->exists($slug)) ? $slug : config('cms.default_theme');
        }
        return $this->activeSlug;
    }

    public function forgetActive(): void
    {
        $this->activeSlug = null;
    }

    public function schema(string $slug, string $type): array
    {
        $key = "$slug/$type";
        if (!isset($this->schemas[$key])) {
            $file = $this->basePath($slug) . '/schema/' . $type . '.json';
            $this->schemas[$key] = is_file($file) ? json_decode(file_get_contents($file), true) : ['label' => $type, 'fields' => []];
        }
        return $this->schemas[$key];
    }

    public function seed(string $slug): array
    {
        if (!isset($this->seeds[$slug])) {
            $file = $this->basePath($slug) . '/seed/content.json';
            $this->seeds[$slug] = is_file($file) ? json_decode(file_get_contents($file), true) : ['pages' => []];
        }
        return $this->seeds[$slug];
    }

    /** Section types this theme offers, for "Add section". */
    public function sectionTypes(string $slug): array
    {
        $m = $this->manifest($slug);
        $out = [];
        foreach ($m['sections'] ?? [] as $type => $info) {
            $out[$type] = [
                'type' => $type,
                'label' => $info['label'] ?? $type,
                'from' => $info['from'] ?? [],
                'bound' => array_keys($m['bindings'][$type] ?? []),
            ];
        }
        return $out;
    }

    public function viewName(string $slug, string $type): string
    {
        // hand-written overrides live in custom/ (never touched by the converter)
        $custom = $this->basePath($slug) . '/custom/' . $type . '.blade.php';
        if (is_file($custom)) {
            return "themes::{$slug}.custom.{$type}";
        }
        return "themes::{$slug}.sections.{$type}";
    }

    public function sectionExists(string $slug, string $type): bool
    {
        return isset($this->manifest($slug)['sections'][$type]);
    }

    /** Original content for a section type (first instance in the source HTML). */
    public function defaultContent(string $slug, string $type): array
    {
        foreach ($this->seed($slug)['pages'] ?? [] as $page) {
            foreach ($page['sections'] as $s) {
                if ($s['type'] === $type) {
                    return $s['content'];
                }
            }
        }
        return [];
    }

    /** Section list for a page template, falling back to the theme's "compose" rules. */
    public function pageBlueprint(string $slug, string $template, ?string $pageSlug = null): array
    {
        $seed = $this->seed($slug);
        $key = $template === 'legal' ? 'legal:' . $pageSlug : $template;
        foreach ($seed['pages'] ?? [] as $p) {
            if ($p['key'] === $key) {
                return $p['sections'];
            }
        }
        if ($template === 'legal') {
            foreach ($seed['pages'] ?? [] as $p) {
                if (str_starts_with($p['key'], 'legal:')) {
                    return $p['sections'];
                }
            }
        }
        $m = $this->manifest($slug);
        $compose = $m['compose'][$template] ?? $m['compose']['custom'] ?? null;
        if ($compose) {
            return array_map(fn ($t) => ['type' => $t, 'content' => $this->defaultContent($slug, $t)], $compose);
        }
        return [];
    }

    public function cssFor(string $slug, string $template): array
    {
        $m = $this->manifest($slug);
        $kind = $template === 'home' ? 'home' : ($template === 'legal' ? 'legal' : 'inner');
        return $m['css'][$kind] ?? $m['css']['inner'] ?? [];
    }
}
