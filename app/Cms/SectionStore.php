<?php

namespace App\Cms;

use App\Models\ActivityLog;
use App\Models\Page;
use App\Models\PageDraft;
use App\Models\PageRevision;
use App\Models\PageSection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reads and writes the section lists of pages and of the site header/footer, per theme.
 * Editors always work on a draft copy; publish() swaps it in atomically and keeps a revision.
 */
class SectionStore
{
    public function __construct(protected ThemeRegistry $themes)
    {
    }

    public static function scopeFor(?Page $page, string $area = 'body'): string
    {
        return $page ? 'page:' . $page->id : 'chrome:' . $area;
    }

    protected function parse(string $scope): array
    {
        if (str_starts_with($scope, 'page:')) {
            return [(int) substr($scope, 5), 'body'];
        }
        return [null, substr($scope, 7)];
    }

    /** Published sections. */
    public function live(string $scope, string $theme): array
    {
        [$pageId, $area] = $this->parse($scope);
        $this->ensure($scope, $theme);
        return PageSection::where('theme', $theme)->where('area', $area)
            ->when($pageId, fn ($q) => $q->where('page_id', $pageId), fn ($q) => $q->whereNull('page_id'))
            ->orderBy('sort')->get()
            ->map(fn ($s) => ['uid' => 's' . $s->id, 'type' => $s->type, 'label' => $s->label, 'enabled' => $s->enabled, 'content' => $s->content ?? []])
            ->all();
    }

    public function draft(string $scope, string $theme): ?PageDraft
    {
        return PageDraft::where('scope', $scope)->where('theme', $theme)->first();
    }

    public function hasDraft(string $scope, string $theme): bool
    {
        return PageDraft::where('scope', $scope)->where('theme', $theme)->exists();
    }

    /** What the editor sees: the draft if there is one, otherwise the live version. */
    public function working(string $scope, string $theme): array
    {
        $d = $this->draft($scope, $theme);
        return $d ? $d->sections : $this->live($scope, $theme);
    }

    public function saveDraft(string $scope, string $theme, array $sections): void
    {
        PageDraft::updateOrCreate(['scope' => $scope, 'theme' => $theme], ['sections' => array_values($sections), 'updated_by' => auth()->id()]);
    }

    public function discard(string $scope, string $theme): void
    {
        PageDraft::where('scope', $scope)->where('theme', $theme)->delete();
    }

    public function publish(string $scope, string $theme, ?string $note = null): void
    {
        $draft = $this->draft($scope, $theme);
        if (!$draft) {
            return;
        }
        DB::transaction(function () use ($scope, $theme, $draft, $note) {
            $this->replaceLive($scope, $theme, $draft->sections, $note ?? 'Published');
            $draft->delete();
        });
        ActivityLog::record('publish', "Published {$this->describe($scope)} ({$theme})");
    }

    public function replaceLive(string $scope, string $theme, array $sections, string $note = 'Saved'): void
    {
        [$pageId, $area] = $this->parse($scope);
        $previous = $this->live($scope, $theme);
        if ($previous) {
            PageRevision::create(['scope' => $scope, 'theme' => $theme, 'user_id' => auth()->id(), 'snapshot' => $previous,
                'note' => $note, 'created_at' => now()]);
            // keep the 30 most recent revisions per page/theme
            $keep = PageRevision::where('scope', $scope)->where('theme', $theme)->orderByDesc('id')->limit(30)->pluck('id');
            PageRevision::where('scope', $scope)->where('theme', $theme)->whereNotIn('id', $keep)->delete();
        }
        PageSection::where('theme', $theme)->where('area', $area)
            ->when($pageId, fn ($q) => $q->where('page_id', $pageId), fn ($q) => $q->whereNull('page_id'))->delete();
        foreach (array_values($sections) as $i => $s) {
            PageSection::create(['page_id' => $pageId, 'theme' => $theme, 'area' => $area, 'type' => $s['type'], 'label' => $s['label'] ?? null,
                'sort' => $i + 1, 'enabled' => (bool) ($s['enabled'] ?? true), 'content' => $s['content'] ?? []]);
        }
    }

    public function restore(PageRevision $rev): void
    {
        $this->saveDraft($rev->scope, $rev->theme, $rev->snapshot);
    }

    /** Create the theme's original sections for a page the first time it is shown with that theme. */
    public function ensure(string $scope, string $theme): void
    {
        [$pageId, $area] = $this->parse($scope);
        $exists = PageSection::where('theme', $theme)->where('area', $area)
            ->when($pageId, fn ($q) => $q->where('page_id', $pageId), fn ($q) => $q->whereNull('page_id'))->exists();
        if ($exists) {
            return;
        }
        if ($pageId) {
            $page = Page::find($pageId);
            if (!$page) {
                return;
            }
            $blueprint = $this->themes->pageBlueprint($theme, $page->template, $page->slug);
        } else {
            $seed = $this->themes->seed($theme);
            $blueprint = isset($seed[$area]) ? [['type' => '_' . $area, 'content' => $seed[$area]]] : [];
        }
        $installer = app(ThemeInstaller::class);
        foreach (array_values($blueprint) as $i => $s) {
            PageSection::create(['page_id' => $pageId, 'theme' => $theme, 'area' => $area, 'type' => $s['type'], 'sort' => $i + 1,
                'enabled' => true, 'content' => $installer->localise($s['content'])]);
        }
    }

    public function newSection(string $theme, string $type): array
    {
        return ['uid' => 'n' . Str::random(8), 'type' => $type, 'label' => null, 'enabled' => true,
            'content' => app(ThemeInstaller::class)->localise($this->themes->defaultContent($theme, $type))];
    }

    public function describe(string $scope): string
    {
        [$pageId, $area] = $this->parse($scope);
        if ($pageId) {
            $p = Page::find($pageId);
            return 'page “' . ($p?->title ?? $pageId) . '”';
        }
        return $area;
    }
}
