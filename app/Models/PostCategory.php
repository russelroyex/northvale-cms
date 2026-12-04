<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class PostCategory extends Model
{
    use HasTranslations;

    protected array $translatable = ['name'];

    protected $fillable = ['translations', 'name', 'slug', 'sort'];

    public function posts() { return $this->hasMany(Post::class, 'category_id'); }
}
