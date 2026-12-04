<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Theme extends Model
{
    protected $fillable = ['slug', 'name', 'version', 'is_active', 'settings', 'installed_at'];
    protected $casts = ['is_active' => 'boolean', 'settings' => 'array', 'installed_at' => 'datetime'];
}
