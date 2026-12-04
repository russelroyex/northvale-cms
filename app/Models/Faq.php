<?php

namespace App\Models;

use App\Models\Concerns\CmsRecord;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use CmsRecord, HasTranslations;

    protected array $translatable = ['question', 'answer'];

    protected $fillable = ['translations', 'question', 'answer', 'group', 'sort', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function cmsFields(): array
    {
        return ['question' => $this->question, 'answer' => $this->answer, 'group' => $this->group];
    }
}
