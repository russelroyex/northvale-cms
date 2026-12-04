<?php

namespace App\Livewire\Admin;

use App\Cms\Bindings;
use App\Cms\SectionStore;
use App\Cms\ThemeRegistry;
use App\Models\ActivityLog;
use App\Models\Page;
use App\Models\PageRevision;
use App\Models\Post;
use App\Models\Service;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Edits the sections of one page (or the site header/footer) for one theme.
 * Every change is saved to a draft immediately; Publish makes it live. Field forms are generated from the
 * theme's section schemas, so any theme produced by the converter is editable without extra code.
 */
class SectionEditor extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    public string $scope;
    public string $theme;
    public bool $structure = true;      // add / remove / reorder sections
    public array $sections = [];
    public ?string $open = null;
    public bool $showLibrary = false;
    public ?string $insertAfter = null;
    public bool $showHistory = false;
    public string $librarySearch = '';
    public string $lang = 'en';         // which language the text fields edit: en | ar

    public function mount(string $scope, ?string $theme = null, bool $structure = true): void
    {
        $this->scope = $scope;
        $this->theme = $theme && app(ThemeRegistry::class)->exists($theme) ? $theme : app(ThemeRegistry::class)->activeSlug();
        $this->structure = $structure;
        $this->load();
        if (!$this->structure && count($this->sections) === 1) {
            $this->open = $this->sections[0]['uid'];
        }
    }

    protected function store(): SectionStore
    {
        return app(SectionStore::class);
    }

    public function load(): void
    {
        $list = $this->store()->working($this->scope, $this->theme);
        foreach ($list as $i => $s) {
            $list[$i]['uid'] ??= 'u' . substr(md5($i . '|' . ($s['type'] ?? '')), 0, 8);   // stable, so the open section stays open after publishing
            $list[$i]['enabled'] = (bool) ($s['enabled'] ?? true);
            $list[$i]['content'] = $s['content'] ?? [];
        }
        $this->sections = array_values($list);
    }

    #[Computed]
    public function hasDraft(): bool
    {
        return $this->store()->hasDraft($this->scope, $this->theme);
    }

    protected function save(string $note = null): void
    {
        $this->store()->saveDraft($this->scope, $this->theme, $this->sections);
        unset($this->hasDraft);
        Cache::forget('cms.menu.header'); Cache::forget('cms.menu.header.ar');
    }

    public function updated($name): void
    {
        if (str_starts_with($name, 'sections')) {
            $this->save();
        }
    }

    protected function idx(string $uid): ?int
    {
        foreach ($this->sections as $i => $s) {
            if ($s['uid'] === $uid) {
                return $i;
            }
        }
        return null;
    }

    // ---------------------------------------------------------------- sections
    public function toggleOpen(string $uid): void
    {
        $this->open = $this->open === $uid ? null : $uid;
    }

    public function toggleEnabled(string $uid): void
    {
        $i = $this->idx($uid);
        if ($i === null) {
            return;
        }
        $this->sections[$i]['enabled'] = !$this->sections[$i]['enabled'];
        $this->save();
    }

    public function sortSections($uid, $position): void
    {
        if (!$this->structure || ($i = $this->idx($uid)) === null) {
            return;
        }
        $item = array_splice($this->sections, $i, 1)[0];
        array_splice($this->sections, max(0, min((int) $position, count($this->sections))), 0, [$item]);
        $this->save();
    }

    public function move(string $uid, int $dir): void
    {
        $i = $this->idx($uid);
        if ($i === null) {
            return;
        }
        $this->sortSections($uid, $i + $dir);
    }

    public function duplicate(string $uid): void
    {
        if (!$this->structure || ($i = $this->idx($uid)) === null) {
            return;
        }
        $copy = $this->sections[$i];
        $copy['uid'] = 'u' . Str::random(8);
        $copy['label'] = trim(($copy['label'] ?: $this->typeLabel($copy['type'])) . ' (copy)');
        array_splice($this->sections, $i + 1, 0, [$copy]);
        $this->open = $copy['uid'];
        $this->save();
    }

    public function remove(string $uid): void
    {
        if (!$this->structure || ($i = $this->idx($uid)) === null) {
            return;
        }
        array_splice($this->sections, $i, 1);
        $this->save();
        $this->toast('Section removed from the draft. Publish to apply.');
    }

    public function openLibrary(?string $after = null): void
    {
        $this->insertAfter = $after;
        $this->librarySearch = '';
        $this->showLibrary = true;
    }

    public function addSection(string $type): void
    {
        $reg = app(ThemeRegistry::class);
        if (!$this->structure || !$reg->sectionExists($this->theme, $type)) {
            return;
        }
        $new = $this->store()->newSection($this->theme, $type);
        $pos = $this->insertAfter !== null && ($i = $this->idx($this->insertAfter)) !== null ? $i + 1 : count($this->sections);
        array_splice($this->sections, $pos, 0, [$new]);
        $this->open = $new['uid'];
        $this->showLibrary = false;
        $this->save();
        $this->toast($this->typeLabel($type) . ' added — edit its content below.');
    }

    public function rename(string $uid, string $label): void
    {
        if (($i = $this->idx($uid)) !== null) {
            $this->sections[$i]['label'] = Str::limit(trim(strip_tags($label)), 80, '') ?: null;
            $this->save();
        }
    }

    // ---------------------------------------------------------------- repeatable items
    protected function &listRef(int $i, string $path): array
    {
        $ref = &$this->sections[$i]['content'];
        foreach (explode('.', $path) as $seg) {
            if (!isset($ref[$seg]) || !is_array($ref[$seg])) {
                $ref[$seg] = [];
            }
            $ref = &$ref[$seg];
        }
        return $ref;
    }

    public function addItem(string $uid, string $path): void
    {
        if (($i = $this->idx($uid)) === null) {
            return;
        }
        $list = &$this->listRef($i, $path);
        $template = $list ? end($list) : [];
        $list[] = $this->blank($template);
        $this->save();
    }

    /** New item: copies the last item's hidden design values, empties the editable text. */
    protected function blank(array $item): array
    {
        foreach ($item as $k => $v) {
            if (is_array($v)) {
                $item[$k] = $v ? [$this->blank(end($v))] : [];
            } elseif (preg_match('/^t\d+$/', $k)) {
                $item[$k] = 'New item';
            } elseif (preg_match('/^[ta]\d+_[a-z]{2}$/', $k)) {
                $item[$k] = '';
            }
        }
        return $item;
    }

    public function duplicateItem(string $uid, string $path, int $index): void
    {
        if (($i = $this->idx($uid)) === null) {
            return;
        }
        $list = &$this->listRef($i, $path);
        if (isset($list[$index])) {
            array_splice($list, $index + 1, 0, [$list[$index]]);
            $this->save();
        }
    }

    public function removeItem(string $uid, string $path, int $index): void
    {
        if (($i = $this->idx($uid)) === null) {
            return;
        }
        $list = &$this->listRef($i, $path);
        if (isset($list[$index])) {
            array_splice($list, $index, 1);
            $this->save();
        }
    }

    /** wire:sort handler; the item key is "uid|path|index". */
    public function sortItem($key, $position): void
    {
        [$uid, $path, $index] = array_pad(explode('|', (string) $key), 3, null);
        if (($i = $this->idx((string) $uid)) === null) {
            return;
        }
        $list = &$this->listRef($i, (string) $path);
        $index = (int) $index;
        if (!isset($list[$index])) {
            return;
        }
        $item = array_splice($list, $index, 1)[0];
        array_splice($list, max(0, min((int) $position, count($list))), 0, [$item]);
        $this->save();
    }

    // ---------------------------------------------------------------- bindings
    public function toggleBinding(string $uid, string $key): void
    {
        if (($i = $this->idx($uid)) === null) {
            return;
        }
        $unbind = $this->sections[$i]['content']['_unbind'] ?? [];
        $unbind = in_array($key, $unbind, true) ? array_values(array_diff($unbind, [$key])) : [...$unbind, $key];
        $this->sections[$i]['content']['_unbind'] = $unbind;
        $this->save();
    }

    #[On('media-selected')]
    public function mediaSelected(string $target, string $url, ?string $alt = null): void
    {
        if (!str_starts_with($target, 'sec:')) {
            return;
        }
        [, $uid, $path] = explode(':', $target, 3);
        if (($i = $this->idx($uid)) === null) {
            return;
        }
        Arr::set($this->sections[$i]['content'], $path, $url);
        $this->save();
    }

    // ---------------------------------------------------------------- publish / history
    public function publish(): void
    {
        if (!$this->hasDraft) {
            $this->toast('Nothing to publish — no unpublished changes.');
            return;
        }
        $this->store()->publish($this->scope, $this->theme);
        Cache::forget('cms.menu.header'); Cache::forget('cms.menu.header.ar');
        unset($this->hasDraft);
        $this->load();
        $this->toast('Published. The live site now shows these changes.');
    }

    public function discard(): void
    {
        $this->store()->discard($this->scope, $this->theme);
        unset($this->hasDraft);
        $this->load();
        $this->toast('Unpublished changes discarded.');
    }

    public function restore(int $id): void
    {
        $rev = PageRevision::where('scope', $this->scope)->where('theme', $this->theme)->findOrFail($id);
        $this->store()->restore($rev);
        ActivityLog::record('restore', 'Restored a revision of ' . $this->store()->describe($this->scope) . ' as a draft');
        unset($this->hasDraft);
        $this->load();
        $this->showHistory = false;
        $this->toast('Revision loaded as a draft. Preview it, then publish.');
    }

    #[Computed]
    public function revisions()
    {
        return PageRevision::where('scope', $this->scope)->where('theme', $this->theme)->with('user')->latest('id')->limit(15)->get();
    }

    public function previewUrl(): string
    {
        return route('admin.preview', ['scope' => $this->scope, 'theme' => $this->theme] + ($this->lang === 'ar' ? ['lang' => 'ar'] : []));
    }

    // ---------------------------------------------------------------- view helpers
    public function typeLabel(string $type): string
    {
        if ($type === '_header') {
            return 'Header';
        }
        if ($type === '_footer') {
            return 'Footer';
        }
        return app(ThemeRegistry::class)->manifest($this->theme)['sections'][$type]['label'] ?? Str::headline($type);
    }

    public function schema(string $type): array
    {
        return app(ThemeRegistry::class)->schema($this->theme, $type)['fields'] ?? [];
    }

    #[Computed]
    public function library(): array
    {
        $types = app(ThemeRegistry::class)->sectionTypes($this->theme);
        if ($this->librarySearch !== '') {
            $q = Str::lower($this->librarySearch);
            $types = array_filter($types, fn ($t) => str_contains(Str::lower($t['label'] . ' ' . $t['type'] . ' ' . implode(' ', $t['from'])), $q));
        }
        return $types;
    }

    #[Computed]
    public function bindings(): array
    {
        return app(ThemeRegistry::class)->manifest($this->theme)['bindings'] ?? [];
    }

    #[Computed]
    public function linkOptions(): array
    {
        $out = [];
        foreach (Page::whereNotIn('template', ['post', 'service'])->orderBy('title')->get() as $p) {
            $out[] = ['/' . $p->slug, $p->title];
        }
        foreach (Post::published()->orderByDesc('published_at')->limit(40)->get() as $p) {
            $out[] = ['/blog/' . $p->slug, 'Article: ' . $p->title];
        }
        foreach (Service::active()->ordered()->get() as $s) {
            $out[] = ['/services/' . $s->slug, 'Service: ' . $s->title];
        }
        return $out;
    }

    public function render()
    {
        return view('livewire.admin.section-editor');
    }
}
