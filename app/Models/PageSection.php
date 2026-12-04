<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageSection extends Model
{
    protected $fillable = ['page_id', 'theme', 'area', 'type', 'label', 'sort', 'enabled', 'content'];
    protected $casts = ['enabled' => 'boolean', 'content' => 'array'];

    public function page() { return $this->belongsTo(Page::class); }
}
