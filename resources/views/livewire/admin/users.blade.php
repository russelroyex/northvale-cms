<div>
  <x-admin.page-header title="Users" eyebrow="Settings" description="Who can sign in. Administrators manage settings, users and themes; editors manage content, leads and media.">
    <x-slot:actions><button class="btn btn-primary" wire:click="create"><x-admin.icon name="plus"/>Add user</button></x-slot:actions>
  </x-admin.page-header>
  <div class="card mb-5">
    <table class="table"><thead><tr><th>User</th><th>Role</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead><tbody>
      @foreach($users as $u)
        <tr wire:key="u-{{ $u->id }}" class="{{ $u->is_active ? '' : 'opacity-60' }}">
          <td><div class="flex items-center gap-3"><div class="size-9 rounded-full bg-navy-50 text-navy grid place-items-center text-sm font-semibold">{{ $u->initials() }}</div><div><div class="font-medium">{{ $u->name }} @if($u->id === auth()->id())<span class="text-xs text-muted">(you)</span>@endif</div><div class="text-xs text-muted">{{ $u->id === auth()->id() ? $u->email : \App\Support\Demo::mask($u->email) }}</div></div></div></td>
          <td>{{ \App\Models\User::ROLES[$u->role] ?? ($u->isDemo() ? 'Demo' : $u->role) }}</td>
          <td>@if($u->is_active)<span class="badge badge-done">Active</span>@else<span class="badge badge-muted">Deactivated</span>@endif</td>
          <td class="text-muted">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
          <td class="text-right whitespace-nowrap">
            <button class="btn btn-ghost btn-sm" wire:click="edit({{ $u->id }})">Edit</button>
            @if($u->id !== auth()->id())
              <button class="btn btn-ghost btn-sm" wire:click="resetPassword({{ $u->id }})" wire:confirm="Generate a new password for {{ $u->name }}? They will be signed out.">Reset password</button>
              <button class="btn btn-ghost btn-sm {{ $u->is_active ? 'text-danger' : '' }}" wire:click="toggleActive({{ $u->id }})">{{ $u->is_active ? 'Deactivate' : 'Reactivate' }}</button>
            @endif
          </td>
        </tr>
      @endforeach
    </tbody></table>
  </div>
  <div class="card">
    <div class="card-head"><div class="card-title">Recent activity</div></div>
    <div class="divide-y divide-line">
      @foreach($log as $a)<div class="px-5 py-2.5 text-sm flex gap-3"><span class="text-muted w-32 shrink-0">{{ $a->created_at->diffForHumans() }}</span><span class="font-medium w-36 shrink-0 truncate">{{ $a->user?->name ?? '—' }}</span><span class="text-ink/85">{{ \App\Support\Demo::mask($a->description) }}</span><span class="ml-auto text-muted-2 font-mono text-xs">{{ \App\Support\Demo::mask($a->ip, 'ip') }}</span></div>@endforeach
    </div>
  </div>
  <x-admin.modal show="showForm" :title="$generated ? 'Password for ' . $name : ($editing ? 'Edit user' : 'Add user')">
    @if($generated)
      <div class="p-5 space-y-3" x-data="copyText">
        <p class="text-sm">Share these sign-in details securely. The password is shown only once.</p>
        <div class="rounded-lg bg-paper border border-line p-4 font-mono text-sm space-y-1"><div>{{ url('/' . cms_admin_path()) }}</div><div>{{ $email }}</div><div class="font-semibold">{{ $generated }}</div></div>
        <button class="btn btn-secondary" @click="copy(@js(url('/' . cms_admin_path()) . "\n" . $email . "\n" . $generated))"><x-admin.icon name="copy"/><span x-text="copied ? 'Copied' : 'Copy details'"></span></button>
        <p class="text-xs text-muted">Ask them to change it under Account after signing in.</p>
      </div>
      <x-slot:footer><button class="btn btn-primary" @click="open = false; $wire.set('generated', null)">Done</button></x-slot:footer>
    @else
      <form wire:submit="save" id="user-form" class="p-5 space-y-4">
        <x-admin.form.input label="Name" name="name"/>
        <x-admin.form.input label="Email" name="email" type="email"/>
        <x-admin.form.select label="Role" name="role" :options="\App\Models\User::ROLES"/>
        @unless($editing)<p class="hint">A strong password is generated for the new user.</p>@endunless
      </form>
      <x-slot:footer><button class="btn btn-secondary" @click="open = false">Cancel</button><button class="btn btn-primary" form="user-form">Save</button></x-slot:footer>
    @endif
  </x-admin.modal>
</div>
