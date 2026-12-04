<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailLog extends Model
{
    protected $table = 'email_log';
    public $timestamps = false;
    protected $fillable = ['template_key', 'to', 'subject', 'status', 'error', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];
}
