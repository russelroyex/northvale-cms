<div>
  <x-admin.page-header title="Email templates" eyebrow="Settings" description="Wording of the emails the website sends.">
    <x-slot:actions>@if(!$ready)<a href="{{ route('admin.settings', ['tab' => 'email']) }}" wire:navigate class="btn btn-secondary"><x-admin.icon name="alert-triangle"/>Delivery not configured</a>@endif</x-slot:actions>
  </x-admin.page-header>
  <div class="grid xl:grid-cols-[260px_1fr] gap-5 items-start">
    <div class="card p-2">
      @foreach($templates as $t)
        <button class="w-full text-left rounded-lg px-3 py-2.5 {{ $key === $t->key ? 'bg-navy text-white' : 'hover:bg-paper' }}" wire:click="load('{{ $t->key }}')">
          <div class="text-sm font-medium">{{ $t->name }}</div><div class="text-xs {{ $key === $t->key ? 'text-white/70' : 'text-muted' }} mt-0.5">{{ $t->description }}</div>
          @if(!$t->is_active)<span class="badge badge-muted mt-1.5">Off</span>@endif
        </button>
      @endforeach
    </div>
    <div class="space-y-5">
      <div class="grid 2xl:grid-cols-2 gap-5">
        <form wire:submit="save" class="card card-body space-y-4">
          <x-admin.toggle wire:model="is_active" label="Send this email"/>
          <div><label class="label">Subject</label><input class="input @error('subject') input-error @enderror" wire:model.live.debounce.500ms="subject">@error('subject')<p class="error">{{ $message }}</p>@enderror</div>
          <div><label class="label">HTML body</label><textarea rows="18" class="input font-mono text-xs leading-relaxed" wire:model.live.debounce.700ms="body"></textarea>@error('body')<p class="error">{{ $message }}</p>@enderror</div>
          <div>
            <div class="eyebrow mb-2">Available tokens</div>
            <div class="flex flex-wrap gap-1.5">@foreach(\App\Livewire\Admin\EmailTemplates::TOKENS as $tk)<code class="px-1.5 py-0.5 rounded bg-paper border border-line text-[11.5px] select-all">@{{ {{ $tk }} }}</code>@endforeach</div>
          </div>
          <div class="flex flex-wrap gap-2 justify-end">
            <button type="button" class="btn btn-ghost" wire:click="resetDefault" wire:confirm="Replace this template with the default wording?">Reset to default</button>
            <button type="button" class="btn btn-secondary" wire:click="sendTest" @disabled(!$ready) title="{{ $ready ? '' : 'Configure email delivery first' }}"><x-admin.icon name="send"/>Send test to me</button>
            <button class="btn btn-primary"><x-admin.icon name="save"/>Save</button>
          </div>
        </form>
        <div class="card overflow-hidden">
          <div class="card-head"><div class="card-title">Preview</div><span class="text-xs text-muted">with sample data</span></div>
          <div class="px-5 py-3 border-b border-line text-sm"><span class="text-muted">Subject:</span> <b>{{ $preview[0] }}</b></div>
          <iframe class="w-full h-[640px] bg-white" sandbox="" srcdoc="{{ $preview[1] }}"></iframe>
        </div>
      </div>
      <div class="card">
        <div class="card-head"><div class="card-title">Recent delivery attempts</div></div>
        <table class="table"><thead><tr><th>When</th><th>Template</th><th>To</th><th>Result</th></tr></thead><tbody>
          @forelse($log as $l)
            <tr><td class="text-muted whitespace-nowrap">{{ $l->created_at->diffForHumans() }}</td><td>{{ $l->template_key }}</td><td class="text-muted">{{ $l->to }}</td>
              <td>@if($l->status === 'sent')<span class="badge badge-done">Sent</span>@elseif($l->status === 'failed')<span class="badge badge-danger" title="{{ $l->error }}">Failed</span>@else<span class="badge badge-muted" title="{{ $l->error }}">Not sent — delivery off</span>@endif</td></tr>
          @empty<tr><td colspan="4" class="text-muted text-sm">Nothing sent yet.</td></tr>@endforelse
        </tbody></table>
      </div>
    </div>
  </div>
</div>
