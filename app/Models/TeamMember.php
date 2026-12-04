<?php

namespace App\Models;

use App\Models\Concerns\CmsRecord;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class TeamMember extends Model
{
    use CmsRecord, HasTranslations;

    protected array $translatable = ['role', 'bio', 'location'];

    protected $fillable = ['translations', 'name', 'role', 'bio', 'photo', 'location', 'email', 'linkedin_url', 'twitter_url', 'is_leadership', 'sort', 'is_active'];

    protected $casts = ['is_leadership' => 'boolean', 'is_active' => 'boolean'];

    public function cmsFields(): array
    {
        return [
            'name' => $this->name, 'role' => $this->role, 'bio' => $this->bio, 'photo' => $this->photo, 'image' => $this->photo,
            'image_alt' => $this->name, 'location' => $this->location, 'email' => $this->email ? 'mailto:' . $this->email : '#',
            'linkedin' => $this->linkedin_url ?: '#', 'twitter' => $this->twitter_url ?: '#',
            'socials' => array_values(array_filter([
                ['url' => $this->linkedin_url ?: '#', 'label' => 'LINKEDIN'],
                $this->email ? ['url' => 'mailto:' . $this->email, 'label' => 'EMAIL'] : null,
                $this->twitter_url ? ['url' => $this->twitter_url, 'label' => 'X'] : null,
            ])),
        ];
    }
}
