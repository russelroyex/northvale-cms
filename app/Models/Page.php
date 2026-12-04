<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'excerpt', 'body', 'meta_title', 'meta_description', 'og_title', 'og_description'];

    public const TEMPLATES = [
        'home' => 'Home', 'about' => 'About', 'team' => 'Team', 'services' => 'Services', 'service' => 'Service detail',
        'portfolio' => 'Portfolio / case studies', 'blog' => 'Blog listing', 'post' => 'Blog article', 'contact' => 'Contact',
        'legal' => 'Legal / policy', 'custom' => 'Custom page',
    ];

    protected $fillable = ['translations', 'title', 'slug', 'template', 'body', 'excerpt', 'is_system', 'status', 'published_at', 'meta_title', 'meta_description',
        'canonical_url', 'og_title', 'og_description', 'og_image', 'robots_index', 'robots_follow', 'show_in_sitemap', 'options', 'updated_by'];

    protected $casts = ['is_system' => 'boolean', 'robots_index' => 'boolean', 'robots_follow' => 'boolean', 'show_in_sitemap' => 'boolean', 'options' => 'array',
        'published_at' => 'datetime'];

    public function sections() { return $this->hasMany(PageSection::class)->orderBy('sort'); }

    public function scopePublished(Builder $q): Builder { return $q->where('status', 'published'); }

    public function url(): string { return url('/' . $this->slug); }

    public function isHome(): bool { return $this->slug === ''; }

    public function scope(): string { return 'page:' . $this->id; }

    public function titleLines(): array
    {
        $parts = preg_split('/\s+/', trim($this->title));
        if (count($parts) < 2) {
            return [$this->title, ''];
        }
        $last = array_pop($parts);
        return [implode(' ', $parts), $last . '.'];
    }

    public function cmsFields(): array
    {
        return [
            'title' => $this->title, 'title_line1' => $this->titleLines()[0], 'title_line2' => $this->titleLines()[1],
            'excerpt' => $this->excerpt ?: $this->meta_description, 'url' => $this->url(),
            'updated' => $this->updated_at, 'image' => $this->og_image,
        ];
    }
}
