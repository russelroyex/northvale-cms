<?php

namespace App\Models;

use App\Models\Concerns\CmsRecord;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Stat extends Model
{
    use CmsRecord, HasTranslations;

    protected array $translatable = ['value', 'label', 'description'];

    protected $fillable = ['translations', 'value', 'label', 'description', 'sort', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function cmsFields(): array
    {
        return ['value' => $this->value, 'label' => $this->label, 'description' => $this->description];
    }
}
