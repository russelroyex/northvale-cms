<?php

namespace App\Models;

use App\Models\Concerns\CmsRecord;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class ProcessStep extends Model
{
    use CmsRecord, HasTranslations;

    protected array $translatable = ['title', 'description', 'duration'];

    protected $fillable = ['translations', 'title', 'description', 'duration', 'sort', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function cmsFields(): array
    {
        return ['title' => $this->title, 'description' => $this->description, 'duration' => $this->duration];
    }
}
