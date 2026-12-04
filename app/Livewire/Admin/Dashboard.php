<?php

namespace App\Livewire\Admin;

use App\Cms\ThemeRegistry;
use App\Models\Lead;
use App\Models\Page;
use App\Models\Post;
use App\Support\Analytics\Stats;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('admin.layout'), Title('Dashboard')]
class Dashboard extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    public function render()
    {
        $stats = Stats::lastDays(30);
        $prev = new Stats($stats->from->subDays(30), $stats->from->subSecond());
        $t = $stats->totals();
        $p = $prev->totals();
        $theme = app(ThemeRegistry::class);
        return view('livewire.admin.dashboard', [
            'pages' => Page::published()->whereNotIn('template', ['post', 'service'])->count(),
            'drafts' => Page::where('status', 'draft')->count(),
            'posts' => Post::published()->count(),
            'postDrafts' => Post::where('status', '!=', 'published')->count(),
            'newLeads' => Lead::where('status', 'new')->count(),
            'leadsWeek' => Lead::where('created_at', '>=', now()->subDays(7))->count(),
            'totals' => $t,
            'prev' => $p,
            'daily' => $stats->daily(),
            'top' => $stats->topPages(6),
            'latestLeads' => Lead::where('status', 'new')->latest()->limit(5)->get(),
            'themeName' => $theme->manifest($theme->activeSlug())['name'],
            'tracking' => (bool) setting('analytics.enabled'),
        ]);
    }
}
