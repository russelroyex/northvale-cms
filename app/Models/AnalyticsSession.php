<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsSession extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['started_at' => 'datetime', 'last_seen_at' => 'datetime'];

    public function pageviews() { return $this->hasMany(AnalyticsPageview::class, 'session_id'); }
}
