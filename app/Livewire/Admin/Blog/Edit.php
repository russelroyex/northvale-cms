<?php

namespace App\Livewire\Admin\Blog;

use App\Cms\Prose;
use App\Models\ActivityLog;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\TeamMember;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('admin.layout')]
class Edit extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    public ?Post $post = null;

    #[Url]
    public string $tab = 'content';

    public string $title = '';
    public ?string $title_highlight = null;
    public string $slug = '';
    public bool $slugTouched = false;
    public ?string $excerpt = null;
    public ?string $body = '';
    public ?string $cover_image = null;
    public ?string $cover_alt = null;
    public ?string $cover_caption = null;
    public ?string $cover_credit = null;
    public ?int $category_id = null;
    public string $tags = '';
    public ?string $author_name = null;
    public ?string $author_role = null;
    public ?string $author_photo = null;
    public ?int $read_minutes = null;
    public string $status = 'draft';
    public ?string $published_at = null;
    public bool $is_featured = false;
    public ?string $meta_title = null;
    public ?string $meta_description = null;
    public ?string $canonical_url = null;
    public ?string $og_title = null;
    public ?string $og_description = null;
    public ?string $og_image = null;
    public bool $robots_index = true;
    public array $tr = [];           // Arabic version: title, title_highlight, excerpt, body, cover texts, meta

    public function mount(?Post $post = null): void
    {
        $this->tr = array_fill_keys((new Post)->translatableFields(), null);
        if ($post && $post->exists) {
            $this->post = $post;
            $this->fill($post->only(['title', 'title_highlight', 'slug', 'excerpt', 'body', 'cover_image', 'cover_alt', 'cover_caption', 'cover_credit',
                'category_id', 'author_name', 'author_role', 'author_photo', 'read_minutes', 'status', 'is_featured', 'meta_title',
                'meta_description', 'canonical_url', 'og_title', 'og_description', 'og_image', 'robots_index']));
            $this->tags = implode(', ', $post->tags ?? []);
            foreach ($post->translatableFields() as $f) {
                $this->tr[$f] = $post->translation($f, 'ar');
            }
            $this->published_at = $post->published_at?->format('Y-m-d\TH:i');
            $this->slugTouched = true;
        } else {
            $this->author_name = auth()->user()->name;
        }
    }

    public function updatedTitle(): void
    {
        if (!$this->slugTouched) {
            $this->slug = Str::slug($this->title);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugTouched = true;
        $this->slug = Str::slug($this->slug);
    }

    public function updatedAuthorName(): void
    {
        $m = TeamMember::where('name', $this->author_name)->first();
        if ($m) {
            $this->author_role = $this->author_role ?: $m->role;
            $this->author_photo = $this->author_photo ?: $m->photo;
        }
    }

    #[On('media-selected')]
    public function mediaSelected(string $target, string $url, ?string $alt = null): void
    {
        match ($target) {
            'post-cover' => [$this->cover_image = $url, $this->cover_alt = $this->cover_alt ?: $alt],
            'post-author' => $this->author_photo = $url,
            'post-og' => $this->og_image = $url,
            default => null,
        };
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'title_highlight' => ['nullable', 'string', 'max:255', function ($a, $v, $fail) {
                if ($v && !str_ends_with($this->title, $v)) {
                    $fail('The highlighted part must be the end of the title.');
                }
            }],
            'slug' => ['required', 'alpha_dash', 'max:190', Rule::unique('posts', 'slug')->ignore($this->post?->id)],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['nullable', 'string', 'max:500000'],
            'cover_image' => ['nullable', 'string', 'max:255'], 'cover_alt' => ['nullable', 'string', 'max:255'],
            'cover_caption' => ['nullable', 'string', 'max:255'], 'cover_credit' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:post_categories,id'],
            'tags' => ['nullable', 'string', 'max:500'],
            'author_name' => ['nullable', 'string', 'max:120'], 'author_role' => ['nullable', 'string', 'max:120'], 'author_photo' => ['nullable', 'string', 'max:255'],
            'read_minutes' => ['nullable', 'integer', 'min:1', 'max:240'],
            'status' => ['required', 'in:draft,published'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:255'], 'meta_description' => ['nullable', 'string', 'max:500'],
            'canonical_url' => ['nullable', 'url', 'max:255'], 'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:500'], 'og_image' => ['nullable', 'string', 'max:255'],
            'tr.title' => ['nullable', 'string', 'max:255'],
            'tr.title_highlight' => ['nullable', 'string', 'max:255', function ($a, $v, $fail) {
                if ($v && !str_ends_with((string) ($this->tr['title'] ?? ''), $v)) {
                    $fail('The highlighted part must be the end of the Arabic title.');
                }
            }],
            'tr.excerpt' => ['nullable', 'string', 'max:1000'], 'tr.body' => ['nullable', 'string', 'max:500000'],
            'tr.cover_alt' => ['nullable', 'string', 'max:255'], 'tr.cover_caption' => ['nullable', 'string', 'max:255'],
            'tr.author_role' => ['nullable', 'string', 'max:120'],
            'tr.meta_title' => ['nullable', 'string', 'max:255'], 'tr.meta_description' => ['nullable', 'string', 'max:500'],
            'tr.og_title' => ['nullable', 'string', 'max:255'], 'tr.og_description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function save(?string $action = null)
    {
        if ($action === 'publish') {
            $this->status = 'published';
            $this->published_at = $this->published_at ?: now()->format('Y-m-d\TH:i');
        } elseif ($action === 'unpublish') {
            $this->status = 'draft';
        }
        $this->slug = Str::slug($this->slug ?: $this->title);
        try {
            $data = $this->validate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->tab = isset($e->errors()['meta_title']) || isset($e->errors()['canonical_url']) ? 'seo' : 'content';
            throw $e;
        }
        $data['body'] = app(Prose::class)->sanitize($this->body);
        unset($data['tr']);
        $ar = [];
        foreach ($this->tr as $f => $v) {
            $ar[$f] = $f === 'body' ? ($v ? app(Prose::class)->sanitize($v) : null) : (is_string($v) ? trim(strip_tags($v)) : $v);
        }
        $data['tags'] = array_values(array_filter(array_map(fn ($t) => trim(strip_tags($t)), explode(',', $this->tags)))) ?: null;
        $data['published_at'] = $this->published_at ? Carbon::parse($this->published_at) : ($this->status === 'published' ? now() : null);
        $data['is_featured'] = $this->is_featured;
        $data['robots_index'] = $this->robots_index;
        $data['updated_by'] = auth()->id();
        $new = !$this->post;
        if ($new) {
            $this->post = new Post($data);
        } else {
            $this->post->fill($data);
        }
        $this->post->setTranslations('ar', $ar)->save();
        ActivityLog::record($new ? 'create' : 'update', ($new ? 'Created' : 'Updated') . " article “{$this->post->title}”", $this->post);
        $msg = match (true) {
            $this->status === 'draft' => 'Saved as draft.',
            $this->post->published_at->isFuture() => 'Scheduled for ' . $this->post->published_at->format('j M Y, H:i') . '.',
            default => 'Published.',
        };
        if ($new) {
            session()->flash('toast', $msg);
            return $this->redirectRoute('admin.blog.edit', ['post' => $this->post->id], navigate: true);
        }
        $this->toast($msg);
    }

    public function delete()
    {
        if ($this->post) {
            ActivityLog::record('delete', "Deleted article “{$this->post->title}”", $this->post);
            $this->post->delete();
        }
        session()->flash('toast', 'Article deleted.');
        return $this->redirectRoute('admin.blog', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.blog.edit', [
            'categories' => PostCategory::orderBy('name')->get(),
            'team' => TeamMember::orderBy('name')->pluck('name'),
            'words' => str_word_count(strip_tags((string) $this->body)),
        ])->title(($this->post ? 'Edit' : 'New') . ' article');
    }
}
