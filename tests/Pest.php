<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

pest()->extend(Tests\TestCase::class)->use(RefreshDatabase::class)->in('Feature');

/** Fresh CMS with original content; media goes to a fake disk. */
function installCms(bool $allThemes = false): User
{
    Storage::fake('public');
    Artisan::call('cms:install', array_filter([
        '--email' => 'admin@example.com', '--password' => 'Secret!2026pass', '--all-themes' => $allThemes,
    ]));
    return User::where('email', 'admin@example.com')->firstOrFail();
}

function editor(): User
{
    return User::create(['name' => 'Ed Itor', 'email' => 'editor@example.com', 'password' => 'Secret!2026pass', 'role' => 'editor', 'is_active' => true]);
}
