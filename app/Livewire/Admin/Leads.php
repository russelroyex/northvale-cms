<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use App\Models\Lead;
use App\Models\LeadNote;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('admin.layout'), Title('Leads')]
class Leads extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    use WithPagination;

    #[Url]
    public string $tab = 'all';
    #[Url(as: 'q')]
    public string $search = '';
    #[Url]
    public string $period = 'all';
    #[Url]
    public string $service = '';
    #[Url]
    public ?int $lead = null;

    public string $note = '';
    public array $selected = [];     // ids ticked in the list (bulk delete)

    public function updating($name): void
    {
        if (in_array($name, ['tab', 'search', 'period', 'service'], true)) {
            $this->resetPage();
            $this->selected = [];
        }
    }

    public static function filtered(array $f): Builder
    {
        return Lead::query()
            ->when(($f['tab'] ?? 'all') !== 'all', fn ($q) => $q->where('status', $f['tab']))
            ->when($f['search'] ?? null, fn ($q, $s) => $q->where(fn ($w) => \App\Support\Demo::active()
                // demo: contact details are masked, so they are not searchable either
                ? $w->where('name', 'like', "%$s%")->orWhere('company', 'like', "%$s%")
                : $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")
                    ->orWhere('company', 'like', "%$s%")->orWhere('message', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")))
            ->when(($f['period'] ?? 'all') !== 'all', fn ($q) => $q->where('created_at', '>=', now()->subDays((int) $f['period'])))
            ->when($f['service'] ?? null, fn ($q, $s) => $q->where('service', $s));
    }

    public function open(int $id): void
    {
        $this->lead = $id;
        $this->note = '';
        $l = Lead::find($id);
        if ($l && !$l->read_at) {
            $l->update(['read_at' => now()]);
        }
    }

    public function close(): void
    {
        $this->lead = null;
    }

    #[Computed]
    public function current(): ?Lead
    {
        if (!$this->lead) {
            return null;
        }
        $l = Lead::with('notes.user')->find($this->lead);
        if ($l && !$l->read_at) {
            $l->update(['read_at' => now()]);
        }
        return $l;
    }

    public function setStatus(int $id, string $status): void
    {
        abort_unless(array_key_exists($status, Lead::STATUSES), 422);
        $l = Lead::findOrFail($id);
        $l->update(['status' => $status, 'resolved_at' => $status === 'resolved' ? now() : null]);
        ActivityLog::record('update', "Marked lead from {$l->email} as " . Lead::STATUSES[$status], $l);
        unset($this->current);
        $this->toast('Status changed to ' . Lead::STATUSES[$status] . '.');
    }

    public function addNote(): void
    {
        $this->validate(['note' => ['required', 'string', 'max:2000']]);
        LeadNote::create(['lead_id' => $this->lead, 'user_id' => auth()->id(), 'body' => strip_tags($this->note)]);
        $this->note = '';
        unset($this->current);
    }

    public function delete(int $id): void
    {
        $l = Lead::findOrFail($id);
        ActivityLog::record('delete', "Deleted lead from {$l->email}", $l);
        $l->delete();
        $this->lead = null;
        $this->selected = array_values(array_diff($this->selected, [$id, (string) $id]));
        $this->toast('Lead deleted.');
    }

    public function deleteSelected(): void
    {
        $ids = array_map('intval', $this->selected);
        if (!$ids) {
            return;
        }
        $n = Lead::whereIn('id', $ids)->count();
        Lead::whereIn('id', $ids)->get()->each->delete();
        ActivityLog::record('delete', "Deleted {$n} " . \Illuminate\Support\Str::plural('lead', $n));
        $this->selected = [];
        $this->lead = null;
        $this->toast("{$n} " . \Illuminate\Support\Str::plural('lead', $n) . ' deleted.');
    }

    public function render()
    {
        $f = ['tab' => $this->tab, 'search' => $this->search, 'period' => $this->period, 'service' => $this->service];
        $counts = Lead::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        return view('livewire.admin.leads', [
            'leads' => self::filtered($f)->latest()->paginate(20),
            'counts' => $counts,
            'total' => $counts->sum(),
            'services' => Lead::whereNotNull('service')->distinct()->orderBy('service')->pluck('service'),
            'exportUrl' => route('admin.leads.export', array_filter($f, fn ($v) => $v !== '' && $v !== 'all')),
        ]);
    }
}
