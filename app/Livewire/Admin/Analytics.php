<?php

namespace App\Livewire\Admin;

use App\Support\Analytics\Geo;
use App\Support\Analytics\Stats;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('admin.layout'), Title('Visitor analytics')]
class Analytics extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    #[Url]
    public string $range = '30';
    #[Url]
    public ?string $from = null;
    #[Url]
    public ?string $to = null;

    protected function stats(): Stats
    {
        if ($this->range === 'custom' && $this->from && $this->to) {
            try {
                $f = CarbonImmutable::parse($this->from)->startOfDay();
                $t = CarbonImmutable::parse($this->to)->endOfDay();
                if ($f->lte($t) && $f->diffInDays($t) <= 730) {
                    return new Stats($f, $t);
                }
            } catch (\Throwable) {
            }
        }
        return Stats::lastDays(max(1, min(365, (int) $this->range ?: 30)));
    }

    public function render()
    {
        $s = $this->stats();
        $countries = $s->countries(50);
        return view('livewire.admin.analytics', [
            's' => $s,
            'totals' => $s->totals(),
            'daily' => $s->daily(),
            'top' => $s->topPages(10),
            'landing' => $s->landing(8),
            'exits' => $s->exits(8),
            'referrers' => $s->referrers(10),
            'campaigns' => $s->campaigns(8),
            'devices' => $s->breakdown('device'),
            'browsers' => $s->breakdown('browser'),
            'os' => $s->breakdown('os'),
            'countries' => $countries,
            'cities' => $s->cities(8),
            'mapValues' => $countries->mapWithKeys(fn ($c) => [$c->code => (int) $c->n])->all(),
            'unknown' => $s->unknownLocation(),
            'geoReady' => Geo::available(),
            'enabled' => (bool) setting('analytics.enabled'),
        ]);
    }
}
