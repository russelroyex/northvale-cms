<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use App\Support\Passwords;

/**
 * Creates an administrator, or resets the password of an existing account (e.g. after importing database/seed.sql,
 * which contains no user accounts, or when the password is lost).
 *
 *   php artisan cms:create-admin --email=you@example.com            # generates and prints a strong password
 *   php artisan cms:create-admin --email=you@example.com --password=...
 */
class CmsCreateAdmin extends Command
{
    protected $signature = 'cms:create-admin {--email= : Administrator email} {--password= : Password (generated when omitted)} {--name=Administrator}';

    protected $description = 'Create an administrator or reset an administrator password';

    public function handle(): int
    {
        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Administrator email'))));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Enter a valid email address.');
            return self::FAILURE;
        }
        $password = (string) ($this->option('password') ?: Passwords::generate());
        if (mb_strlen($password) < Passwords::minLength()) {
            $this->error('Use a password of at least ' . Passwords::minLength() . ' characters.');
            return self::FAILURE;
        }
        $user = User::where('email', $email)->first();
        if ($user && $user->isDemo()) {
            $this->error('That is the demo account; choose another email.');
            return self::FAILURE;
        }
        $user ??= new User(['name' => $this->option('name'), 'email' => $email]);
        $user->forceFill(['password' => $password, 'role' => 'admin', 'is_active' => true])->save();
        $this->info(($user->wasRecentlyCreated ? 'Administrator created: ' : 'Password reset for: ') . $email);
        if (!$this->option('password')) {
            $this->warn("Generated password: $password  (change it under Settings → Account)");
        }
        return self::SUCCESS;
    }
}
