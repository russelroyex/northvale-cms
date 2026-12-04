<?php

namespace App\Livewire\Admin\Pages;

use App\Cms\ThemeRegistry;
use App\Models\ActivityLog;
use App\Models\Page;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('admin.layout')]
class Edit extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    public Page $page;

    #[Url]
    public string $tab = 'content';
    #[Url]
    public ?string $theme = null;

    public array $seo = [];
    public array $settings = [];
    public ?string $body = null;
    public ?string $excerpt = null;
    public array $tr = [];          // Arabic: title, excerpt, body, meta & share texts

    public function mount(Page $page): void
    {
        $this->page = $page;
        $reg = app(ThemeRegistry::class);
        if (!$this->theme || !$reg->exists($this->theme)) {
            $this->theme = $reg->activeSlug();
        }
        $this->fillForms();
    }

    protected function fillForms(): void
    {
        $p = $this->page;
        $this->seo = [
            'meta_title' => $p->meta_title, 'meta_description' => $p->meta_description, 'canonical_url' => $p->canonical_url,
            'og_title' => $p->og_title, 'og_description' => $p->og_description, 'og_image' => $p->og_image,
            'robots_index' => $p->robots_index, 'robots_follow' => $p->robots_follow, 'show_in_sitemap' => $p->show_in_sitemap,
        ];
        $this->settings = ['title' => $p->title, 'slug' => $p->slug, 'status' => $p->status];
        $this->body = $p->body;
        $this->excerpt = $p->excerpt;
        foreach ($p->translatableFields() as $f) {
            $this->tr[$f] = $p->translation($f, 'ar');
        }
    }

    public function saveArabic(): void
    {
        $this->validate([
            'tr.title' => ['nullable', 'string', 'max:160'], 'tr.excerpt' => ['nullable', 'string', 'max:500'],
            'tr.body' => ['nullable', 'string', 'max:500000'], 'tr.meta_title' => ['nullable', 'string', 'max:255'],
            'tr.meta_description' => ['nullable', 'string', 'max:500'], 'tr.og_title' => ['nullable', 'string', 'max:255'],
            'tr.og_description' => ['nullable', 'string', 'max:500'],
        ]);
        $ar = [];
        foreach ($this->tr as $f => $v) {
            $ar[$f] = $f === 'body' ? ($v ? app(\App\Cms\Prose::class)->sanitize($v) : null) : (is_string($v) ? trim(strip_tags($v)) : $v);
        }
        $this->page->setTranslations('ar', $ar)->save();
        ActivityLog::record('update', "Updated the Arabic version of “{$this->page->title}”", $this->page);
        $this->toast('Arabic version saved and live.');
    }

    public function saveBody(): void
    {
        $this->validate(['body' => ['nullable', 'string', 'max:500000'], 'excerpt' => ['nullable', 'string', 'max:500']]);
        $this->page->update(['body' => app(\App\Cms\Prose::class)->sanitize($this->body), 'excerpt' => strip_tags((string) $this->excerpt) ?: null,
            'updated_by' => auth()->id()]);
        ActivityLog::record('update', "Updated the text of “{$this->page->title}”", $this->page);
        $this->toast('Page text saved and live.');
    }

    public function saveSeo(): void
    {
        $data = $this->validate([
            'seo.meta_title' => ['nullable', 'string', 'max:255'],
            'seo.meta_description' => ['nullable', 'string', 'max:500'],
            'seo.canonical_url' => ['nullable', 'url', 'max:255'],
            'seo.og_title' => ['nullable', 'string', 'max:255'],
            'seo.og_description' => ['nullable', 'string', 'max:500'],
            'seo.og_image' => ['nullable', 'string', 'max:255'],
            'seo.robots_index' => ['boolean'], 'seo.robots_follow' => ['boolean'], 'seo.show_in_sitemap' => ['boolean'],
        ], [], ['seo.canonical_url' => 'canonical URL'])['seo'];
        $this->page->update($data + ['updated_by' => auth()->id()]);
        ActivityLog::record('update', "Updated SEO of “{$this->page->title}”", $this->page);
        $this->toast('SEO details saved.');
    }

    public function saveSettings(): void
    {
        $rules = [
            'settings.title' => ['required', 'string', 'max:160'],
            'settings.status' => ['required', 'in:draft,published'],
        ];
        $editableSlug = !in_array($this->page->template, ['home', 'post', 'service'], true);
        if ($editableSlug) {
            $rules['settings.slug'] = ['required', 'alpha_dash', 'max:120', 'not_in:ar,landing,blog,services,forms,storage,themes,cms,build,livewire', 'unique:pages,slug,' . $this->page->id];
        }
        $data = $this->validate($rules, [], ['settings.slug' => 'address'])['settings'];
        if ($this->page->template === 'home' && $data['status'] !== 'published') {
            $this->addError('settings.status', 'The home page must stay published.');
            return;
        }
        if (!$editableSlug) {
            unset($data['slug']);
        }
        $data['published_at'] = $data['status'] === 'published' ? ($this->page->published_at ?? now()) : null;
        $this->page->update($data + ['updated_by' => auth()->id()]);
        ActivityLog::record('update', "Updated settings of “{$this->page->title}”", $this->page);
        $this->toast('Page settings saved.');
    }

    #[On('media-selected')]
    public function mediaSelected(string $target, string $url, ?string $alt = null): void
    {
        if ($target === 'page-og') {
            $this->seo['og_image'] = $url;
        }
    }

    public function render()
    {
        return view('livewire.admin.pages.edit', [
            'themes' => app(ThemeRegistry::class)->available(),
            'active' => app(ThemeRegistry::class)->activeSlug(),
        ])->title($this->page->title . ' · Pages');
    }
}
