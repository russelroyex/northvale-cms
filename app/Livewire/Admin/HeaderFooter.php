<?php

namespace App\Livewire\Admin;

use App\Cms\ThemeRegistry;
use App\Models\ActivityLog;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Support\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('admin.layout'), Title('Header & Footer')]
class HeaderFooter extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    #[Url]
    public string $tab = 'menu';
    #[Url]
    public ?string $theme = null;

    public array $items = [];
    public ?string $logoHeader = null;
    public ?string $logoFooter = null;

    public function mount(): void
    {
        $reg = app(ThemeRegistry::class);
        if (!$this->theme || !$reg->exists($this->theme)) {
            $this->theme = $reg->activeSlug();
        }
        $this->loadMenu();
        $this->logoHeader = setting('site.logo_header');
        $this->logoFooter = setting('site.logo_footer');
    }

    protected function loadMenu(): void
    {
        $menu = Menu::firstOrCreate(['location' => 'header'], ['name' => 'Main navigation']);
        $map = fn ($i) => ['key' => 'm' . $i->id, 'label' => $i->label, 'sublabel' => $i->sublabel, 'link' => $i->page_id ? 'page:' . $i->page_id : ($i->url ?? ''),
            'new_tab' => $i->new_tab, 'label_ar' => $i->translation('label', 'ar'), 'sublabel_ar' => $i->translation('sublabel', 'ar')];
        $this->items = $menu->items()->with('children')->get()->map(fn ($i) => $map($i) + ['children' => $i->children->map($map)->all()])->all();
    }

    public function addItem(?int $parent = null): void
    {
        $new = ['key' => 'n' . Str::random(6), 'label' => 'New link', 'sublabel' => null, 'link' => '/', 'new_tab' => false, 'label_ar' => null, 'sublabel_ar' => null];
        if ($parent === null) {
            $this->items[] = $new + ['children' => []];
        } else {
            $this->items[$parent]['children'][] = $new;
        }
    }

    public function removeItem(int $i, ?int $child = null): void
    {
        if ($child === null) {
            array_splice($this->items, $i, 1);
        } else {
            array_splice($this->items[$i]['children'], $child, 1);
        }
    }

    public function sortMenu($key, $position): void
    {
        [$scope, $from] = array_pad(explode(':', (string) $key), 2, null);
        if ($scope === 'top') {
            $item = array_splice($this->items, (int) $from, 1)[0];
            array_splice($this->items, (int) $position, 0, [$item]);
        } else {
            [$p, $c] = explode('.', $from);
            $item = array_splice($this->items[(int) $p]['children'], (int) $c, 1)[0];
            array_splice($this->items[(int) $p]['children'], (int) $position, 0, [$item]);
        }
    }

    public function saveMenu(): void
    {
        $this->validate([
            'items.*.label' => ['required', 'string', 'max:80'],
            'items.*.link' => ['required', 'string', 'max:255'],
            'items.*.children.*.label' => ['required', 'string', 'max:80'],
            'items.*.children.*.link' => ['required', 'string', 'max:255'],
            'items.*.children.*.sublabel' => ['nullable', 'string', 'max:80'],
            'items.*.label_ar' => ['nullable', 'string', 'max:80'], 'items.*.children.*.label_ar' => ['nullable', 'string', 'max:80'],
            'items.*.children.*.sublabel_ar' => ['nullable', 'string', 'max:80'],
        ], [], ['items.*.label' => 'label', 'items.*.link' => 'link']);
        $menu = Menu::firstOrCreate(['location' => 'header'], ['name' => 'Main navigation']);
        DB::transaction(function () use ($menu) {
            $menu->allItems()->delete();
            $sort = 0;
            foreach ($this->items as $it) {
                $parent = MenuItem::create($this->row($menu, $it, null, ++$sort));
                foreach ($it['children'] ?? [] as $c) {
                    MenuItem::create($this->row($menu, $c, $parent->id, ++$sort));
                }
            }
        });
        Cache::forget('cms.menu.header'); Cache::forget('cms.menu.header.ar');
        ActivityLog::record('update', 'Updated the main navigation');
        $this->loadMenu();
        $this->toast('Navigation saved and live.');
    }

    protected function row(Menu $menu, array $it, ?int $parent, int $sort): array
    {
        $isPage = str_starts_with($it['link'], 'page:');
        return ['menu_id' => $menu->id, 'parent_id' => $parent, 'label' => strip_tags($it['label']), 'sublabel' => isset($it['sublabel']) ? strip_tags($it['sublabel']) : null,
            'page_id' => $isPage ? (int) substr($it['link'], 5) : null, 'url' => $isPage ? null : $it['link'], 'new_tab' => (bool) ($it['new_tab'] ?? false), 'sort' => $sort,
            'translations' => array_filter(['ar' => array_filter(['label' => trim(strip_tags((string) ($it['label_ar'] ?? ''))), 'sublabel' => trim(strip_tags((string) ($it['sublabel_ar'] ?? '')))])]) ?: null];
    }

    #[On('media-selected')]
    public function mediaSelected(string $target, string $url, ?string $alt = null): void
    {
        if ($target === 'logo-header' || $target === 'logo-footer') {
            $key = $target === 'logo-header' ? 'site.logo_header' : 'site.logo_footer';
            app(Settings::class)->set([$key => $url]);
            $this->logoHeader = setting('site.logo_header');
            $this->logoFooter = setting('site.logo_footer');
            $this->toast('Logo updated on the live site.');
        }
    }

    public function clearLogo(string $which): void
    {
        app(Settings::class)->set([$which === 'header' ? 'site.logo_header' : 'site.logo_footer' => null]);
        $this->logoHeader = setting('site.logo_header');
        $this->logoFooter = setting('site.logo_footer');
        $this->toast('Using the built-in NorthVale logo.');
    }

    public function render()
    {
        return view('livewire.admin.header-footer', [
            'pages' => Page::whereNotIn('template', ['post', 'service'])->orderBy('title')->get(['id', 'title', 'slug']),
            'themes' => app(ThemeRegistry::class)->available(),
            'active' => app(ThemeRegistry::class)->activeSlug(),
        ]);
    }
}
