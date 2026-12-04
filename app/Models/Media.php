<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    protected $table = 'media';

    protected $fillable = ['disk', 'path', 'filename', 'folder', 'mime', 'size', 'width', 'height', 'alt', 'title', 'hash', 'uploaded_by'];

    public function url(): string
    {
        return '/storage/' . ltrim($this->path, '/');
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }

    public function humanSize(): string
    {
        $s = $this->size;
        foreach (['B', 'KB', 'MB', 'GB'] as $u) {
            if ($s < 1024) {
                return round($s, $u === 'B' ? 0 : 1) . ' ' . $u;
            }
            $s /= 1024;
        }
        return round($s, 1) . ' TB';
    }

    public function absolutePath(): string
    {
        return Storage::disk($this->disk)->path($this->path);
    }
}
