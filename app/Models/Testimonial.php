<?php

namespace App\Models;

use App\Models\Concerns\CmsRecord;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use CmsRecord, HasTranslations;

    protected array $translatable = ['quote', 'role', 'company'];

    protected $fillable = ['translations', 'quote', 'author', 'role', 'company', 'photo', 'rating', 'sort', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function cmsFields(): array
    {
        return [
            'quote' => $this->quote, 'author' => $this->author, 'role' => $this->role, 'company' => $this->company,
            'role_company' => trim($this->role . ($this->company ? ' · ' . $this->company : '')),
            'role_at' => trim($this->role . ($this->company ? ', ' . $this->company : ''), ', '),
            'photo' => $this->photo, 'image' => $this->photo, 'image_alt' => $this->author, 'rating' => $this->rating,
        ];
    }
}
