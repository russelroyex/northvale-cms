<?php

namespace App\Models;

use App\Models\Concerns\CmsRecord;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Office extends Model
{
    use CmsRecord, HasTranslations;

    protected array $translatable = ['city', 'label', 'country', 'address', 'hours'];

    protected $fillable = ['translations', 'city', 'country', 'label', 'address', 'phone', 'email', 'hours', 'image', 'map_embed_url', 'sort', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function cmsFields(): array
    {
        return [
            'city' => $this->city, 'country' => $this->country, 'label' => $this->label, 'address' => $this->address,
            'phone' => $this->phone, 'phone_link' => 'tel:' . preg_replace('/[^\d+]/', '', (string) $this->phone),
            'email' => $this->email, 'email_link' => 'mailto:' . $this->email, 'hours' => $this->hours,
            'image' => $this->image, 'image_alt' => $this->city, 'map' => $this->map_embed_url,
        ];
    }
}
