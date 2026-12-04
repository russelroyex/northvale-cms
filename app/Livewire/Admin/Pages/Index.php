<?php

namespace App\Livewire\Admin\Pages;

use App\Cms\ThemeRegistry;
use App\Models\ActivityLog;
use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('admin.layout'), Title('Pages & SEO')]
class Index extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    public string $search = '';
    public bool $showCreate = false;
    public string $newTitle = '';
    public string $newSlug = '';

    public function updatedNewTitle(): void
    {
        $this->newSlug = Str::slug($this->newTitle);
    }

    public function create()
    {
        $this->newSlug = Str::slug($this->newSlug ?: $this->newTitle);
        $this->validate([
            'newTitle' => ['required', 'string', 'max:160'],
            'newSlug' => ['required', 'alpha_dash', 'max:120', 'unique:pages,slug',
                function ($a, $v, $fail) {
                    if (in_array($v, ['ar', 'landing', 'blog', 'services', 'forms', 'storage', 'themes', 'cms', 'admin-assets', 'build', 'sitemap', 'robots', 'up', cms_admin_path()], true)) {
                        $fail('This address is reserved. Choose another.');
                    }
                }],
        ], [], ['newTitle' => 'title', 'newSlug' => 'address']);
        $page = Page::create(['title' => $this->newTitle, 'slug' => $this->newSlug, 'template' => 'custom', 'status' => 'draft',
            'meta_title' => $this->newTitle . setting('seo.title_suffix', '')]);
        ActivityLog::record('create', "Created page “{$page->title}”", $page);
        return $this->redirectRoute('admin.pages.edit', ['page' => $page->id], navigate: true);
    }

    public function delete(int $id): void
    {
        $page = Page::findOrFail($id);
        if ($page->is_system) {
            $this->toast('Built-in pages can be unpublished but not deleted.', 'error');
            return;
        }
        ActivityLog::record('delete', "Deleted page “{$page->title}”", $page);
        $page->delete();
        $this->toast('Page deleted.');
    }

    public function render()
    {
        $theme = app(ThemeRegistry::class)->activeSlug();
        $pages = Page::query()
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$this->search}%")->orWhere('slug', 'like', "%{$this->search}%")))
            ->orderByRaw("CASE template WHEN 'home' THEN 0 WHEN 'custom' THEN 2 WHEN 'legal' THEN 3 WHEN 'post' THEN 4 WHEN 'service' THEN 4 ELSE 1 END")
            ->orderBy('title')->get();
        $counts = PageSection::where('theme', $theme)->whereNotNull('page_id')->where('enabled', true)
            ->selectRaw('page_id, count(*) as n')->groupBy('page_id')->pluck('n', 'page_id');
        return view('livewire.admin.pages.index', compact('pages', 'counts', 'theme'));
    }
}
