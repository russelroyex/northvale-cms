<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageDraft extends Model
{
    protected $fillable = ['scope', 'theme', 'sections', 'updated_by'];
    protected $casts = ['sections' => 'array'];

    public function editor() { return $this->belongsTo(User::class, 'updated_by'); }
}
