<?php

namespace App\Models;

use App\Models\Concerns\CmsRecord;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use CmsRecord;

    protected $fillable = ['name', 'logo', 'url', 'sort', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function cmsFields(): array
    {
        return ['name' => $this->name, 'logo' => $this->logo, 'image' => $this->logo, 'image_alt' => $this->name, 'url' => $this->url ?: '#'];
    }
}
