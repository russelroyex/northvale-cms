<div>
  <x-admin.page-header title="Account" eyebrow="Settings" description="Your profile and password."/>
  <div class="grid xl:grid-cols-2 gap-5 items-start max-w-5xl">
    <form wire:submit="saveProfile" class="card">
      <div class="card-head"><div class="card-title">Profile</div></div>
      <div class="card-body space-y-4">
        <x-admin.form.input label="Name" name="name"/>
        <x-admin.form.input label="Email (sign-in)" name="email" type="email"/>
        <div class="text-xs text-muted">Role: {{ \App\Models\User::ROLES[auth()->user()->role] ?? (auth()->user()->isDemo() ? 'Demo account' : auth()->user()->role) }} · Last sign-in {{ auth()->user()->last_login_at?->diffForHumans() ?? '—' }}</div>
      </div>
      <div class="px-5 py-3.5 border-t border-line flex justify-end"><button class="btn btn-primary">Save profile</button></div>
    </form>
    <form wire:submit="changePassword" class="card" x-data="{ p: '' }">
      <div class="card-head"><div class="card-title">Change password</div></div>
      <div class="card-body space-y-4">
        <x-admin.form.input label="Current password" name="current_password" type="password" autocomplete="current-password"/>
        <x-admin.form.input label="New password" name="password" type="password" x-model="p" autocomplete="new-password">
          @php $min = \App\Support\Passwords::minLength(); $checks = [$min . '+ characters' => 'p.length >= ' . $min, 'Upper & lower case' => '/[a-z]/.test(p) && /[A-Z]/.test(p)', 'A number' => '/\\d/.test(p)', 'A symbol' => '/[^A-Za-z0-9]/.test(p)']; @endphp
          <div class="grid grid-cols-2 gap-1 mt-2">@foreach($checks as $check => $js)<div class="text-xs flex items-center gap-1.5" :class="{{ $js }} ? 'text-success' : 'text-muted'"><span class="size-1.5 rounded-full" :class="{{ $js }} ? 'bg-success' : 'bg-line-2'"></span>{{ $check }}</div>@endforeach</div>
        </x-admin.form.input>
        <x-admin.form.input label="Confirm new password" name="password_confirmation" type="password" autocomplete="new-password"/>
        <p class="text-xs text-muted">Changing your password signs you out on all other devices.</p>
      </div>
      <div class="px-5 py-3.5 border-t border-line flex justify-end"><button class="btn btn-primary"><x-admin.icon name="key-round"/>Change password</button></div>
    </form>
    @if(count($sessions))
    <div class="card xl:col-span-2">
      <div class="card-head"><div class="card-title">Active sessions</div></div>
      <table class="table"><thead><tr><th>Device</th><th>IP</th><th>Last active</th></tr></thead><tbody>
        @foreach($sessions as $s)<tr><td class="text-muted">{{ \Illuminate\Support\Str::limit($s->user_agent, 90) }} @if($s->id === session()->getId())<span class="badge badge-done ml-1">This device</span>@endif</td><td class="text-muted">{{ $s->ip_address }}</td><td class="text-muted">{{ \Carbon\Carbon::createFromTimestamp($s->last_activity)->diffForHumans() }}</td></tr>@endforeach
      </tbody></table>
    </div>
    @endif
  </div>
</div>
