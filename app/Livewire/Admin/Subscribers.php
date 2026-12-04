<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Newsletter sign-ups from the website's subscribe forms. */
#[Layout('admin.layout'), Title('Subscribers')]
class Subscribers extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    use WithPagination;

    #[Url]
    public string $tab = 'subscribed';
    #[Url(as: 'q')]
    public string $search = '';
    #[Url]
    public string $period = 'all';

    public array $selected = [];
    public bool $showAdd = false;
    public string $newEmail = '';

    public function updating($name): void
    {
        if (in_array($name, ['tab', 'search', 'period'], true)) {
            $this->resetPage();
            $this->selected = [];
        }
    }

    public static function filtered(array $f): Builder
    {
        $tab = $f['tab'] ?? 'subscribed';
        return NewsletterSubscriber::query()
            ->when($tab !== 'all', fn ($q) => $q->where('status', $tab))
            ->when($f['q'] ?? ($f['search'] ?? null), fn ($q, $s) => \App\Support\Demo::active() ? $q->where('email', $s) : $q->where('email', 'like', '%' . $s . '%'))
            ->when(($f['period'] ?? 'all') !== 'all', fn ($q) => $q->where('created_at', '>=', now()->subDays((int) $f['period'])));
    }

    public function add(): void
    {
        $this->newEmail = Str::lower(trim($this->newEmail));
        $this->validate(['newEmail' => ['required', 'email:rfc', 'max:190', 'unique:newsletter_subscribers,email']], [
            'newEmail.unique' => 'This address is already on the list.',
        ], ['newEmail' => 'email address']);
        NewsletterSubscriber::create(['email' => $this->newEmail, 'status' => 'subscribed']);
        ActivityLog::record('create', "Added subscriber {$this->newEmail}");
        $this->reset(['newEmail', 'showAdd']);
        $this->toast('Subscriber added.');
    }

    public function toggleStatus(int $id): void
    {
        $s = NewsletterSubscriber::findOrFail($id);
        $s->update(['status' => $s->status === 'subscribed' ? 'unsubscribed' : 'subscribed']);
        ActivityLog::record('update', ($s->status === 'subscribed' ? 'Re-subscribed ' : 'Unsubscribed ') . $s->email);
        $this->toast($s->status === 'subscribed' ? 'Subscribed again.' : 'Marked as unsubscribed.');
    }

    public function delete(int $id): void
    {
        $s = NewsletterSubscriber::findOrFail($id);
        ActivityLog::record('delete', "Deleted subscriber {$s->email}");
        $s->delete();
        $this->selected = array_values(array_diff($this->selected, [$id, (string) $id]));
        $this->toast('Subscriber deleted.');
    }

    public function deleteSelected(): void
    {
        $ids = array_map('intval', $this->selected);
        $n = NewsletterSubscriber::whereIn('id', $ids)->delete();
        if ($n) {
            ActivityLog::record('delete', "Deleted {$n} " . Str::plural('subscriber', $n));
        }
        $this->selected = [];
        $this->toast("{$n} " . Str::plural('subscriber', $n) . ' deleted.');
    }

    public function render()
    {
        $counts = NewsletterSubscriber::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status')->all();
        return view('livewire.admin.subscribers', [
            'subscribers' => self::filtered(['tab' => $this->tab, 'q' => $this->search, 'period' => $this->period])->latest()->paginate(50),
            'counts' => $counts,
            'total' => array_sum($counts),
            'week' => NewsletterSubscriber::where('status', 'subscribed')->where('created_at', '>=', now()->subDays(7))->count(),
            'exportUrl' => route('admin.subscribers.export', array_filter(['tab' => $this->tab, 'q' => $this->search, 'period' => $this->period !== 'all' ? $this->period : null])),
        ]);
    }
}
