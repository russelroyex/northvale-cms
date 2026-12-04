<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'title_highlight', 'excerpt', 'body', 'cover_alt', 'cover_caption', 'author_role', 'meta_title', 'meta_description', 'og_title', 'og_description'];

    protected $fillable = ['translations', 'title', 'title_highlight', 'cover_caption', 'cover_credit', 'tags', 'slug', 'excerpt', 'body', 'cover_image', 'cover_alt', 'category_id', 'author_name', 'author_role',
        'author_photo', 'read_minutes', 'status', 'is_featured', 'published_at', 'meta_title', 'meta_description', 'canonical_url',
        'og_title', 'og_description', 'og_image', 'robots_index', 'updated_by'];

    protected $casts = ['tags' => 'array', 'is_featured' => 'boolean', 'robots_index' => 'boolean', 'published_at' => 'datetime'];

    public function category() { return $this->belongsTo(PostCategory::class, 'category_id'); }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->lte(now());
    }

    public function url(): string { return url('/blog/' . $this->slug); }

    public function readMinutes(): int
    {
        return $this->read_minutes ?: max(1, (int) ceil(str_word_count(strip_tags((string) $this->body)) / 220));
    }

    /** Two-line headings in some designs: split after a colon/dash, otherwise one line. */
    public function titleLines(): array
    {
        $hl = trim((string) $this->title_highlight);
        if ($hl !== '' && str_ends_with($this->title, $hl) && $hl !== $this->title) {
            return [rtrim(mb_substr($this->title, 0, mb_strlen($this->title) - mb_strlen($hl))), $hl];
        }
        if (preg_match('/^(.+?[:—–])\s+(.+)$/u', $this->title, $m)) {
            return [$m[1], $m[2]];
        }
        return [$this->title, ''];
    }

    public function byline(): string
    {
        if (!$this->author_name) {
            return '';
        }
        return $this->author_role ? __('By :name, :role', ['name' => $this->author_name, 'role' => $this->author_role]) : __('By :name', ['name' => $this->author_name]);
    }

    public function cmsFields(): array
    {
        return [
            'title' => $this->title,
            'title_line1' => $this->titleLines()[0],
            'title_line2' => $this->titleLines()[1],
            'excerpt' => $this->excerpt,
            'url' => $this->url(),
            'image' => $this->cover_image,
            'image_alt' => $this->cover_alt ?: $this->title,
            'caption' => $this->cover_caption,
            'credit' => $this->cover_credit,
            'caption_parts' => array_values(array_filter([$this->cover_caption, $this->cover_credit])),
            'tags' => $this->tags ?? [],
            'chips' => array_values(array_filter([$this->category?->name, $this->readMinutes() . ' ' . __('min read')])),
            'category' => $this->category?->name ?? '',
            'date' => $this->published_at,
            'author' => $this->author_name,
            'author_role' => $this->author_role,
            'byline' => $this->byline(),
            'meta_line' => implode(' · ', array_filter([$this->category?->name, $this->readMinutes() . ' ' . __('min read'), $this->byline() ?: null])),
            'author_photo' => $this->author_photo,
            'read_time' => $this->readMinutes() . ' ' . __('min read'),
            'read_minutes' => $this->readMinutes(),
        ];
    }
}
