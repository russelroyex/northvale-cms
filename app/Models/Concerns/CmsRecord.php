<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Shared behaviour for content-module records that themes can bind to repeatable section groups.
 * cmsFields() returns the values a theme binding can map onto a section item.
 */
trait CmsRecord
{
    public function scopeActive(Builder $q): Builder
    {
        return $q->where($this->getTable() . '.is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy($this->getTable() . '.sort')->orderBy($this->getTable() . '.id');
    }

    abstract public function cmsFields(): array;
}
