<?php

namespace App\Console\Commands;

use App\Cms\ThemeRegistry;
use App\Models\CaseStudy;
use App\Models\Faq;
use App\Models\MenuItem;
use App\Models\Office;
use App\Models\Page;
use App\Models\PageDraft;
use App\Models\PageSection;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\ProcessStep;
use App\Models\Service;
use App\Models\Stat;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Support\I18n\Localize;
use App\Support\Settings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Fills in translations from a dictionary file (English text → translation), without touching text that
 * already has a translation (unless --force). Covers page sections of every theme (live and drafts), header and
 * footer, content blocks, blog articles and categories, pages and menu labels.
 *
 *   php artisan cms:translations                       # import database/translations/ar.json
 *   php artisan cms:translations --enable              # …and switch the Arabic site on
 *   php artisan cms:translations --export=missing.json # list English texts that have no translation yet
 */
class CmsTranslations extends Command
{
    protected $signature = 'cms:translations {--lang=ar} {--file= : Dictionary (default database/translations/<lang>.json)}
        {--force : Overwrite existing translations} {--enable : Turn the Arabic site on} {--export= : Write the untranslated English texts to this file}';

    protected $description = 'Import (or export) translations of all site content';

    protected const MODELS = [Page::class, Post::class, PostCategory::class, Service::class, CaseStudy::class, TeamMember::class,
        Testimonial::class, Office::class, Stat::class, ProcessStep::class, Faq::class, MenuItem::class];

    protected array $dict = [];
    protected array $missing = [];
    protected int $filled = 0;
    protected string $lang;
    protected bool $force;

    public function handle(ThemeRegistry $themes): int
    {
        $this->lang = $this->option('lang');
        $this->force = (bool) $this->option('force');
        $export = $this->option('export');
        if (!$export) {
            $file = $this->option('file') ?: database_path("translations/{$this->lang}.json");
            if (!is_file($file)) {
                $this->error("Dictionary not found: $file");
                return self::FAILURE;
            }
            $this->dict = json_decode(file_get_contents($file), true) ?: [];
            $this->info(count($this->dict) . ' translations loaded.');
        }

        // legal pages installed before this version may not have their policy text as page text yet
        $default = $themes->exists(config('cms.default_theme')) ? config('cms.default_theme') : $themes->activeSlug();
        app(\App\Cms\ModuleImporter::class)->importLegal($default, $themes->seed($default));

        // ---- page sections (all themes), drafts, header & footer
        PageSection::query()->chunkById(200, function ($rows) use ($themes) {
            foreach ($rows as $row) {
                $type = $row->type;
                $fields = $themes->schema($row->theme, $type)['fields'] ?? [];
                $c = $this->walk($row->content ?? [], $fields);
                if ($c !== $row->content) {
                    $row->content = $c;
                    $row->save();
                }
            }
        });
        foreach (PageDraft::all() as $d) {
            $sections = $d->sections;
            foreach ($sections as $i => $s) {
                $fields = $themes->schema($d->theme, $s['type'] ?? '')['fields'] ?? [];
                $sections[$i]['content'] = $this->walk($s['content'] ?? [], $fields);
            }
            if ($sections !== $d->sections) {
                $d->sections = $sections;
                $d->save();
            }
        }

        // ---- module records
        foreach (self::MODELS as $model) {
            foreach ($model::query()->get() as $rec) {
                $set = [];
                foreach ($rec->translatableFields() as $f) {
                    $en = $rec->getRawOriginal($f);
                    if ($en === null || $en === '') {
                        continue;
                    }
                    if (in_array($f, ['features'], true)) {
                        $en = json_decode($en, true) ?: [];
                    }
                    $has = $rec->translation($f, $this->lang);
                    if ($has !== null && $has !== '' && $has !== [] && !$this->force) {
                        continue;
                    }
                    $tr = is_array($en) ? $this->tList($en) : $this->t($en);
                    if ($tr !== null) {
                        $set[$f] = $tr;
                    }
                }
                if ($set) {
                    $rec->setTranslations($this->lang, $set)->save();
                    $this->filled += count($set);
                }
            }
        }

        Cache::forget('cms.menu.header');
        Cache::forget('cms.menu.header.' . $this->lang);

        if ($export) {
            $list = array_values(array_unique($this->missing));
            file_put_contents($export, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $this->info(count($list) . " untranslated texts written to $export");
            return self::SUCCESS;
        }
        $this->info("{$this->filled} fields translated." . (count($this->missing) ? ' ' . count(array_unique($this->missing)) . ' texts have no translation in the dictionary (see --export).' : ''));
        if ($this->option('enable')) {
            app(Settings::class)->set(['i18n.arabic_enabled' => true]);
            $this->info('Arabic site enabled: ' . url('/ar'));
        }
        return self::SUCCESS;
    }

    /** Fill "<key>_<lang>" for every text field of a section's content (recursing into groups and header/footer variants). */
    protected function walk(array $c, array $fields): array
    {
        // a heading split into "Heading" + "Heading (highlighted part)": translated together so the Arabic reads
        // naturally ("Privacy" + "policy." → "سياسة" + "الخصوصية.")
        foreach ($fields as $i => $f) {
            $next = $fields[$i + 1] ?? null;
            if (($f['label'] ?? '') !== 'Heading' || ($next['label'] ?? '') !== 'Heading (highlighted part)') {
                continue;
            }
            $a = $c[$f['k']] ?? null;
            $b = $c[$next['k']] ?? null;
            if (!is_string($a) || !is_string($b)) {
                continue;
            }
            $pair = $this->dict[trim($a) . "\u{241F}" . trim($b)] ?? null;
            $ka = $f['k'] . '_' . $this->lang;
            $kb = $next['k'] . '_' . $this->lang;
            if (is_array($pair) && count($pair) === 2 && ($this->force || (trim((string) ($c[$ka] ?? '')) === '' && trim((string) ($c[$kb] ?? '')) === ''))) {
                preg_match('/\s*$/u', $a, $ta);
                preg_match('/^\s*/u', $b, $lb);
                $c[$ka] = $pair[0] . $ta[0];
                $c[$kb] = $lb[0] . $pair[1];
                $this->filled += 2;
            }
        }
        foreach ($fields as $f) {
            $k = $f['k'];
            if (($f['kind'] ?? '') === 'group') {
                if (isset($c[$k]) && is_array($c[$k])) {
                    foreach ($c[$k] as $n => $item) {
                        if (is_array($item)) {
                            $c[$k][$n] = $this->walk($item, $f['fields'] ?? []);
                        }
                    }
                }
                continue;
            }
            if (!in_array($f['kind'] ?? '', Localize::TEXT_KINDS, true)) {
                continue;
            }
            $c = $this->fill($c, $k);
        }
        foreach (['_default'] as $v) {
            if (isset($c[$v]) && is_array($c[$v])) {
                $c[$v] = $this->walk($c[$v], $fields);
            }
        }
        if (isset($c['_variants']) && is_array($c['_variants'])) {
            foreach ($c['_variants'] as $vk => $vv) {
                if (is_array($vv)) {
                    $c['_variants'][$vk] = $this->walk($vv, $fields);
                }
            }
        }
        return $c;
    }

    protected function fill(array $c, string $k): array
    {
        $en = $c[$k] ?? null;
        if (!is_string($en) || trim($en) === '' || !preg_match('/\p{L}/u', $en)) {
            return $c;
        }
        $tk = $k . '_' . $this->lang;
        if (!$this->force && isset($c[$tk]) && trim((string) $c[$tk]) !== '') {
            return $c;
        }
        $tr = $this->t($en);
        if ($tr !== null) {
            $c[$tk] = $tr;
            $this->filled++;
        }
        return $c;
    }

    protected function t(string $en): ?string
    {
        if (!preg_match('/[A-Za-z]/', $en)) {
            return null;            // numbers, symbols: same in every language
        }
        foreach ([$en, trim($en), preg_replace('/\s+/u', ' ', trim($en))] as $key) {
            if (isset($this->dict[$key]) && $this->dict[$key] !== '') {
                $tr = $this->dict[$key];
                // keep surrounding spaces of the original (they matter inside headings split over two fields)
                preg_match('/^\s*/u', $en, $lead);
                preg_match('/\s*$/u', $en, $trail);
                return $lead[0] . trim($tr) . $trail[0];
            }
        }
        $this->missing[] = trim($en);
        return null;
    }

    protected function tList(array $list): ?array
    {
        $out = [];
        foreach ($list as $v) {
            $t = is_string($v) ? $this->t($v) : null;
            if ($t === null) {
                return null;
            }
            $out[] = $t;
        }
        return $out ?: null;
    }
}
