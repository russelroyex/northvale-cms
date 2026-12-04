<?php

namespace App\Cms;

use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\Faq;
use App\Models\Office;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\ProcessStep;
use App\Models\Service;
use App\Models\Stat;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Creates content-module records from a theme's original content by reading its bindings in reverse.
 * Used on first install so the site starts with exactly the content of the supplied HTML.
 * Existing records are never overwritten (matched by title/name/question…).
 */
class ModuleImporter
{
    protected array $created = [];

    public function __construct(protected ThemeRegistry $themes, protected ThemeInstaller $installer)
    {
    }

    public function import(string $theme): array
    {
        $m = $this->themes->manifest($theme);
        $bindings = $m['bindings'] ?? [];
        $seed = $this->themes->seed($theme);
        $order = 0;
        foreach ($seed['pages'] as $page) {
            foreach ($page['sections'] as $section) {
                foreach ($bindings[$section['type']] ?? [] as $key => $b) {
                    $items = str_starts_with($key, '$root') ? [$section['content']] : ($section['content'][$key] ?? []);
                    if (str_starts_with($b['source'], 'context.')) {
                        continue;
                    }
                    if (!empty($b['repeat'])) {
                        $items = array_slice($items, 0, (int) ceil(count($items) / (int) $b['repeat']));
                    }
                    foreach ($items as $item) {
                        $fields = $this->reverse($b['map'], $this->installer->localise($item));
                        $this->store($b['source'], $fields, ++$order, $b['group'] ?? null);
                    }
                }
            }
        }
        $this->importArticle($theme, $seed);
        $this->importLegal($theme, $seed);
        return $this->created;
    }

    /** Legal pages: the policy text becomes the page's own rich text (shown by every theme). */
    public function importLegal(string $theme, array $seed): void
    {
        foreach ($seed['pages'] as $p) {
            if (!str_starts_with($p['key'], 'legal:')) {
                continue;
            }
            $page = \App\Models\Page::where('slug', substr($p['key'], 6))->first();
            if (!$page || $page->body) {
                continue;
            }
            $body = null;
            $excerpt = null;
            foreach ($p['sections'] as $sec) {
                $html = view(str_replace('.custom.', '.sections.', $this->themes->viewName($theme, $sec['type'])), ['c' => $this->installer->localise($sec['content'])])->render();
                if (!$body && str_contains($html, 'id="sec-1"')) {
                    $body = (new Prose())->extractPolicy($html);
                }
                if (!$excerpt && preg_match('#<p[^>]*>([^<]{20,300})</p>#', $html, $m) && !str_contains($html, 'id="sec-1"')) {
                    $excerpt = trim(html_entity_decode($m[1]));
                }
            }
            if ($body) {
                $page->update(['body' => $body, 'excerpt' => $excerpt]);
                $this->created['legal'][] = $page->title;
            }
        }
    }

    /** item values -> module field values */
    public function reverse(array $map, array $item): array
    {
        $out = [];
        foreach ($map as $key => $spec) {
            if (!array_key_exists($key, $item)) {
                continue;
            }
            $val = $item[$key];
            if (is_array($spec) && isset($spec['each'])) {
                $list = [];
                foreach ((array) $val as $sub) {
                    $r = $this->reverse($spec['map'], $sub);
                    $list[] = array_key_exists('$', $r) ? $r['$'] : $r;
                }
                $out[$spec['each']] = $list;
                continue;
            }
            if (!is_string($spec) || str_starts_with($spec, '=') || !is_string($val)) {
                continue;
            }
            if (str_contains($spec, '{')) {
                $out += $this->reverseTemplate($spec, $val);
            } else {
                [$name, $v] = $this->reverseExpr($spec, $val);
                if ($name) {
                    $out[$name] = $v;
                }
            }
        }
        return $out;
    }

    protected function reverseTemplate(string $tpl, string $val): array
    {
        $names = [];
        $re = '';
        foreach (preg_split('/(\{[^}]+\})/', $tpl, -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
            if (preg_match('/^\{(.+)\}$/', $part, $m)) {
                $names[] = $m[1];
                $re .= '(.*?)';
            } else {
                $re .= preg_quote($part, '/');
            }
        }
        $out = [];
        if (preg_match('/^' . $re . '$/su', $val, $mm)) {
            foreach ($names as $i => $expr) {
                [$name, $v] = $this->reverseExpr($expr, $mm[$i + 1]);
                if ($name && !in_array($name, ['index', 'total'], true)) {
                    $out[$name] = $v;
                }
            }
        }
        return $out;
    }

    protected function reverseExpr(string $expr, string $val): array
    {
        $parts = explode('|', $expr);
        $name = trim(array_shift($parts));
        $v = $val;
        foreach (array_reverse($parts) as $f) {
            [$fn, $arg] = array_pad(explode(':', $f, 2), 2, null);
            $v = match (trim($fn)) {
                'upper' => $this->unUpper($v),
                'date' => $this->parseDate($v, $arg ?: 'M j, Y'),
                default => $v,
            };
        }
        return [$name, $v];
    }

    protected function unUpper($v)
    {
        if (!is_string($v) || mb_strtoupper($v) !== $v) {
            return $v;
        }
        $small = ['and', 'of', 'the', 'for', 'in', 'on', 'at', 'to', 'a', '&'];
        $words = explode(' ', mb_strtolower($v));
        foreach ($words as $i => $w) {
            if (in_array($w, ['ceo', 'cfo', 'coo', 'cto', 'cmo', 'vp', 'seo', 'ux', 'ui', 'ai', 'm&a', 'b2b', 'esg', 'hq'], true)) {
                $words[$i] = mb_strtoupper($w);
            } elseif ($i === 0 || !in_array($w, $small, true)) {
                $words[$i] = mb_convert_case($w, MB_CASE_TITLE);
            }
        }
        return implode(' ', $words);
    }

    protected function parseDate($v, string $fmt)
    {
        foreach ([$fmt, 'M d, Y', 'M j, Y', 'd M Y', 'j M Y', 'F j, Y', 'M Y'] as $f) {
            try {
                $d = Carbon::createFromFormat($f, ucwords(mb_strtolower(trim($v))));
                if ($d) {
                    return $d->startOfDay()->setTime(9, 0);
                }
            } catch (\Throwable) {
            }
        }
        return now();
    }

    protected function store(string $source, array $f, int $order, ?string $group): void
    {
        $src = match ($source) {
            'posts', 'posts_featured', 'related_posts' => 'posts',
            'services', 'other_services' => 'services',
            'team', 'team_all' => 'team',
            default => $source,
        };
        switch ($src) {
            case 'posts':
                if (!empty($f['title_line1'])) {
                    $f['title'] = trim($f['title_line1'] . ' ' . ($f['title_line2'] ?? ''));
                }
                if (empty($f['title'])) {
                    return;
                }
                $cat = !empty($f['category']) ? PostCategory::firstOrCreate(['slug' => Str::slug($f['category'])], ['name' => $f['category']]) : null;
                $post = Post::firstOrNew(['slug' => Str::slug($f['title'])]);
                if (!$post->exists) {
                    $post->fill([
                        'title' => $f['title'], 'excerpt' => $f['excerpt'] ?? null, 'cover_image' => $f['image'] ?? null,
                        'cover_alt' => ($f['image_alt'] ?? '') !== $f['title'] ? ($f['image_alt'] ?? null) : null,
                        'category_id' => $cat?->id, 'author_name' => $f['author'] ?? null, 'author_role' => $f['author_role'] ?? null,
                        'author_photo' => $f['author_photo'] ?? null, 'read_minutes' => isset($f['read_minutes']) ? (int) $f['read_minutes'] : null,
                        'status' => 'published', 'published_at' => $f['date'] instanceof Carbon ? $f['date'] : now()->subDays(30 - min($order, 29)),
                        'is_featured' => $source === 'posts_featured',
                        'body' => '<p>' . e($f['excerpt'] ?? $f['title']) . '</p>',
                    ])->save();
                    $this->created['posts'][] = $post->title;
                } else {
                    // fill gaps from other sections (excerpt from the featured block, author, …)
                    foreach (['excerpt' => 'excerpt', 'author_name' => 'author', 'author_role' => 'author_role', 'author_photo' => 'author_photo'] as $col => $k) {
                        if (empty($post->$col) && !empty($f[$k])) {
                            $post->$col = $f[$k];
                        }
                    }
                    if ($source === 'posts_featured') {
                        $post->is_featured = true;
                    }
                    $post->save();
                }
                return;
            case 'services':
                if (empty($f['title'])) {
                    return;
                }
                $s = Service::firstOrNew(['slug' => Str::slug($f['title'])]);
                if (!$s->exists) {
                    $s->fill(['title' => $f['title'], 'tagline' => $f['tagline'] ?? null, 'summary' => $f['summary'] ?? null,
                        'body' => isset($f['summary']) ? '<p>' . e($f['summary']) . '</p>' : null, 'image' => $f['image'] ?? null,
                        'features' => $f['features'] ?? [], 'stat_value' => $f['stat_value'] ?? null, 'stat_label' => $f['stat_label'] ?? null,
                        'sort' => Service::max('sort') + 1, 'is_active' => true])->save();
                    $this->created['services'][] = $s->title;
                }
                return;
            case 'team':
                if (empty($f['name'])) {
                    return;
                }
                $email = null;
                $linkedin = null;
                foreach ($f['socials'] ?? [] as $soc) {
                    $url = is_array($soc) ? ($soc['url'] ?? '') : '';
                    if (str_starts_with($url, 'mailto:')) {
                        $email = substr($url, 7);
                    } elseif (str_contains($url, 'linkedin')) {
                        $linkedin = $url;
                    }
                }
                TeamMember::firstOrCreate(['name' => $f['name']], ['role' => $f['role'] ?? null, 'photo' => $f['photo'] ?? null, 'email' => $email,
                    'linkedin_url' => $linkedin, 'is_leadership' => $source === 'team', 'sort' => TeamMember::max('sort') + 1]);
                return;
            case 'case_studies':
                $title = $f['client'] ?? $f['title'] ?? null;
                if (!$title) {
                    return;
                }
                CaseStudy::firstOrCreate(['slug' => Str::slug($title)], ['title' => $title, 'client' => $title, 'industry' => $f['industry'] ?? null,
                    'year' => $f['year'] ?? null, 'summary' => $f['summary'] ?? null, 'image' => $f['image'] ?? null,
                    'result_value' => $f['result_value'] ?? null, 'result_label' => $f['result_label'] ?? null, 'sort' => CaseStudy::max('sort') + 1]);
                return;
            case 'testimonials':
                if (empty($f['author'])) {
                    return;
                }
                $t = Testimonial::firstOrNew(['author' => $f['author']]);
                if (!empty($f['quote'])) {
                    $t->quote = trim($f['quote'], " “”\"");
                }
                if (!empty($f['role_company'])) {
                    [$role, $company] = array_pad(explode(' · ', $f['role_company'], 2), 2, null);
                    $t->role = $this->unUpper($role);
                    $t->company = $company ? $this->unUpper($company) : null;
                }
                foreach (['role', 'company', 'photo'] as $k) {
                    if (!empty($f[$k]) && empty($t->$k)) {
                        $t->$k = $f[$k];
                    }
                }
                $t->quote ??= '';
                $t->sort ??= Testimonial::max('sort') + 1;
                $t->save();
                return;
            case 'clients':
                if (empty($f['name'])) {
                    return;
                }
                Client::firstOrCreate(['name' => $f['name']], ['logo' => $f['logo'] ?? null, 'sort' => Client::max('sort') + 1]);
                return;
            case 'offices':
                if (empty($f['city'])) {
                    return;
                }
                Office::firstOrCreate(['city' => $f['city']], ['label' => $f['label'] ?? null, 'address' => $f['address'] ?? null,
                    'phone' => $f['phone'] ?? null, 'hours' => $f['hours'] ?? null, 'image' => $f['image'] ?? null, 'sort' => Office::max('sort') + 1]);
                return;
            case 'stats':
                if (empty($f['value']) || empty($f['label'])) {
                    return;
                }
                Stat::firstOrCreate(['label' => $f['label']], ['value' => $f['value'], 'description' => $f['description'] ?? null, 'sort' => Stat::max('sort') + 1]);
                return;
            case 'process':
                if (empty($f['title'])) {
                    return;
                }
                ProcessStep::firstOrCreate(['title' => $f['title']], ['description' => $f['description'] ?? null, 'duration' => $f['duration'] ?? null,
                    'sort' => ProcessStep::max('sort') + 1]);
                return;
            case 'faqs':
                if (empty($f['question'])) {
                    return;
                }
                Faq::firstOrCreate(['question' => $f['question']], ['answer' => $f['answer'] ?? '', 'group' => $group ?? 'general', 'sort' => Faq::max('sort') + 1]);
                return;
        }
    }

    /** The source's sample article (blog-details page) becomes a real post with its full body and metadata. */
    protected function importArticle(string $theme, array $seed): void
    {
        $page = collect($seed['pages'])->firstWhere('key', 'post');
        if (!$page) {
            return;
        }
        $sections = collect($page['sections'])->map(fn ($s) => ['type' => $s['type'], 'content' => $this->installer->localise($s['content'])]);
        $headerSec = $sections->first(fn ($s) => str_contains($s['type'], 'header') && !str_contains($s['type'], '__'))
            ?? $sections->first();
        $bodySec = $sections->first(fn ($s) => str_contains($s['type'], 'body') || $s['type'] === 'article-section');
        if (!$headerSec || !$bodySec) {
            return;
        }
        $html = view(str_replace('.custom.', '.sections.', $this->themes->viewName($theme, $bodySec['type'])), ['c' => $bodySec['content']])->render();
        $body = (new Prose())->extractArticle($html);
        if (!$body) {
            return;
        }
        // title (+ highlighted second line) from the rendered <h1>
        $hHtml = view(str_replace('.custom.', '.sections.', $this->themes->viewName($theme, $headerSec['type'])), ['c' => $headerSec['content']])->render();
        if (!preg_match('/<h1[^>]*>(.*?)<\/h1>/s', $hHtml, $m)) {
            return;
        }
        $title = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($m[1]))));
        $highlight = null;
        if (preg_match_all('/<span[^>]*>([^<]+)<\/span>/', $m[1], $parts) && count($parts[1]) >= 2) {
            $highlight = trim(html_entity_decode(end($parts[1])));
        }
        $slug = Str::slug($title);
        if (!$title || Post::where('slug', $slug)->exists()) {
            return;
        }
        $texts = array_filter($headerSec['content'], fn ($v, $k) => preg_match('/^t\d+$/', $k) && is_string($v), ARRAY_FILTER_USE_BOTH);
        $catNames = PostCategory::pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [mb_strtolower($n) => $id]);
        $category = null;
        $role = null;
        $minutes = null;
        foreach ($texts as $t) {
            if (!$category && isset($catNames[mb_strtolower($t)])) {
                $category = $catNames[mb_strtolower($t)];
            }
            if (preg_match('/(\d+)\s*MIN READ/i', $t, $mm)) {
                $minutes = (int) $mm[1];
                $first = trim(explode('·', $t)[0]);
                if (!preg_match('/\d{4}/', $first)) {
                    $role = $this->unUpper($first);
                }
            }
        }
        $images = array_values(array_filter($headerSec['content'], fn ($v, $k) => preg_match('/^a\d+$/', $k) && is_string($v) && str_starts_with($v, '/storage/'), ARRAY_FILTER_USE_BOTH));
        // cover: a block on the page holding one large image and its caption
        $cover = $alt = $caption = $credit = null;
        foreach ($sections as $s) {
            if ($s === $bodySec || $s === $headerSec) {
                continue;
            }
            $img = collect($s['content'])->first(fn ($v, $k) => preg_match('/^a\d+$/', $k) && is_string($v) && str_starts_with($v, '/storage/'));
            if ($img && !collect($s['content'])->contains(fn ($v) => is_array($v) && count($v) > 2)) {
                $cover = $img;
                $alt = collect($s['content'])->first(fn ($v, $k) => preg_match('/^a\d+$/', $k) && is_string($v) && !str_starts_with($v, '/'));
                $caps = [];
                array_walk_recursive($s['content'], function ($v, $k) use (&$caps) {
                    if (preg_match('/^t\d+$/', (string) $k) && is_string($v)) {
                        $caps[] = $this->unUpper($v);
                    }
                });
                [$caption, $credit] = array_pad($caps, 2, null);
                break;
            }
        }
        // tags: short links to the blog inside the article body
        $tags = [];
        foreach ($bodySec['content'] as $v) {
            if (is_array($v) && $v && collect($v)->every(fn ($i) => isset($i['a1'], $i['t1']) && str_contains((string) $i['a1'], '/blog') && mb_strlen($i['t1']) < 30)) {
                $tags = array_column($v, 't1');
            }
        }
        Post::create([
            'title' => $title, 'title_highlight' => $highlight, 'slug' => $slug, 'excerpt' => $this->longest(array_values($texts)), 'body' => $body,
            'cover_image' => $cover ?? $this->firstLargeImage($bodySec['content']), 'cover_alt' => $alt, 'cover_caption' => $caption, 'cover_credit' => $credit,
            'tags' => $tags ?: null, 'status' => 'published',
            'published_at' => (Post::min('published_at') ? Carbon::parse(Post::min('published_at')) : now())->subDays(14),
            'author_name' => $this->guessAuthor($headerSec['content']), 'author_role' => $role, 'author_photo' => $images[0] ?? null,
            'read_minutes' => $minutes, 'category_id' => $category,
        ]);
        $this->created['posts'][] = $title;

        // author box in the article -> team member bio
        $author = $this->guessAuthor($headerSec['content']);
        if ($author) {
            $vals = array_values(array_filter($bodySec['content'], fn ($v, $k) => preg_match('/^t\d+$/', $k) && is_string($v), ARRAY_FILTER_USE_BOTH));
            foreach ($vals as $i => $v) {
                if ($v === $author && isset($vals[$i + 1]) && mb_strlen($vals[$i + 1]) > 40) {
                    TeamMember::where('name', $author)->whereNull('bio')->update(['bio' => $vals[$i + 1]]);
                    break;
                }
            }
        }
    }

    protected function guessTitle(string $theme, string $type, array $c): ?string
    {
        $html = view($this->themes->viewName($theme, $type), ['c' => $c])->render();
        if (preg_match('/<h1[^>]*>(.*?)<\/h1>/s', $html, $m)) {
            return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($m[1]))));
        }
        return null;
    }

    protected function guessAuthor(array $c): ?string
    {
        foreach ($c as $k => $v) {
            if (is_string($v) && preg_match('/^[A-Z][a-z]+ [A-Z][a-z]+$/', $v)) {
                return $v;
            }
        }
        return null;
    }

    protected function longest(array $texts): ?string
    {
        usort($texts, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        return $texts[0] ?? null;
    }

    protected function firstLargeImage(array $c): ?string
    {
        $found = null;
        array_walk_recursive($c, function ($v) use (&$found) {
            if (!$found && is_string($v) && preg_match('/-(1[2-9]\d\d|2\d\d\d)\.(jpe?g|png|webp)$/', $v)) {
                $found = $v;
            }
        });
        return $this->installer->localise($found);
    }
}
