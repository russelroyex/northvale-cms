<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnalyticsPageview extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['viewed_at' => 'datetime'];

    public function session() { return $this->belongsTo(AnalyticsSession::class, 'session_id'); }
}
