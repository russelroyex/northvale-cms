<?php

namespace App\Models;

use App\Models\Concerns\CmsRecord;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class CaseStudy extends Model
{
    use CmsRecord, HasTranslations;

    protected array $translatable = ['industry', 'summary', 'result_value', 'result_label'];

    protected $fillable = ['translations', 'title', 'slug', 'client', 'industry', 'year', 'summary', 'body', 'image', 'result_value', 'result_label',
        'tags', 'url', 'is_featured', 'sort', 'is_active'];

    protected $casts = ['tags' => 'array', 'is_featured' => 'boolean', 'is_active' => 'boolean'];

    public function cmsFields(): array
    {
        return [
            'title' => $this->title, 'client' => $this->client ?: $this->title, 'industry' => $this->industry, 'year' => $this->year,
            'summary' => $this->summary, 'image' => $this->image, 'image_alt' => $this->title, 'result_value' => $this->result_value,
            'result_label' => $this->result_label, 'tags' => $this->tags ?? [], 'labels' => $this->tags ?: array_values(array_filter([$this->industry, $this->year])),
            'chips' => array_values(array_filter([$this->client ?: $this->title, $this->year])), 'result' => trim($this->result_value . ' ' . $this->result_label), 'url' => $this->url ?: url('/portfolio#work'),
        ];
    }
}
