<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Support\CmsMailer;
use Database\Seeders\EmailTemplateSeeder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('admin.layout'), Title('Email templates')]
class EmailTemplates extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    use \App\Livewire\Admin\Concerns\RequiresAdmin;
    #[Url]
    public ?string $key = null;
    public string $subject = '';
    public string $body = '';
    public bool $is_active = true;

    public const TOKENS = ['name', 'first_name', 'email', 'company', 'phone', 'message', 'service', 'budget', 'source_url', 'submitted_at', 'admin_url', 'site_name', 'site_url'];

    public function mount(): void
    {
        $this->load($this->key ?? EmailTemplate::orderBy('id')->value('key'));
    }

    public function load(?string $key): void
    {
        $t = EmailTemplate::where('key', $key)->first();
        if (!$t) {
            return;
        }
        $this->key = $t->key;
        $this->subject = $t->subject;
        $this->body = $t->body;
        $this->is_active = $t->is_active;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->validate(['subject' => 'required|string|max:255', 'body' => 'required|string|max:100000']);
        // emails are HTML by design; strip scripts and event handlers
        $body = preg_replace('#<script[^>]*>.*?</script>#is', '', $this->body);
        $body = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $body);
        EmailTemplate::where('key', $this->key)->update(['subject' => strip_tags($this->subject), 'body' => $body, 'is_active' => $this->is_active]);
        $this->body = $body;
        ActivityLog::record('update', 'Updated email template ' . $this->key);
        $this->toast('Template saved.');
    }

    public function resetDefault(): void
    {
        EmailTemplate::where('key', $this->key)->delete();
        (new EmailTemplateSeeder())->run();
        $this->load($this->key);
        $this->toast('Template restored to the default wording.');
    }

    public function sendTest(): void
    {
        $this->save();
        $r = CmsMailer::send($this->key, auth()->user()->email, $this->sample(), null, true);
        $this->toast($r['ok'] ? 'Test sent to ' . auth()->user()->email . '.' : 'Not sent: ' . ($r['error'] ?? $r['status']), $r['ok'] ? 'success' : 'error');
    }

    protected function sample(): array
    {
        return ['name' => 'Jane Cooper', 'first_name' => 'Jane', 'email' => 'jane@company.com', 'company' => 'Company Inc.', 'phone' => '+1 212 555 0134',
            'message' => "We're planning a market entry into two EU countries next year and would like to discuss strategy.",
            'service' => 'Strategy', 'budget' => '$100–250k', 'source_url' => url('/contact'), 'submitted_at' => now()->format('j M Y, H:i'),
            'admin_url' => route('admin.leads')];
    }

    public function render()
    {
        $preview = ['', ''];
        if ($this->key) {
            $preview = CmsMailer::render(new EmailTemplate(['subject' => $this->subject, 'body' => $this->body]), $this->sample());
        }
        return view('livewire.admin.email-templates', [
            'templates' => EmailTemplate::orderBy('id')->get(),
            'preview' => $preview,
            'log' => EmailLog::latest('id')->limit(15)->get(),
            'ready' => CmsMailer::configured(),
        ]);
    }
}
