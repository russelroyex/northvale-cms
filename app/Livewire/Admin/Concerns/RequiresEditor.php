<?php

namespace App\Livewire\Admin\Concerns;

use App\Support\Demo;

/**
 * Every admin component checks the signed-in user on each request (first render and every Livewire update), so the
 * component cannot be used without an active CMS account even when its update request is replayed directly.
 */
trait RequiresEditor
{
    public function bootRequiresEditor(): void
    {
        $u = auth()->user();
        abort_unless($u && $u->is_active && (!$u->isDemo() || Demo::enabled()), 403);
    }
}
