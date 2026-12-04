<?php

namespace App\Livewire\Admin\Concerns;

/**
 * Shared behaviour of every admin screen: the signed-in user is checked on each request (RequiresEditor) and
 * feedback is shown with $this->toast(). Administrator-only screens add RequiresAdmin.
 */
trait AdminComponent
{
    use RequiresEditor;
    use InteractsWithToasts;
}
