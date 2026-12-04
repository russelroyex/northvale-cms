<?php

namespace App\Livewire\Admin;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('admin.layout'), Title('Account')]
class Account extends Component
{
    use \App\Livewire\Admin\Concerns\AdminComponent;
    public string $name = '';
    public string $email = '';
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->name = auth()->user()->name;
        $this->email = auth()->user()->email;
    }

    public function saveProfile(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore(auth()->id())],
        ]);
        auth()->user()->update($data);
        ActivityLog::record('account', 'Updated profile');
        $this->toast('Profile saved.');
    }

    public function changePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', \App\Support\Passwords::rule()],
        ], [
            'current_password.current_password' => 'Your current password is incorrect.',
            'password.different' => 'Choose a password you have not used here before.',
        ]);
        $user = auth()->user();
        $user->forceFill(['password' => Hash::make($this->password), 'remember_token' => null])->save();
        // end every other session of this user
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->where('id', '!=', session()->getId())->delete();
        }
        session()->regenerate();
        Auth::setUser($user);
        ActivityLog::record('account', 'Changed password (other sessions signed out)');
        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->toast('Password changed. You have been signed out everywhere else.');
    }

    public function render()
    {
        return view('livewire.admin.account', [
            'sessions' => config('session.driver') === 'database'
                ? DB::table(config('session.table', 'sessions'))->where('user_id', auth()->id())->orderByDesc('last_activity')->get() : collect(),
        ]);
    }
}
