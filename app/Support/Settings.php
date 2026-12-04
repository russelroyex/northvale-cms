<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class Settings
{
    protected ?array $values = null;

    public function all(): array
    {
        if ($this->values === null) {
            $stored = [];
            try {
                if (Schema::hasTable('settings')) {
                    $stored = Cache::rememberForever('cms.settings', fn () => Setting::pluck('value', 'key')->all());
                }
            } catch (\Throwable) {
            }
            $this->values = array_merge(config('cms.defaults', []), $stored);
        }
        return $this->values;
    }

    public function get(string $key, $default = null)
    {
        $all = $this->all();
        if (!array_key_exists($key, $all)) {
            return $default;
        }
        $v = $all[$key];
        if (in_array($key, config('cms.encrypted', []), true) && is_string($v) && $v !== '') {
            try {
                return Crypt::decryptString($v);
            } catch (\Throwable) {
                return '';
            }
        }
        return $v ?? $default;
    }

    public function set(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            if (in_array($key, config('cms.encrypted', []), true) && is_string($value) && $value !== '') {
                $value = Crypt::encryptString($value);
            }
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget('cms.settings');
        $this->values = null;
    }
}
