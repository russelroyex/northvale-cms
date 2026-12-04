<?php

namespace App\Models;

use App\Models\Concerns\CmsRecord;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use CmsRecord, HasTranslations;

    protected array $translatable = ['title', 'tagline', 'summary', 'body', 'features', 'stat_value', 'stat_label', 'meta_title', 'meta_description'];

    protected $fillable = ['translations', 'title', 'slug', 'tagline', 'summary', 'body', 'image', 'icon_svg', 'features', 'stat_value', 'stat_label',
        'sort', 'is_active', 'meta_title', 'meta_description'];

    protected $casts = ['features' => 'array', 'is_active' => 'boolean'];

    public function url(): string { return url('/services/' . $this->slug); }

    /** Two-line headings: everything but the last word, then the last word. */
    public function titleLines(): array
    {
        $parts = preg_split('/\s+/', trim($this->title));
        if (count($parts) < 2) {
            return [$this->title, ''];
        }
        $last = array_pop($parts);
        return [implode(' ', $parts), $last];
    }

    /** Body as plain-text paragraphs (for designs that lay paragraphs out individually). */
    public function paragraphs(): array
    {
        $html = (string) ($this->body ?: '<p>' . e((string) $this->summary) . '</p>');
        preg_match_all('#<p[^>]*>(.*?)</p>#s', $html, $m);
        $out = array_values(array_filter(array_map(fn ($p) => trim(html_entity_decode(strip_tags($p))), $m[1] ?? [])));
        return $out ?: array_filter([(string) $this->summary]);
    }

    public function cmsFields(): array
    {
        return [
            'title' => $this->title,
            'title_line1' => $this->titleLines()[0],
            'title_line2' => $this->titleLines()[1],
            'paragraphs' => $this->paragraphs(), 'tagline' => $this->tagline, 'summary' => $this->summary, 'url' => $this->url(),
            'image' => $this->image, 'image_alt' => $this->title, 'icon' => $this->icon_svg, 'features' => $this->features ?? [],
            'stat_value' => $this->stat_value, 'stat_label' => $this->stat_label,
        ];
    }
}
