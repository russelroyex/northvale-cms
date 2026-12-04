<?php

namespace App\Livewire\Admin;

use App\Cms\ThemeRegistry;
use App\Models\Page;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('admin.layout'), Title('Homepage builder')]
class Homepage extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    #[Url]
    public ?string $theme = null;

    public function mount(): void
    {
        $reg = app(ThemeRegistry::class);
        if (!$this->theme || !$reg->exists($this->theme)) {
            $this->theme = $reg->activeSlug();
        }
    }

    public function render()
    {
        return view('livewire.admin.homepage', [
            'page' => Page::where('template', 'home')->firstOrFail(),
            'themes' => app(ThemeRegistry::class)->available(),
            'active' => app(ThemeRegistry::class)->activeSlug(),
        ]);
    }
}
