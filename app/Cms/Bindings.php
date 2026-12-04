<?php

namespace App\Cms;

use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\Faq;
use App\Models\Office;
use App\Models\Post;
use App\Models\ProcessStep;
use App\Models\Service;
use App\Models\Stat;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Connects repeatable section groups to content modules.
 *
 * theme.json:
 *   "bindings": {
 *     "<section-type>": {
 *       "g1":    { "source": "posts", "limit": 3, "map": { "t1": "category|upper", "t2": "title", "a1": "url", "a2": "image" } },
 *       "$root": { "source": "context.post", "map": { "t3": "title" } }
 *     }
 *   }
 *
 * Map values: a field name with optional filters ("date|date:M Y|upper"), a template with {placeholders}
 * ("{index|pad:2} / {total|pad:2}"), a literal ("=Read more"), or a nested group mapping
 * ({ "each": "features", "map": { "t1": "$" } }).
 * Item keys that are not mapped (hidden style values etc.) are taken from the section's own items,
 * cycling when a module has more records than the original design.
 */
class Bindings
{
    public const SOURCES = [
        'posts' => 'Blog articles (latest)',
        'posts_featured' => 'Blog articles (featured first)',
        'related_posts' => 'Related blog articles',
        'services' => 'Services',
        'other_services' => 'Other services',
        'case_studies' => 'Case studies / portfolio',
        'team' => 'Team (leadership)',
        'team_all' => 'Team (everyone)',
        'testimonials' => 'Testimonials',
        'clients' => 'Clients / logos',
        'offices' => 'Offices',
        'stats' => 'Key numbers',
        'process' => 'Process steps',
        'faqs' => 'FAQ',
    ];

    public const SOURCE_ADMIN_ROUTES = [
        'posts' => 'admin.blog', 'posts_featured' => 'admin.blog', 'related_posts' => 'admin.blog',
        'services' => 'admin.modules', 'other_services' => 'admin.modules', 'case_studies' => 'admin.modules',
        'team' => 'admin.modules', 'team_all' => 'admin.modules', 'testimonials' => 'admin.modules', 'clients' => 'admin.modules',
        'offices' => 'admin.modules', 'stats' => 'admin.modules', 'process' => 'admin.modules', 'faqs' => 'admin.faq',
    ];

    public const SOURCE_MODULE = [
        'services' => 'services', 'other_services' => 'services', 'case_studies' => 'case-studies', 'team' => 'team',
        'team_all' => 'team', 'testimonials' => 'testimonials', 'clients' => 'clients', 'offices' => 'offices', 'stats' => 'stats',
        'process' => 'process',
    ];

    protected array $cache = [];
    protected array $pagers = [];

    protected function cacheKey(array $b, array $context, $limit): string
    {
        return md5(json_encode([$b['source'], $b['group'] ?? null, $b['exclude_featured'] ?? false, $limit, $b['offset'] ?? 0,
            $b['paginate'] ?? false, request()->query('page'), request()->query('category'),
            isset($context['post']) ? $context['post']->id : null, isset($context['service']) ? $context['service']->id : null]));
    }

    public function __construct(protected ThemeRegistry $themes)
    {
    }

    public function for(string $theme, string $type): array
    {
        return $this->themes->manifest($theme)['bindings'][$type] ?? [];
    }

    /** Apply bindings to stored section content. */
    public function resolve(string $theme, string $type, array $content, array $context = []): array
    {
        $bindings = $this->for($theme, $type);
        if (!$bindings) {
            return $content;
        }
        $unbound = $content['_unbind'] ?? [];
        foreach ($bindings as $key => $b) {
            if (in_array($key, $unbound, true)) {
                continue;
            }
            // optional: only on certain page types (e.g. legal pages)
            if (!empty($b['templates']) && !in_array($context['page']->template ?? null, (array) $b['templates'], true)) {
                continue;
            }
            $limit = $content['_limit'][$key] ?? $b['limit'] ?? null;
            if (str_starts_with($key, '$root')) {
                $rec = str_starts_with($b['source'], 'context.')
                    ? $this->contextRecord($b['source'], $context)
                    : ($this->records($b, $context, 1)[0] ?? null);
                if (!$rec && !empty($b['card']) && !str_starts_with($b['source'], 'context.')) {
                    // a hand-written card with no record behind it: the renderer removes it (see PageRenderer)
                    $content[$b['card']] = '#nv-empty';
                }
                if ($rec) {
                    $fields = $rec->cmsFields();
                    foreach ($b['map'] as $k => $spec) {
                        if (is_array($spec) && isset($spec['each'])) {
                            $list = array_map(fn ($v) => is_array($v) ? $v : ['$' => $v], array_values((array) ($fields[$spec['each']] ?? [])));
                            $content[$k] = $this->items($list, $spec['map'], array_values($content[$k] ?? []));
                        } else {
                            $content[$k] = $this->value($spec, $fields, 1, 1);
                        }
                    }
                }
                continue;
            }
            $records = $this->records($b, $context, $limit);
            if ($records === null) {
                continue;
            }
            if (!empty($b['paginate']) && isset($this->pagers[$this->cacheKey($b, $context, $limit)])) {
                $content['_pager'] = $this->pagers[$this->cacheKey($b, $context, $limit)];
            }
            if (!empty($b['repeat']) && $records) {
                $records = array_merge(...array_fill(0, (int) $b['repeat'], $records));
            }
            $orig = array_values($content[$key] ?? []);
            $content[$key] = $this->items($records, $b['map'], $orig);
        }
        return $content;
    }

    public function items(array $records, array $map, array $orig): array
    {
        $n = count($orig);
        $total = count($records);
        $items = [];
        foreach (array_values($records) as $i => $rec) {
            $fields = is_array($rec) ? $rec : $rec->cmsFields();
            $item = $n ? $orig[$i % $n] : [];
            foreach ($map as $k => $spec) {
                if (is_array($spec) && isset($spec['each'])) {
                    $list = $fields[$spec['each']] ?? [];
                    $sub = array_map(fn ($v) => is_array($v) ? $v : ['$' => $v], array_values((array) $list));
                    $item[$k] = $this->items($sub, $spec['map'], array_values($item[$k] ?? []));
                    continue;
                }
                $item[$k] = $this->value($spec, $fields, $i + 1, $total);
            }
            $items[] = $item;
        }
        return $items;
    }

    protected function contextRecord(string $source, array $context)
    {
        return match ($source) {
            'context.post' => $context['post'] ?? null,
            'context.service' => $context['service'] ?? null,
            'context.page' => $context['page'] ?? null,
            default => null,
        };
    }

    public function records(array $b, array $context, $limit = null): ?array
    {
        $limit = $limit ? (int) $limit : null;
        // a list field of the record being viewed, e.g. "context.service.features"
        if (preg_match('/^context\.(\w+)\.(\w+)$/', $b['source'], $m)) {
            $rec = $this->contextRecord('context.' . $m[1], $context);
            if (!$rec) {
                return null;
            }
            $list = array_values((array) ($rec->cmsFields()[$m[2]] ?? []));
            $list = array_map(fn ($v) => is_array($v) ? $v : ['$' => $v], $list);
            return $limit ? array_slice($list, (int) ($b['offset'] ?? 0), $limit) : array_slice($list, (int) ($b['offset'] ?? 0));
        }
        $key = $this->cacheKey($b, $context, $limit);
        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }
        $q = match ($b['source']) {
            'posts' => Post::published()->with('category')->orderByDesc('published_at'),
            'posts_featured' => Post::published()->with('category')->orderByDesc('is_featured')->orderByDesc('published_at'),
            'related_posts' => Post::published()->with('category')
                ->when($context['post'] ?? null, fn ($q, $p) => $q->where('id', '!=', $p->id)
                    ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$p->category_id ?? 0]))
                ->orderByDesc('published_at'),
            'services' => Service::active()->ordered(),
            'other_services' => Service::active()->ordered()->when($context['service'] ?? null, fn ($q, $s) => $q->where('id', '!=', $s->id)),
            'case_studies' => CaseStudy::active()->ordered(),
            'team' => TeamMember::active()->where('is_leadership', true)->ordered(),
            'team_all' => TeamMember::active()->ordered(),
            'testimonials' => Testimonial::active()->ordered(),
            'clients' => Client::active()->ordered(),
            'offices' => Office::active()->ordered(),
            'stats' => Stat::active()->ordered(),
            'process' => ProcessStep::active()->ordered(),
            'faqs' => Faq::active()->ordered()->when($b['group'] ?? null, fn ($q, $g) => $q->where('group', $g)),
            default => null,
        };
        if (!$q) {
            return null;
        }
        if (!empty($b['exclude_featured'])) {
            $q->where('is_featured', false);
        }
        if (!empty($b['paginate']) && str_starts_with($b['source'], 'posts')) {
            if ($cat = request()->query('category')) {
                $q->whereHas('category', fn ($c) => $c->where('slug', $cat));
            }
            $pager = $q->paginate($limit ?: 6)->withQueryString();
            $this->pagers[$key] = $pager;
            return $this->cache[$key] = $pager->items();
        }
        if (!empty($b['offset'])) {
            $q->skip((int) $b['offset']);
        }
        if ($limit) {
            $q->take($limit);
        } elseif (!empty($b['offset'])) {
            $q->take(1000);
        }
        return $this->cache[$key] = $q->get()->all();
    }

    public function value($spec, array $fields, int $index, int $total)
    {
        if (!is_string($spec)) {
            return $spec;
        }
        if (str_starts_with($spec, '=')) {
            return \App\Support\I18n\Localize::phrase(substr($spec, 1));
        }
        if (str_contains($spec, '{')) {
            // fixed words around the placeholders ("min read", "SERVICES") follow the site language
            $parts = preg_split('/(\{[^}]+\})/', $spec, -1, PREG_SPLIT_DELIM_CAPTURE);
            $out = '';
            foreach ($parts as $p) {
                $out .= preg_match('/^\{([^}]+)\}$/', $p, $m) ? (string) $this->expr($m[1], $fields, $index, $total) : \App\Support\I18n\Localize::phrase($p);
            }
            return $out;
        }
        return $this->expr($spec, $fields, $index, $total);
    }

    protected function expr(string $expr, array $fields, int $index, int $total)
    {
        $parts = explode('|', $expr);
        $name = trim(array_shift($parts));
        $v = match ($name) {
            'index' => $index,
            'total' => $total,
            '$' => $fields['$'] ?? '',
            default => $fields[$name] ?? '',
        };
        foreach ($parts as $f) {
            [$fn, $arg] = array_pad(explode(':', $f, 2), 2, null);
            $v = $this->filter(trim($fn), $arg, $v);
        }
        if ($v instanceof CarbonInterface) {
            $v = $v->translatedFormat('M j, Y');
        }
        return is_array($v) ? implode(', ', $v) : $v;
    }

    protected function filter(string $fn, ?string $arg, $v)
    {
        return match ($fn) {
            'upper' => mb_strtoupper((string) $v),
            'lower' => mb_strtolower((string) $v),
            'date' => $v instanceof CarbonInterface ? $v->translatedFormat($arg ?: 'M j, Y') : $v,
            'pad' => str_pad((string) $v, (int) ($arg ?: 2), '0', STR_PAD_LEFT),
            'limit' => Str::limit((string) $v, (int) ($arg ?: 120)),
            'words' => Str::words((string) $v, (int) ($arg ?: 20)),
            'default' => ($v === null || $v === '') ? $arg : $v,
            'first' => is_array($v) ? ($v[0] ?? '') : $v,
            'strip' => trim(strip_tags((string) $v)),
            'sentence' => Str::ucfirst(mb_strtolower((string) $v)),
            'initial' => mb_strtoupper(mb_substr((string) $v, 0, 1)),
            default => $v,
        };
    }
}
