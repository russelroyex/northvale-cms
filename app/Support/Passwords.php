<?php

namespace App\Support;

use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** One place for the CMS password policy (config cms.passwords): validation rule and generated passwords. */
class Passwords
{
    public static function minLength(): int
    {
        return max(8, (int) config('cms.passwords.min_length', 12));
    }

    /** Rule for passwords people choose themselves. */
    public static function rule(): Password
    {
        return Password::min(self::minLength())->mixedCase()->numbers()->symbols();
    }

    /** Strong random password for new accounts and resets. */
    public static function generate(): string
    {
        return Str::password(max(self::minLength(), (int) config('cms.passwords.generated_length', 20)));
    }
}
