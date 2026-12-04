<?php

namespace App\Livewire\Admin\Concerns;

/** Feedback messages in the admin panel (rendered by the toast stack in resources/views/admin/layout.blade.php). */
trait InteractsWithToasts
{
    /** @param 'success'|'error'|'warning' $type */
    protected function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('toast', message: $message, type: $type);
    }
}
