<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    use HasTranslations;

    protected array $translatable = ['label', 'sublabel'];

    protected $fillable = ['translations', 'menu_id', 'parent_id', 'page_id', 'label', 'sublabel', 'url', 'new_tab', 'sort'];
    protected $casts = ['new_tab' => 'boolean'];

    public function children() { return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('sort'); }
    public function page() { return $this->belongsTo(Page::class); }

    public function href(): string
    {
        if ($this->page) {
            return $this->page->url();
        }
        return $this->url ?: '#';
    }
}
