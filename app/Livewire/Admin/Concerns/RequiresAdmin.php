<?php

namespace App\Livewire\Admin\Concerns;

/** Administrator-only components (settings, users, email templates). */
trait RequiresAdmin
{
    public function bootRequiresAdmin(): void
    {
        $u = auth()->user();
        abort_unless($u && $u->is_active && $u->isAdmin(), 403, 'Only administrators can open this page.');
    }
}
