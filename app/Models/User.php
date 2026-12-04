<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['admin' => 'Administrator', 'editor' => 'Editor'];

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'last_login_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean'];
    }

    /** The public demo account ("demo" role): sees the whole admin while demo mode is on, but cannot change security settings. */
    public const DEMO_ROLE = 'demo';

    public function isAdmin(): bool
    {
        return $this->role === 'admin' || ($this->isDemo() && \App\Support\Demo::enabled());
    }

    public function isDemo(): bool { return $this->role === self::DEMO_ROLE; }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    }
}
