<?php

namespace App\Livewire\Admin\Blog;

use App\Models\ActivityLog;
use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('admin.layout'), Title('Blog')]
class Index extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    use WithPagination;

    #[Url]
    public string $tab = 'all';
    #[Url(as: 'q')]
    public string $search = '';
    #[Url]
    public string $category = '';

    public bool $showCategories = false;
    public string $newCategory = '';
    public array $categoryNames = [];
    public array $categoryNamesAr = [];

    public function updating($name): void
    {
        if (in_array($name, ['tab', 'search', 'category'], true)) {
            $this->resetPage();
        }
    }

    public function toggleFeatured(int $id): void
    {
        $p = Post::findOrFail($id);
        $p->update(['is_featured' => !$p->is_featured]);
        $this->toast($p->is_featured ? 'Marked as featured.' : 'No longer featured.');
    }

    public function delete(int $id): void
    {
        $p = Post::findOrFail($id);
        ActivityLog::record('delete', "Deleted article “{$p->title}”", $p);
        $p->delete();
        $this->toast('Article deleted.');
    }

    public function openCategories(): void
    {
        $this->categoryNames = PostCategory::orderBy('name')->pluck('name', 'id')->all();
        $this->categoryNamesAr = PostCategory::all()->mapWithKeys(fn ($c) => [$c->id => $c->translation('name', 'ar')])->all();
        $this->showCategories = true;
    }

    public function addCategory(): void
    {
        $this->validate(['newCategory' => ['required', 'string', 'max:80', 'unique:post_categories,name']], [], ['newCategory' => 'category']);
        PostCategory::create(['name' => $this->newCategory, 'slug' => Str::slug($this->newCategory)]);
        $this->newCategory = '';
        $this->categoryNames = PostCategory::orderBy('name')->pluck('name', 'id')->all();
    }

    public function saveCategory(int $id): void
    {
        $name = trim($this->categoryNames[$id] ?? '');
        if ($name === '') {
            return;
        }
        $c = PostCategory::findOrFail($id);
        $c->fill(['name' => $name, 'slug' => Str::slug($name)])->setTranslations('ar', ['name' => trim(strip_tags((string) ($this->categoryNamesAr[$id] ?? '')))])->save();
        $this->toast('Category saved.');
    }

    public function deleteCategory(int $id): void
    {
        PostCategory::whereKey($id)->delete(); // posts keep existing, category set to null
        $this->categoryNames = PostCategory::orderBy('name')->pluck('name', 'id')->all();
    }

    public function render()
    {
        $q = Post::with('category')
            ->when($this->tab === 'published', fn ($q) => $q->published())
            ->when($this->tab === 'drafts', fn ($q) => $q->where('status', 'draft'))
            ->when($this->tab === 'scheduled', fn ($q) => $q->where('status', 'published')->where('published_at', '>', now()))
            ->when($this->tab === 'featured', fn ($q) => $q->where('is_featured', true))
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$this->search}%")->orWhere('excerpt', 'like', "%{$this->search}%")))
            ->when($this->category, fn ($q) => $q->where('category_id', $this->category))
            ->orderByRaw("CASE WHEN status = 'draft' THEN 0 ELSE 1 END")->orderByDesc('published_at');
        return view('livewire.admin.blog.index', [
            'posts' => $q->paginate(20),
            'categories' => PostCategory::withCount('posts')->orderBy('name')->get(),
            'counts' => [
                'all' => Post::count(), 'published' => Post::published()->count(), 'drafts' => Post::where('status', 'draft')->count(),
                'scheduled' => Post::where('status', 'published')->where('published_at', '>', now())->count(), 'featured' => Post::where('is_featured', true)->count(),
            ],
        ]);
    }
}
