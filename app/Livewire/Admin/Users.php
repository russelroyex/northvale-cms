<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('admin.layout'), Title('Users')]
class Users extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    use \App\Livewire\Admin\Concerns\RequiresAdmin;
    public bool $showForm = false;
    public ?int $editing = null;
    public string $name = '';
    public string $email = '';
    public string $role = 'editor';
    public ?string $generated = null;

    public function create(): void
    {
        $this->reset(['editing', 'name', 'email', 'generated']);
        $this->role = 'editor';
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $u = User::findOrFail($id);
        $this->editing = $id;
        $this->name = $u->name;
        $this->email = $u->email;
        $this->role = $u->role;
        $this->generated = null;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($this->editing)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ]);
        if ($this->editing) {
            $u = User::findOrFail($this->editing);
            if ($u->isAdmin() && $this->role !== 'admin' && $this->adminCount() <= 1) {
                $this->addError('role', 'There must be at least one active administrator.');
                return;
            }
            $u->update(['name' => $this->name, 'email' => $this->email, 'role' => $this->role]);
            $this->showForm = false;
            $this->toast('User updated.');
        } else {
            $this->generated = \App\Support\Passwords::generate();
            $u = User::create(['name' => $this->name, 'email' => $this->email, 'role' => $this->role, 'password' => $this->generated, 'is_active' => true]);
            $this->editing = $u->id;
        }
        ActivityLog::record('users', 'Saved user ' . $this->email);
    }

    public function resetPassword(int $id): void
    {
        $u = User::findOrFail($id);
        $this->generated = \App\Support\Passwords::generate();
        $u->forceFill(['password' => $this->generated, 'remember_token' => null])->save();
        DB::table('sessions')->where('user_id', $u->id)->delete();
        $this->editing = $u->id;
        $this->name = $u->name;
        $this->email = $u->email;
        $this->role = $u->role;
        $this->showForm = true;
        ActivityLog::record('users', 'Reset password of ' . $u->email);
    }

    public function toggleActive(int $id): void
    {
        $u = User::findOrFail($id);
        if ($u->id === auth()->id()) {
            $this->toast("You can't deactivate your own account.", 'error');
            return;
        }
        if ($u->is_active && $u->isAdmin() && $this->adminCount() <= 1) {
            $this->toast('There must be at least one active administrator.', 'error');
            return;
        }
        $u->update(['is_active' => !$u->is_active]);
        if (!$u->is_active) {
            DB::table('sessions')->where('user_id', $u->id)->delete();
        }
        ActivityLog::record('users', ($u->is_active ? 'Reactivated ' : 'Deactivated ') . $u->email);
    }

    protected function adminCount(): int
    {
        return User::where('role', 'admin')->where('is_active', true)->count();
    }

    public function render()
    {
        return view('livewire.admin.users', ['users' => User::orderBy('name')->get(), 'log' => \App\Models\ActivityLog::with('user')->latest('id')->limit(25)->get()]);
    }
}
