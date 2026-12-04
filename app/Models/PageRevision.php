<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageRevision extends Model
{
    public $timestamps = false;
    protected $fillable = ['scope', 'theme', 'user_id', 'snapshot', 'note', 'created_at'];
    protected $casts = ['snapshot' => 'array', 'created_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
}
